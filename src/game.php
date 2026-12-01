<?php
// Game rules, game/round persistence, statistics and leaderboard queries.

/** Errors that are safe to show to the player. */
class GameException extends RuntimeException
{
}

const PERFECT_SCORE = 100000;
const ROUND_GRACE_SECONDS = 5; // allowance for network latency after the timer hits 0

// A guess must fall inside this box (slightly larger than the playable map).
const CAMPUS_MIN_LAT = 37.3300;
const CAMPUS_MAX_LAT = 37.3410;
const CAMPUS_MIN_LNG = -121.8880;
const CAMPUS_MAX_LNG = -121.8745;

function max_rounds()
{
    return (int) config('max_rounds', 5);
}

function round_seconds()
{
    return (int) config('round_seconds', 60);
}

/* ---------- Scoring ---------- */

/** Distance in feet between two lat/lng points (equirectangular approximation, accurate at campus scale). */
function calculate_distance_ft($lat1, $lng1, $lat2, $lng2)
{
    $feetPerDegLat = 364800;
    $meanLat = deg2rad(($lat1 + $lat2) / 2);

    $dy = ($lat2 - $lat1) * $feetPerDegLat;
    $dx = ($lng2 - $lng1) * $feetPerDegLat * cos($meanLat);
    return (int) round(sqrt($dx * $dx + $dy * $dy));
}

/** Full points within 50 ft, then -200 points per foot, 0 beyond 550 ft. */
function calculate_score($distanceFt)
{
    if ($distanceFt < 50) {
        return PERFECT_SCORE;
    }
    if ($distanceFt > 550) {
        return 0;
    }
    return PERFECT_SCORE - ($distanceFt - 50) * 200;
}

function is_on_campus($lat, $lng)
{
    return $lat >= CAMPUS_MIN_LAT && $lat <= CAMPUS_MAX_LAT
        && $lng >= CAMPUS_MIN_LNG && $lng <= CAMPUS_MAX_LNG;
}

/* ---------- Games ---------- */

function get_active_game($userId)
{
    $stmt = db()->prepare(
        "SELECT * FROM games WHERE user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function create_game($userId)
{
    $stmt = db()->prepare(
        "INSERT INTO games (user_id, status, total_score, rounds_played, started_at) VALUES (?, 'in_progress', 0, 0, ?)"
    );
    $stmt->execute([$userId, now_db()]);
    return get_game((int) db()->lastInsertId(), $userId);
}

function get_or_create_active_game($userId)
{
    return get_active_game($userId) ?: create_game($userId);
}

/** Mark any unfinished games as abandoned (used by "New game"). */
function abandon_active_games($userId)
{
    $stmt = db()->prepare(
        "UPDATE games SET status = 'abandoned', finished_at = ? WHERE user_id = ? AND status = 'in_progress'"
    );
    $stmt->execute([now_db(), $userId]);
}

/** A game, only if it belongs to the given user (authorization check). */
function get_game($gameId, $userId)
{
    $stmt = db()->prepare('SELECT * FROM games WHERE id = ? AND user_id = ?');
    $stmt->execute([$gameId, $userId]);
    return $stmt->fetch() ?: null;
}

/** Completed rounds of a game, with the answer location. */
function get_completed_rounds($gameId)
{
    $stmt = db()->prepare(
        'SELECT r.round_number, r.guess_lat, r.guess_lng, r.distance_ft, r.score, r.guessed_at,
                l.name AS location_name, l.latitude AS answer_lat, l.longitude AS answer_lng
           FROM rounds r
           JOIN locations l ON l.id = r.location_id
          WHERE r.game_id = ? AND r.guessed_at IS NOT NULL
          ORDER BY r.round_number'
    );
    $stmt->execute([$gameId]);
    return $stmt->fetchAll();
}

/* ---------- Rounds ---------- */

function get_open_round($gameId, $forUpdate = false)
{
    $sql = 'SELECT r.*, l.name AS location_name, l.latitude, l.longitude
              FROM rounds r
              JOIN locations l ON l.id = r.location_id
             WHERE r.game_id = ? AND r.guessed_at IS NULL
             ORDER BY r.round_number DESC
             LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');
    $stmt = db()->prepare($sql);
    $stmt->execute([$gameId]);
    return $stmt->fetch() ?: null;
}

/** Start the next round of the game with a location not yet used in this game. */
function start_next_round(array $game)
{
    $gameId = (int) $game['id'];

    $stmt = db()->prepare('SELECT COUNT(*) FROM rounds WHERE game_id = ?');
    $stmt->execute([$gameId]);
    $existing = (int) $stmt->fetchColumn();
    if ($existing >= max_rounds()) {
        throw new GameException('This game has no rounds left. Start a new game.');
    }

    $stmt = db()->prepare(
        'SELECT id FROM locations
          WHERE id NOT IN (SELECT location_id FROM rounds WHERE game_id = ?)
          ORDER BY RAND() LIMIT 1'
    );
    $stmt->execute([$gameId]);
    $locationId = $stmt->fetchColumn();
    if ($locationId === false) {
        throw new GameException('There are not enough campus locations to continue this game.');
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO rounds (game_id, round_number, location_id, started_at) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$gameId, $existing + 1, $locationId, now_db()]);
    } catch (PDOException $ex) {
        // Another request (e.g. a second tab) created this round first; use that one.
        if ($ex->getCode() !== '23000') {
            throw $ex;
        }
    }
    return get_open_round($gameId);
}

function seconds_left(array $round)
{
    $elapsed = time() - strtotime($round['started_at']);
    return max(0, round_seconds() - $elapsed);
}

/** What the browser needs to play a round. The location name is NOT sent. */
function round_payload(array $game, array $round)
{
    return [
        'gameId'       => (int) $game['id'],
        'round'        => (int) $round['round_number'],
        'maxRounds'    => max_rounds(),
        'total'        => (int) $game['total_score'],
        'secondsLeft'  => seconds_left($round),
        'roundSeconds' => round_seconds(),
        'lat'          => (float) $round['latitude'],
        'lng'          => (float) $round['longitude'],
    ];
}

/**
 * Score a guess for the user's open round. $lat/$lng are null when the player
 * ran out of time without placing a marker. Runs in a transaction with row locks
 * so a double-click or second tab cannot score the same round twice.
 */
function submit_guess($userId, $lat, $lng)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT * FROM games WHERE user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([$userId]);
        $game = $stmt->fetch();
        if (!$game) {
            throw new GameException('You do not have a game in progress.');
        }

        $round = get_open_round((int) $game['id'], true);
        if (!$round) {
            throw new GameException('This round was already scored. Continue to the next round.');
        }

        $elapsed = time() - strtotime($round['started_at']);
        $timedOut = $elapsed > round_seconds() + ROUND_GRACE_SECONDS;

        if ($lat === null || $timedOut) {
            $lat = $lng = null;
            $distance = null;
            $score = 0;
        } else {
            $distance = calculate_distance_ft($lat, $lng, (float) $round['latitude'], (float) $round['longitude']);
            $score = calculate_score($distance);
        }

        $stmt = $pdo->prepare(
            'UPDATE rounds SET guess_lat = ?, guess_lng = ?, distance_ft = ?, score = ?, guessed_at = ? WHERE id = ?'
        );
        $stmt->execute([$lat, $lng, $distance, $score, now_db(), $round['id']]);

        $roundsPlayed = (int) $game['rounds_played'] + 1;
        $total = (int) $game['total_score'] + $score;
        $finished = $roundsPlayed >= max_rounds();

        $stmt = $pdo->prepare(
            'UPDATE games SET rounds_played = ?, total_score = ?, status = ?, finished_at = ? WHERE id = ?'
        );
        $stmt->execute([
            $roundsPlayed,
            $total,
            $finished ? 'finished' : 'in_progress',
            $finished ? now_db() : null,
            $game['id'],
        ]);

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    return [
        'gameId'       => (int) $game['id'],
        'round'        => (int) $round['round_number'],
        'maxRounds'    => max_rounds(),
        'distance'     => $distance,
        'score'        => $score,
        'total'        => $total,
        'timedOut'     => $timedOut || $lat === null,
        'locationName' => $round['location_name'],
        'answerLat'    => (float) $round['latitude'],
        'answerLng'    => (float) $round['longitude'],
        'endGame'      => $finished,
    ];
}

/* ---------- Statistics ---------- */

function get_user_stats($userId)
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) AS games_played,
                COALESCE(MAX(total_score), 0) AS best_score,
                COALESCE(ROUND(AVG(total_score)), 0) AS average_score,
                COALESCE(SUM(total_score), 0) AS lifetime_score
           FROM games
          WHERE user_id = ? AND status = 'finished'"
    );
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS rounds_played,
                ROUND(AVG(r.distance_ft)) AS average_distance,
                COALESCE(SUM(r.score = ?), 0) AS perfect_rounds
           FROM rounds r
           JOIN games g ON g.id = r.game_id
          WHERE g.user_id = ? AND r.guessed_at IS NOT NULL'
    );
    $stmt->execute([PERFECT_SCORE, $userId]);
    $stats += $stmt->fetch();

    $stats['rank'] = null;
    if ((int) $stats['games_played'] > 0) {
        $stmt = db()->prepare(
            "SELECT COUNT(*) + 1 FROM (
                SELECT user_id FROM games WHERE status = 'finished'
                 GROUP BY user_id HAVING MAX(total_score) > ?
             ) AS better"
        );
        $stmt->execute([$stats['best_score']]);
        $stats['rank'] = (int) $stmt->fetchColumn();
    }

    return $stats + get_streaks($userId);
}

/** Daily play streaks: consecutive days with at least one finished game. */
function get_streaks($userId)
{
    $stmt = db()->prepare(
        "SELECT DISTINCT DATE(finished_at) AS day FROM games
          WHERE user_id = ? AND status = 'finished' ORDER BY day DESC"
    );
    $stmt->execute([$userId]);
    $days = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $dayGap = function ($laterTs, $earlierTs) {
        return (int) round(($laterTs - $earlierTs) / 86400); // round() absorbs DST shifts
    };

    $best = 0;
    $run = 0;
    $current = 0;
    $prev = null;
    $mostRecentRunEnded = false;
    foreach ($days as $day) {
        $ts = strtotime($day);
        if ($prev !== null && $dayGap($prev, $ts) === 1) {
            $run++;
        } else {
            if ($prev !== null) {
                $mostRecentRunEnded = true;
            }
            $run = 1;
        }
        if (!$mostRecentRunEnded) {
            $current = $run;
        }
        $best = max($best, $run);
        $prev = $ts;
    }

    // The current streak only counts if the latest play was today or yesterday.
    if ($days && $dayGap(strtotime(date('Y-m-d')), strtotime($days[0])) > 1) {
        $current = 0;
    }

    return ['current_streak' => $current, 'best_streak' => $best];
}

function get_recent_games($userId, $limit = 10)
{
    $stmt = db()->prepare(
        "SELECT id, status, total_score, rounds_played, started_at, finished_at
           FROM games
          WHERE user_id = ? AND status <> 'abandoned'
          ORDER BY id DESC
          LIMIT " . (int) $limit
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/* ---------- Leaderboard ---------- */

const LEADERBOARD_PERIODS = [
    'all'   => 'All time',
    'month' => 'Last 30 days',
    'week'  => 'Last 7 days',
];

/**
 * Users ranked by their best finished game in the period.
 * Players with the same best score share a rank.
 */
function get_leaderboard($period, $search = '', $limit = 25)
{
    $where = ["g.status = 'finished'"];
    $params = [];

    if ($period === 'week') {
        $where[] = 'g.finished_at >= ?';
        $params[] = date('Y-m-d H:i:s', strtotime('-7 days'));
    } elseif ($period === 'month') {
        $where[] = 'g.finished_at >= ?';
        $params[] = date('Y-m-d H:i:s', strtotime('-30 days'));
    }

    $sql = 'SELECT u.id, u.username,
                   MAX(g.total_score) AS best_score,
                   COUNT(g.id) AS games_played,
                   ROUND(AVG(g.total_score)) AS average_score
              FROM games g
              JOIN users u ON u.id = g.user_id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY u.id, u.username
             ORDER BY best_score DESC, games_played ASC, u.username ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Assign ranks over the full list, then filter by search and trim.
    $rank = 0;
    $prevScore = null;
    foreach ($rows as $i => &$row) {
        if ($row['best_score'] !== $prevScore) {
            $rank = $i + 1;
            $prevScore = $row['best_score'];
        }
        $row['rank'] = $rank;
    }
    unset($row);

    if ($search !== '') {
        $rows = array_values(array_filter($rows, function ($row) use ($search) {
            return stripos($row['username'], $search) !== false;
        }));
    }

    return array_slice($rows, 0, $limit);
}

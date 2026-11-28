<?php
// Creates demo accounts and finished games so the leaderboard and profile have data.
// Run from the project root AFTER importing schema.sql:   php database/seed_demo.php
// Safe to re-run: existing demo users are deleted (with their games) and recreated.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}

$localConfig = __DIR__ . '/../src/config.local.php';
$GLOBALS['APP_CONFIG'] = require (is_file($localConfig) ? $localConfig : __DIR__ . '/../src/config.php');
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/game.php';
date_default_timezone_set(config('timezone', 'America/Los_Angeles'));

const DEMO_PASSWORD = 'Spartan2026';
$demoUsers = [
    ['demo',         'demo@example.com',    3],
    ['sammy_spartan', 'sammy@example.com',  6],
    ['tower_hall',   'tower@example.com',   4],
    ['king_library', 'library@example.com', 2],
];

$pdo = db();
$locations = $pdo->query('SELECT id, latitude, longitude FROM locations')->fetchAll();
if (count($locations) < max_rounds()) {
    exit("Import database/schema.sql first (need at least " . max_rounds() . " locations).\n");
}

$pdo->beginTransaction();
foreach ($demoUsers as [$username, $email, $gameCount]) {
    $pdo->prepare('DELETE FROM users WHERE username = ? OR email = ?')->execute([$username, $email]);
    $pdo->prepare('INSERT INTO users (username, email, password_hash, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$username, $email, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), date('Y-m-d H:i:s', strtotime('-20 days'))]);
    $userId = (int) $pdo->lastInsertId();

    for ($g = 0; $g < $gameCount; $g++) {
        $finished = strtotime("-$g days -" . mt_rand(1, 600) . ' minutes');
        $pdo->prepare("INSERT INTO games (user_id, status, total_score, rounds_played, started_at, finished_at) VALUES (?, 'finished', 0, ?, ?, ?)")
            ->execute([$userId, max_rounds(), date('Y-m-d H:i:s', $finished - 300), date('Y-m-d H:i:s', $finished)]);
        $gameId = (int) $pdo->lastInsertId();

        $picked = $locations;
        shuffle($picked);
        $total = 0;
        foreach (array_slice($picked, 0, max_rounds()) as $i => $loc) {
            // Random guess within ~0-600 ft of the answer.
            $guessLat = $loc['latitude'] + (mt_rand(-150, 150) / 100000);
            $guessLng = $loc['longitude'] + (mt_rand(-150, 150) / 100000);
            $distance = calculate_distance_ft($guessLat, $guessLng, (float) $loc['latitude'], (float) $loc['longitude']);
            $score = calculate_score($distance);
            $total += $score;
            $at = date('Y-m-d H:i:s', $finished - 300 + $i * 60);
            $pdo->prepare('INSERT INTO rounds (game_id, round_number, location_id, guess_lat, guess_lng, distance_ft, score, started_at, guessed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$gameId, $i + 1, $loc['id'], $guessLat, $guessLng, $distance, $score, $at, $at]);
        }
        $pdo->prepare('UPDATE games SET total_score = ? WHERE id = ?')->execute([$total, $gameId]);
    }
    echo "Created $username with $gameCount games\n";
}
$pdo->commit();

echo "\nAll demo accounts use the password: " . DEMO_PASSWORD . "\n";

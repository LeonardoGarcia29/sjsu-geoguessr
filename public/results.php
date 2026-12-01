<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();

$gameId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$game = $gameId ? get_game($gameId, (int) $user['id']) : null;
if (!$game) {
    // Unknown id, or a game that belongs to someone else.
    flash('warning', 'That game could not be found.');
    redirect('profile.php');
}

$rounds = get_completed_rounds((int) $game['id']);
$maxPossible = max_rounds() * PERFECT_SCORE;

$mapData = array_map(function ($r) {
    return [
        'round'    => (int) $r['round_number'],
        'name'     => $r['location_name'],
        'answer'   => [(float) $r['answer_lat'], (float) $r['answer_lng']],
        'guess'    => $r['guess_lat'] === null ? null : [(float) $r['guess_lat'], (float) $r['guess_lng']],
        'score'    => (int) $r['score'],
        'distance' => $r['distance_ft'] === null ? null : (int) $r['distance_ft'],
    ];
}, $rounds);

$pageTitle = 'Game results';
$activeNav = 'play';
$extraScripts = google_maps_scripts() . '<script src="js/results.js"></script>';
require __DIR__ . '/../src/views/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
    <div>
        <h1 class="h2 mb-1">Game results</h1>
        <p class="text-muted mb-0">
            <?php if ($game['status'] === 'finished'): ?>
                Finished <?= e(format_date($game['finished_at'])) ?>
            <?php elseif ($game['status'] === 'in_progress'): ?>
                In progress (<?= e($game['rounds_played']) ?> of <?= max_rounds() ?> rounds played)
            <?php else: ?>
                Abandoned after <?= e($game['rounds_played']) ?> rounds
            <?php endif; ?>
        </p>
    </div>
    <div class="text-end">
        <div class="display-6 fw-bold text-sjsu"><?= format_points($game['total_score']) ?></div>
        <div class="text-muted small">of <?= format_points($maxPossible) ?> possible points</div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div id="results-map" class="results-map rounded shadow-sm"></div>
        <p class="small text-muted mt-2 mb-0">
            <span class="legend-dot legend-answer"></span> Correct location
            <span class="legend-dot legend-guess ms-3"></span> Your guess
        </p>
    </div>
    <div class="col-lg-5">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                <tr><th>#</th><th>Location</th><th class="text-end">Distance</th><th class="text-end">Score</th></tr>
                </thead>
                <tbody>
                <?php if (!$rounds): ?>
                    <tr><td colspan="4" class="text-muted">No rounds have been played yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($rounds as $r): ?>
                    <tr>
                        <td><?= e($r['round_number']) ?></td>
                        <td><?= e($r['location_name']) ?></td>
                        <td class="text-end"><?= $r['distance_ft'] === null ? '<span class="text-muted">No guess</span>' : format_points($r['distance_ft']) . ' ft' ?></td>
                        <td class="text-end fw-semibold"><?= format_points($r['score']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($game['status'] === 'in_progress'): ?>
                <a href="game.php" class="btn btn-sjsu">Continue game</a>
            <?php else: ?>
                <form method="post" action="game.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="new">
                    <button type="submit" class="btn btn-sjsu">Play again</button>
                </form>
            <?php endif; ?>
            <a href="leaderboard.php" class="btn btn-outline-secondary">Leaderboard</a>
            <a href="profile.php" class="btn btn-outline-secondary">My profile</a>
        </div>
    </div>
</div>

<script id="rounds-data" type="application/json"><?= json_encode($mapData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

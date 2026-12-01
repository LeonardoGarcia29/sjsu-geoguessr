<?php
require __DIR__ . '/../src/bootstrap.php';

$user = current_user();
$activeGame = null;
$stats = null;
if ($user) {
    $activeGame = get_active_game((int) $user['id']);
    $stats = get_user_stats((int) $user['id']);
}
$topPlayers = get_leaderboard('all', '', 5);

$pageTitle = 'Home';
$activeNav = 'home';
require __DIR__ . '/../src/views/header.php';
?>
<section class="hero rounded-4 p-4 p-md-5 mb-4 text-white position-relative overflow-hidden">
    <img src="img/logo.svg" alt="" class="hero-logo d-none d-md-block" width="220" height="220">
    <h1 class="display-5 fw-bold">How well do you know SJSU?</h1>
    <p class="lead col-lg-8">
        You are dropped somewhere on the San José State campus. Look around in Street View,
        then click where you think you are on the map. The closer your guess, the more points you earn.
    </p>
    <?php if ($user): ?>
        <a href="game.php" class="btn btn-gold btn-lg me-2">
            <?= $activeGame ? 'Continue game (round ' . e(min((int) $activeGame['rounds_played'] + 1, max_rounds())) . ')' : 'Start a game' ?>
        </a>
        <?php if ($activeGame): ?>
            <form method="post" action="game.php" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="new">
                <button type="submit" class="btn btn-outline-light btn-lg">New game</button>
            </form>
        <?php endif; ?>
    <?php else: ?>
        <a href="register.php" class="btn btn-gold btn-lg me-2">Create an account</a>
        <a href="login.php" class="btn btn-outline-light btn-lg">Log in</a>
    <?php endif; ?>
</section>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <h2 class="h4">How to play</h2>
                <ol class="mb-3">
                    <li>Each game has <?= max_rounds() ?> rounds at different campus locations.</li>
                    <li>You have <?= round_seconds() ?> seconds per round. Drag the Street View to look around.</li>
                    <li>Click the map in the corner to drop a pin, then press <strong>Guess</strong>.</li>
                    <li>Within 50 ft earns the full <?= format_points(PERFECT_SCORE) ?> points; beyond 550 ft earns nothing.</li>
                    <li>Your finished games count toward your profile stats and the leaderboard.</li>
                </ol>
                <p class="text-muted mb-0">
                    Built for new Spartans learning where their classes and campus services are,
                    and for everyone else who wants to prove they know campus best.
                </p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <?php if ($stats): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5">Your stats</h2>
                    <div class="row text-center g-2">
                        <div class="col-4"><div class="stat-value"><?= format_points($stats['games_played']) ?></div><div class="stat-label">Games</div></div>
                        <div class="col-4"><div class="stat-value"><?= format_points($stats['best_score']) ?></div><div class="stat-label">Best</div></div>
                        <div class="col-4"><div class="stat-value"><?= $stats['rank'] ? '#' . e($stats['rank']) : '–' ?></div><div class="stat-label">Rank</div></div>
                    </div>
                    <a href="profile.php" class="d-block mt-3">View full profile &rarr;</a>
                </div>
            </div>
        <?php endif; ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Top players</h2>
                <?php if (!$topPlayers): ?>
                    <p class="text-muted mb-0">No finished games yet. Be the first on the board!</p>
                <?php else: ?>
                    <ol class="list-unstyled mb-2">
                        <?php foreach ($topPlayers as $row): ?>
                            <li class="d-flex justify-content-between border-bottom py-1">
                                <span><span class="text-muted me-2">#<?= e($row['rank']) ?></span><?= e($row['username']) ?></span>
                                <strong><?= format_points($row['best_score']) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                    <a href="leaderboard.php">Full leaderboard &rarr;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

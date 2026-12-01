<?php
require __DIR__ . '/../src/bootstrap.php';

$user = current_user();

// Filters come from the query string; only whitelisted values are accepted.
$period = $_GET['period'] ?? 'all';
if (!array_key_exists($period, LEADERBOARD_PERIODS)) {
    $period = 'all';
}
$search = trim((string) ($_GET['q'] ?? ''));
$searchError = '';
if ($search !== '' && !preg_match('/^[A-Za-z0-9_]{1,20}$/', $search)) {
    $searchError = 'Usernames only contain letters, numbers and underscores.';
    $search = '';
}

$rows = get_leaderboard($period, $search, 50);

$pageTitle = 'Leaderboard';
$activeNav = 'leaderboard';
require __DIR__ . '/../src/views/header.php';
?>
<h1 class="h2 mb-3">Leaderboard</h1>

<form method="get" class="row g-2 align-items-end mb-3">
    <div class="col-sm-4 col-md-3">
        <label for="period" class="form-label">Period</label>
        <select id="period" name="period" class="form-select">
            <?php foreach (LEADERBOARD_PERIODS as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $key === $period ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-sm-5 col-md-4">
        <label for="q" class="form-label">Find a player</label>
        <input type="search" id="q" name="q" class="form-control <?= $searchError ? 'is-invalid' : '' ?>"
               maxlength="20" placeholder="Username" value="<?= e($search) ?>">
        <?php if ($searchError): ?><div class="invalid-feedback"><?= e($searchError) ?></div><?php endif; ?>
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-sjsu">Apply</button>
        <a href="leaderboard.php" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr><th class="ps-3">Rank</th><th>Player</th><th class="text-end">Best score</th><th class="text-end">Average</th><th class="text-end pe-3">Games</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-muted p-3">
                    <?= $search !== '' ? 'No players match "' . e($search) . '".' : 'No finished games in this period yet.' ?>
                </td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row):
                $isMe = $user && (int) $row['id'] === (int) $user['id']; ?>
                <tr class="<?= $isMe ? 'table-warning' : '' ?>">
                    <td class="ps-3">
                        <span class="rank rank-<?= (int) $row['rank'] <= 3 ? (int) $row['rank'] : 'n' ?>">#<?= e($row['rank']) ?></span>
                    </td>
                    <td>
                        <span class="avatar avatar-sm me-2" aria-hidden="true"><?= e(strtoupper(substr($row['username'], 0, 1))) ?></span>
                        <?= e($row['username']) ?><?= $isMe ? ' <span class="badge text-bg-secondary">You</span>' : '' ?>
                    </td>
                    <td class="text-end fw-semibold"><?= format_points($row['best_score']) ?></td>
                    <td class="text-end"><?= format_points($row['average_score']) ?></td>
                    <td class="text-end pe-3"><?= format_points($row['games_played']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if (!$user): ?>
    <p class="mt-3"><a href="register.php">Create an account</a> to get your name on the board.</p>
<?php endif; ?>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

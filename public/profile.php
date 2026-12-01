<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];
$errors = [];

// Change password
if (is_post()) {
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form expired. Please submit it again.';
    } else {
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        if (!password_verify($current, (string) $stmt->fetchColumn())) {
            $errors[] = 'Your current password is incorrect.';
        }
        $errors = array_merge($errors, validate_new_password($new, $confirm));
        if (!$errors && $new === $current) {
            $errors[] = 'Your new password must be different from your current password.';
        }
    }

    if (!$errors) {
        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
        session_regenerate_id(true);
        flash('success', 'Your password was changed.');
        redirect('profile.php');
    }
}

$stats = get_user_stats($userId);
$games = get_recent_games($userId, 10);
$initial = strtoupper(substr($user['username'], 0, 1));

$pageTitle = 'Profile';
$activeNav = 'profile';
require __DIR__ . '/../src/views/header.php';
?>
<div class="d-flex align-items-center gap-3 mb-4">
    <div class="avatar" aria-hidden="true"><?= e($initial) ?></div>
    <div>
        <h1 class="h2 mb-0"><?= e($user['username']) ?></h1>
        <div class="text-muted"><?= e($user['email']) ?> · Member since <?= e(date('F Y', strtotime($user['created_at']))) ?></div>
    </div>
</div>

<div class="row g-3 mb-4 text-center">
    <?php
    $tiles = [
        ['Games played', format_points($stats['games_played'])],
        ['Best score', format_points($stats['best_score'])],
        ['Average score', format_points($stats['average_score'])],
        ['Leaderboard rank', $stats['rank'] ? '#' . $stats['rank'] : '–'],
        ['Current streak', $stats['current_streak'] . ' day' . ($stats['current_streak'] == 1 ? '' : 's')],
        ['Best streak', $stats['best_streak'] . ' day' . ($stats['best_streak'] == 1 ? '' : 's')],
        ['Avg. distance', $stats['average_distance'] === null ? '–' : format_points($stats['average_distance']) . ' ft'],
        ['Perfect rounds', format_points($stats['perfect_rounds'])],
    ];
    foreach ($tiles as $tile): ?>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="stat-value"><?= e($tile[1]) ?></div>
                    <div class="stat-label"><?= e($tile[0]) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Game history</h2>
                <?php if (!$games): ?>
                    <p class="text-muted mb-0">You have not played yet. <a href="game.php">Start your first game</a>.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead><tr><th>Date</th><th>Status</th><th class="text-end">Score</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($games as $g): ?>
                                <tr>
                                    <td><?= e(format_date($g['finished_at'] ?: $g['started_at'])) ?></td>
                                    <td>
                                        <?php if ($g['status'] === 'finished'): ?>
                                            <span class="badge text-bg-success">Finished</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-warning">In progress (<?= e($g['rounds_played']) ?>/<?= max_rounds() ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-semibold"><?= format_points($g['total_score']) ?></td>
                                    <td class="text-end">
                                        <?php if ($g['status'] === 'finished'): ?>
                                            <a href="results.php?id=<?= (int) $g['id'] ?>">Details</a>
                                        <?php else: ?>
                                            <a href="game.php">Continue</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Security: change password</h2>
                <?php require __DIR__ . '/../src/views/form_errors.php'; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current password</label>
                        <input type="password" class="form-control" id="current_password" name="current_password"
                               required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New password</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                        <div class="form-text">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm new password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-sjsu">Change password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

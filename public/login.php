<?php
require __DIR__ . '/../src/bootstrap.php';

const MAX_LOGIN_FAILURES = 5;
const LOGIN_LOCK_SECONDS = 60;

$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '');

if (current_user()) {
    redirect($next);
}

$errors = [];
$identifier = '';

if (is_post()) {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form expired. Please submit it again.';
    } elseif ($lockedUntil > time()) {
        $errors[] = 'Too many failed attempts. Please wait ' . ($lockedUntil - time()) . ' seconds and try again.';
    } elseif ($identifier === '' || $password === '') {
        $errors[] = 'Enter your username or email and your password.';
    } else {
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            login_user($user);
            flash('success', 'Welcome back!');
            redirect($next);
        }

        // Same message whether the username or the password was wrong.
        $errors[] = 'Incorrect username/email or password.';
        $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
        if ($_SESSION['login_failures'] >= MAX_LOGIN_FAILURES) {
            $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_failures'] = 0;
        }
    }
}

$pageTitle = 'Log in';
$activeNav = 'login';
require __DIR__ . '/../src/views/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Log in</h1>
                <?php require __DIR__ . '/../src/views/form_errors.php'; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">
                    <div class="mb-3">
                        <label for="identifier" class="form-label">Username or email</label>
                        <input type="text" class="form-control" id="identifier" name="identifier" required
                               autocomplete="username" value="<?= e($identifier) ?>" autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required
                               autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-sjsu w-100">Log in</button>
                </form>
                <p class="mt-3 mb-0 text-center">New here? <a href="register.php">Create an account</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

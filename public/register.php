<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$errors = [];
$username = '';
$email = '';

if (is_post()) {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $errors[] = 'Your form expired. Please submit it again.';
    }
    if (!preg_match(USERNAME_PATTERN, $username)) {
        $errors[] = 'Username must be 3-20 characters: letters, numbers and underscores only.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors[] = 'Enter a valid email address.';
    }
    $errors = array_merge($errors, validate_new_password($password, $confirm));

    if (!$errors) {
        $stmt = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        foreach ($stmt->fetchAll() as $existing) {
            if (strcasecmp($existing['username'], $username) === 0) {
                $errors[] = 'That username is already taken.';
            }
            if (strcasecmp($existing['email'], $email) === 0) {
                $errors[] = 'An account with that email already exists. Try logging in instead.';
            }
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                'INSERT INTO users (username, email, password_hash, created_at) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), now_db()]);
            login_user(['id' => db()->lastInsertId()]);
            flash('success', 'Welcome, ' . $username . '! Your account was created.');
            redirect('index.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors[] = 'That username or email was just taken. Please choose another.';
        }
    }
}

$pageTitle = 'Register';
$activeNav = 'register';
require __DIR__ . '/../src/views/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Create an account</h1>
                <?php require __DIR__ . '/../src/views/form_errors.php'; ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required
                               minlength="3" maxlength="20" pattern="[A-Za-z0-9_]{3,20}" autocomplete="username"
                               value="<?= e($username) ?>">
                        <div class="form-text">3-20 characters: letters, numbers, underscores.</div>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required maxlength="255"
                               autocomplete="email" value="<?= e($email) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                        <div class="form-text">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</div>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                               required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn btn-sjsu w-100">Register</button>
                </form>
                <p class="mt-3 mb-0 text-center">Already have an account? <a href="login.php">Log in</a></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

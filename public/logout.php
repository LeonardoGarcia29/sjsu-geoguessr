<?php
require __DIR__ . '/../src/bootstrap.php';

// Logout is POST-only with a CSRF token so other sites cannot log users out.
if (!is_post() || !csrf_valid($_POST['csrf'] ?? null)) {
    flash('warning', 'Use the Log out button to sign out.');
    redirect('index.php');
}

logout_user();
flash('info', 'You have been logged out.');
redirect('login.php');

<?php
// Variables a page may set before including this file:
//   $pageTitle, $activeNav ('home'|'play'|'leaderboard'|'profile'|'login'|'register'),
//   $bodyClass, $mainClass, $extraHead (trusted HTML for <head>)
$pageTitle = $pageTitle ?? 'Home';
$activeNav = $activeNav ?? '';
$navUser = current_user();

$navLink = function ($href, $label, $key) use ($activeNav) {
    $active = $key === $activeNav;
    return '<li class="nav-item"><a class="nav-link' . ($active ? ' active" aria-current="page' : '') . '" href="'
        . e($href) . '">' . e($label) . '</a></li>';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · SJSU Campus GeoGuessr</title>
    <link rel="icon" type="image/svg+xml" href="img/logo.svg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <?= $extraHead ?? '' ?>
    <link rel="stylesheet" href="css/app.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<nav class="navbar navbar-expand-md navbar-dark bg-sjsu">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <img src="img/logo.svg" alt="" width="34" height="34">
            <span>SJSU <span class="text-gold">GeoGuessr</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?= $navLink('index.php', 'Home', 'home') ?>
                <?= $navLink('game.php', 'Play', 'play') ?>
                <?= $navLink('leaderboard.php', 'Leaderboard', 'leaderboard') ?>
                <?php if ($navUser): ?>
                    <?= $navLink('profile.php', 'Profile', 'profile') ?>
                <?php endif; ?>
            </ul>
            <?php if ($navUser): ?>
                <span class="navbar-text me-3">Signed in as <strong><?= e($navUser['username']) ?></strong></span>
                <form method="post" action="logout.php" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm">Log out</button>
                </form>
            <?php else: ?>
                <ul class="navbar-nav">
                    <?= $navLink('login.php', 'Log in', 'login') ?>
                    <?= $navLink('register.php', 'Register', 'register') ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="<?= e($mainClass ?? 'container py-4') ?>">
<?php foreach (take_flashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show flash" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endforeach; ?>

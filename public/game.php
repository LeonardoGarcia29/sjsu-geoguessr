<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$userId = (int) $user['id'];

// "New game" button: abandon any unfinished game and start fresh.
if (is_post()) {
    if (($_POST['action'] ?? '') === 'new' && csrf_valid($_POST['csrf'] ?? null)) {
        abandon_active_games($userId);
        create_game($userId);
        flash('info', 'New game started. Good luck!');
    } else {
        flash('danger', 'Could not start a new game. Please try again.');
    }
    redirect('game.php');
}

$game = get_or_create_active_game($userId);
$mapsKey = (string) config('google_maps_key', '');

$pageTitle = 'Play';
$activeNav = 'play';
$bodyClass = 'game-page';
$mainClass = 'game-main';
$hideFooter = true;
$extraHead = '<link rel="stylesheet" href="css/game.css">';
$extraScripts = google_maps_scripts() . '<script type="module" src="js/map.js"></script>';

require __DIR__ . '/../src/views/header.php';
?>
<div id="game-root"
     data-csrf="<?= e(csrf_token()) ?>"
     data-has-maps="<?= $mapsKey !== '' ? '1' : '0' ?>">

    <div class="hud d-flex flex-wrap align-items-center gap-3 px-3 py-2">
        <span>Round <strong id="round">–</strong>/<span id="max-rounds"><?= max_rounds() ?></span></span>
        <span class="timer">Time <strong id="timer">–</strong></span>
        <span>Round score <strong id="score">–</strong></span>
        <span>Distance <strong id="distance">–</strong></span>
        <span>Total <strong id="total"><?= format_points($game['total_score']) ?></strong></span>
        <form method="post" class="ms-auto" onsubmit="return confirm('Abandon this game and start a new one?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="new">
            <button type="submit" class="btn btn-outline-light btn-sm">Restart</button>
        </form>
    </div>

    <div id="status" class="alert alert-danger m-2 d-none" role="alert"></div>

    <div class="view-area">
        <div id="streetview">
            <?php if ($mapsKey === ''): ?>
                <div class="streetview-missing">
                    <p class="h5">Google Maps is not configured.</p>
                    <p class="mb-0">Add a Google Maps API key (<code>google_maps_key</code>) in
                        <code>src/config.php</code> or <code>src/config.local.php</code> to play.</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="result-banner" class="result-banner d-none" role="status" aria-live="polite"></div>

        <div class="map-container" id="map-container">
            <div class="map-toolbar">
                <button type="button" id="resize-button" class="btn btn-light btn-sm shadow-sm">Pin large</button>
            </div>
            <div id="map" aria-label="Campus map: click to place your guess"></div>
            <div class="map-actions d-flex gap-2">
                <button type="button" id="guess-button" class="btn btn-sjsu flex-fill" disabled>Place a pin to guess</button>
                <button type="button" id="next-button" class="btn btn-gold flex-fill d-none">Next round</button>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../src/views/footer.php'; ?>

<?php
// POST api/round.php -> the current round of the player's active game,
// starting the next round if the previous one has been scored.
define('IS_API', true);
require __DIR__ . '/../../src/bootstrap.php';

if (!is_post()) {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
$user = require_login_api();
require_api_csrf();

$game = get_active_game((int) $user['id']);
if (!$game) {
    json_response(['ok' => false, 'error' => 'You do not have a game in progress. Reload the page to start a new one.'], 409);
}

try {
    $round = get_open_round((int) $game['id']) ?: start_next_round($game);
} catch (GameException $ex) {
    json_response(['ok' => false, 'error' => $ex->getMessage()], 409);
}

json_response(['ok' => true] + round_payload($game, $round));

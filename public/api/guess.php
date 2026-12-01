<?php
// POST api/guess.php  (latitude, longitude)  -> score for the current round.
// Omitting both coordinates means the player ran out of time without guessing.
define('IS_API', true);
require __DIR__ . '/../../src/bootstrap.php';

if (!is_post()) {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}
$user = require_login_api();
require_api_csrf();

$rawLat = $_POST['latitude'] ?? '';
$rawLng = $_POST['longitude'] ?? '';
$lat = $lng = null;

if ($rawLat !== '' || $rawLng !== '') {
    $lat = filter_var($rawLat, FILTER_VALIDATE_FLOAT);
    $lng = filter_var($rawLng, FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lng === false) {
        json_response(['ok' => false, 'error' => 'Your guess must include a valid latitude and longitude.'], 422);
    }
    if (!is_on_campus($lat, $lng)) {
        json_response(['ok' => false, 'error' => 'Your guess must be on the SJSU campus map.'], 422);
    }
}

try {
    $result = submit_guess((int) $user['id'], $lat, $lng);
} catch (GameException $ex) {
    json_response(['ok' => false, 'error' => $ex->getMessage()], 409);
}

json_response(['ok' => true] + $result);

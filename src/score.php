<?php
require __DIR__ . '/init.php';

header('Content-Type: application/json');

if (!isset($_POST['latitude'], $_POST['longitude'])){
    http_response_code(400);
    echo json_encode(['error' => 'Missing guess coordinates']);
    exit;
}
if (!isset($_SESSION['answerLatitude'], $_SESSION['answerLongitude'])){
    http_response_code(400);
    echo json_encode(['error' => 'Answer not set']);
    exit;
}

$guessLatitude = (float) $_POST['latitude'];
$guessLongitude = (float) $_POST['longitude'];
$answerLatitude = $_SESSION['answerLatitude'];
$answerLongitude = $_SESSION['answerLongitude'];

function calculateDistance($lat1, $lng1, $lat2, $lng2){
    $feetPerDegLat = 364800;
    $meanLat = deg2rad(($lat1 + $lat2) / 2);

    $dy = ($lat2 - $lat1) * $feetPerDegLat;
    $dx = ($lng2 - $lng1) * $feetPerDegLat * cos($meanLat);
    return round(sqrt($dx * $dx + $dy * $dy));
}
function calculateScore($dist){
    if ($dist < 50){
        $score = 100000;
    }
    elseif($dist > 550){
        $score = 0;
    }
    else{
        $score = 100000 - ($dist - 50 )* 200;
    }
    return $score;
}

$distance = calculateDistance($guessLatitude,$guessLongitude,$answerLatitude,$answerLongitude);
$score = calculateScore($distance);

$round = $_SESSION['round'];
$_SESSION['total'] += $score;
$total = $_SESSION['total'];

unset($_SESSION['answerLatitude'], $_SESSION['answerLongitude']);

$endGame = $round >= MAX_ROUNDS;
if($endGame){
    unset($_SESSION['round'], $_SESSION['total']);
}
else{
    $_SESSION['round'] = $round + 1;
}

echo json_encode([
    'distance' => $distance,
    'score' => $score,
    'total' => $total,
    'round' => $round,
    'resultLatitude' => $answerLatitude,
    'resultLongitude' => $answerLongitude,
    'endGame' => $endGame
]);

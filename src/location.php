<?php
require __DIR__ . '/init.php';
header('Content-Type: application/json');

$_SESSION['answerLatitude'] = 37.33524427193851;
$_SESSION['answerLongitude'] = -121.8812682537399;

echo json_encode (['ok' => true, 'round' => $_SESSION['round']]);
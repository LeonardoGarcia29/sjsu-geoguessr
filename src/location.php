<?php
require __DIR__ . '/init.php';
header('Content-Type: application/json');

$locations = [
    [
    'name' => 'Industrial Studies',
    'coords' => [37.33773522826421, -121.88022371609934]
],
[
    'name' => 'Boccardo Business Center',
    'coords' => [37.336554387802394, -121.87952629853072]
],
[
    'name' => 'Charles W. Davidson College of Engineering',
    'coords' => [37.337001784665276, -121.88208882473295]
],
[
    'name' => 'Clark Hall',
    'coords' => [37.33602638681461, -121.88287763581685]
],
[
    'name' => 'Dr. MLK Jr Library',
    'coords' => [37.33553162113025, -121.88550620052153]
],
[
    'name' => 'Science Building',
    'coords' => [37.33521172779026, -121.88527016619139]
],
[
    'name' => 'Washington Square Hall',
    'coords' => [37.33419985235032, -121.8841727937311]
],
[
    'name' => 'Yoshihiro Uchida Hall',
    'coords' => [37.33355175017111, -121.88396946218515]
],
[
    'name' => 'Interdisciplinary Science Building',
    'coords' => [37.33314544242247, -121.88312897860406]
],
[
    'name' => 'Duncan Hall',
    'coords' => [37.33234781382467, -121.88188979808828]
],
[
    'name' => 'SJSU Student Wellness Center',
    'coords' => [37.33499718618225, -121.88126124483132]
],
[
    'name' => 'Student Union',
    'coords' => [37.336173161310434, -121.88132370006714]
],
[
    'name' => 'Administration Building',
    'coords' => [37.3368345033476, -121.88277158600933]
],
[
    'name' => 'Dudley Moorhead Hall',
    'coords' => [ 37.33627048034246, -121.88404126002794]
],
[
    'name' => 'Hugh Gillis Hall',
    'coords' => [ 37.336010018372654, -121.88449899286495]
],
[
    'name' => 'Morris Dailey Auditorium',
    'coords' => [37.33526221490027, -121.88325582275291]
],
[
    'name' => 'Dwight Bentel Hall',
    'coords' => [37.335026647600266, -121.88265918266227]
],
[
    'name' => 'Spartan Complex Building',
    'coords' => [37.33414245966077, -121.88271084521764]
],
[
    'name' => 'MacQuarrie Hall',
    'coords' => [37.333632690087704, -121.88186584898686]
],
[
    'name' => 'Sweeney Hall',
    'coords' => [37.33398526354422, -121.88108462084526]
],
[
    'name' => 'SJSU Police Department',
    'coords' => [37.33330359692052, -121.88088148146677]
],
[
    'name' => 'Music Building',
    'coords' => [37.33562783435112, -121.88085534359934]
],
[
    'name' => 'Art & Design Building',
    'coords' => [37.335906051302004, -121.8798774238363]
],
[
    'name' => 'SJSU Spartan Bookstore',
    'coords' => [37.336621410740385, -121.8802573963054]
],
[
    'name' => 'SJSU Resident Activity Center',
    'coords' => [  37.335030660873215, -121.8781350209704]
]
];

$locationIndex = array_rand($locations);
$location = $locations[$locationIndex];

$_SESSION['answerLatitude'] = $location['coords'][0];
$_SESSION['answerLongitude'] = $location['coords'][1];

echo json_encode([
    'ok' => true,
    'round' => $_SESSION['round'],
    'name' => $location['name'],
    'lat' => $location['coords'][0],
    'lng' => $location['coords'][1]
]);
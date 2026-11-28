<?php
// Copy this file to src/config.php and fill in your own values.
// src/config.php is listed in .gitignore so real credentials are never committed.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'sjsu_geoguessr',
        'user' => 'root',
        'pass' => '',
    ],

    // Google Maps JavaScript API key with Street View enabled.
    // Leave empty to run without Street View (the game page shows a notice).
    'google_maps_key' => '',

    'max_rounds'    => 5,    // rounds per game
    'round_seconds' => 60,   // countdown per round
    'timezone'      => 'America/Los_Angeles',

    // Never enable on a public deployment: shows raw error messages.
    'debug' => false,
];

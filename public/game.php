<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GeoGuessr Clone</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="./css/game.css">
</head>
<body>
    <main class="game">
        <div id="total">Total: 0</div>
        <div id="score">Score:0</div>
        <div id="distance">Distance: 0ft</div>
        <div id="round">Round: 1</div>
        <div id="streetview"></div>
        <div class="map-container" id="map-container">
            <div class="map-buttons">
                <button id="resize-button">Resize</button>
            </div>         
            <div id="map"></div>
            <button type="button" id="guess-button" disabled>Guess</button>
            <button type="button" id="next-button" disabled>Next Round</button>
        </div>
    </main>   
    <script type="module" src="./js/map.js"></script>
    <script async defer
src="https://maps.googleapis.com/maps/api/js?key=KEY_HERE">
</script>
</body>
</html>
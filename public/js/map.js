const sjsuMap = [37.33524427193851, -121.8812682537399];
const sjsuMapBounds = L.latLngBounds(
    [37.331552965279315, -121.8862213505232],
    [37.339058199462514, -121.87647673735059]);
const map = L.map('map', {minZoom: 16, maxZoom: 18}).setView(sjsuMap, 17);
map.setMaxBounds(sjsuMapBounds);
const tiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    { attribution: '&copy; OpenStreetMap contributors' }
);
tiles.addTo(map);

async function startRound(){
    try{
        const res = await fetch('../src/location.php');
        const data = await res.json();
        console.log('Round started', data);
        document.getElementById('round').textContent = `Round: ${data.round}`;
        loadStreetView(data.lat, data.lng);
        if (data.round === 1){
            document.getElementById('total').textContent = `Total: 0`;
            document.getElementById('next-button').textContent = "Next Round";
        }
        if (data.round === 5){
            document.getElementById('next-button').textContent = "New Game";
        }
    }
    catch(err){
        console.error('Round failed to start', err);
    }
}

let marker;
let answerMarker;
let line;
let guessed = false;
let gameOver = false;
map.on('click', function(e){
    if (!guessed){
    const lat = e.latlng.lat;
    const lng = e.latlng.lng;
    console.log("Latitude", lat);
    console.log("Longitude", lng);
    if (marker){
        map.removeLayer(marker);
    }
    marker = L.marker([lat, lng]).addTo(map);
    document.getElementById('guess-button').disabled = false;
    }
});

const mapContainer = document.getElementById('map-container');
const resizeButton = document.getElementById('resize-button');
document.getElementById('resize-button').addEventListener('click', function(){
    mapContainer.classList.toggle('maximized');
     resizeButton.textContent =
        mapContainer.classList.contains('maximized')
            ? 'Shrink'
            : 'Expand';
    map.invalidateSize();
})

document.getElementById('guess-button').addEventListener('click', async function () {
    if (!marker) return;
    guessed = true;
    const guessLocation = marker.getLatLng();
    document.getElementById('guess-button').disabled = true;
    document.getElementById('next-button').disabled = false;
    try{
        const response = await fetch('../src/score.php', {
            method: 'POST',
            body: new URLSearchParams({
                latitude: guessLocation.lat,
                longitude: guessLocation.lng
            })
        });
        const result = await response.json();
        console.log(result);
        document.getElementById('total').textContent=`Total: ${result.total}`;
        document.getElementById('score').textContent=`Score: ${result.score}`;
        document.getElementById('distance').textContent=`Distance: ${result.distance}ft`;
        document.getElementById('round').textContent=`Round: ${result.round}`;
        const answerLocation = [result.resultLatitude, result.resultLongitude];
        answerMarker = L.marker(answerLocation).addTo(map);
        line = L.polyline([guessLocation, answerLocation],{
            color: "red",
            weight: 3,
        }).addTo(map);
    }
    catch (err){
        console.error('Error sending guess', err);
        document.getElementById('guess-button').disabled = false;
    }
});
document.getElementById('next-button').addEventListener('click', async function (){
    this.disabled = true;
    if (marker) {map.removeLayer(marker); marker = null;}
    if (answerMarker) {map.removeLayer(answerMarker); answerMarker = null;}
    if (line){map.removeLayer(line); line = null;}
    guessed = false;
    document.getElementById('guess-button').disabled = true;
    document.getElementById('score').textContent=`Score: 0`;
    document.getElementById('distance').textContent=`Distance: 0ft`;
    await startRound();
});

function loadStreetView(lat, lng) {
    new google.maps.StreetViewPanorama(
        document.getElementById("streetview"),
        {
            position: { lat, lng },
            pov: {
                heading: 0,
                pitch: 0
            },
            addressControl: false,
            linksControl: true,
            showRoadLabels: false
        }
    );
}

window.addEventListener('load', () => {
    startRound();
});
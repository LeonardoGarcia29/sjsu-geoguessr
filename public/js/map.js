// Game page: Google guess map, Google Street View, countdown timer.
// All scoring happens on the server (api/guess.php); this file only displays results.

const root = document.getElementById('game-root');
const CSRF = root.dataset.csrf;
const HAS_MAPS = root.dataset.hasMaps === '1';

const $ = (id) => document.getElementById(id);
const fmt = (n) => Number(n).toLocaleString('en-US');

const SJSU_CENTER = { lat: 37.33524427193851, lng: -121.8812682537399 };
const SJSU_BOUNDS = { north: 37.3398, south: 37.3308, east: -121.8755, west: -121.8872 };

const state = {
    map: null,
    panorama: null,
    marker: null,
    answerMarker: null,
    line: null,
    guessed: false,
    submitting: false,
    finished: false,
    gameId: null,
    timerId: null,
    deadline: 0,
};

/* ---------- Server calls ---------- */

async function api(url, data = {}) {
    let res;
    try {
        res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': CSRF },
            body: new URLSearchParams(data),
        });
    } catch {
        throw new Error('Could not reach the server. Check your connection and try again.');
    }
    let body;
    try {
        body = await res.json();
    } catch {
        throw new Error('The server returned an unexpected response.');
    }
    if (!res.ok || !body.ok) {
        throw new Error(body.error || 'Something went wrong.');
    }
    return body;
}

function showError(message) {
    const box = $('status');
    box.textContent = message;
    box.classList.remove('d-none');
}

function clearError() {
    $('status').classList.add('d-none');
}

/* ---------- Google map + Street View ---------- */

function initMaps() {
    state.map = new google.maps.Map($('map'), {
        center: SJSU_CENTER,
        zoom: 17,
        minZoom: 16,
        maxZoom: 20,
        restriction: { latLngBounds: SJSU_BOUNDS, strictBounds: false },
        disableDefaultUI: true,
        zoomControl: true,
        streetViewControl: false, // no pegman: it would reveal the answer
        clickableIcons: false,
        gestureHandling: 'greedy',
        draggableCursor: 'crosshair',
    });

    state.panorama = new google.maps.StreetViewPanorama($('streetview'), {
        position: SJSU_CENTER,
        pov: { heading: 0, pitch: 0 },
        addressControl: false, // would show the street address
        showRoadLabels: false,
        linksControl: true,
        fullscreenControl: false,
        motionTracking: false,
        visible: false,
    });

    state.map.addListener('click', (e) => placeMarker(e.latLng));
}

function placeMarker(latLng) {
    if (state.guessed || state.submitting) return;
    if (state.marker) {
        state.marker.setPosition(latLng);
    } else {
        state.marker = new google.maps.Marker({ position: latLng, map: state.map, title: 'Your guess' });
    }
    setGuessButton();
}

function showStreetView(lat, lng) {
    state.panorama.setPosition({ lat, lng });
    state.panorama.setPov({ heading: 0, pitch: 0 });
    state.panorama.setVisible(true);
}

function clearMapLayers() {
    for (const key of ['marker', 'answerMarker', 'line']) {
        if (state[key]) {
            state[key].setMap(null);
            state[key] = null;
        }
    }
}

/* ---------- Timer ---------- */

function renderTimer(seconds) {
    const s = Math.max(0, Math.ceil(seconds));
    const el = $('timer');
    el.textContent = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
    el.parentElement.classList.toggle('timer-low', s <= 10);
}

function startTimer(secondsLeft) {
    stopTimer();
    state.deadline = Date.now() + secondsLeft * 1000;
    renderTimer(secondsLeft);
    state.timerId = setInterval(() => {
        const left = (state.deadline - Date.now()) / 1000;
        renderTimer(left);
        if (left <= 0) {
            stopTimer();
            submitGuess(); // submits the pin if placed, otherwise records "no guess"
        }
    }, 250);
}

function stopTimer() {
    if (state.timerId) clearInterval(state.timerId);
    state.timerId = null;
}

/* ---------- Round flow ---------- */

function setGuessButton() {
    const btn = $('guess-button');
    btn.disabled = !state.marker || state.guessed || state.submitting;
    btn.textContent = state.marker ? 'Guess' : 'Place a pin to guess';
}

async function startRound() {
    clearError();
    clearMapLayers();
    state.guessed = false;
    mapContainer.classList.remove('show-result');
    $('result-banner').classList.add('d-none');
    $('next-button').classList.add('d-none');
    $('guess-button').classList.remove('d-none');
    $('score').textContent = '–';
    $('distance').textContent = '–';
    setGuessButton();
    state.map.setCenter(SJSU_CENTER);
    state.map.setZoom(17);

    try {
        const data = await api('api/round.php');
        state.gameId = data.gameId;
        $('round').textContent = data.round;
        $('max-rounds').textContent = data.maxRounds;
        $('total').textContent = fmt(data.total);
        showStreetView(data.lat, data.lng);
        startTimer(data.secondsLeft);
    } catch (err) {
        showError(err.message);
    }
}

async function submitGuess() {
    if (state.guessed || state.submitting) return;
    state.submitting = true;
    stopTimer();
    setGuessButton();

    const payload = {};
    if (state.marker) {
        const pos = state.marker.getPosition();
        payload.latitude = pos.lat();
        payload.longitude = pos.lng();
    }

    try {
        const result = await api('api/guess.php', payload);
        state.guessed = true;
        showResult(result);
    } catch (err) {
        showError(err.message);
        // Let the player fix the guess (e.g. a pin off campus) if time remains.
        if (state.deadline > Date.now()) {
            startTimer((state.deadline - Date.now()) / 1000);
        }
    } finally {
        state.submitting = false;
        setGuessButton();
    }
}

function showResult(result) {
    const answer = { lat: result.answerLat, lng: result.answerLng };
    mapContainer.classList.add('show-result');

    state.answerMarker = new google.maps.Marker({
        position: answer,
        map: state.map,
        title: result.locationName,
        icon: {
            path: google.maps.SymbolPath.CIRCLE,
            scale: 9,
            fillColor: '#1fbf63',
            fillOpacity: 1,
            strokeColor: '#0f7b3e',
            strokeWeight: 3,
        },
    });

    if (state.marker && !result.timedOut) {
        const guess = state.marker.getPosition();
        state.line = new google.maps.Polyline({
            path: [guess, answer],
            map: state.map,
            strokeOpacity: 0,
            icons: [{
                icon: { path: 'M 0,-1 0,1', strokeOpacity: 1, strokeColor: '#c62828', scale: 3 },
                offset: '0',
                repeat: '14px',
            }],
        });
        const bounds = new google.maps.LatLngBounds();
        bounds.extend(guess);
        bounds.extend(answer);
        // Wait for the container to finish growing, then frame both points.
        setTimeout(() => state.map.fitBounds(bounds, 60), 250);
    } else {
        state.map.setCenter(answer);
        state.map.setZoom(18);
    }

    $('score').textContent = fmt(result.score);
    $('distance').textContent = result.distance === null ? 'No guess' : `${fmt(result.distance)} ft`;
    $('total').textContent = fmt(result.total);

    const banner = $('result-banner');
    const title = document.createElement('div');
    title.className = 'fw-bold';
    title.textContent = `It was ${result.locationName}`;
    const detail = document.createElement('div');
    detail.textContent = result.timedOut
        ? "Time's up! No points this round."
        : `${fmt(result.distance)} ft away: +${fmt(result.score)} points`;
    banner.replaceChildren(title, detail);
    banner.classList.remove('d-none');

    state.finished = result.endGame;
    const next = $('next-button');
    next.textContent = result.endGame ? 'See results' : 'Next round';
    next.classList.remove('d-none');
    $('guess-button').classList.add('d-none');
    next.focus();
}

/* ---------- Map size: grow on hover, shrink on leave, button to pin it large ---------- */

const mapContainer = $('map-container');
let shrinkTimer = null;

mapContainer.addEventListener('mouseenter', () => {
    clearTimeout(shrinkTimer);
    mapContainer.classList.add('hover');
});

mapContainer.addEventListener('mouseleave', () => {
    // Short delay so brushing past the edge doesn't make it flicker.
    shrinkTimer = setTimeout(() => mapContainer.classList.remove('hover'), 300);
});

$('resize-button').addEventListener('click', function () {
    mapContainer.classList.toggle('maximized');
    this.textContent = mapContainer.classList.contains('maximized') ? 'Unpin' : 'Pin large';
});

/* ---------- Buttons and keyboard ---------- */

$('guess-button').addEventListener('click', submitGuess);

$('next-button').addEventListener('click', () => {
    if (state.finished) {
        window.location.href = `results.php?id=${encodeURIComponent(state.gameId)}`;
    } else {
        startRound();
    }
});

// Space or Enter submits the guess once a pin is placed, or goes to the next round.
document.addEventListener('keydown', (e) => {
    if (e.key !== ' ' && e.key !== 'Enter') return;
    if (['INPUT', 'BUTTON', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
    if (!$('guess-button').disabled && !$('guess-button').classList.contains('d-none')) {
        e.preventDefault();
        submitGuess();
    } else if (!$('next-button').classList.contains('d-none')) {
        e.preventDefault();
        $('next-button').click();
    }
});

/* ---------- Start ---------- */

if (!HAS_MAPS) {
    showError('Google Maps is not configured, so the game cannot start. Add a google_maps_key to the config file.');
} else {
    window.googleMapsReady.then(() => {
        initMaps();
        startRound();
    });
}

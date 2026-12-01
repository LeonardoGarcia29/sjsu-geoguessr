// Results page: plot every round's answer and guess on one Google map.
(function () {
    var rounds = JSON.parse(document.getElementById('rounds-data').textContent || '[]');
    var mapEl = document.getElementById('results-map');

    if (!document.querySelector('script[src*="maps.googleapis.com"]')) {
        mapEl.innerHTML = '<p class="text-muted p-3">Map unavailable: Google Maps is not configured.</p>';
        return;
    }

    window.googleMapsReady.then(function () {
        var map = new google.maps.Map(mapEl, {
            center: { lat: 37.33524427193851, lng: -121.8812682537399 },
            zoom: 17,
            streetViewControl: false,
            mapTypeControl: false,
            fullscreenControl: false,
            clickableIcons: false,
        });
        var info = new google.maps.InfoWindow();
        var bounds = new google.maps.LatLngBounds();

        function dot(position, fill, stroke, label) {
            var marker = new google.maps.Marker({
                position: position,
                map: map,
                title: label,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 8,
                    fillColor: fill,
                    fillOpacity: 1,
                    strokeColor: stroke,
                    strokeWeight: 2,
                },
            });
            marker.addListener('click', function () {
                info.setContent(document.createTextNode(label));
                info.open(map, marker);
            });
            bounds.extend(position);
        }

        rounds.forEach(function (r) {
            var answer = { lat: r.answer[0], lng: r.answer[1] };
            dot(answer, '#1fbf63', '#0f7b3e',
                'Round ' + r.round + ': ' + r.name + ' (' + r.score.toLocaleString('en-US') + ' pts)');

            if (r.guess) {
                var guess = { lat: r.guess[0], lng: r.guess[1] };
                dot(guess, '#4a90e2', '#0055a2',
                    'Round ' + r.round + ' guess: ' + r.distance.toLocaleString('en-US') + ' ft away');
                new google.maps.Polyline({
                    path: [guess, answer],
                    map: map,
                    strokeOpacity: 0,
                    icons: [{
                        icon: { path: 'M 0,-1 0,1', strokeOpacity: 1, strokeColor: '#c62828', scale: 2 },
                        offset: '0',
                        repeat: '10px',
                    }],
                });
            }
        });

        if (!bounds.isEmpty()) {
            map.fitBounds(bounds, 40);
        }
    });
})();

// World map of the partners (Leaflet + OpenStreetMap tiles).
// 1. GET index.php?page=map&action=countries&<filters>  -> one circle per country, radius from its project count;
// 2. click on a circle -> GET ...&action=country&iso2=SE -> side panel: partners, institutions, shared projects.
// Every value from the server is inserted with .text() (never as HTML). Links only get a URL built by the server.
$(function () {
    var $form = $('#map-filters');

    // Fixed bounds of each continent: [[south, west], [north, east]].
    var continents = {
        'World': [[-55, -170], [75, 180]],
        'Europe': [[34, -25], [71, 45]],
        'Africa': [[-35, -20], [38, 52]],
        'Asia': [[-10, 25], [60, 150]],
        'North America': [[7, -170], [72, -50]],
        'South America': [[-56, -82], [13, -34]],
        'Oceania': [[-48, 110], [0, 180]]
    };

    var map = L.map('map', { worldCopyJump: true }).fitBounds(continents['World']);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    var markers = L.layerGroup().addTo(map);

    function filters() {
        return $form.serialize(); // page=map&programme_id=...
    }

    // Circle area proportional to the number of projects: radius = 8 + 6 * sqrt(projects).
    function radius(projects) {
        return 8 + 6 * Math.sqrt(projects);
    }

    function loadCountries() {
        $.getJSON('index.php?' + filters() + '&action=countries').done(function (answer) {
            if (!answer.success) {
                return;
            }
            markers.clearLayers();
            $.each(answer.data.countries, function (i, country) {
                var marker = L.circleMarker([parseFloat(country.lat), parseFloat(country.lng)], {
                    radius: radius(parseInt(country.projects, 10)),
                    color: '#174C70', weight: 2, fillColor: '#238A91', fillOpacity: 0.6
                });
                // bindTooltip with a DOM element (textContent), not with an HTML string
                var tip = document.createElement('span');
                tip.textContent = country.name + ': ' + country.partners + ' partner(s), ' + country.projects + ' project(s)';
                marker.bindTooltip(tip);
                marker.on('click', function () { loadCountry(country.iso2); });
                markers.addLayer(marker);
            });
        });
    }

    function item($list, url, text, extra) {
        var $li = $('<li>');
        if (url) {
            $li.append($('<a>').attr('href', url).text(text));
        } else {
            $li.text(text);
        }
        if (extra) {
            $li.append($('<span class="muted">').text(' ' + extra));
        }
        $list.append($li);
    }

    function loadCountry(iso2) {
        $.getJSON('index.php?' + filters() + '&action=country&iso2=' + encodeURIComponent(iso2)).done(function (answer) {
            if (!answer.success) {
                return;
            }
            var d = answer.data;
            $('#map-hint').prop('hidden', true);
            $('#map-detail').prop('hidden', false);
            $('#map-country').text(d.country.name + ' (' + d.country.continent + ')');

            var $partners = $('#map-partners').empty();
            $.each(d.partners, function (i, p) {
                item($partners, p.url, p.name, (p.city ? p.city + ' · ' : '') + p.projects + ' project(s), ' + p.accepted + ' accepted');
            });
            var $institutions = $('#map-institutions').empty();
            $.each(d.institutions, function (i, inst) {
                item($institutions, null, inst.acronym + ' - ' + inst.name, '(' + inst.projects + ')');
            });
            var $projects = $('#map-projects').empty();
            $.each(d.projects, function (i, p) {
                item($projects, p.url, p.reference + ' - ' + p.title, p.institution + ' · ' + p.statusLabel + ' · with ' + p.partners);
            });
            $('#map-no-projects').prop('hidden', d.projects.length > 0);
        });
    }

    $('.continent-bar').on('click', 'button', function () {
        map.fitBounds(continents[$(this).attr('data-continent')]);
    });

    // Filters: reload the circles without reloading the page, keep them in the URL.
    $form.on('submit', function (event) {
        event.preventDefault();
        history.replaceState(null, '', 'index.php?' + filters());
        $('#map-detail').prop('hidden', true);
        $('#map-hint').prop('hidden', false);
        loadCountries();
    });
    $form.on('change', 'select', function () { $form.trigger('submit'); });

    loadCountries();
});

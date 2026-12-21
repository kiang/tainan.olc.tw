(function () {
    var map = L.map('map').setView([23.7, 120.9], 8);

    L.tileLayer('https://wmts.nlsc.gov.tw/wmts/EMAP/default/GoogleMapsCompatible/{z}/{y}/{x}', {
        attribution: '<a href="http://maps.nlsc.gov.tw/" target="_blank">國土測繪圖資服務雲</a>',
        maxZoom: 18
    }).addTo(map);

    var markers = L.markerClusterGroup({
        chunkedLoading: true,
        maxClusterRadius: 60
    });

    var allFeatures = [];
    var countyFilter = document.getElementById('county-filter');
    var countInfo = document.getElementById('count-info');

    function getColor(remaining, design) {
        if (design <= 0) return '#6c757d';
        var ratio = remaining / design;
        if (ratio > 0.5) return '#28a745';
        if (ratio > 0.2) return '#ffc107';
        if (ratio > 0) return '#fd7e14';
        return '#dc3545';
    }

    function formatNumber(n) {
        if (n >= 10000) return (n / 10000).toFixed(1) + '萬';
        return n.toLocaleString();
    }

    function getUsageLabel(remaining, design) {
        if (design <= 0) return '無資料';
        var ratio = remaining / design;
        if (ratio <= 0) return '已滿';
        if (ratio <= 0.2) return '接近滿載';
        if (ratio <= 0.5) return '使用過半';
        return '容量充足';
    }

    function createPopupContent(props) {
        var design = props.design_capacity || 0;
        var remaining = props.remaining_capacity || 0;
        var used = design - remaining;
        var ratio = design > 0 ? (remaining / design * 100) : 0;
        var color = getColor(remaining, design);

        var html = '<div class="popup-title">' + props.name + '</div>';
        html += '<div class="popup-info">';
        html += '<b>' + props.county + ' ' + props.township + '</b><br>';
        html += '設計容量：' + formatNumber(design) + ' m³<br>';
        html += '剩餘容量：' + formatNumber(remaining) + ' m³<br>';
        if (design > 0) {
            html += '使用率：' + (100 - ratio).toFixed(1) + '%';
            html += ' <span style="color:' + color + ';font-weight:bold;">(' + getUsageLabel(remaining, design) + ')</span>';
            html += '<div class="capacity-bar"><div class="capacity-bar-fill" style="width:' + Math.min(100 - ratio, 100) + '%;background:' + color + ';"></div></div>';
        }
        html += '</div>';
        return html;
    }

    function createMarker(feature) {
        var coords = feature.geometry.coordinates;
        var props = feature.properties;
        var color = getColor(props.remaining_capacity, props.design_capacity);

        var icon = L.divIcon({
            className: '',
            html: '<svg width="24" height="24" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="' + color + '" fill-opacity="0.8" stroke="white" stroke-width="2"/></svg>',
            iconSize: [24, 24],
            iconAnchor: [12, 12],
            popupAnchor: [0, -12]
        });

        var marker = L.marker([coords[1], coords[0]], { icon: icon });
        marker.bindPopup(createPopupContent(props));
        marker.feature = feature;
        return marker;
    }

    function updateMap(county) {
        markers.clearLayers();
        var filtered = county
            ? allFeatures.filter(function (f) { return f.properties.county === county; })
            : allFeatures;

        filtered.forEach(function (f) {
            markers.addLayer(createMarker(f));
        });

        map.addLayer(markers);
        countInfo.textContent = '共 ' + filtered.length + ' 座掩埋場';

        if (filtered.length > 0 && county) {
            var group = L.featureGroup(markers.getLayers());
            if (group.getLayers().length > 0) {
                map.fitBounds(group.getBounds().pad(0.1));
            }
        }
    }

    function addLegend() {
        var legend = L.control({ position: 'topright' });
        legend.onAdd = function () {
            var div = L.DomUtil.create('div', 'legend');
            div.innerHTML =
                '<b>剩餘容量</b><br>' +
                '<span class="legend-circle" style="background:#28a745;"></span>充足 (&gt;50%)<br>' +
                '<span class="legend-circle" style="background:#ffc107;"></span>過半 (20-50%)<br>' +
                '<span class="legend-circle" style="background:#fd7e14;"></span>接近滿載 (1-20%)<br>' +
                '<span class="legend-circle" style="background:#dc3545;"></span>已滿 (0%)';
            return div;
        };
        legend.addTo(map);
    }

    fetch('data/landfill.json')
        .then(function (r) { return r.json(); })
        .then(function (geojson) {
            allFeatures = geojson.features;

            var counties = [];
            allFeatures.forEach(function (f) {
                var c = f.properties.county;
                if (counties.indexOf(c) === -1) counties.push(c);
            });
            counties.sort();
            counties.forEach(function (c) {
                var opt = document.createElement('option');
                opt.value = c;
                opt.textContent = c;
                countyFilter.appendChild(opt);
            });

            updateMap('');
            addLegend();
        });

    countyFilter.addEventListener('change', function () {
        updateMap(this.value);
    });
})();

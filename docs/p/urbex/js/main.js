var map;
var vectorSource;
var clusterSource;
var clusterLayer;
var overlay;
var geolocation;
var positionFeature;
var points = {};
var originalFeatures = [];

var FORM_BASE_URL = 'https://docs.google.com/forms/d/e/1FAIpQLSfePqOQPlsTW2rE5fRsrHyh4oDiBeilpe7T724vbkfjspKv_w/viewform?usp=pp_url';
var CSV_URL = 'https://docs.google.com/spreadsheets/d/e/2PACX-1vQX6IfYWWaird4AEZBwA_xgOcztlaiwz8p50-00BsHSK1CTUxseATqWCa_GIKP5Y39HJRcJb0oqnpCz/pub?gid=605308834&single=true&output=csv';

var categoryColors = {
    '工廠': '#d9534f',
    '建築': '#5bc0de',
    '聚落': '#5cb85c',
    '交通': '#f0ad4e',
    '設施': '#6f42c1',
    '軍事': '#343a40',
    '其他': '#6c757d'
};

function getCategoryClass(category) {
    var classMap = {
        '工廠': 'cat-factory',
        '建築': 'cat-building',
        '聚落': 'cat-village',
        '交通': 'cat-transport',
        '設施': 'cat-facility',
        '軍事': 'cat-military'
    };
    return classMap[category] || 'cat-other';
}

function setupWMTSLayer() {
    var projection = ol.proj.get('EPSG:3857');
    var projectionExtent = projection.getExtent();
    var size = ol.extent.getWidth(projectionExtent) / 256;
    var resolutions = new Array(20);
    var matrixIds = new Array(20);
    for (var z = 0; z < 20; ++z) {
        resolutions[z] = size / Math.pow(2, z);
        matrixIds[z] = z;
    }

    return new ol.layer.Tile({
        source: new ol.source.WMTS({
            matrixSet: 'EPSG:3857',
            format: 'image/png',
            url: 'https://wmts.nlsc.gov.tw/wmts',
            layer: 'EMAP',
            tileGrid: new ol.tilegrid.WMTS({
                origin: ol.extent.getTopLeft(projectionExtent),
                resolutions: resolutions,
                matrixIds: matrixIds
            }),
            style: 'default',
            wrapX: true,
            attributions: '<a href="http://maps.nlsc.gov.tw/" target="_blank">國土測繪圖資服務雲</a>'
        }),
        opacity: 1
    });
}

function setupTopoJSONLayer() {
    return new ol.layer.Vector({
        source: new ol.source.Vector({
            url: 'https://kiang.github.io/taiwan_basecode/city/topo/20230317.json',
            format: new ol.format.TopoJSON(),
            overlaps: false
        }),
        style: new ol.style.Style({
            fill: new ol.style.Fill({
                color: 'rgba(255, 255, 255, 0.2)'
            }),
            stroke: new ol.style.Stroke({
                color: '#319FD3',
                width: 1
            })
        })
    });
}

function createMarkerStyle(feature) {
    var category = feature.get('category') || '其他';
    var color = categoryColors[category] || categoryColors['其他'];

    return new ol.style.Style({
        image: new ol.style.Circle({
            radius: 20,
            fill: new ol.style.Fill({ color: color }),
            stroke: new ol.style.Stroke({
                color: '#ffffff',
                width: 2
            })
        }),
        text: new ol.style.Text({
            text: '\u{1F3DA}',
            font: '16px sans-serif',
            offsetY: 1
        })
    });
}

function createClusterStyle(feature) {
    var size = feature.get('features').length;
    var radius = Math.min(40, 15 + Math.sqrt(size) * 5);

    var features = feature.get('features');
    var categoryCounts = {};
    for (var i = 0; i < features.length; i++) {
        var cat = features[i].get('category') || '其他';
        categoryCounts[cat] = (categoryCounts[cat] || 0) + 1;
    }

    var dominant = '其他';
    var maxCount = 0;
    for (var cat in categoryCounts) {
        if (categoryCounts[cat] > maxCount) {
            maxCount = categoryCounts[cat];
            dominant = cat;
        }
    }

    var color = categoryColors[dominant] || categoryColors['其他'];

    return new ol.style.Style({
        image: new ol.style.Circle({
            radius: radius,
            fill: new ol.style.Fill({ color: color }),
            stroke: new ol.style.Stroke({
                color: '#ffffff',
                width: 2
            })
        }),
        text: new ol.style.Text({
            text: size.toString(),
            font: 'bold 14px Arial,sans-serif',
            fill: new ol.style.Fill({ color: '#ffffff' }),
            stroke: new ol.style.Stroke({ color: color, width: 1 }),
            offsetY: 1
        })
    });
}

function filterFeatures(feature) {
    var filterValue = document.getElementById('filter-input').value.toLowerCase();
    var categoryValue = document.getElementById('category-filter').value;
    var name = (feature.get('name') || '').toLowerCase();
    var description = (feature.get('description') || '').toLowerCase();
    var category = feature.get('category') || '';

    var textMatch = !filterValue || name.includes(filterValue) || description.includes(filterValue);
    var categoryMatch = !categoryValue || category === categoryValue;

    return textMatch && categoryMatch;
}

function updateFilter() {
    if (originalFeatures.length === 0) {
        originalFeatures = vectorSource.getFeatures();
    }
    var filteredFeatures = originalFeatures.filter(filterFeatures);
    vectorSource.clear(true);
    vectorSource.addFeatures(filteredFeatures);
    clusterSource.refresh();
}

function addFeatureFromRow(name, description, category, status, city, town, lon, lat, uuid, fileUrl, timestamp) {
    if (isNaN(lon) || isNaN(lat) || !name) return;
    if (points[uuid]) return;

    var fileId = '';
    if (fileUrl) {
        var match = fileUrl.match(/[-\w]{25,}/);
        if (match) fileId = match[0];
    }

    var feature = new ol.Feature({
        geometry: new ol.geom.Point(ol.proj.fromLonLat([lon, lat])),
        name: name,
        city: city || '',
        town: town || '',
        description: description || '',
        category: category || '其他',
        status: status || '',
        uuid: uuid,
        fileId: fileId,
        timestamp: timestamp || ''
    });
    points[uuid] = feature;
    return feature;
}

function loadFromCSV() {
    return new Promise(function(resolve, reject) {
        Papa.parse(CSV_URL, {
            download: true,
            header: false,
            skipEmptyLines: true,
            complete: function(results) {
                var features = [];
                for (var i = 1; i < results.data.length; i++) {
                    var row = results.data[i];
                    var timestamp = row[0];
                    var fileUrl = row[1];
                    var name = row[2];
                    var description = row[3];
                    var category = row[4];
                    var status = row[5];
                    var city = row[6];
                    var town = row[7];
                    var lon = parseFloat(row[8]);
                    var lat = parseFloat(row[9]);
                    var uuid = row[10];

                    var feature = addFeatureFromRow(name, description, category, status, city, town, lon, lat, uuid, fileUrl, timestamp);
                    if (feature) features.push(feature);
                }
                vectorSource.addFeatures(features);
                clusterSource.refresh();
                resolve();
            },
            error: function(error) {
                console.error('Error fetching CSV:', error);
                reject(error);
            }
        });
    });
}

function loadFromJSON() {
    return fetch('data/places.json')
        .then(function(response) { return response.json(); })
        .then(function(data) {
            var features = [];
            data.features.forEach(function(f) {
                var coords = f.geometry.coordinates;
                var props = f.properties;
                var feature = addFeatureFromRow(
                    props.name, props.description, props.category, props.status,
                    props.city, props.town,
                    coords[0], coords[1],
                    props.uuid, '', ''
                );
                if (feature) features.push(feature);
            });
            vectorSource.addFeatures(features);
            clusterSource.refresh();
        });
}

function uuidv4() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function showPoint(pointId) {
    var feature = points[pointId];
    if (feature) {
        var coordinate = feature.getGeometry().getCoordinates();
        map.getView().animate({
            center: coordinate,
            zoom: 16,
            duration: 500
        });
        showPopup(feature, coordinate);
    }
}

function showPopup(feature, coordinate) {
    var lonLat = ol.proj.transform(coordinate, 'EPSG:3857', 'EPSG:4326');
    var category = feature.get('category') || '其他';
    var catClass = getCategoryClass(category);

    var content = '<div class="card">';

    var fileId = feature.get('fileId');
    if (fileId) {
        content += '<div class="card-img-top"><iframe src="https://drive.google.com/file/d/' + fileId + '/preview" width="100%" height="300" allow="autoplay"></iframe></div>';
    }

    content += '<div class="card-body">';
    content += '<span class="category-badge ' + catClass + '">' + category + '</span>';
    content += '<h5 class="card-title mt-1">' + feature.get('name') + '</h5>';
    if (feature.get('description')) {
        content += '<p class="card-text">' + feature.get('description') + '</p>';
    }
    content += '<p class="card-text"><small class="text-muted">縣市: ' + feature.get('city') + '</small></p>';
    content += '<p class="card-text"><small class="text-muted">鄉鎮市區: ' + feature.get('town') + '</small></p>';
    if (feature.get('status')) {
        content += '<p class="card-text"><small class="text-muted">狀態: ' + feature.get('status') + '</small></p>';
    }
    if (feature.get('timestamp')) {
        content += '<p class="card-text"><small class="text-muted">回報時間: ' + feature.get('timestamp') + '</small></p>';
    }
    content += '</div>';

    content += '<div class="card-footer">';
    content += '<div class="d-grid gap-2">';
    content += '<button class="btn btn-primary btn-sm" onclick="window.open(\'https://www.google.com/maps/dir/?api=1&destination=' + lonLat[1] + ',' + lonLat[0] + '\', \'_blank\')"><i class="bi bi-google"></i> Google Maps 導航</button>';
    content += '<button class="btn btn-secondary btn-sm" onclick="window.open(\'https://www.google.com/maps/@' + lonLat[1] + ',' + lonLat[0] + ',3a,75y,0h,90t/data=!3m6!1e1!3m4\', \'_blank\')"><i class="bi bi-eye"></i> 街景</button>';
    content += '</div>';
    content += '</div>';
    content += '</div>';

    document.getElementById('popup-content').innerHTML = content;
    overlay.setPosition(coordinate);
}

function showEmptyPointPopup(coordinate, city, town) {
    var lonLat = ol.proj.transform(coordinate, 'EPSG:3857', 'EPSG:4326');

    var content = '<div class="card">';
    content += '<div class="card-body">';
    content += '<h5 class="card-title">新增廢墟地點</h5>';
    content += '<p class="card-text">經度: ' + lonLat[0].toFixed(6) + '</p>';
    content += '<p class="card-text">緯度: ' + lonLat[1].toFixed(6) + '</p>';
    if (city) {
        content += '<p class="card-text">縣市: ' + city + '</p>';
    }
    if (town) {
        content += '<p class="card-text">鄉鎮市區: ' + town + '</p>';
    }
    content += '</div>';

    content += '<div class="card-footer">';
    content += '<p class="text-muted small mb-2">知道這附近有廢墟嗎？歡迎回報！</p>';
    content += '<div class="d-grid">';
    var formUrl = FORM_BASE_URL;
    formUrl += '&entry.752835792=' + encodeURIComponent(city || '');
    formUrl += '&entry.1192410880=' + encodeURIComponent(town || '');
    formUrl += '&entry.1654649481=' + lonLat[0].toFixed(6);
    formUrl += '&entry.17121554=' + lonLat[1].toFixed(6);
    formUrl += '&entry.1329350426=' + uuidv4();
    content += '<button class="btn btn-primary" onclick="window.open(\'' + formUrl + '\', \'_blank\')"><i class="bi bi-plus-circle"></i> 回報廢墟地點</button>';
    content += '</div>';
    content += '</div>';
    content += '</div>';

    document.getElementById('popup-content').innerHTML = content;
    overlay.setPosition(coordinate);
}

function initMap() {
    var emapLayer = setupWMTSLayer();
    var topoJSONLayer = setupTopoJSONLayer();

    vectorSource = new ol.source.Vector();
    clusterSource = new ol.source.Cluster({
        distance: 40,
        source: vectorSource
    });

    clusterLayer = new ol.layer.Vector({
        source: clusterSource,
        style: function(feature) {
            var features = feature.get('features');
            if (!features) {
                return new ol.style.Style({
                    image: new ol.style.Circle({
                        radius: 5,
                        fill: new ol.style.Fill({ color: 'gray' }),
                        stroke: new ol.style.Stroke({ color: 'white', width: 1 })
                    })
                });
            }
            if (features.length > 1) {
                return createClusterStyle(feature);
            } else {
                return createMarkerStyle(features[0]);
            }
        }
    });

    positionFeature = new ol.Feature();
    positionFeature.setStyle(new ol.style.Style({
        image: new ol.style.Circle({
            radius: 6,
            fill: new ol.style.Fill({ color: '#3399CC' }),
            stroke: new ol.style.Stroke({ color: '#fff', width: 2 })
        })
    }));

    var userLocationLayer = new ol.layer.Vector({
        source: new ol.source.Vector({
            features: [positionFeature]
        })
    });

    map = new ol.Map({
        target: 'map',
        layers: [emapLayer, topoJSONLayer, clusterLayer, userLocationLayer],
        view: new ol.View({
            center: ol.proj.fromLonLat([120.9738, 23.9739]),
            zoom: 8
        })
    });

    geolocation = new ol.Geolocation({
        projection: map.getView().getProjection(),
        trackingOptions: {
            enableHighAccuracy: true
        }
    });

    geolocation.on('change:position', function() {
        var coordinates = geolocation.getPosition();
        positionFeature.setGeometry(coordinates ? new ol.geom.Point(coordinates) : null);
    });

    document.getElementById('locate-me').addEventListener('click', function() {
        geolocation.setTracking(true);
        geolocation.once('change:position', function() {
            var coordinates = geolocation.getPosition();
            map.getView().animate({
                center: coordinates,
                zoom: 15,
                duration: 1000
            });
            geolocation.setTracking(false);
        });
    });

    Promise.all([
        loadFromCSV(),
        loadFromJSON()
    ]).then(function() {
        clusterSource.refresh();
        routie({
            'point/:pointId': showPoint
        });
    });

    document.getElementById('filter-input').addEventListener('input', updateFilter);
    document.getElementById('category-filter').addEventListener('change', updateFilter);

    map.on('singleclick', function(evt) {
        var markerClicked = false;
        var cityInfo = { city: '', town: '' };

        map.forEachFeatureAtPixel(evt.pixel, function(feature) {
            var p = feature.getProperties();

            if (p.COUNTYNAME) {
                cityInfo.city = p.COUNTYNAME;
                cityInfo.town = p.TOWNNAME || '';
                return;
            }

            var features = feature.get('features');
            if (features) {
                markerClicked = true;
                if (features.length > 1) {
                    var view = map.getView();
                    var zoom = view.getZoom();
                    view.animate({
                        center: feature.getGeometry().getCoordinates(),
                        zoom: zoom + 2,
                        duration: 250
                    });
                } else {
                    var clickedFeature = features[0];
                    var uuid = clickedFeature.get('uuid');
                    if (uuid) {
                        window.location.hash = 'point/' + uuid;
                    }
                }
                return true;
            }
        });

        if (!markerClicked) {
            showEmptyPointPopup(evt.coordinate, cityInfo.city, cityInfo.town);
            window.location.hash = '';
        }

        document.getElementById('readme-popup').style.display = 'none';
    });

    overlay = new ol.Overlay({
        element: document.getElementById('popup'),
        autoPan: true,
        autoPanAnimation: {
            duration: 250
        }
    });
    map.addOverlay(overlay);

    document.getElementById('popup-closer').onclick = function() {
        overlay.setPosition(undefined);
        window.location.hash = '';
        return false;
    };

    map.getView().on('change:resolution', function() {
        overlay.setPosition(undefined);
    });

    document.getElementById('readme-icon').addEventListener('click', function() {
        document.getElementById('readme-popup').style.display = 'block';
    });

    document.getElementById('readme-closer').addEventListener('click', function() {
        document.getElementById('readme-popup').style.display = 'none';
    });
}

window.onload = initMap;

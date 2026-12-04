<?php
require_once 'config/conexion.php';
include 'includes/header.php';

// Obtener categorías para el filtro
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();

// Obtener restaurantes publicados con sus coordenadas y tipo de restaurante
$stmt = $pdo->query("
    SELECT r.id, r.slug, r.nombre, r.precio, r.ciudad, r.direccion, 
           COALESCE(NULLIF(r.logo, ''), r.imagen_principal) AS imagen, 
           r.latitud AS lat, r.longitud AS lng, 
           COALESCE(NULLIF(r.tipo_restaurante, ''), 'Familiar') AS tipo,
           c.nombre AS categoria 
    FROM restaurantes r 
    INNER JOIN categorias c ON r.categoria_id = c.id 
    WHERE r.estado = 'Publicado' 
    ORDER BY r.destacado DESC, r.nombre ASC
");
$restaurantesMapa = $stmt->fetchAll();

$tipos_lista = [
    'Familiar',
    'Comida Rápida',
    'Casual / Cafetería',
    'Especialidad',
    'Gourmet / Alta Cocina',
    'Bar / Cantina / Grill',
    'Buffet',
    'Para Llevar / Dark Kitchen',
    'Temático'
];
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<section class="map-page">
    <div class="map-toolbar">
        <div class="container map-toolbar-flex">
            <div class="map-title-group">
                <h1>Mapa <span class="text-gold">Gastronómico</span></h1>
                <span class="map-subtitle">Explora restaurantes en Torreón, Gómez Palacio y Lerdo</span>
            </div>

            <div class="map-filters">
                <input type="search" id="mapSearchInput" placeholder="Buscar en el mapa..." class="map-input">

                <select id="mapCityFilter" class="map-select" aria-label="Filtrar por ciudad">
                    <option value="">Todas las ciudades</option>
                    <option value="Torreón">Torreón</option>
                    <option value="Gómez Palacio">Gómez Palacio</option>
                    <option value="Lerdo">Lerdo</option>
                </select>

                <select id="mapCatFilter" class="map-select" aria-label="Filtrar por categoría">
                    <option value="">Todas las categorías</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= htmlspecialchars($c['nombre']) ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>

                <select id="mapTypeFilter" class="map-select" aria-label="Filtrar por tipo de restaurante">
                    <option value="">Todos los tipos</option>
                    <?php foreach ($tipos_lista as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="map-split-layout">
        <aside class="map-sidebar" id="mapSidebarList"></aside>
        <div class="map-canvas-wrap">
            <div id="durangoMap"></div>
        </div>
    </div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const restaurantesData = <?= json_encode($restaurantesMapa, JSON_UNESCAPED_UNICODE) ?>;

    const map = L.map('durangoMap').setView([25.552, -103.465], 12);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    const goldPin = L.divIcon({
        className: 'custom-gold-pin',
        html: '<div class="pin-dot">📍</div>',
        iconSize: [34, 34],
        iconAnchor: [17, 34],
        popupAnchor: [0, -32]
    });

    let markers = [];
    const sidebarList = document.getElementById('mapSidebarList');

    function renderMapAndList(lista) {
        markers.forEach(m => map.removeLayer(m));
        markers = [];
        sidebarList.innerHTML = '';

        if (lista.length === 0) {
            sidebarList.innerHTML = '<p class="map-empty">No se encontraron restaurantes con esos filtros.</p>';
            return;
        }

        lista.forEach(rest => {
            const lat = parseFloat(rest.lat);
            const lng = parseFloat(rest.lng);
            const urlRest = rest.slug ? `/restaurante/${encodeURIComponent(rest.slug)}` : `/detalle.php?id=${rest.id}`;
            const imgRest = rest.imagen.startsWith('http') ? rest.imagen : '/' + rest.imagen.replace(/^\/+/, '');

            const marker = L.marker([lat, lng], {
                icon: goldPin
            }).addTo(map);
            marker.bindPopup(`
            <div class="map-popup-card">
                <img src="${imgRest}" alt="${rest.nombre}">
                <h4>${rest.nombre}</h4>
                <p>${rest.categoria} • ${rest.tipo}</p>
                <p style="font-size:0.78rem; color:#71717A; margin-top:-4px;">📍 ${rest.ciudad}</p>
                <a href="${urlRest}">Ver Ficha ➔</a>
            </div>
        `);
            markers.push(marker);

            const item = document.createElement('div');
            item.className = 'map-list-item';
            item.innerHTML = `
            <div class="map-item-thumb" style="background-image: url('${imgRest}');"></div>
            <div class="map-item-info">
                <span class="map-item-cat">${rest.categoria} • ${rest.tipo} • ${rest.precio}</span>
                <h3>${rest.nombre}</h3>
                <p>📍 ${rest.direccion}</p>
                <div class="map-item-btns">
                    <button type="button" class="btn-locate">Ubicar en mapa</button>
                    <a href="${urlRest}" class="btn-detail-sm">Ver</a>
                </div>
            </div>
        `;

            item.querySelector('.btn-locate').addEventListener('click', () => {
                map.flyTo([lat, lng], 15);
                marker.openPopup();
            });

            sidebarList.appendChild(item);
        });
    }

    function filtrarMapa() {
        const texto = document.getElementById('mapSearchInput').value.toLowerCase();
        const ciudad = document.getElementById('mapCityFilter').value;
        const cat = document.getElementById('mapCatFilter').value;
        const tipo = document.getElementById('mapTypeFilter').value;

        const filtrados = restaurantesData.filter(r => {
            const coincideTexto = r.nombre.toLowerCase().includes(texto) || r.direccion.toLowerCase().includes(texto);
            const coincideCiudad = ciudad === '' || r.ciudad === ciudad;
            const coincideCat = cat === '' || r.categoria === cat;
            const coincideTipo = tipo === '' || r.tipo === tipo;
            return coincideTexto && coincideCiudad && coincideCat && coincideTipo;
        });

        renderMapAndList(filtrados);
    }

    document.getElementById('mapSearchInput').addEventListener('input', filtrarMapa);
    document.getElementById('mapCityFilter').addEventListener('change', filtrarMapa);
    document.getElementById('mapCatFilter').addEventListener('change', filtrarMapa);
    document.getElementById('mapTypeFilter').addEventListener('change', filtrarMapa);

    renderMapAndList(restaurantesData);
</script>

<?php include 'includes/footer.php'; ?>
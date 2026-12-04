<?php
require_once 'config/conexion.php';
include 'includes/header.php';

// 1. Obtener categorías
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY id ASC")->fetchAll();

// 2. Obtener restaurantes destacados y publicados
$destacados = $pdo->query("
    SELECT r.*, c.nombre AS categoria_nombre 
    FROM restaurantes r 
    INNER JOIN categorias c ON r.categoria_id = c.id 
    WHERE r.estado = 'Publicado' AND r.destacado = 1 
    ORDER BY r.id DESC LIMIT 10
")->fetchAll();

// 3. Obtener promociones activas marcadas para el carrusel de inicio
$banners = $pdo->query("
    SELECT p.*, r.nombre AS restaurante_nombre, r.slug AS restaurante_slug
    FROM promociones p 
    INNER JOIN restaurantes r ON p.restaurante_id = r.id 
    WHERE p.activa = 1 AND p.en_banner_inicio = 1 
    ORDER BY p.id DESC
")->fetchAll();

// 4. Obtener todos los restaurantes publicados para los pines del mapa del inicio
$puntosMapa = $pdo->query("
    SELECT r.id, r.slug, r.nombre, r.ciudad, r.latitud, r.longitud, 
           COALESCE(NULLIF(r.logo, ''), r.imagen_principal) AS imagen_principal, 
           c.nombre AS categoria_nombre 
    FROM restaurantes r 
    INNER JOIN categorias c ON r.categoria_id = c.id 
    WHERE r.estado = 'Publicado'
")->fetchAll();
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-overlay"></div>
    <div class="container hero-inner">
        <div class="hero-content">
            <span class="hero-badge">DIRECTORIO GASTRONÓMICO DIGITAL</span>
            <h1>¿Dónde vamos<br>a <span class="text-gold">comer hoy?</span></h1>
            <p>Descubre los mejores restaurantes, platillos y promociones en Durango en un solo lugar.</p>

            <form action="/restaurantes" method="GET" class="hero-search">
                <span class="pin-icon">📍</span>
                <input type="search" name="q" placeholder="Busca por restaurante, tipo de comida, platillo o zona...">
                <button type="submit" class="btn-gold">Buscar</button>
            </form>
        </div>

        <!-- Tira inferior de beneficios del directorio -->
        <div class="hero-features-3">
            <div class="feature-item">
                <span class="feature-icon">📋</span>
                <div>
                    <strong>Menús y Horarios</strong>
                    <span>Información actualizada</span>
                </div>
            </div>
            <div class="feature-item">
                <span class="feature-icon">🗺️</span>
                <div>
                    <strong>Mapa Interactivo</strong>
                    <span>Llega fácil y rápido</span>
                </div>
            </div>
            <div class="feature-item">
                <span class="feature-icon">💬</span>
                <div>
                    <strong>Contacto Directo</strong>
                    <span>WhatsApp y redes sociales</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORÍAS CON ICONOS CIRCULARES -->
<section class="categories-strip" id="categorias">
    <div class="container">
        <div class="cat-circles-row">
            <a href="/restaurantes" class="cat-circle-item active">
                <div class="circle-icon">🍽️</div>
                <span>Todos</span>
            </a>
            <?php foreach ($categorias as $cat): ?>
                <a href="/restaurantes?cat=<?= urlencode($cat['slug']) ?>" class="cat-circle-item">
                    <div class="circle-icon"><?= htmlspecialchars($cat['icono']) ?></div>
                    <span><?= htmlspecialchars($cat['nombre']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- RESTAURANTES DESTACADOS + BANNERS ROTATIVOS + MAPA + CTA -->
<section class="main-showcase">
    <div class="container">

        <div class="section-header-clean">
            <div>
                <h2>Restaurantes Destacados</h2>
                <p class="section-subtitle">Selección especial de los mejores lugares en Durango.</p>
            </div>
            <div class="header-controls">
                <a href="/restaurantes" class="view-all-clean">Ver todos</a>
                <button type="button" class="nav-arrow-btn" id="prevCards" aria-label="Anterior">‹</button>
                <button type="button" class="nav-arrow-btn" id="nextCards" aria-label="Siguiente">›</button>
            </div>
        </div>

        <!-- Fila de tarjetas dinámicas -->
        <div class="cards-row-5" id="featuredCardsRow">
            <?php foreach ($destacados as $rest):
                $logoCard = !empty($rest['logo']) ? $rest['logo'] : $rest['imagen_principal'];
                $urlRest  = !empty($rest['slug']) ? '/restaurante/' . urlencode($rest['slug']) : '/detalle.php?id=' . $rest['id'];
            ?>
                <article class="clean-card">
                    <div class="clean-thumb"
                        style="background-image: url('/<?= htmlspecialchars(ltrim($logoCard, '/')) ?>'); background-size: cover; background-position: center;">
                    </div>
                    <div class="clean-body">
                        <h3><?= htmlspecialchars($rest['nombre']) ?></h3>
                        <p class="clean-desc"><?= htmlspecialchars($rest['categoria_nombre']) ?> •
                            <?= htmlspecialchars($rest['ciudad']) ?>
                        </p>
                        <div class="clean-footer">
                            <span class="clean-price"><?= htmlspecialchars($rest['precio']) ?></span>
                            <a href="<?= $urlRest ?>" class="btn-pill-gold">Ver</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- CARRUSEL DE BANNERS ROTATIVOS (SOLO IMAGEN COMPLETA) -->
        <?php if (!empty($banners)): ?>
            <div class="rotating-banner-wrapper" id="promoCarousel">
                <?php foreach ($banners as $idx => $b):
                    $urlBanner = !empty($b['restaurante_slug']) ? '/restaurante/' . urlencode($b['restaurante_slug']) : '/detalle.php?id=' . $b['restaurante_id'];
                ?>
                    <a href="<?= $urlBanner ?>" class="banner-slide <?= $idx === 0 ? 'active' : '' ?>">
                        <img src="/<?= htmlspecialchars(ltrim($b['imagen_banner'], '/')) ?>" alt="<?= htmlspecialchars($b['titulo']) ?>">
                    </a>
                <?php endforeach; ?>

                <?php if (count($banners) > 1): ?>
                    <button type="button" class="banner-ctrl prev" id="prevBanner" aria-label="Anterior">‹</button>
                    <button type="button" class="banner-ctrl next" id="nextBanner" aria-label="Siguiente">›</button>
                    <div class="banner-dots" id="bannerDots">
                        <?php foreach ($banners as $idx => $b): ?>
                            <button type="button" class="dot <?= $idx === 0 ? 'active' : '' ?>" data-slide="<?= $idx ?>"></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- SECCIÓN DE MAPA EN INICIO -->
        <div class="home-map-section">
            <div class="section-header-clean">
                <div>
                    <h2>Explora en el Mapa</h2>
                    <p class="section-subtitle">Ubica los restaurantes registrados en Durango.</p>
                </div>
                <div class="header-controls">
                    <div class="home-map-pills">
                        <button type="button" class="map-city-btn active" data-lat="24.0277" data-lng="-104.6532"
                            data-zoom="12">Todo Durango</button>
                        <button type="button" class="map-city-btn" data-lat="24.0245" data-lng="-104.6690"
                            data-zoom="14">Centro</button>
                        <button type="button" class="map-city-btn" data-lat="24.0410" data-lng="-104.6420"
                            data-zoom="14">Zona Norte</button>
                        <button type="button" class="map-city-btn" data-lat="24.0120" data-lng="-104.6380"
                            data-zoom="14">Zona Sur</button>
                    </div>
                    <a href="/mapa" class="btn-pill-gold">Abrir mapa completo</a>
                </div>
            </div>

            <div class="home-map-card">
                <div id="homedurangoMap"></div>
            </div>
        </div>

        <!-- BANNER DE REGISTRO PARA RESTAURANTEROS -->
        <div class="owner-cta-banner">
            <div class="owner-cta-text">
                <span class="banner-kicker">IMPULSA TU NEGOCIO LOCAL</span>
                <h2>¿Tienes un restaurante en <span class="text-gold">Durango?</span></h2>
                <p>Forma parte del directorio gastronómico digital de referencia en Durango y llega a miles de personas buscando dónde comer hoy.</p>
            </div>
            <div class="owner-cta-actions">
                <a href="https://wa.me/528701709067?text=Hola,%20quiero%20registrar%20mi%20restaurante%20en%20Restaurantes%20Durango"
                    target="_blank" class="btn-pill-gold-lg">Registrar mi restaurante</a>
            </div>
        </div>

    </div>
</section>

<!-- Leaflet CSS y JS para el mapa del inicio -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const mapContainer = document.getElementById('homedurangoMap');
        if (!mapContainer) return;

        const homeMap = L.map('homedurangoMap', {
            scrollWheelZoom: false
        }).setView([24.0277, -104.6532], 12);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(homeMap);

        const goldPin = L.divIcon({
            className: 'custom-gold-pin',
            html: '<div class="pin-dot">📍</div>',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -30]
        });

        const puntosInicio = <?= json_encode($puntosMapa, JSON_UNESCAPED_UNICODE) ?>;

        puntosInicio.forEach(p => {
            const urlRest = p.slug ? `/restaurante/${encodeURIComponent(p.slug)}` : `/detalle.php?id=${p.id}`;
            const imgRest = p.imagen_principal.startsWith('http') ? p.imagen_principal : '/' + p.imagen_principal.replace(/^\/+/, '');
            L.marker([parseFloat(p.latitud), parseFloat(p.longitud)], {
                    icon: goldPin
                })
                .addTo(homeMap)
                .bindPopup(`
                <div class="map-popup-card">
                    <img src="${imgRest}" alt="${p.nombre}">
                    <h4>${p.nombre}</h4>
                    <p>${p.categoria_nombre} • ${p.ciudad}</p>
                    <a href="${urlRest}">Ver Restaurante</a>
                </div>
            `);
        });

        document.querySelectorAll('.map-city-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.map-city-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');

                const lat = parseFloat(btn.dataset.lat);
                const lng = parseFloat(btn.dataset.lng);
                const zoom = parseInt(btn.dataset.zoom, 10);
                homeMap.flyTo([lat, lng], zoom);
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
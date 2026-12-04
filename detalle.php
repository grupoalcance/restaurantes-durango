<?php
require_once 'config/conexion.php';

$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if ($slug !== '') {
    $stmt = $pdo->prepare("
        SELECT r.*, c.nombre AS categoria_nombre 
        FROM restaurantes r 
        INNER JOIN categorias c ON r.categoria_id = c.id 
        WHERE r.slug = ? AND r.estado = 'Publicado' 
        LIMIT 1
    ");
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare("
        SELECT r.*, c.nombre AS categoria_nombre 
        FROM restaurantes r 
        INNER JOIN categorias c ON r.categoria_id = c.id 
        WHERE r.id = ? AND r.estado = 'Publicado' 
        LIMIT 1
    ");
    $stmt->execute([$id]);
}

$rest = $stmt->fetch();

if (!$rest) {
    header('Location: /restaurantes');
    exit;
}

$id = (int) $rest['id'];

$stmtPromos = $pdo->prepare("SELECT * FROM promociones WHERE restaurante_id = ? AND activa = 1 ORDER BY id DESC");
$stmtPromos->execute([$id]);
$promociones = $stmtPromos->fetchAll();

$stmtSimilares = $pdo->prepare("
    SELECT r.id, r.slug, r.nombre, r.ciudad, r.precio, r.logo, r.imagen_principal, c.nombre AS categoria_nombre
    FROM restaurantes r
    INNER JOIN categorias c ON r.categoria_id = c.id
    WHERE r.estado = 'Publicado' AND r.id != ? AND (r.categoria_id = ? OR r.ciudad = ?)
    ORDER BY r.destacado DESC, RAND()
    LIMIT 3
");
$stmtSimilares->execute([$id, $rest['categoria_id'], $rest['ciudad']]);
$similares = $stmtSimilares->fetchAll();

$servicios = !empty($rest['servicios']) ? array_map('trim', explode(',', $rest['servicios'])) : [];

$normalizarRuta = function ($ruta) {
    if (empty($ruta)) return '';
    return str_starts_with($ruta, 'http') ? $ruta : ('/' . ltrim($ruta, '/'));
};

$portadaImg = $normalizarRuta($rest['imagen_principal']);
$logoImg    = !empty($rest['logo']) ? $normalizarRuta($rest['logo']) : $portadaImg;

$galeriaRaw = !empty($rest['galeria']) ? (json_decode($rest['galeria'], true) ?: []) : [];
if (empty($galeriaRaw)) {
    $galeriaRaw = array_values(array_filter([$rest['imagen_2'] ?? '', $rest['imagen_3'] ?? '']));
}
$galeria = array_map($normalizarRuta, $galeriaRaw);

$menuHojasRaw = !empty($rest['menu_imagenes']) ? (json_decode($rest['menu_imagenes'], true) ?: []) : [];
$menuHojas    = array_map($normalizarRuta, $menuHojasRaw);
$tieneMenu    = !empty($menuHojas);

$lat = (float) $rest['latitud'];
$lng = (float) $rest['longitud'];
$bbox = ($lng - 0.008) . '%2C' . ($lat - 0.006) . '%2C' . ($lng + 0.008) . '%2C' . ($lat + 0.006);

$mapsLink = !empty($rest['google_maps_url'])
    ? $rest['google_maps_url']
    : "https://www.google.com/maps/search/?api=1&query={$lat},{$lng}";

$protocoloOg = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseOg = $protocoloOg . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$pageTitle = $rest['nombre'] . ' en ' . $rest['ciudad'] . ' | Restaurantes durango';
$descLimpia = trim(preg_replace('/\s+/', ' ', $rest['descripcion'] ?: ($rest['categoria_nombre'] . ' en ' . $rest['ciudad'] . '. Consulta menú, horarios y ubicación.')));
$pageDescription = mb_substr($descLimpia, 0, 155);
$pageImage = str_starts_with($portadaImg, 'http') ? $portadaImg : ($baseOg . $portadaImg);

include 'includes/header.php';
?>

<style>
    .detail-hero-wrap {
        position: relative;
        margin-bottom: 1.75rem;
    }

    .detail-hero-banner {
        position: relative;
        width: 100%;
        height: 360px;
        border-radius: 22px;
        background-size: cover;
        background-position: center;
        overflow: hidden;
        box-shadow: 0 14px 34px rgba(0, 0, 0, 0.14);
    }

    .detail-hero-banner::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.15) 55%, rgba(0, 0, 0, 0.2) 100%);
    }

    .detail-hero-badges {
        position: absolute;
        top: 20px;
        left: 20px;
        z-index: 2;
        display: flex;
        gap: 10px;
    }

    .detail-header-card {
        position: relative;
        z-index: 3;
        margin-top: -55px;
        background: #ffffff;
        border-radius: 18px;
        padding: 1.5rem 1.75rem;
        box-shadow: 0 10px 28px rgba(0, 0, 0, 0.07);
        border: 1px solid #E4E4E7;
    }

    .detail-logo {
        width: 88px !important;
        height: 88px !important;
        border: 4px solid #ffffff;
        background-color: #ffffff;
        background-size: cover;
        background-position: center;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
    }

    .detail-sidebar {
        position: sticky;
        top: 90px;
        align-self: start;
    }

    .detail-section-box {
        margin-top: 1.5rem;
        background: #fff;
        padding: 1.75rem;
        border-radius: 18px;
        border: 1px solid #E4E4E7;
    }

    .section-box-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .section-box-top h3 {
        margin: 0;
        font-size: 1.15rem;
    }

    .mosaic-gallery-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .mosaic-item {
        position: relative;
        aspect-ratio: 1 / 1;
        border-radius: 12px;
        overflow: hidden;
        cursor: pointer;
        background: #18181B;
        border: 1px solid #E4E4E7;
    }

    .mosaic-menu-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }

    .mosaic-menu-item {
        position: relative;
        aspect-ratio: 3 / 4;
        border-radius: 12px;
        overflow: hidden;
        cursor: zoom-in;
        background: #FAF8F5;
        border: 1px solid #E4E4E7;
    }

    .mosaic-item img,
    .mosaic-menu-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.3s ease;
    }

    .mosaic-item:hover img,
    .mosaic-menu-item:hover img {
        transform: scale(1.04);
    }

    .sheet-label-pill {
        position: absolute;
        bottom: 10px;
        left: 10px;
        background: rgba(24, 24, 27, 0.82);
        color: #fff;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }

    .mosaic-more-overlay {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, 0.68);
        backdrop-filter: blur(2px);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 1.25rem;
        font-weight: 800;
    }

    .mini-carousel {
        position: relative;
        overflow: hidden;
        border-radius: 14px;
    }

    .mini-carousel-track {
        display: flex;
        transition: transform 0.4s ease;
    }

    .mini-carousel-slide {
        min-width: 100%;
        box-sizing: border-box;
    }

    .promo-carousel-card {
        display: flex;
        flex-direction: column;
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-radius: 14px;
        overflow: hidden;
    }

    .promo-carousel-img-wrap {
        width: 100%;
        background: #18181B;
        cursor: zoom-in;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .promo-carousel-img-wrap img {
        width: 100%;
        max-height: 380px;
        object-fit: contain;
        display: block;
    }

    .promo-carousel-info {
        padding: 1.25rem 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .carousel-nav-btns {
        display: flex;
        gap: 6px;
        align-items: center;
    }

    .c-arrow {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        border: 1px solid #D4D4D8;
        background: #fff;
        font-size: 1.15rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: 0.2s;
    }

    .c-arrow:hover {
        background: #18181B;
        color: #fff;
        border-color: #18181B;
    }

    .social-icons-grid {
        display: flex;
        gap: 10px;
        margin-top: 0.75rem;
    }

    .social-icon-btn {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #F4F4F5;
        color: #18181B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        border: 1px solid #E4E4E7;
    }

    .social-icon-btn svg {
        width: 20px;
        height: 20px;
        fill: currentColor;
    }

    .social-icon-btn.fb:hover {
        background: #1877F2;
        color: #fff;
        border-color: #1877F2;
        transform: translateY(-2px);
    }

    .social-icon-btn.ig:hover {
        background: #E4405F;
        color: #fff;
        border-color: #E4405F;
        transform: translateY(-2px);
    }

    .social-icon-btn.tt:hover {
        background: #000000;
        color: #fff;
        border-color: #000000;
        transform: translateY(-2px);
    }

    .similar-section {
        margin-top: 3rem;
        padding-top: 2rem;
        border-top: 1px solid #E4E4E7;
    }

    .similar-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1.25rem;
        margin-top: 1rem;
    }

    .lightbox-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.92);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    .lightbox-modal.open {
        display: flex;
    }

    .lightbox-modal img {
        max-width: 90%;
        max-height: 85vh;
        border-radius: 12px;
    }

    .lightbox-close {
        position: absolute;
        top: 20px;
        right: 26px;
        background: #fff;
        color: #18181B;
        border: none;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        font-size: 1.2rem;
        font-weight: 800;
        cursor: pointer;
        z-index: 10002;
    }

    .lightbox-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255, 255, 255, 0.92);
        color: #18181B;
        border: none;
        width: 46px;
        height: 46px;
        border-radius: 50%;
        font-size: 1.5rem;
        font-weight: 800;
        cursor: pointer;
        z-index: 10001;
    }

    .lightbox-nav:hover {
        background: #EAB308;
    }

    .lightbox-nav.prev {
        left: 20px;
    }

    .lightbox-nav.next {
        right: 20px;
    }

    .lightbox-counter {
        position: absolute;
        bottom: 20px;
        background: rgba(0, 0, 0, 0.75);
        color: #fff;
        padding: 6px 16px;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .detail-hero-banner {
            height: 230px;
        }

        .detail-header-card {
            margin-top: -35px;
            padding: 1.25rem;
        }

        .detail-sidebar {
            position: static;
        }

        .mosaic-gallery-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .mosaic-menu-grid {
            grid-template-columns: 1fr;
        }

        .similar-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="detail-page">
    <div class="container">

        <nav class="breadcrumb">
            <a href="/">Inicio</a> /
            <a href="/restaurantes">Restaurantes</a> /
            <span><?= htmlspecialchars($rest['nombre']) ?></span>
        </nav>

        <!-- BANNER SUPERIOR -->
        <div class="detail-hero-wrap">
            <div class="detail-hero-banner" style="background-image: url('<?= htmlspecialchars($portadaImg) ?>');">
                <div class="detail-hero-badges">
                    <?php if ($rest['destacado']): ?>
                        <span class="badge-featured">⭐ Restaurante Destacado</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="detail-layout">

            <!-- COLUMNA IZQUIERDA PRINCIPAL -->
            <div class="detail-main">
                <!-- TARJETA PRINCIPAL -->
                <div class="detail-header-card">
                    <div class="detail-identity">
                        <div class="detail-logo" style="background-image: url('<?= htmlspecialchars($logoImg) ?>');">
                        </div>
                        <div>
                            <div class="detail-tags">
                                <span class="cat-pill"><?= htmlspecialchars($rest['categoria_nombre']) ?></span>
                                <span class="dot-sep">•</span>
                                <span class="city-label"><?= htmlspecialchars($rest['tipo_restaurante'] ?? 'Familiar') ?></span>
                                <span class="dot-sep">•</span>
                                <span class="price-level"><?= htmlspecialchars($rest['precio']) ?></span>
                                <span class="dot-sep">•</span>
                                <span class="city-label"><?= htmlspecialchars($rest['ciudad']) ?></span>
                            </div>
                            <h1><?= htmlspecialchars($rest['nombre']) ?></h1>
                            <?php if (!empty($servicios)): ?>
                                <div class="amenities-row">
                                    <?php foreach ($servicios as $srv): ?>
                                        <span class="amenity-chip">✓ <?= htmlspecialchars($srv) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="detail-cta-row">
                        <button type="button" class="btn-gold" onclick="trackClic('menu'); abrirTabMenu()">📋 Ver Menú</button>
                        <?php if (!empty($rest['whatsapp'])): ?>
                            <a href="https://wa.me/<?= htmlspecialchars($rest['whatsapp']) ?>?text=Hola,%20los%20vi%20en%20Restaurantes%20durango"
                                target="_blank" onclick="trackClic('whatsapp')" class="btn-whatsapp">💬 WhatsApp</a>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($mapsLink) ?>" target="_blank" onclick="trackClic('maps')" class="btn-outline-dark">📍 Cómo
                            llegar</a>
                        <button type="button" class="btn-outline-dark" id="btnShareRest" onclick="trackClic('compartir'); compartirLugar()">🔗
                            Compartir</button>
                    </div>
                </div>

                <!-- PESTAÑAS: DESCRIPCIÓN Y MENÚ -->
                <div class="detail-tabs-card" id="seccionTabs">
                    <div class="tabs-nav" id="detailTabs">
                        <button type="button" class="tab-btn active" data-tab="descripcion">Descripción</button>
                        <button type="button" class="tab-btn" data-tab="menu">
                            Menú <?= $tieneMenu ? '(' . count($menuHojas) . ')' : '' ?>
                        </button>
                    </div>

                    <div class="tab-panel active" id="tab-descripcion">
                        <h3>Acerca del restaurante</h3>
                        <p><?= nl2br(htmlspecialchars($rest['descripcion'] ?: 'Información gastronómica verificada en el directorio de Restaurantes durango.')) ?>
                        </p>

                        <div class="highlights-grid">
                            <div class="highlight-box">
                                <strong>Especialidad de la casa</strong>
                                <span><?= htmlspecialchars($rest['especialidad'] ?: 'Platillos tradicionales de la región') ?></span>
                            </div>
                            <div class="highlight-box">
                                <strong>Servicios disponibles</strong>
                                <span><?= htmlspecialchars($rest['servicios'] ?: 'Servicio en comedor y para llevar') ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="tab-panel" id="tab-menu">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                            <h3 style="margin:0;">Carta / Menú</h3>
                            <?php if ($tieneMenu): ?>
                                <span style="font-size:0.82rem; color:#71717A;">Toca cualquier hoja para ampliar</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($tieneMenu): ?>
                            <div class="mosaic-menu-grid">
                                <?php foreach ($menuHojas as $idx => $hoja): ?>
                                    <div class="mosaic-menu-item"
                                        onclick="abrirListaLightbox(menuListaCompleta, <?= $idx ?>, 'Hoja')">
                                        <img src="<?= htmlspecialchars($hoja) ?>" alt="Menú hoja <?= $idx + 1 ?>"
                                            loading="lazy">
                                        <span class="sheet-label-pill">Hoja <?= $idx + 1 ?> de <?= count($menuHojas) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color:#71717A;">Este restaurante aún no ha subido las imágenes de su menú. Puedes
                                solicitarlo por WhatsApp.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- SECCIÓN SEPARADA 1: GALERÍA MOSAICO -->
                <?php if (!empty($galeria)):
                    $totalFotos = count($galeria);
                    $limiteVisible = 6;
                    $fotosMostradas = array_slice($galeria, 0, $limiteVisible);
                    $restantes = $totalFotos - $limiteVisible;
                ?>
                    <div class="detail-section-box">
                        <div class="section-box-top">
                            <h3>Conoce el restaurante</h3>
                            <?php if ($totalFotos > $limiteVisible): ?>
                                <button type="button" class="btn-outline-dark" style="padding:6px 14px; font-size:0.84rem;"
                                    onclick="abrirListaLightbox(galeriaCompleta, 0, 'Foto')">
                                    Ver fotos
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="mosaic-gallery-grid">
                            <?php foreach ($fotosMostradas as $idx => $foto):
                                $esUltimaConMas = ($idx === $limiteVisible - 1 && $restantes > 0);
                            ?>
                                <div class="mosaic-item" onclick="abrirListaLightbox(galeriaCompleta, <?= $idx ?>, 'Foto')">
                                    <img src="<?= htmlspecialchars($foto) ?>"
                                        alt="Foto <?= $idx + 1 ?> de <?= htmlspecialchars($rest['nombre']) ?>" loading="lazy">
                                    <?php if ($esUltimaConMas): ?>
                                        <div class="mosaic-more-overlay">
                                            <span>+<?= $restantes ?> fotos</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- COLUMNA DERECHA STICKY -->
            <aside class="detail-sidebar">
                <div class="sidebar-card">
                    <h3>Ubicación</h3>
                    <div class="map-placeholder">
                        <iframe
                            src="https://www.openstreetmap.org/export/embed.html?bbox=<?= $bbox ?>&layer=mapnik&marker=<?= $lat ?>%2C<?= $lng ?>"
                            loading="lazy" title="Mapa de ubicación">
                        </iframe>
                    </div>
                    <p class="sidebar-address">📍 <?= htmlspecialchars($rest['direccion']) ?></p>
                    <a href="<?= htmlspecialchars($mapsLink) ?>" target="_blank" onclick="trackClic('maps')" class="btn-dark-full">Ver en Google
                        Maps</a>
                </div>

                <div class="sidebar-card">
                    <h3>Horarios de atención</h3>
                    <ul class="hours-list">
                        <li>
                            <span>Lunes - Jueves</span>
                            <strong><?= htmlspecialchars($rest['horario_semana'] ?: 'Consultar') ?></strong>
                        </li>
                        <li>
                            <span>Viernes - Sábado</span>
                            <strong><?= htmlspecialchars($rest['horario_finde'] ?: 'Consultar') ?></strong>
                        </li>
                        <li>
                            <span>Domingo</span>
                            <strong><?= htmlspecialchars($rest['horario_domingo'] ?: 'Consultar') ?></strong>
                        </li>
                    </ul>
                </div>

                <div class="sidebar-card">
                    <h3>Contacto y Redes</h3>
                    <?php if (!empty($rest['telefono'])): ?>
                        <p class="sidebar-phone">📞 <?= htmlspecialchars($rest['telefono']) ?></p>
                    <?php endif; ?>

                    <div class="social-icons-grid">
                        <?php if (!empty($rest['facebook'])): ?>
                            <a href="<?= htmlspecialchars($rest['facebook']) ?>" target="_blank" class="social-icon-btn fb"
                                title="Facebook" aria-label="Facebook">
                                <svg viewBox="0 0 24 24">
                                    <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z" />
                                </svg>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($rest['instagram'])): ?>
                            <a href="<?= htmlspecialchars($rest['instagram']) ?>" target="_blank" class="social-icon-btn ig"
                                title="Instagram" aria-label="Instagram">
                                <svg viewBox="0 0 24 24">
                                    <path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z" />
                                </svg>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($rest['tiktok'])): ?>
                            <a href="<?= htmlspecialchars($rest['tiktok']) ?>" target="_blank" class="social-icon-btn tt"
                                title="TikTok" aria-label="TikTok">
                                <svg viewBox="0 0 24 24">
                                    <path d="M16.6 5.82s.51.5 0 0A4.278 4.278 0 0 1 15.54 3h-3.09v12.4a2.592 2.592 0 0 1-2.59 2.5c-1.42 0-2.6-1.16-2.6-2.6 0-1.72 1.66-3.01 3.37-2.48V9.66c-3.45-.46-6.47 2.22-6.47 5.64 0 3.33 2.76 5.7 5.69 5.7 3.14 0 5.69-2.55 5.69-5.7V9.01a7.35 7.35 0 0 0 4.3 1.38V7.3s-1.88.09-3.24-1.48z" />
                                </svg>
                            </a>
                        <?php endif; ?>

                        <?php if (empty($rest['facebook']) && empty($rest['instagram']) && empty($rest['tiktok'])): ?>
                            <span style="font-size:0.84rem; color:#71717A;">Redes sociales disponibles vía WhatsApp.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>

        </div>

        <!-- SECCIÓN SEPARADA 2: PROMOCIONES (ANCHO COMPLETO) -->
        <div class="detail-section-box">
            <div class="section-box-top">
                <h3>Promociones y Cupones (<?= count($promociones) ?>)</h3>
                <?php if (count($promociones) > 1): ?>
                    <div class="carousel-nav-btns">
                        <button type="button" class="c-arrow"
                            onclick="moverCarrusel('promoTrack', -1, <?= count($promociones) ?>)">‹</button>
                        <button type="button" class="c-arrow"
                            onclick="moverCarrusel('promoTrack', 1, <?= count($promociones) ?>)">›</button>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($promociones)): ?>
                <p style="color:#71717A; margin:0; font-size:0.92rem;">
                    Este restaurante no tiene cupones vigentes hoy. Consulta otras ofertas de La durango en
                    <a href="/promociones" style="color:#D9A300; font-weight:700;">Promociones Activas</a>.
                </p>
            <?php else: ?>
                <div class="mini-carousel">
                    <div class="mini-carousel-track" id="promoTrack" data-index="0">
                        <?php foreach ($promociones as $pr):
                            $imgPromo = !empty($pr['imagen_banner']) ? $normalizarRuta($pr['imagen_banner']) : $portadaImg;
                        ?>
                            <div class="mini-carousel-slide">
                                <div class="promo-carousel-card">
                                    <div class="promo-carousel-img-wrap"
                                        onclick="abrirListaLightbox([<?= htmlspecialchars(json_encode($imgPromo), ENT_QUOTES) ?>], 0, 'Promoción')">
                                        <img src="<?= htmlspecialchars($imgPromo) ?>"
                                            alt="<?= htmlspecialchars($pr['titulo']) ?>">
                                    </div>
                                    <div class="promo-carousel-info">
                                        <div>
                                            <?php if (!empty($pr['etiqueta_descuento'])): ?>
                                                <span class="promo-badge"><?= htmlspecialchars($pr['etiqueta_descuento']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($pr['titulo'])): ?>
                                                <h4 style="margin:6px 0 4px;"><?= htmlspecialchars($pr['titulo']) ?></h4>
                                            <?php endif; ?>
                                            <?php if (!empty($pr['descripcion'])): ?>
                                                <p style="font-size:0.9rem; color:#52525B; margin:0;">
                                                    <?= nl2br(htmlspecialchars($pr['descripcion'])) ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-top:4px; padding-top:8px; border-top:1px solid #FDE68A;">
                                            <?php if (!empty($pr['codigo'])): ?>
                                                <span style="font-size:0.85rem; font-weight:700;">Código:
                                                    <code><?= htmlspecialchars($pr['codigo']) ?></code></span>
                                            <?php endif; ?>
                                            <small style="color:#78350F;">⏳
                                                <?= htmlspecialchars($pr['vigencia'] ?: 'Vigencia limitada') ?></small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- RESTAURANTES SIMILARES -->
        <?php if (!empty($similares)): ?>
            <div class="similar-section">
                <h2>También te puede interesar</h2>
                <div class="similar-grid">
                    <?php foreach ($similares as $sim):
                        $logoSim = !empty($sim['logo']) ? $normalizarRuta($sim['logo']) : $normalizarRuta($sim['imagen_principal']);
                        $urlSim  = !empty($sim['slug']) ? '/restaurante/' . urlencode($sim['slug']) : '/detalle.php?id=' . $sim['id'];
                    ?>
                        <article class="clean-card">
                            <div class="clean-thumb"
                                style="background-image: url('<?= htmlspecialchars($logoSim) ?>'); background-size: cover; background-position: center;"></div>
                            <div class="clean-body">
                                <h3><?= htmlspecialchars($sim['nombre']) ?></h3>
                                <p class="clean-desc"><?= htmlspecialchars($sim['categoria_nombre']) ?> •
                                    <?= htmlspecialchars($sim['ciudad']) ?>
                                </p>
                                <div class="clean-footer">
                                    <span class="clean-price"><?= htmlspecialchars($sim['precio']) ?></span>
                                    <a href="<?= $urlSim ?>" class="btn-pill-gold">Ver</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- LIGHTBOX NAVEGABLE -->
<div class="lightbox-modal" id="lightboxModal" onclick="if(event.target === this) cerrarLightbox()">
    <button type="button" class="lightbox-close" onclick="cerrarLightbox()">✕</button>
    <button type="button" class="lightbox-nav prev" id="lbPrevBtn" onclick="navegarLightbox(-1)">‹</button>
    <img id="lightboxImg" src="" alt="Vista ampliada">
    <button type="button" class="lightbox-nav next" id="lbNextBtn" onclick="navegarLightbox(1)">›</button>
    <div class="lightbox-counter" id="lbCounter"></div>
</div>

<script>
    const galeriaCompleta = <?= json_encode($galeria, JSON_UNESCAPED_UNICODE) ?>;
    const menuListaCompleta = <?= json_encode($menuHojas, JSON_UNESCAPED_UNICODE) ?>;
    let lbListaActual = [];
    let lbIndex = 0;
    let lbEtiqueta = 'Foto';

    function trackClic(tipo) {
        const payload = JSON.stringify({
            restaurante_id: <?= (int)$rest['id'] ?>,
            tipo: tipo
        });
        if (navigator.sendBeacon) {
            navigator.sendBeacon('/api/registrar_clic.php', payload);
        } else {
            fetch('/api/registrar_clic.php', {
                method: 'POST',
                body: payload,
                keepalive: true
            });
        }
    }

    document.querySelectorAll('#detailTabs .tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#detailTabs .tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));

            btn.classList.add('active');
            document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
        });
    });

    function abrirTabMenu() {
        const btnMenu = document.querySelector('#detailTabs .tab-btn[data-tab="menu"]');
        if (btnMenu) {
            btnMenu.click();
            document.getElementById('seccionTabs').scrollIntoView({
                behavior: 'smooth'
            });
        }
    }

    function moverCarrusel(trackId, dir, total) {
        const track = document.getElementById(trackId);
        if (!track || total <= 1) return;
        let index = parseInt(track.dataset.index || '0', 10);
        index = (index + dir + total) % total;
        track.dataset.index = index;
        track.style.transform = `translateX(-${index * 100}%)`;
    }

    function abrirListaLightbox(lista, idx, etiqueta = 'Foto') {
        if (!lista || !lista.length) return;
        lbListaActual = lista;
        lbIndex = idx;
        lbEtiqueta = etiqueta;
        actualizarLightbox();
        document.getElementById('lightboxModal').classList.add('open');
    }

    function navegarLightbox(dir) {
        if (!lbListaActual.length) return;
        lbIndex = (lbIndex + dir + lbListaActual.length) % lbListaActual.length;
        actualizarLightbox();
    }

    function actualizarLightbox() {
        document.getElementById('lightboxImg').src = lbListaActual[lbIndex];
        document.getElementById('lbPrevBtn').style.display = lbListaActual.length > 1 ? 'block' : 'none';
        document.getElementById('lbNextBtn').style.display = lbListaActual.length > 1 ? 'block' : 'none';
        const counter = document.getElementById('lbCounter');
        counter.style.display = lbListaActual.length > 1 ? 'block' : 'none';
        counter.textContent = `${lbEtiqueta} ${lbIndex + 1} de ${lbListaActual.length}`;
    }

    function cerrarLightbox() {
        document.getElementById('lightboxModal').classList.remove('open');
    }

    document.addEventListener('keydown', (e) => {
        const modal = document.getElementById('lightboxModal');
        if (!modal.classList.contains('open')) return;
        if (e.key === 'Escape') cerrarLightbox();
        if (e.key === 'ArrowRight' && lbListaActual.length > 1) navegarLightbox(1);
        if (e.key === 'ArrowLeft' && lbListaActual.length > 1) navegarLightbox(-1);
    });

    function compartirLugar() {
        const url = window.location.href;
        const titulo = <?= json_encode($rest['nombre'] . ' | Restaurantes durango') ?>;
        if (navigator.share) {
            navigator.share({
                title: titulo,
                url: url
            });
        } else {
            navigator.clipboard.writeText(url).then(() => {
                const btn = document.getElementById('btnShareRest');
                btn.textContent = '✅ Enlace copiado';
                setTimeout(() => btn.textContent = '🔗 Compartir', 2000);
            });
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
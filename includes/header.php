<?php
$pagina_actual = basename($_SERVER['PHP_SELF']);

$protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dominioBase = $protocolo . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$urlActual = $dominioBase . ($_SERVER['REQUEST_URI'] ?? '/');

$metaTitle = $pageTitle ?? 'Restaurantes Durango | Directorio Gastronómico en Durango';
$metaDesc  = $pageDescription ?? 'Descubre los mejores restaurantes, menús, ubicaciones y promociones activas en Durango.';
$metaImage = $pageImage ?? ($dominioBase . '/assets/img/restaurantedurango.png');
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($metaTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($metaDesc) ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/assets/img/icon.png">
    <link rel="apple-touch-icon" href="/assets/img/icon.png">

    <!-- Open Graph para WhatsApp y Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Restaurantes Durango">
    <meta property="og:url" content="<?= htmlspecialchars($urlActual) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($metaTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($metaImage) ?>">

    <!-- Tarjeta para X / Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($metaTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($metaDesc) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($metaImage) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/styles.css?v=<?= time() ?>">
</head>

<body>

    <header class="navbar">
        <div class="container nav-container">
            <!-- Logo -->
            <div class="nav-left">
                <a href="/" class="logo">
                    <img src="/assets/img/restaurantedurango.png" alt="Restaurantes Durango" class="logo-img">
                </a>
            </div>

            <!-- Enlaces principales -->
            <nav class="nav-links" id="navLinks">
                <a href="/" class="<?= $pagina_actual == 'index.php' ? 'active' : '' ?>">Inicio</a>
                <a href="/restaurantes" class="<?= ($pagina_actual == 'restaurantes.php' || $pagina_actual == 'detalle.php') ? 'active' : '' ?>">Restaurantes</a>
                <a href="/categorias" class="<?= $pagina_actual == 'categorias.php' ? 'active' : '' ?>">Categorías</a>
                <a href="/promociones" class="<?= $pagina_actual == 'promociones.php' ? 'active' : '' ?>">Promociones</a>
                <a href="/mapa" class="<?= $pagina_actual == 'mapa.php' ? 'active' : '' ?>">Mapa</a>
            </nav>

            <!-- Botón menú móvil -->
            <div class="nav-right">
                <button class="menu-toggle" id="menuToggle" aria-label="Menú">☰</button>
            </div>
        </div>
    </header>
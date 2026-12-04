<?php
require_once 'auth.php';
require_once '../config/conexion.php';

$mensaje = '';

function generarSlugUnico(PDO $pdo, string $nombre, int $excluirId = 0): string
{
    $texto = mb_strtolower(trim($nombre), 'UTF-8');
    $reemplazos = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u'];
    $texto = strtr($texto, $reemplazos);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    $slugBase = trim($texto, '-') ?: 'restaurante';

    $slugFinal = $slugBase;
    $contador = 2;

    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM restaurantes WHERE slug = ? AND id != ? LIMIT 1");
        $stmt->execute([$slugFinal, $excluirId]);
        if (!$stmt->fetch()) {
            break;
        }
        $slugFinal = $slugBase . '-' . $contador;
        $contador++;
    }

    return $slugFinal;
}

function optimizarYGuardarImagen(string $tmpPath, string $destinoSinExt, int $maxAncho = 1400, int $calidad = 82): ?string
{
    $info = @getimagesize($tmpPath);
    if (!$info) return null;

    [$ancho, $alto, $tipo] = $info;

    switch ($tipo) {
        case IMAGETYPE_JPEG:
            $img = @imagecreatefromjpeg($tmpPath);
            break;
        case IMAGETYPE_PNG:
            $img = @imagecreatefrompng($tmpPath);
            break;
        case IMAGETYPE_WEBP:
            $img = @imagecreatefromwebp($tmpPath);
            break;
        default:
            return null;
    }

    if (!$img) return null;

    if ($ancho > $maxAncho) {
        $nuevoAncho = $maxAncho;
        $nuevoAlto  = (int)round(($alto * $maxAncho) / $ancho);
        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
        imagedestroy($img);
        $img = $lienzo;
    }

    if (function_exists('imagewebp')) {
        $rutaFinal = $destinoSinExt . '.webp';
        imagewebp($img, $rutaFinal, $calidad);
    } else {
        $rutaFinal = $destinoSinExt . '.jpg';
        imagejpeg($img, $rutaFinal, $calidad);
    }

    imagedestroy($img);
    return basename($rutaFinal);
}

function subirArchivo($archivo, $ruta_actual = '', $prefijo = 'rest', $permitidas = ['jpg', 'jpeg', 'png', 'webp'])
{
    if (!isset($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
        return $ruta_actual;
    }

    $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $permitidas)) {
        return $ruta_actual;
    }

    if (!is_dir('../uploads')) {
        mkdir('../uploads', 0755, true);
    }

    $baseNombre = $prefijo . '_' . time() . '_' . rand(100, 999);

    if ($ext === 'pdf') {
        $nombrePdf = $baseNombre . '.pdf';
        if (move_uploaded_file($archivo['tmp_name'], '../uploads/' . $nombrePdf)) {
            if ($ruta_actual && str_starts_with($ruta_actual, 'uploads/') && file_exists('../' . $ruta_actual)) {
                unlink('../' . $ruta_actual);
            }
            return 'uploads/' . $nombrePdf;
        }
        return $ruta_actual;
    }

    $archivoGuardado = optimizarYGuardarImagen($archivo['tmp_name'], '../uploads/' . $baseNombre);
    if ($archivoGuardado) {
        if ($ruta_actual && str_starts_with($ruta_actual, 'uploads/') && file_exists('../' . $ruta_actual)) {
            unlink('../' . $ruta_actual);
        }
        return 'uploads/' . $archivoGuardado;
    }

    return $ruta_actual;
}

function subirMultiplesImagenes($archivos, $prefijo = 'gal')
{
    $rutas = [];
    if (!isset($archivos['name']) || !is_array($archivos['name'])) {
        return $rutas;
    }

    if (!is_dir('../uploads')) {
        mkdir('../uploads', 0755, true);
    }

    $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
    $total = count($archivos['name']);

    for ($i = 0; $i < $total; $i++) {
        if ($archivos['error'][$i] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($archivos['name'][$i], PATHINFO_EXTENSION));
            if (in_array($ext, $permitidas)) {
                $baseNombre = str_replace('.', '', $prefijo . '_' . uniqid('', true) . '_' . $i);
                $archivoGuardado = optimizarYGuardarImagen($archivos['tmp_name'][$i], '../uploads/' . $baseNombre);
                if ($archivoGuardado) {
                    $rutas[] = 'uploads/' . $archivoGuardado;
                }
            }
        }
    }
    return $rutas;
}

// 1. ELIMINAR RESTAURANTE
if (isset($_GET['eliminar'])) {
    $id_eliminar = (int)$_GET['eliminar'];
    $stmt = $pdo->prepare("SELECT imagen_principal, logo, imagen_2, imagen_3, galeria, menu_archivo, menu_imagenes FROM restaurantes WHERE id = ?");
    $stmt->execute([$id_eliminar]);
    $rest = $stmt->fetch();

    if ($rest) {
        foreach (['imagen_principal', 'logo', 'imagen_2', 'imagen_3', 'menu_archivo'] as $col) {
            if (!empty($rest[$col]) && str_starts_with($rest[$col], 'uploads/') && file_exists('../' . $rest[$col])) {
                unlink('../' . $rest[$col]);
            }
        }
        foreach (['galeria', 'menu_imagenes'] as $jsonCol) {
            if (!empty($rest[$jsonCol])) {
                $lista = json_decode($rest[$jsonCol], true) ?: [];
                foreach ($lista as $archivo) {
                    if (str_starts_with($archivo, 'uploads/') && file_exists('../' . $archivo)) {
                        unlink('../' . $archivo);
                    }
                }
            }
        }
        $pdo->prepare("DELETE FROM restaurantes WHERE id = ?")->execute([$id_eliminar]);
        $mensaje = "Restaurante eliminado correctamente.";
    }
}

// 2. CREAR O ACTUALIZAR RESTAURANTE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $id               = (int)($_POST['id'] ?? 0);
    $nombre           = trim($_POST['nombre'] ?? '');
    $slug             = generarSlugUnico($pdo, $nombre, $id);
    $categoria_id     = (int)($_POST['categoria_id'] ?? 1);
    $tipo_restaurante = trim($_POST['tipo_restaurante'] ?? 'Familiar');
    $ciudad           = $_POST['ciudad'] ?? 'Torreón';
    $direccion        = trim($_POST['direccion'] ?? '');
    $google_maps_url  = trim($_POST['google_maps_url'] ?? '');
    $precio           = $_POST['precio'] ?? '$$';
    $descripcion      = trim($_POST['descripcion'] ?? '');
    $especialidad     = trim($_POST['especialidad'] ?? '');
    $servicios        = trim($_POST['servicios'] ?? '');
    $horario_semana   = trim($_POST['horario_semana'] ?? '12:00 pm - 11:00 pm');
    $horario_finde    = trim($_POST['horario_finde'] ?? '12:00 pm - 12:00 am');
    $horario_domingo  = trim($_POST['horario_domingo'] ?? '12:00 pm - 10:00 pm');
    $telefono         = trim($_POST['telefono'] ?? '');
    $whatsapp         = preg_replace('/[^0-9]/', '', $_POST['whatsapp'] ?? '');
    $facebook         = trim($_POST['facebook'] ?? '');
    $instagram        = trim($_POST['instagram'] ?? '');
    $tiktok           = trim($_POST['tiktok'] ?? '');
    $latitud          = (float)($_POST['latitud'] ?: 25.5428);
    $longitud         = (float)($_POST['longitud'] ?: -103.4068);
    $destacado        = isset($_POST['destacado']) ? 1 : 0;
    $estado           = isset($_POST['publicado']) ? 'Publicado' : 'Borrador';

    $img1_actual = $_POST['imagen_actual'] ?? 'assets/img/rest-1.jpg';
    $logo_actual = $_POST['logo_actual'] ?? '';
    $menu_actual = $_POST['menu_archivo_actual'] ?? '';

    $img1_final = subirArchivo($_FILES['imagen_principal'] ?? null, $img1_actual, 'portada');
    $logo_final = subirArchivo($_FILES['logo'] ?? null, $logo_actual, 'logo');
    $menu_final = subirArchivo($_FILES['menu_archivo'] ?? null, $menu_actual, 'menu_pdf', ['pdf']);

    $galeria_conservada = isset($_POST['galeria_existente']) && is_array($_POST['galeria_existente']) ? $_POST['galeria_existente'] : [];
    $galeria_previa     = json_decode($_POST['galeria_previa_json'] ?? '[]', true) ?: [];
    foreach ($galeria_previa as $foto_vieja) {
        if (!in_array($foto_vieja, $galeria_conservada) && str_starts_with($foto_vieja, 'uploads/') && file_exists('../' . $foto_vieja)) {
            unlink('../' . $foto_vieja);
        }
    }
    $nuevas_galeria = isset($_FILES['galeria']) ? subirMultiplesImagenes($_FILES['galeria'], 'gal') : [];
    $galeria_json   = json_encode(array_values(array_merge($galeria_conservada, $nuevas_galeria)), JSON_UNESCAPED_UNICODE);

    $menu_imgs_conservadas = isset($_POST['menu_imgs_existente']) && is_array($_POST['menu_imgs_existente']) ? $_POST['menu_imgs_existente'] : [];
    $menu_imgs_previas     = json_decode($_POST['menu_imgs_previas_json'] ?? '[]', true) ?: [];
    foreach ($menu_imgs_previas as $hoja_vieja) {
        if (!in_array($hoja_vieja, $menu_imgs_conservadas) && str_starts_with($hoja_vieja, 'uploads/') && file_exists('../' . $hoja_vieja)) {
            unlink('../' . $hoja_vieja);
        }
    }
    $nuevas_menu_imgs   = isset($_FILES['menu_imagenes']) ? subirMultiplesImagenes($_FILES['menu_imagenes'], 'carta') : [];
    $menu_imagenes_json = json_encode(array_values(array_merge($menu_imgs_conservadas, $nuevas_menu_imgs)), JSON_UNESCAPED_UNICODE);

    if ($id > 0) {
        $sql = "UPDATE restaurantes SET 
                nombre = ?, slug = ?, categoria_id = ?, tipo_restaurante = ?, ciudad = ?, direccion = ?, google_maps_url = ?, precio = ?, 
                descripcion = ?, especialidad = ?, servicios = ?, horario_semana = ?, 
                horario_finde = ?, horario_domingo = ?, telefono = ?, whatsapp = ?, 
                facebook = ?, instagram = ?, tiktok = ?, latitud = ?, longitud = ?, 
                imagen_principal = ?, logo = ?, galeria = ?, menu_archivo = ?, menu_imagenes = ?, destacado = ?, estado = ?
                WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $nombre,
            $slug,
            $categoria_id,
            $tipo_restaurante,
            $ciudad,
            $direccion,
            $google_maps_url,
            $precio,
            $descripcion,
            $especialidad,
            $servicios,
            $horario_semana,
            $horario_finde,
            $horario_domingo,
            $telefono,
            $whatsapp,
            $facebook,
            $instagram,
            $tiktok,
            $latitud,
            $longitud,
            $img1_final,
            $logo_final,
            $galeria_json,
            $menu_final,
            $menu_imagenes_json,
            $destacado,
            $estado,
            $id
        ]);
        $mensaje = "Restaurante actualizado correctamente.";
    } else {
        $sql = "INSERT INTO restaurantes 
                (nombre, slug, categoria_id, tipo_restaurante, ciudad, direccion, google_maps_url, precio, descripcion, especialidad, servicios, horario_semana, horario_finde, horario_domingo, telefono, whatsapp, facebook, instagram, tiktok, latitud, longitud, imagen_principal, logo, galeria, menu_archivo, menu_imagenes, destacado, estado) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $nombre,
            $slug,
            $categoria_id,
            $tipo_restaurante,
            $ciudad,
            $direccion,
            $google_maps_url,
            $precio,
            $descripcion,
            $especialidad,
            $servicios,
            $horario_semana,
            $horario_finde,
            $horario_domingo,
            $telefono,
            $whatsapp,
            $facebook,
            $instagram,
            $tiktok,
            $latitud,
            $longitud,
            $img1_final,
            $logo_final,
            $galeria_json,
            $menu_final,
            $menu_imagenes_json,
            $destacado,
            $estado
        ]);
        $mensaje = "Restaurante registrado con éxito.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    $mensaje = "⚠️ Error: Los archivos seleccionados pesan demasiado juntos. Intenta subir 2 o 3 imágenes por vez.";
}

$total_restaurantes = $pdo->query("SELECT COUNT(*) FROM restaurantes")->fetchColumn();
$total_destacados   = $pdo->query("SELECT COUNT(*) FROM restaurantes WHERE destacado = 1")->fetchColumn();
$total_promociones  = $pdo->query("SELECT COUNT(*) FROM promociones WHERE activa = 1")->fetchColumn();
$total_categorias   = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();

// Verificar si existe la tabla estadisticas_clics para mostrar métricas sin errores
$tieneStats = false;
try {
    $pdo->query("SELECT 1 FROM estadisticas_clics LIMIT 1");
    $tieneStats = true;
} catch (Exception $e) {
    $tieneStats = false;
}

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();
$sqlRest = $tieneStats
    ? "SELECT r.*, c.nombre AS categoria_nombre,
              (SELECT COUNT(*) FROM menu_platillos m WHERE m.restaurante_id = r.id) AS total_platillos,
              (SELECT COUNT(*) FROM estadisticas_clics ec WHERE ec.restaurante_id = r.id AND ec.tipo_evento = 'whatsapp') AS clics_wa,
              (SELECT COUNT(*) FROM estadisticas_clics ec WHERE ec.restaurante_id = r.id AND ec.tipo_evento = 'maps') AS clics_maps,
              (SELECT COUNT(*) FROM estadisticas_clics ec WHERE ec.restaurante_id = r.id AND ec.tipo_evento = 'menu') AS clics_menu
       FROM restaurantes r 
       INNER JOIN categorias c ON r.categoria_id = c.id 
       ORDER BY r.id DESC"
    : "SELECT r.*, c.nombre AS categoria_nombre,
              (SELECT COUNT(*) FROM menu_platillos m WHERE m.restaurante_id = r.id) AS total_platillos,
              0 AS clics_wa, 0 AS clics_maps, 0 AS clics_menu
       FROM restaurantes r 
       INNER JOIN categorias c ON r.categoria_id = c.id 
       ORDER BY r.id DESC";

$restaurantes = $pdo->query($sqlRest)->fetchAll();

$tipos_restaurante = [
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
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración | Restaurantes durango</title>
    <link rel="icon" type="image/png" href="../assets/img/icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        .modal-box {
            width: 95% !important;
            max-width: 840px !important;
            max-height: 90vh !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            box-sizing: border-box !important;
        }

        .form-grid-2,
        .form-grid-3 {
            display: grid;
            gap: 1rem;
            width: 100%;
        }

        .form-grid-2 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .form-grid-3 {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .modal-form input[type="text"],
        .modal-form input[type="tel"],
        .modal-form input[type="url"],
        .modal-form select,
        .modal-form textarea {
            width: 100%;
            box-sizing: border-box;
        }

        .file-upload-card {
            background: #F8FAFC;
            border: 1px dashed #CBD5E1;
            border-radius: 10px;
            padding: 10px 12px;
        }

        .file-upload-card input[type="file"] {
            width: 100%;
            font-size: 0.82rem;
            color: #334155;
        }

        .checkbox-row-clean {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: center;
            padding: 10px 0;
        }

        .checkbox-row-clean label {
            display: inline-flex !important;
            align-items: center;
            gap: 8px;
            margin: 0 !important;
            cursor: pointer;
            font-weight: 600;
            color: #18181B;
            width: auto !important;
        }

        .checkbox-row-clean input[type="checkbox"] {
            width: 18px !important;
            height: 18px !important;
            accent-color: #EAB308;
            margin: 0;
        }

        .existing-gallery-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 8px;
        }

        .existing-gal-item {
            position: relative;
            width: 72px;
            height: 72px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #CBD5E1;
        }

        .existing-gal-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .remove-gal-btn {
            position: absolute;
            top: 2px;
            right: 2px;
            background: rgba(220, 38, 38, 0.9);
            color: #fff;
            border: none;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 0.7rem;
            cursor: pointer;
            line-height: 1;
        }

        .stats-mini-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            font-size: 0.75rem;
        }

        .stat-chip {
            background: #F4F4F5;
            border: 1px solid #E4E4E7;
            padding: 2px 7px;
            border-radius: 999px;
            font-weight: 600;
            color: #3F3F46;
        }

        @media (max-width: 768px) {

            .form-grid-2,
            .form-grid-3 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="admin-body">

    <div class="admin-layout">
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-top">
                <a href="index.php" class="admin-brand">
                    <img src="../assets/img/restaurantedurango.png" alt="Restaurantes durango">
                </a>
            </div>
            <nav class="admin-nav">
                <a href="index.php" class="admin-nav-item active"><span>📊</span> Resumen y Restaurantes</a>
                <a href="categorias.php" class="admin-nav-item"><span>🗂️</span> Categorías</a>
                <a href="promociones.php" class="admin-nav-item"><span>🏷️</span> Promociones y Banners</a>
                <a href="/" target="_blank" class="admin-nav-item"><span>🌐</span> Ver Sitio Web</a>
            </nav>
            <div class="sidebar-bottom">
                <a href="logout.php" class="logout-btn">🚪 Cerrar sesión</a>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-admin-btn" id="toggleAdminMenu">☰</button>
                    <div>
                        <h1>Panel de administración</h1>
                        <p>Gestiona todos los restaurantes, menús, categorías y promociones de La durango.</p>
                    </div>
                </div>
                <div class="topbar-right">
                    <div class="admin-user-pill">
                        <span class="user-avatar">👤</span>
                        <span><?= htmlspecialchars($_SESSION['admin_nombre'] ?? 'Administrador') ?></span>
                    </div>
                </div>
            </header>

            <?php if ($mensaje): ?>
                <div style="background:#DCFCE7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:1.25rem; font-weight:700; font-size:0.9rem;">
                    ✅ <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <section class="kpi-grid">
                <div class="kpi-card">
                    <div class="kpi-icon">🍴</div>
                    <div class="kpi-info"><span>Restaurantes</span><strong><?= $total_restaurantes ?></strong></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">⭐</div>
                    <div class="kpi-info"><span>Destacados</span><strong><?= $total_destacados ?></strong></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">%</div>
                    <div class="kpi-info"><span>Promociones</span><strong><?= $total_promociones ?></strong></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-icon">🗂️</div>
                    <div class="kpi-info"><span>Categorías</span><strong><?= $total_categorias ?></strong></div>
                </div>
            </section>

            <section class="admin-panel-card">
                <div class="panel-card-header">
                    <h2>Administrar restaurantes</h2>
                    <button type="button" class="btn-admin-gold" id="openNewRestModal">+ Agregar restaurante</button>
                </div>

                <div class="table-controls">
                    <div class="table-search">
                        <span>🔍</span>
                        <input type="search" id="adminSearchInput" placeholder="Buscar restaurante por nombre o dirección...">
                    </div>
                    <select id="adminCityFilter" class="admin-select">
                        <option value="">Todas las ciudades</option>
                        <option value="Torreón">Torreón</option>
                        <option value="Gómez Palacio">Gómez Palacio</option>
                        <option value="Lerdo">Lerdo</option>
                    </select>
                    <select id="adminStatusFilter" class="admin-select">
                        <option value="">Todos los estados</option>
                        <option value="Publicado">Publicado</option>
                        <option value="Borrador">Borrador</option>
                    </select>
                </div>

                <div class="table-responsive">
                    <table class="admin-table" id="restaurantsTable">
                        <thead>
                            <tr>
                                <th>Restaurante</th>
                                <th>Categoría / Ciudad</th>
                                <th>Clics (WA / Maps / Menú)</th>
                                <th>Menú</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($restaurantes as $r):
                                $thumb = !empty($r['logo']) ? $r['logo'] : $r['imagen_principal'];
                                $hojasCount = !empty($r['menu_imagenes']) ? count(json_decode($r['menu_imagenes'], true) ?: []) : 0;
                                $urlFicha = !empty($r['slug']) ? '/restaurante/' . urlencode($r['slug']) : '../detalle.php?id=' . $r['id'];
                            ?>
                                <tr data-city="<?= htmlspecialchars($r['ciudad']) ?>" data-status="<?= htmlspecialchars($r['estado']) ?>">
                                    <td>
                                        <div class="table-rest-cell">
                                            <img src="../<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars($r['nombre']) ?>">
                                            <div>
                                                <strong><?= htmlspecialchars($r['nombre']) ?> <?= $r['destacado'] ? '⭐' : '' ?></strong>
                                                <span><?= htmlspecialchars($r['direccion']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['categoria_nombre']) ?></strong><br>
                                        <small style="color:#71717A;"><?= htmlspecialchars($r['ciudad']) ?> • <?= htmlspecialchars($r['tipo_restaurante'] ?? 'Familiar') ?></small>
                                    </td>
                                    <td>
                                        <div class="stats-mini-pills">
                                            <span class="stat-chip" title="Clics a WhatsApp">💬 <?= (int)$r['clics_wa'] ?></span>
                                            <span class="stat-chip" title="Clics a Cómo llegar">📍 <?= (int)$r['clics_maps'] ?></span>
                                            <span class="stat-chip" title="Clics a Ver Menú">📋 <?= (int)$r['clics_menu'] ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="menu.php?restaurante_id=<?= $r['id'] ?>" style="text-decoration:none; font-weight:700; color:#D9A300;">
                                            🍽️ <?= $r['total_platillos'] ?> platillo(s)
                                        </a>
                                        <?php if ($hojasCount > 0): ?>
                                            <br><small style="color:#166534; font-weight:600;">📖 <?= $hojasCount ?> hoja(s) de carta</small>
                                        <?php elseif (!empty($r['menu_archivo'])): ?>
                                            <br><small style="color:#166534; font-weight:600;">📄 Carta PDF adjunta</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($r['estado'] === 'Publicado'): ?>
                                            <span class="status-badge published">Publicado</span>
                                        <?php else: ?>
                                            <span class="status-badge draft">Borrador</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <button type="button" class="act-btn btn-edit-rest" data-rest='<?= htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8') ?>' title="Editar">✏️</button>
                                            <a href="menu.php?restaurante_id=<?= $r['id'] ?>" class="act-btn" title="Gestionar platillos">🍽️</a>
                                            <a href="<?= $urlFicha ?>" target="_blank" class="act-btn" title="Ver ficha">👁️</a>
                                            <a href="index.php?eliminar=<?= $r['id'] ?>" onclick="return confirm('¿Eliminar <?= htmlspecialchars($r['nombre']) ?>?')" class="act-btn delete" title="Eliminar">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- MODAL: REGISTRAR / EDITAR RESTAURANTE -->
    <div class="modal-backdrop" id="restModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="modalTitle">Registrar nuevo restaurante</h3>
                <button type="button" class="close-modal" id="closeRestModal">✕</button>
            </div>

            <form action="index.php" method="POST" enctype="multipart/form-data" class="modal-form" id="restForm">
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="id" id="field_id" value="0">
                <input type="hidden" name="imagen_actual" id="field_imagen_actual" value="assets/img/rest-1.jpg">
                <input type="hidden" name="logo_actual" id="field_logo_actual" value="">
                <input type="hidden" name="menu_archivo_actual" id="field_menu_archivo_actual" value="">
                <input type="hidden" name="galeria_previa_json" id="field_galeria_previa_json" value="[]">
                <input type="hidden" name="menu_imgs_previas_json" id="field_menu_imgs_previas_json" value="[]">

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Nombre del restaurante *</label>
                        <input type="text" name="nombre" id="field_nombre" required>
                    </div>
                    <div class="form-group">
                        <label>Categoría (Comida) *</label>
                        <select name="categoria_id" id="field_categoria" required>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tipo de Restaurante *</label>
                        <select name="tipo_restaurante" id="field_tipo_restaurante" required>
                            <?php foreach ($tipos_restaurante as $t): ?>
                                <option value="<?= $t ?>"><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Ciudad *</label>
                        <select name="ciudad" id="field_ciudad" required>
                            <option value="Torreón">Torreón</option>
                            <option value="Gómez Palacio">Gómez Palacio</option>
                            <option value="Lerdo">Lerdo</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Rango de precio</label>
                        <select name="precio" id="field_precio">
                            <option value="$">$ (Económico)</option>
                            <option value="$$" selected>$$ (Moderado)</option>
                            <option value="$$$">$$$ (Especialidad)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>WhatsApp (10 o 12 dígitos)</label>
                        <input type="tel" name="whatsapp" id="field_whatsapp" placeholder="528710000000">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Dirección escrita (Calle, número, colonia) *</label>
                        <input type="text" name="direccion" id="field_direccion" required>
                    </div>
                    <div class="form-group">
                        <label>Teléfono local</label>
                        <input type="text" name="telefono" id="field_telefono" placeholder="(871) 700-0000">
                    </div>
                </div>

                <div class="form-group" style="background:#FFFBEB; padding:12px; border-radius:10px; border:1px solid #FDE68A;">
                    <label style="color:#92400E;">📍 Link de Google Maps (se guarda para "Cómo llegar" y extrae coordenadas)</label>
                    <input type="url" name="google_maps_url" id="field_google_maps_url" placeholder="https://www.google.com/maps/place/...">
                    <small id="mapsExtractStatus" style="color:#78350F; display:block; margin-top:4px;">Pega la URL de Google Maps; si es enlace largo extraerá Latitud y Longitud automáticamente.</small>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Latitud (Pin en el mapa)</label>
                        <input type="text" name="latitud" id="field_latitud" value="25.5428">
                    </div>
                    <div class="form-group">
                        <label>Longitud (Pin en el mapa)</label>
                        <input type="text" name="longitud" id="field_longitud" value="-103.4068">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Horario Lun - Jue</label>
                        <input type="text" name="horario_semana" id="field_h_semana" value="12:00 pm - 11:00 pm">
                    </div>
                    <div class="form-group">
                        <label>Horario Vie - Sáb</label>
                        <input type="text" name="horario_finde" id="field_h_finde" value="12:00 pm - 12:00 am">
                    </div>
                    <div class="form-group">
                        <label>Horario Domingo</label>
                        <input type="text" name="horario_domingo" id="field_h_domingo" value="12:00 pm - 10:00 pm">
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Facebook (URL)</label>
                        <input type="text" name="facebook" id="field_facebook" placeholder="https://facebook.com/...">
                    </div>
                    <div class="form-group">
                        <label>Instagram (URL)</label>
                        <input type="text" name="instagram" id="field_instagram" placeholder="https://instagram.com/...">
                    </div>
                    <div class="form-group">
                        <label>TikTok (URL)</label>
                        <input type="text" name="tiktok" id="field_tiktok" placeholder="https://tiktok.com/@...">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Especialidad de la casa</label>
                        <input type="text" name="especialidad" id="field_especialidad" placeholder="Ej. Cortes al carbón">
                    </div>
                    <div class="form-group">
                        <label>Servicios (separados por coma)</label>
                        <input type="text" name="servicios" id="field_servicios" placeholder="Familiar, Terraza, Estacionamiento">
                    </div>
                </div>

                <div class="form-group">
                    <label>Descripción del lugar</label>
                    <textarea name="descripcion" id="field_descripcion" rows="2"></textarea>
                </div>

                <!-- LOGO Y PORTADA -->
                <div class="form-grid-2">
                    <div class="form-group file-upload-card">
                        <label>🏷️ Logo del Restaurante (Cuadrado/Circular)</label>
                        <input type="file" name="logo" accept="image/*">
                        <small id="logoActualText" style="color:#64748B; display:block; margin-top:4px;">Se muestra en el círculo junto al nombre.</small>
                    </div>
                    <div class="form-group file-upload-card">
                        <label>🖼️ Foto de Portada / Banner (Horizontal)</label>
                        <input type="file" name="imagen_principal" accept="image/*">
                        <small id="portadaActualText" style="color:#64748B; display:block; margin-top:4px;">Se muestra en el banner superior y tarjetas.</small>
                    </div>
                </div>

                <!-- GALERÍA MÚLTIPLE Y HOJAS DEL MENÚ EN IMAGEN -->
                <div class="form-grid-2">
                    <div class="form-group file-upload-card">
                        <label>📸 Fotos de Galería (Puedes seleccionar varias)</label>
                        <input type="file" name="galeria[]" accept="image/*" multiple>
                        <small style="color:#64748B; display:block; margin-top:4px;">Se optimizan automáticamente a WebP ligero.</small>
                        <div class="existing-gallery-list" id="existingGalleryContainer"></div>
                    </div>

                    <div class="form-group file-upload-card">
                        <label>📖 Hojas del Menú en Imagen (Carrusel)</label>
                        <input type="file" name="menu_imagenes[]" accept="image/*" multiple>
                        <small style="color:#64748B; display:block; margin-top:4px;">Sube todas las páginas de la carta en JPG/PNG.</small>
                        <div class="existing-gallery-list" id="existingMenuImgsContainer"></div>
                    </div>
                </div>

                <!-- PDF OPCIONAL DE RESPALDO -->
                <div class="form-group file-upload-card">
                    <label>📄 Menú descargable en PDF (Opcional)</label>
                    <input type="file" name="menu_archivo" accept=".pdf">
                    <small id="menuArchivoActualText" style="color:#64748B; display:block; margin-top:4px;">Solo si además deseas adjuntar el PDF descargable.</small>
                </div>

                <div class="checkbox-row-clean">
                    <label><input type="checkbox" name="destacado" id="field_destacado"> ⭐ Restaurante Destacado</label>
                    <label><input type="checkbox" name="publicado" id="field_publicado" checked> 🌐 Publicado en el sitio</label>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-admin-outline" id="cancelRestModal">Cancelar</button>
                    <button type="submit" class="btn-admin-gold">Guardar restaurante</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const toggleBtn = document.getElementById('toggleAdminMenu');
        const sidebar = document.getElementById('adminSidebar');
        if (toggleBtn) toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));

        const mapsInput = document.getElementById('field_google_maps_url');
        const mapsStatus = document.getElementById('mapsExtractStatus');
        mapsInput.addEventListener('input', () => {
            const url = mapsInput.value.trim();
            const exactPin = url.match(/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/);
            const atCoords = url.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/);
            const qCoords = url.match(/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/);
            const match = exactPin || atCoords || qCoords;
            if (match) {
                document.getElementById('field_latitud').value = match[1];
                document.getElementById('field_longitud').value = match[2];
                mapsStatus.textContent = `✅ Coordenadas extraídas: ${match[1]}, ${match[2]}`;
                mapsStatus.style.color = '#166534';
            }
        });

        const modal = document.getElementById('restModal');
        const form = document.getElementById('restForm');
        const galleryContainer = document.getElementById('existingGalleryContainer');
        const menuImgsContainer = document.getElementById('existingMenuImgsContainer');

        function renderThumbnails(container, fotos, inputName) {
            container.innerHTML = '';
            fotos.forEach(ruta => {
                const div = document.createElement('div');
                div.className = 'existing-gal-item';
                div.innerHTML = `
                    <img src="../${ruta}" alt="Imagen">
                    <input type="hidden" name="${inputName}[]" value="${ruta}">
                    <button type="button" class="remove-gal-btn" title="Quitar imagen">✕</button>
                `;
                div.querySelector('.remove-gal-btn').addEventListener('click', () => div.remove());
                container.appendChild(div);
            });
        }

        document.getElementById('openNewRestModal').addEventListener('click', () => {
            form.reset();
            galleryContainer.innerHTML = '';
            menuImgsContainer.innerHTML = '';
            mapsStatus.textContent = 'Pega la URL de Google Maps; si es enlace largo extraerá Latitud y Longitud automáticamente.';
            document.getElementById('logoActualText').textContent = 'Se muestra en el círculo junto al nombre.';
            document.getElementById('portadaActualText').textContent = 'Se muestra en el banner superior y tarjetas.';
            document.getElementById('menuArchivoActualText').textContent = 'Solo si además deseas adjuntar el PDF descargable.';
            document.getElementById('modalTitle').textContent = 'Registrar nuevo restaurante';
            document.getElementById('field_id').value = '0';
            document.getElementById('field_tipo_restaurante').value = 'Familiar';
            document.getElementById('field_imagen_actual').value = 'assets/img/rest-1.jpg';
            document.getElementById('field_logo_actual').value = '';
            document.getElementById('field_menu_archivo_actual').value = '';
            document.getElementById('field_galeria_previa_json').value = '[]';
            document.getElementById('field_menu_imgs_previas_json').value = '[]';
            document.getElementById('field_publicado').checked = true;
            modal.classList.add('open');
        });

        document.querySelectorAll('.btn-edit-rest').forEach(btn => {
            btn.addEventListener('click', () => {
                const data = JSON.parse(btn.dataset.rest);
                document.getElementById('modalTitle').textContent = 'Editar: ' + data.nombre;
                document.getElementById('field_id').value = data.id;
                document.getElementById('field_nombre').value = data.nombre;
                document.getElementById('field_categoria').value = data.categoria_id;
                document.getElementById('field_tipo_restaurante').value = data.tipo_restaurante || 'Familiar';
                document.getElementById('field_ciudad').value = data.ciudad;
                document.getElementById('field_precio').value = data.precio;
                document.getElementById('field_whatsapp').value = data.whatsapp || '';
                document.getElementById('field_direccion').value = data.direccion;
                document.getElementById('field_google_maps_url').value = data.google_maps_url || '';
                document.getElementById('field_telefono').value = data.telefono || '';
                document.getElementById('field_h_semana').value = data.horario_semana || '';
                document.getElementById('field_h_finde').value = data.horario_finde || '';
                document.getElementById('field_h_domingo').value = data.horario_domingo || '';
                document.getElementById('field_latitud').value = data.latitud;
                document.getElementById('field_longitud').value = data.longitud;
                document.getElementById('field_facebook').value = data.facebook || '';
                document.getElementById('field_instagram').value = data.instagram || '';
                document.getElementById('field_tiktok').value = data.tiktok || '';
                document.getElementById('field_especialidad').value = data.especialidad || '';
                document.getElementById('field_servicios').value = data.servicios || '';
                document.getElementById('field_descripcion').value = data.descripcion || '';

                document.getElementById('field_imagen_actual').value = data.imagen_principal || '';
                document.getElementById('field_logo_actual').value = data.logo || '';
                document.getElementById('field_menu_archivo_actual').value = data.menu_archivo || '';

                document.getElementById('logoActualText').textContent = data.logo ? '✅ Logo cargado (sube otro solo para cambiarlo).' : 'Sin logo propio (usa portada por defecto).';
                document.getElementById('portadaActualText').textContent = data.imagen_principal ? '✅ Portada cargada (sube otra solo para cambiarla).' : '';
                document.getElementById('menuArchivoActualText').textContent = data.menu_archivo ? '✅ PDF adjunto: ' + data.menu_archivo : 'Solo si además deseas adjuntar el PDF descargable.';

                let galeriaArray = [];
                try {
                    galeriaArray = data.galeria ? JSON.parse(data.galeria) : [];
                } catch (e) {
                    galeriaArray = [];
                }
                if (galeriaArray.length === 0) {
                    if (data.imagen_2) galeriaArray.push(data.imagen_2);
                    if (data.imagen_3) galeriaArray.push(data.imagen_3);
                }
                document.getElementById('field_galeria_previa_json').value = JSON.stringify(galeriaArray);
                renderThumbnails(galleryContainer, galeriaArray, 'galeria_existente');

                let menuImgsArray = [];
                try {
                    menuImgsArray = data.menu_imagenes ? JSON.parse(data.menu_imagenes) : [];
                } catch (e) {
                    menuImgsArray = [];
                }
                document.getElementById('field_menu_imgs_previas_json').value = JSON.stringify(menuImgsArray);
                renderThumbnails(menuImgsContainer, menuImgsArray, 'menu_imgs_existente');

                document.getElementById('field_destacado').checked = data.destacado == 1;
                document.getElementById('field_publicado').checked = data.estado === 'Publicado';
                modal.classList.add('open');
            });
        });

        document.getElementById('closeRestModal').addEventListener('click', () => modal.classList.remove('open'));
        document.getElementById('cancelRestModal').addEventListener('click', () => modal.classList.remove('open'));

        const searchInput = document.getElementById('adminSearchInput');
        const cityFilter = document.getElementById('adminCityFilter');
        const statusFilter = document.getElementById('adminStatusFilter');
        const rows = document.querySelectorAll('#restaurantsTable tbody tr');

        function filterAdminTable() {
            const q = searchInput.value.toLowerCase();
            const city = cityFilter.value;
            const status = statusFilter.value;
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const matchText = text.includes(q);
                const matchCity = !city || row.dataset.city === city;
                const matchStatus = !status || row.dataset.status === status;
                row.style.display = (matchText && matchCity && matchStatus) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', filterAdminTable);
        cityFilter.addEventListener('change', filterAdminTable);
        statusFilter.addEventListener('change', filterAdminTable);
    </script>
</body>

</html>
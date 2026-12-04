<?php
require_once 'config/conexion.php';

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll();

$q      = trim($_GET['q'] ?? '');
$cat    = trim($_GET['cat'] ?? '');
$tipo   = trim($_GET['tipo'] ?? '');
$ciudad = trim($_GET['ciudad'] ?? '');
$precio = trim($_GET['precio'] ?? '');

if ($ciudad === 'Torreon') $ciudad = 'Torreón';
if ($ciudad === 'Gomez Palacio') $ciudad = 'Gómez Palacio';

if ($ciudad !== '') {
    $pageTitle = "Dónde comer en $ciudad | Mejores Restaurantes | Restaurantes durango";
    $pageDescription = "Explora los mejores restaurantes, menús, horarios y promociones activas en $ciudad.";
} else {
    $pageTitle = "Directorio de Restaurantes en La durango | Torreón, Gómez Palacio y Lerdo";
}

include 'includes/header.php';

$sql = "SELECT r.*, c.nombre AS categoria_nombre, c.slug AS categoria_slug 
        FROM restaurantes r 
        INNER JOIN categorias c ON r.categoria_id = c.id 
        WHERE r.estado = 'Publicado'";
$params = [];

if ($q !== '') {
    $sql .= " AND (r.nombre LIKE ? OR r.direccion LIKE ? OR r.descripcion LIKE ? OR r.especialidad LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}

if ($cat !== '') {
    $sql .= " AND c.slug = ?";
    $params[] = $cat;
}

if ($tipo !== '') {
    $sql .= " AND r.tipo_restaurante = ?";
    $params[] = $tipo;
}

if ($ciudad !== '') {
    $sql .= " AND r.ciudad = ?";
    $params[] = $ciudad;
}

if ($precio !== '') {
    $sql .= " AND r.precio = ?";
    $params[] = $precio;
}

$sql .= " ORDER BY r.destacado DESC, r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$restaurantes = $stmt->fetchAll();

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

<section class="catalog-header">
    <div class="container">
        <span class="hero-badge">DIRECTORIO REGIONAL</span>
        <h1>Explora <span class="text-gold">Restaurantes<?= $ciudad ? ' en ' . htmlspecialchars($ciudad) : '' ?></span></h1>
        <p>Filtra por ciudad, especialidad gastronómica o busca directamente tu platillo favorito en La durango.</p>

        <form action="/restaurantes" method="GET" class="filter-bar">
            <div class="filter-input-group">
                <span>🔍</span>
                <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Nombre, platillo o zona...">
            </div>

            <select name="ciudad" class="filter-select" aria-label="Ciudad">
                <option value="">Todas las ciudades</option>
                <option value="Torreón" <?= $ciudad === 'Torreón' ? 'selected' : '' ?>>Torreón</option>
                <option value="Gómez Palacio" <?= $ciudad === 'Gómez Palacio' ? 'selected' : '' ?>>Gómez Palacio</option>
                <option value="Lerdo" <?= $ciudad === 'Lerdo' ? 'selected' : '' ?>>Lerdo</option>
            </select>

            <select name="cat" class="filter-select" aria-label="Categoría">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= htmlspecialchars($c['slug']) ?>" <?= $cat === $c['slug'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="tipo" class="filter-select" aria-label="Tipo de restaurante">
                <option value="">Cualquier tipo</option>
                <?php foreach ($tipos_lista as $t): ?>
                    <option value="<?= $t ?>" <?= $tipo === $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>

            <select name="precio" class="filter-select" aria-label="Rango de precio">
                <option value="">Cualquier precio</option>
                <option value="$" <?= $precio === '$' ? 'selected' : '' ?>>$ (Económico)</option>
                <option value="$$" <?= $precio === '$$' ? 'selected' : '' ?>>$$ (Moderado)</option>
                <option value="$$$" <?= $precio === '$$$' ? 'selected' : '' ?>>$$$ (Especialidad)</option>
            </select>

            <button type="submit" class="btn-gold">Filtrar</button>
            <?php if ($q || $cat || $tipo || $ciudad || $precio): ?>
                <a href="/restaurantes" class="btn-reset">Limpiar</a>
            <?php endif; ?>
        </form>
    </div>
</section>

<section class="catalog-section">
    <div class="container">

        <div class="results-toolbar">
            <p class="results-count">Mostrando <strong><?= count($restaurantes) ?> restaurante(s)</strong> disponibles</p>
            <a href="/mapa" class="btn-map-view">🗺️ Ver en Mapa Interactivo</a>
        </div>

        <?php if (empty($restaurantes)): ?>
            <div style="background:#fff; padding:3rem; border-radius:16px; text-align:center; border:1px solid #E4E4E7;">
                <h3>No encontramos restaurantes con esos filtros</h3>
                <p style="color:#71717A; margin:0.5rem 0 1.25rem;">Intenta con otra palabra clave o limpia los filtros activos.</p>
                <a href="/restaurantes" class="btn-gold">Ver todo el directorio</a>
            </div>
        <?php else: ?>
            <div class="catalog-grid">
                <?php foreach ($restaurantes as $r):
                    $imgCard = !empty($r['logo']) ? $r['logo'] : $r['imagen_principal'];
                    $urlRest = !empty($r['slug']) ? '/restaurante/' . urlencode($r['slug']) : '/detalle.php?id=' . $r['id'];
                ?>
                    <article class="catalog-card">
                        <div class="catalog-thumb" style="background-image: url('/<?= htmlspecialchars(ltrim($imgCard, '/')) ?>');">
                            <?php if ($r['destacado']): ?>
                                <span class="badge-featured">Destacado</span>
                            <?php endif; ?>
                            <span class="badge-city-tag"><?= htmlspecialchars($r['ciudad']) ?></span>
                        </div>

                        <div class="catalog-body">
                            <div class="catalog-top">
                                <span class="cat-pill"><?= htmlspecialchars($r['categoria_nombre']) ?> • <?= htmlspecialchars($r['tipo_restaurante'] ?? 'Familiar') ?></span>
                                <span class="price-level"><?= htmlspecialchars($r['precio']) ?></span>
                            </div>

                            <h3><?= htmlspecialchars($r['nombre']) ?></h3>
                            <p class="catalog-address">📍 <?= htmlspecialchars($r['direccion']) ?></p>
                            <p class="catalog-hours">🕒 <?= htmlspecialchars($r['horario_semana'] ?: 'Consultar horario') ?></p>

                            <div class="catalog-actions">
                                <a href="<?= $urlRest ?>" class="btn-pill-gold full-btn">Ver Restaurante</a>
                                <?php if (!empty($r['whatsapp'])): ?>
                                    <a href="https://wa.me/<?= htmlspecialchars($r['whatsapp']) ?>" target="_blank" class="btn-wa-outline" aria-label="WhatsApp">💬</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include 'includes/footer.php'; ?>
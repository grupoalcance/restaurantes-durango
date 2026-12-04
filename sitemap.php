<?php
require_once 'config/conexion.php';

header('Content-Type: application/xml; charset=utf-8');

$protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl   = $protocolo . '://' . ($_SERVER['HTTP_HOST'] ?? 'restaurantesdurango.com');

$restaurantes = $pdo->query("
    SELECT id, slug 
    FROM restaurantes 
    WHERE estado = 'Publicado' 
    ORDER BY id DESC
")->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc><?= $baseUrl ?>/</loc>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc><?= $baseUrl ?>/restaurantes</loc>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    <url>
        <loc><?= $baseUrl ?>/categorias</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= $baseUrl ?>/promociones</loc>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc><?= $baseUrl ?>/mapa</loc>
        <changefreq>weekly</changefreq>
        <priority>0.8</priority>
    </url>
    <?php foreach ($restaurantes as $r):
        $ruta = !empty($r['slug']) ? '/restaurante/' . urlencode($r['slug']) : '/detalle.php?id=' . $r['id'];
    ?>
        <url>
            <loc><?= htmlspecialchars($baseUrl . $ruta) ?></loc>
            <changefreq>weekly</changefreq>
            <priority>0.7</priority>
        </url>
    <?php endforeach; ?>
</urlset>
<?php
require_once 'config/conexion.php';
include 'includes/header.php';

// Obtener promociones activas unidas con los datos de su restaurante
$promociones = $pdo->query("
    SELECT p.*, r.nombre AS restaurante_nombre, r.slug AS restaurante_slug, r.ciudad, r.direccion, r.whatsapp, r.imagen_principal 
    FROM promociones p 
    INNER JOIN restaurantes r ON p.restaurante_id = r.id 
    WHERE p.activa = 1 AND r.estado = 'Publicado' 
    ORDER BY p.id DESC
")->fetchAll();
?>

<!-- ENCABEZADO DE PROMOCIONES -->
<section class="catalog-header">
    <div class="container">
        <span class="hero-badge">OFERTAS Y DESCUENTOS EN LA durango</span>
        <h1>Promociones <span class="text-gold">Activas</span></h1>
        <p>Aprovecha cupones, 2x1 y descuentos especiales en los mejores restaurantes de Torreón, Gómez Palacio y Lerdo.</p>

        <div class="promo-filter-pills" id="promoCityPills">
            <button type="button" class="promo-pill-btn active" data-city="">Todas las ciudades</button>
            <button type="button" class="promo-pill-btn" data-city="Torreón">📍 Torreón</button>
            <button type="button" class="promo-pill-btn" data-city="Gómez Palacio">📍 Gómez Palacio</button>
            <button type="button" class="promo-pill-btn" data-city="Lerdo">📍 Lerdo</button>
        </div>
    </div>
</section>

<!-- GRID DE CUPONES Y PROMOCIONES -->
<section class="catalog-section">
    <div class="container">

        <?php if (empty($promociones)): ?>
            <div style="background:#fff; padding:3rem; border-radius:16px; text-align:center; border:1px solid #E4E4E7;">
                <h3>Por el momento no hay promociones publicadas</h3>
                <p style="color:#71717A; margin:0.5rem 0 1.25rem;">Vuelve pronto o explora el catálogo completo de restaurantes.</p>
                <a href="/restaurantes" class="btn-gold">Ver restaurantes</a>
            </div>
        <?php else: ?>
            <div class="promos-grid" id="promosGrid">
                <?php foreach ($promociones as $p):
                    $imgRaw   = !empty($p['imagen_banner']) ? $p['imagen_banner'] : $p['imagen_principal'];
                    $imgPromo = str_starts_with($imgRaw, 'http') ? $imgRaw : ('/' . ltrim($imgRaw, '/'));
                    $urlRest  = !empty($p['restaurante_slug']) ? '/restaurante/' . urlencode($p['restaurante_slug']) : '/detalle.php?id=' . $p['restaurante_id'];
                    $waTexto  = rawurlencode("Hola, quiero hacer válida la promoción: " . $p['titulo'] . ($p['codigo'] ? " (Código: " . $p['codigo'] . ")" : "") . " que vi en Restaurantes durango");
                ?>
                    <article class="promo-card" data-city="<?= htmlspecialchars($p['ciudad']) ?>">
                        <div class="promo-thumb">
                            <img src="<?= htmlspecialchars($imgPromo) ?>" alt="<?= htmlspecialchars($p['titulo']) ?>" loading="lazy">
                            <?php if (!empty($p['etiqueta_descuento'])): ?>
                                <span class="promo-discount-badge"><?= htmlspecialchars($p['etiqueta_descuento']) ?></span>
                            <?php endif; ?>
                            <span class="badge-city-tag"><?= htmlspecialchars($p['ciudad']) ?></span>
                        </div>
                        <div class="promo-body">
                            <span class="promo-rest-name"><?= htmlspecialchars($p['restaurante_nombre']) ?></span>
                            <h3><?= htmlspecialchars($p['titulo']) ?></h3>
                            <p class="promo-desc"><?= htmlspecialchars($p['descripcion']) ?></p>
                            <p class="promo-validity">⏳ <?= htmlspecialchars($p['vigencia'] ?: 'Vigencia sujeta a disponibilidad') ?> • <?= htmlspecialchars($p['direccion']) ?></p>

                            <?php if (!empty($p['codigo'])): ?>
                                <div class="coupon-box">
                                    <span class="coupon-label">Código:</span>
                                    <strong class="coupon-code"><?= htmlspecialchars($p['codigo']) ?></strong>
                                    <button type="button" class="btn-copy-code" data-code="<?= htmlspecialchars($p['codigo']) ?>">Copiar</button>
                                </div>
                            <?php endif; ?>

                            <div class="promo-actions">
                                <a href="<?= $urlRest ?>" class="btn-pill-gold full-btn">Ver Restaurante</a>
                                <?php if (!empty($p['whatsapp'])): ?>
                                    <a href="https://wa.me/<?= htmlspecialchars($p['whatsapp']) ?>?text=<?= $waTexto ?>" target="_blank" class="btn-wa-outline" aria-label="WhatsApp">💬</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<script>
    document.querySelectorAll('.promo-pill-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.promo-pill-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const selectedCity = btn.dataset.city;
            document.querySelectorAll('.promo-card').forEach(card => {
                const match = !selectedCity || card.dataset.city === selectedCity;
                card.style.display = match ? 'flex' : 'none';
            });
        });
    });

    document.querySelectorAll('.btn-copy-code').forEach(btn => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.code;
            navigator.clipboard.writeText(code).then(() => {
                const original = btn.textContent;
                btn.textContent = '¡Copiado!';
                btn.classList.add('copied');
                setTimeout(() => {
                    btn.textContent = original;
                    btn.classList.remove('copied');
                }, 2000);
            });
        });
    });
</script>

<?php include 'includes/footer.php'; ?>
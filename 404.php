<?php
http_response_code(404);
$pageTitle = 'Página no encontrada | Restaurantes durango';
include 'includes/header.php';
?>

<section class="catalog-section" style="min-height: 60vh; display: flex; align-items: center;">
    <div class="container" style="text-align: center; max-width: 560px; background: #fff; padding: 3rem 2rem; border-radius: 18px; border: 1px solid #E4E4E7;">
        <span class="hero-badge">ERROR 404</span>
        <h1 style="font-size: 2.2rem; font-weight: 800; margin: 0.5rem 0;">¡Ups! No encontramos esa página</h1>
        <p style="color: #71717A; margin-bottom: 1.75rem; line-height: 1.5;">
            El restaurante o enlace que buscas pudo haber cambiado de dirección o ya no está disponible en el directorio.
        </p>
        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="/" class="btn-gold">Ir al inicio</a>
            <a href="/restaurantes" class="btn-outline-dark">Explorar restaurantes</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
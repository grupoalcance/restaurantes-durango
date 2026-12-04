<?php
require_once 'auth.php';
require_once '../config/conexion.php';

$mensaje = '';

// 1. Pausar / Activar promoción en 1 clic
if (isset($_GET['toggle'])) {
    $id_tog = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE promociones SET activa = IF(activa = 1, 0, 1) WHERE id = ?")->execute([$id_tog]);
    $mensaje = "Estado de la promoción actualizado.";
}

// 2. Eliminar promoción (y borrar su banner si fue subido)
if (isset($_GET['eliminar'])) {
    $id_del = (int)$_GET['eliminar'];
    $stmtOld = $pdo->prepare("SELECT imagen_banner FROM promociones WHERE id = ?");
    $stmtOld->execute([$id_del]);
    $imgOld = $stmtOld->fetchColumn();
    if ($imgOld && str_starts_with($imgOld, 'uploads/promo_') && file_exists('../' . $imgOld)) {
        unlink('../' . $imgOld);
    }
    $pdo->prepare("DELETE FROM promociones WHERE id = ?")->execute([$id_del]);
    $mensaje = "Promoción eliminada correctamente.";
}

// 3. Crear o Editar promoción
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id                 = (int)($_POST['id'] ?? 0);
    $restaurante_id     = (int)$_POST['restaurante_id'];
    $titulo             = trim($_POST['titulo'] ?? '');
    $etiqueta_descuento = trim($_POST['etiqueta_descuento'] ?? '');
    $descripcion        = trim($_POST['descripcion'] ?? '');
    $vigencia           = trim($_POST['vigencia'] ?? '');
    $codigo             = strtoupper(trim($_POST['codigo'] ?? ''));
    $en_banner_inicio   = isset($_POST['en_banner_inicio']) ? 1 : 0;
    $activa             = isset($_POST['activa']) ? 1 : 0;
    $imagen_actual      = trim($_POST['imagen_actual'] ?? '');

    if ($id > 0 && $imagen_actual !== '') {
        $imagen_banner = $imagen_actual;
    } else {
        $stmtImg = $pdo->prepare("SELECT imagen_principal FROM restaurantes WHERE id = ?");
        $stmtImg->execute([$restaurante_id]);
        $imagen_banner = $stmtImg->fetchColumn() ?: 'assets/img/rest-1.jpg';
    }

    if (isset($_FILES['imagen_banner']) && $_FILES['imagen_banner']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['imagen_banner']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            if (!is_dir('../uploads')) {
                mkdir('../uploads', 0755, true);
            }
            $nuevo = 'promo_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['imagen_banner']['tmp_name'], '../uploads/' . $nuevo)) {
                if ($imagen_actual && str_starts_with($imagen_actual, 'uploads/promo_') && file_exists('../' . $imagen_actual)) {
                    unlink('../' . $imagen_actual);
                }
                $imagen_banner = 'uploads/' . $nuevo;
            }
        }
    }

    if ($id > 0) {
        $sql = "UPDATE promociones 
                SET restaurante_id = ?, titulo = ?, etiqueta_descuento = ?, descripcion = ?, 
                    vigencia = ?, codigo = ?, imagen_banner = ?, en_banner_inicio = ?, activa = ?
                WHERE id = ?";
        $pdo->prepare($sql)->execute([
            $restaurante_id,
            $titulo,
            $etiqueta_descuento,
            $descripcion,
            $vigencia,
            $codigo,
            $imagen_banner,
            $en_banner_inicio,
            $activa,
            $id
        ]);
        $mensaje = "Promoción actualizada correctamente.";
    } else {
        $sql = "INSERT INTO promociones (restaurante_id, titulo, etiqueta_descuento, descripcion, vigencia, codigo, imagen_banner, en_banner_inicio, activa) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([
            $restaurante_id,
            $titulo,
            $etiqueta_descuento,
            $descripcion,
            $vigencia,
            $codigo,
            $imagen_banner,
            $en_banner_inicio,
            $activa
        ]);
        $mensaje = "Promoción publicada correctamente.";
    }
}

$restaurantes_lista = $pdo->query("SELECT id, nombre FROM restaurantes ORDER BY nombre ASC")->fetchAll();
$promociones = $pdo->query("
    SELECT p.*, r.nombre AS restaurante_nombre 
    FROM promociones p 
    INNER JOIN restaurantes r ON p.restaurante_id = r.id 
    ORDER BY p.activa DESC, p.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promociones y Banners | Admin Restaurantes durango</title>
    <link rel="icon" type="image/png" href="../assets/img/icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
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
                <a href="index.php" class="admin-nav-item"><span>📊</span> Resumen y Restaurantes</a>
                <a href="categorias.php" class="admin-nav-item"><span>🗂️</span> Categorías</a>
                <a href="promociones.php" class="admin-nav-item active"><span>🏷️</span> Promociones y Banners</a>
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
                        <h1>Promociones y Banners</h1>
                        <p>Administra los banners rotativos del inicio y los descuentos activos.</p>
                    </div>
                </div>
            </header>

            <?php if ($mensaje): ?>
                <div style="background:#DCFCE7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:1.25rem; font-weight:700; font-size:0.9rem;">
                    ✅ <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <section class="admin-panel-card">
                <div class="panel-card-header">
                    <h2>Promociones registradas (<?= count($promociones) ?>)</h2>
                    <button type="button" class="btn-admin-gold" id="openPromoModal">+ Nueva promoción</button>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Promoción</th>
                                <th>Restaurante</th>
                                <th>Código</th>
                                <th>Banner Inicio</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($promociones as $p): ?>
                                <tr>
                                    <td>
                                        <div class="table-rest-cell">
                                            <img src="../<?= htmlspecialchars($p['imagen_banner']) ?>" alt="<?= htmlspecialchars($p['titulo']) ?>">
                                            <div>
                                                <strong><?= htmlspecialchars($p['titulo'] ?: 'Banner promocional') ?></strong>
                                                <span><?= htmlspecialchars($p['etiqueta_descuento']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($p['restaurante_nombre']) ?></td>
                                    <td><code><?= htmlspecialchars($p['codigo'] ?: 'Sin código') ?></code></td>
                                    <td><?= $p['en_banner_inicio'] ? '<span class="star-active">⭐ Sí</span>' : '<span class="star-muted">No</span>' ?></td>
                                    <td>
                                        <a href="promociones.php?toggle=<?= $p['id'] ?>" style="text-decoration:none;" title="Clic para pausar o activar">
                                            <?php if ($p['activa']): ?>
                                                <span class="status-badge published">Activa</span>
                                            <?php else: ?>
                                                <span class="status-badge draft">Pausada</span>
                                            <?php endif; ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <button type="button" class="act-btn btn-edit-promo"
                                                data-promo='<?= htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8') ?>'
                                                title="Editar">✏️</button>
                                            <a href="promociones.php?toggle=<?= $p['id'] ?>" class="act-btn"
                                                title="<?= $p['activa'] ? 'Pausar' : 'Activar' ?>">
                                                <?= $p['activa'] ? '⏸️' : '▶️' ?>
                                            </a>
                                            <a href="promociones.php?eliminar=<?= $p['id'] ?>"
                                                onclick="return confirm('¿Eliminar esta promoción?')"
                                                class="act-btn delete" title="Eliminar">🗑️</a>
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

    <!-- MODAL CREAR / EDITAR PROMOCIÓN -->
    <div class="modal-backdrop" id="promoModal">
        <div class="modal-box">
            <div class="modal-header">
                <h3 id="promoModalTitle">Nueva promoción</h3>
                <button type="button" class="close-modal" id="closePromoModal">✕</button>
            </div>

            <form action="promociones.php" method="POST" enctype="multipart/form-data" class="modal-form" id="promoForm">
                <input type="hidden" name="id" id="promo_id" value="0">
                <input type="hidden" name="imagen_actual" id="promo_imagen_actual" value="">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Restaurante *</label>
                        <select name="restaurante_id" id="promo_restaurante_id" required>
                            <?php foreach ($restaurantes_lista as $rl): ?>
                                <option value="<?= $rl['id'] ?>"><?= htmlspecialchars($rl['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Etiqueta corta (ej. 2x1 EN CORTES)</label>
                        <input type="text" name="etiqueta_descuento" id="promo_etiqueta" placeholder="30% OFF">
                    </div>
                </div>

                <div class="form-group">
                    <label>Título de la promoción *</label>
                    <input type="text" name="titulo" id="promo_titulo" placeholder="Ej. 2x1 en Arrachera todos los jueves" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Código de cupón</label>
                        <input type="text" name="codigo" id="promo_codigo" placeholder="durango2X1">
                    </div>
                    <div class="form-group">
                        <label>Vigencia</label>
                        <input type="text" name="vigencia" id="promo_vigencia" placeholder="Válido todos los jueves">
                    </div>
                </div>

                <div class="form-group">
                    <label>Condiciones / Descripción</label>
                    <textarea name="descripcion" id="promo_descripcion" rows="2"></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Imagen promocional / Banner</label>
                        <input type="file" name="imagen_banner" accept="image/*">
                        <small id="promoImgStatus" style="color:#64748B; display:block; margin-top:4px;">Si no subes una, usa la portada del restaurante.</small>
                    </div>
                    <div class="form-group checkbox-wrap" style="display:flex; flex-direction:column; justify-content:center; gap:8px;">
                        <label><input type="checkbox" name="en_banner_inicio" id="promo_en_banner" checked> Mostrar en el carrusel del Inicio</label>
                        <label><input type="checkbox" name="activa" id="promo_activa" checked> Promoción Activa (Visible)</label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-admin-outline" id="cancelPromoModal">Cancelar</button>
                    <button type="submit" class="btn-admin-gold">Guardar promoción</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const toggleBtn = document.getElementById('toggleAdminMenu');
        const sidebar = document.getElementById('adminSidebar');
        if (toggleBtn) toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));

        const promoModal = document.getElementById('promoModal');
        const promoForm = document.getElementById('promoForm');

        document.getElementById('openPromoModal').addEventListener('click', () => {
            promoForm.reset();
            document.getElementById('promoModalTitle').textContent = 'Nueva promoción';
            document.getElementById('promo_id').value = '0';
            document.getElementById('promo_imagen_actual').value = '';
            document.getElementById('promo_en_banner').checked = true;
            document.getElementById('promo_activa').checked = true;
            document.getElementById('promoImgStatus').textContent = 'Si no subes una, usa la portada del restaurante.';
            promoModal.classList.add('open');
        });

        document.querySelectorAll('.btn-edit-promo').forEach(btn => {
            btn.addEventListener('click', () => {
                const data = JSON.parse(btn.dataset.promo);
                document.getElementById('promoModalTitle').textContent = 'Editar promoción';
                document.getElementById('promo_id').value = data.id;
                document.getElementById('promo_restaurante_id').value = data.restaurante_id;
                document.getElementById('promo_etiqueta').value = data.etiqueta_descuento || '';
                document.getElementById('promo_titulo').value = data.titulo || '';
                document.getElementById('promo_codigo').value = data.codigo || '';
                document.getElementById('promo_vigencia').value = data.vigencia || '';
                document.getElementById('promo_descripcion').value = data.descripcion || '';
                document.getElementById('promo_imagen_actual').value = data.imagen_banner || '';
                document.getElementById('promo_en_banner').checked = data.en_banner_inicio == 1;
                document.getElementById('promo_activa').checked = data.activa == 1;
                document.getElementById('promoImgStatus').textContent = data.imagen_banner ? '✅ Imagen actual cargada (sube otra solo para cambiarla).' : '';
                promoModal.classList.add('open');
            });
        });

        document.getElementById('closePromoModal').addEventListener('click', () => promoModal.classList.remove('open'));
        document.getElementById('cancelPromoModal').addEventListener('click', () => promoModal.classList.remove('open'));
    </script>
</body>

</html>
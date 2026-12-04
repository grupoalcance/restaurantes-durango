<?php
require_once 'auth.php';
require_once '../config/conexion.php';

$mensaje = '';
$error = '';

// Función para generar slug limpio (ej. "Comida Mexicana" -> "comida-mexicana")
function crearSlug($texto)
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $reemplazos = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u'];
    $texto = strtr($texto, $reemplazos);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim($texto, '-');
}

// Eliminar categoría (solo si no tiene restaurantes asignados)
if (isset($_GET['eliminar'])) {
    $id_del = (int)$_GET['eliminar'];
    $stmtUso = $pdo->prepare("SELECT COUNT(*) FROM restaurantes WHERE categoria_id = ?");
    $stmtUso->execute([$id_del]);

    if ($stmtUso->fetchColumn() > 0) {
        $error = "No puedes eliminar esta categoría porque tiene restaurantes asignados.";
    } else {
        $pdo->prepare("DELETE FROM categorias WHERE id = ?")->execute([$id_del]);
        $mensaje = "Categoría eliminada correctamente.";
    }
}

// Crear nueva categoría
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $icono  = trim($_POST['icono'] ?? '🍽️');

    if ($nombre !== '') {
        $slug = crearSlug($nombre);
        try {
            $stmt = $pdo->prepare("INSERT INTO categorias (nombre, slug, icono) VALUES (?, ?, ?)");
            $stmt->execute([$nombre, $slug, $icono ?: '🍽️']);
            $mensaje = "Categoría '$nombre' agregada correctamente.";
        } catch (PDOException $e) {
            $error = "Esa categoría ya existe en el directorio.";
        }
    }
}

$categorias = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM restaurantes r WHERE r.categoria_id = c.id) AS total_restaurantes 
    FROM categorias c 
    ORDER BY c.nombre ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías | Admin Restaurantes durango</title>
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
                <a href="index.php" class="admin-nav-item">
                    <span>📊</span> Resumen y Restaurantes
                </a>
                <a href="categorias.php" class="admin-nav-item active">
                    <span>🗂️</span> Categorías
                </a>
                <a href="promociones.php" class="admin-nav-item">
                    <span>🏷️</span> Promociones y Banners
                </a>
                <a href="../index.php" target="_blank" class="admin-nav-item">
                    <span>🌐</span> Ver Sitio Web
                </a>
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
                        <h1>Categorías Gastronómicas</h1>
                        <p>Agrega o administra las categorías que aparecen en el inicio y en el registro de restaurantes.</p>
                    </div>
                </div>
            </header>

            <?php if ($mensaje): ?>
                <div style="background:#DCFCE7; color:#166534; padding:12px 16px; border-radius:10px; margin-bottom:1.25rem; font-weight:700; font-size:0.9rem;">
                    ✅ <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="background:#FEE2E2; color:#991B1B; padding:12px 16px; border-radius:10px; margin-bottom:1.25rem; font-weight:700; font-size:0.9rem;">
                    ⚠️ <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- FORMULARIO PARA NUEVA CATEGORÍA -->
            <section class="admin-panel-card" style="margin-bottom:1.5rem;">
                <div class="panel-card-header">
                    <h2>Agregar nueva categoría</h2>
                </div>

                <form action="categorias.php" method="POST" class="modal-form">
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Nombre de la categoría *</label>
                            <input type="text" name="nombre" placeholder="Ej. Comida Mexicana, Alitas, Postres..." required>
                        </div>
                        <div class="form-group">
                            <label>Emoji / Ícono (Windows: tecla Win + .)</label>
                            <input type="text" name="icono" value="🍽️" maxlength="10" required>
                        </div>
                        <div class="form-group" style="justify-content:flex-end;">
                            <button type="submit" class="btn-admin-gold">+ Guardar categoría</button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- TABLA DE CATEGORÍAS -->
            <section class="admin-panel-card">
                <div class="panel-card-header">
                    <h2>Categorías registradas (<?= count($categorias) ?>)</h2>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Ícono</th>
                                <th>Nombre</th>
                                <th>Slug (URL)</th>
                                <th>Restaurantes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias as $c): ?>
                                <tr>
                                    <td style="font-size:1.5rem;"><?= htmlspecialchars($c['icono']) ?></td>
                                    <td><strong><?= htmlspecialchars($c['nombre']) ?></strong></td>
                                    <td><code><?= htmlspecialchars($c['slug']) ?></code></td>
                                    <td><?= $c['total_restaurantes'] ?> restaurante(s)</td>
                                    <td>
                                        <a href="categorias.php?eliminar=<?= $c['id'] ?>"
                                            onclick="return confirm('¿Eliminar la categoría <?= htmlspecialchars($c['nombre']) ?>?')"
                                            class="act-btn delete" title="Eliminar">🗑️</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        const toggleBtn = document.getElementById('toggleAdminMenu');
        const sidebar = document.getElementById('adminSidebar');
        if (toggleBtn) toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    </script>
</body>

</html>
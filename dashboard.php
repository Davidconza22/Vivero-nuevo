<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('dashboard');

$sinPermiso = isset($_GET['sin_permiso']) && $_GET['sin_permiso'] === '1';

$totalClientes = (int) $pdo->query("SELECT COUNT(*) FROM clientes WHERE estado = 'activo'")->fetchColumn();
$totalPlantas = (int) $pdo->query("SELECT COUNT(*) FROM productos WHERE tipo = 'planta' AND estado = 'activo'")->fetchColumn();
$totalInsumos = (int) $pdo->query("SELECT COUNT(*) FROM productos p WHERE p.tipo = 'insumo' AND p.estado = 'activo' AND p.categoria_insumo_id IS NOT NULL AND p.subcategoria_insumo_id IS NOT NULL AND EXISTS (SELECT 1 FROM categorias_insumos c WHERE c.id_categoria_insumo = p.categoria_insumo_id AND c.estado = 'activo') AND EXISTS (SELECT 1 FROM subcategorias_insumos s WHERE s.id_subcategoria_insumo = p.subcategoria_insumo_id AND s.id_categoria_insumo = p.categoria_insumo_id AND s.estado = 'activo')")->fetchColumn();
$existenciasBajas = (int) $pdo->query(
    "SELECT COUNT(*) FROM productos p WHERE p.estado = 'activo' AND p.tipo IN ('planta', 'insumo') AND p.stock_minimo > 0
     AND COALESCE((SELECT SUM(m.cantidad) FROM movimientos_inventario m WHERE m.producto_id = p.id), 0) > 0
     AND COALESCE((SELECT SUM(m.cantidad) FROM movimientos_inventario m WHERE m.producto_id = p.id), 0) <= p.stock_minimo"
)->fetchColumn();
$existenciasAgotadas = (int) $pdo->query(
    "SELECT COUNT(*) FROM productos p WHERE p.estado = 'activo' AND p.tipo IN ('planta', 'insumo')
     AND COALESCE((SELECT SUM(m.cantidad) FROM movimientos_inventario m WHERE m.producto_id = p.id), 0) <= 0"
)->fetchColumn();
$solicitudesPendientes = [];
$cantidadPendientes = 0;
if (es_administrador()) {
    $cantidadPendientes = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE estado_aprobacion = 'pendiente'")->fetchColumn();
    $solicitudesPendientes = $pdo->query("SELECT id, nombre, apellido, correo, creado_en FROM usuarios WHERE estado_aprobacion = 'pendiente' ORDER BY creado_en DESC, id DESC LIMIT 5")->fetchAll();
}

$rolVisible = es_administrador() ? 'ADMINISTRADOR/A' : 'EMPLEADO/A';
$tituloPagina = es_administrador() ? 'Panel de Administración' : 'Panel de Control';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
</head>
<body class="dashboard-body">
    <?php $paginaActiva = 'inicio'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area">
            <?php if ($sinPermiso): ?><p class="notice notice-error" role="alert" data-swal-error>No tienes permiso para acceder a ese módulo.</p><?php endif; ?>
            <section class="profile-banner dashboard-banner">
                <div class="profile-banner-copy"><span>VIVERO BUGAMBILIAS · PANEL INTERNO</span><h1><?php echo escapar($rolVisible); ?></h1><p>Sistema de gestión de producción, inventario y ventas del vivero.</p><div class="operational-status"><i></i> Sistema operativo</div></div>
                <div class="profile-banner-avatar"><?php $fotoDashboard = foto_perfil_visible(isset($_SESSION['foto_perfil_url']) ? $_SESSION['foto_perfil_url'] : ''); if ($fotoDashboard !== ''): ?><img src="<?php echo escapar($fotoDashboard); ?>" alt="Foto de <?php echo escapar($_SESSION['usuario_nombre']); ?>" onerror="this.style.display='none'"><?php endif; ?><span><?php echo escapar(mb_strtoupper(mb_substr($_SESSION['usuario_nombre'], 0, 1, 'UTF-8'), 'UTF-8')); ?></span></div>
            </section>
            <section class="metric-grid profile-metrics" aria-label="Resumen del vivero">
                <article class="metric-card"><span>Clientes activos</span><strong><?php echo $totalClientes; ?></strong><i class="fa-solid fa-users"></i></article>
                <article class="metric-card"><span>Plantas registradas</span><strong><?php echo $totalPlantas; ?></strong><i class="fa-solid fa-seedling"></i></article>
                <article class="metric-card"><span>Insumos registrados</span><strong><?php echo $totalInsumos; ?></strong><i class="fa-solid fa-boxes-stacked"></i></article>
                <article class="metric-card metric-warning"><span>Stock bajo</span><strong><?php echo $existenciasBajas; ?></strong><i class="fa-solid fa-triangle-exclamation"></i></article>
                <article class="metric-card metric-danger"><span>Agotados</span><strong><?php echo $existenciasAgotadas; ?></strong><i class="fa-solid fa-circle-exclamation"></i></article>
            </section>
            <section class="dashboard-columns">
                <article class="welcome-card dashboard-shortcuts">
                    <span class="profile-label">ACCESOS DEL SISTEMA</span><h3>Gestión del vivero</h3><p>Consulta los módulos disponibles para tu perfil y registra cambios de forma controlada.</p>
                    <div class="dashboard-links"><?php if (puede_acceder_modulo('plantas')): ?><a href="plantas.php"><i class="fa-solid fa-seedling"></i> Plantas</a><?php endif; ?><?php if (puede_acceder_modulo('insumos')): ?><a href="insumos.php"><i class="fa-solid fa-boxes-stacked"></i> Insumos</a><?php endif; ?><?php if (puede_acceder_modulo('clientes')): ?><a href="clientes.php"><i class="fa-solid fa-users"></i> Clientes</a><?php endif; ?><?php if (puede_acceder_modulo('usuarios')): ?><a href="usuarios.php"><i class="fa-solid fa-user-gear"></i> Gestionar usuarios</a><?php endif; ?></div>
                </article>
                <article class="welcome-card dashboard-activity">
                    <div class="activity-heading"><div><span class="profile-label">ACTIVIDAD RECIENTE</span><h3><?php echo es_administrador() ? 'Solicitudes de acceso' : 'Estado del sistema'; ?></h3></div><?php if (es_administrador()): ?><span class="approval-count"><?php echo $cantidadPendientes; ?></span><?php endif; ?></div>
                    <?php if (es_administrador()): ?>
                        <?php if (!$solicitudesPendientes): ?><p class="activity-empty">No hay nuevos usuarios pendientes de aprobación.</p><?php else: ?><ul class="activity-list"><?php foreach ($solicitudesPendientes as $solicitud): ?><li><span class="activity-dot"></span><span><strong><?php echo escapar(nombre_completo($solicitud['nombre'], $solicitud['apellido'])); ?></strong><small><?php echo escapar($solicitud['correo']); ?> · <?php echo escapar($solicitud['creado_en']); ?></small></span><a href="usuarios.php#pendientes" aria-label="Revisar solicitud de <?php echo escapar(nombre_completo($solicitud['nombre'], $solicitud['apellido'])); ?>"><i class="fa-solid fa-arrow-right"></i></a></li><?php endforeach; ?></ul><?php endif; ?>
                        <a class="activity-link" href="usuarios.php#pendientes">Ver y asignar roles</a>
                    <?php else: ?>
                        <p class="activity-empty">Tu cuenta está habilitada como empleado/a. Usa los accesos del panel para continuar con tus funciones operativas autorizadas.</p>
                    <?php endif; ?>
                </article>
            </section>
        </main>
    </div>
</body>
</html>

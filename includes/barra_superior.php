<?php
$pendientesHeader = [];
$cantidadPendientesHeader = 0;
if (es_administrador()) {
    $cantidadPendientesHeader = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE estado_aprobacion = 'pendiente'")->fetchColumn();
    $columnasUsuariosHeader = $pdo->query('SHOW COLUMNS FROM `usuarios`')->fetchAll(PDO::FETCH_COLUMN, 0);
    $columnaApellidoHeader = in_array('apellido', $columnasUsuariosHeader, true) ? 'apellido' : "'' AS apellido";
    $pendientesHeader = $pdo->query("SELECT id, nombre, " . $columnaApellidoHeader . ", correo FROM usuarios WHERE estado_aprobacion = 'pendiente' ORDER BY creado_en ASC, id ASC LIMIT 5")->fetchAll();
}
$nombreActivo = isset($_SESSION['usuario_nombre']) ? $_SESSION['usuario_nombre'] : '';
$partesNombre = preg_split('/\s+/', trim($nombreActivo), -1, PREG_SPLIT_NO_EMPTY);
$inicialesActivo = '';
if (!empty($partesNombre)) {
    $inicialesActivo = mb_strtoupper(mb_substr($partesNombre[0], 0, 1, 'UTF-8'), 'UTF-8');
    if (count($partesNombre) > 1) {
        $inicialesActivo .= mb_strtoupper(mb_substr($partesNombre[count($partesNombre) - 1], 0, 1, 'UTF-8'), 'UTF-8');
    }
}
$fotoActiva = foto_perfil_visible(isset($_SESSION['foto_perfil_url']) ? $_SESSION['foto_perfil_url'] : '');
$nombresModulosHeader = [
    'inicio' => 'Dashboard',
    'usuarios' => 'Usuarios',
    'clientes' => 'Clientes',
    'plantas' => 'Plantas',
    'insumos' => 'Insumos',
    'produccion' => 'Producción',
    'proveedores' => 'Proveedores',
    'compras' => 'Compras',
    'perfil' => 'Configuración',
];
$paginaHeader = isset($paginaActiva) ? $paginaActiva : '';
$nombreModuloHeader = isset($nombresModulosHeader[$paginaHeader])
    ? $nombresModulosHeader[$paginaHeader]
    : (isset($tituloPagina) ? $tituloPagina : 'Módulos');
if (isset($tituloPagina) && stripos($tituloPagina, 'perfil') !== false) {
    $nombreModuloHeader = 'Configuración';
}
?>
<header class="top-header">
    <div class="header-left"><button class="menu-toggle-btn" id="module-menu-toggle" type="button" title="Abrir menú de módulos" aria-label="Abrir menú de módulos" aria-controls="sidebar" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button><span class="current-module-label"><?php echo escapar($nombreModuloHeader); ?></span></div>
    <div class="header-center"><span class="header-nursery-name">VIVERO BUGAMBILIAS</span><h2><?php echo escapar($tituloPagina); ?></h2></div>
    <div class="header-right">
        <?php if (es_administrador()): ?>
            <details class="notification-menu">
                <summary aria-label="Notificaciones, <?php echo $cantidadPendientesHeader; ?> solicitudes pendientes"><i class="fa-regular fa-bell"></i><?php if ($cantidadPendientesHeader > 0): ?><span class="notification-badge"><?php echo $cantidadPendientesHeader > 99 ? '99+' : $cantidadPendientesHeader; ?></span><?php endif; ?></summary>
                <div class="notification-popover"><strong>Nuevos usuarios</strong>
                    <?php if (!$pendientesHeader): ?><p>No hay solicitudes pendientes.</p><?php else: ?><ul><?php foreach ($pendientesHeader as $pendiente): ?><li><span><?php echo escapar(nombre_completo($pendiente['nombre'], $pendiente['apellido'])); ?><small><?php echo escapar($pendiente['correo']); ?></small></span></li><?php endforeach; ?></ul><?php endif; ?>
                    <a href="usuarios.php#pendientes">Ver y Asignar Rol</a>
                </div>
            </details>
        <?php endif; ?>
        <details class="header-user-menu">
            <summary class="header-user-link" aria-label="Abrir menú de perfil de <?php echo escapar($nombreActivo); ?>">
            <span class="header-user-copy"><strong><?php echo escapar($nombreActivo); ?></strong><small><?php echo escapar($_SESSION['rol'] === 'Administrador' ? 'ADMINISTRADOR/A' : 'EMPLEADO/A'); ?></small></span>
            <span class="header-avatar"><?php if ($fotoActiva !== ''): ?><img src="<?php echo escapar($fotoActiva); ?>" alt="Foto de <?php echo escapar($nombreActivo); ?>" onerror="this.style.display='none'"><?php endif; ?><span><?php echo escapar($inicialesActivo); ?></span></span>
            </summary>
            <div class="header-user-popover"><strong><?php echo escapar($nombreActivo); ?></strong><small><?php echo escapar($_SESSION['rol'] === 'Administrador' ? 'ADMINISTRADOR/A' : 'EMPLEADO/A'); ?></small><a href="perfil.php"><i class="fa-regular fa-user"></i> Ver mi perfil</a></div>
        </details>
        <form method="post" action="logout.php" data-confirm="¿Deseas cerrar sesión?" data-confirm-title="Cerrar sesión" data-confirm-label="Salir" data-alert-entity="Sesión"><input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>"><button type="submit" class="btn-logout-icon" title="Cerrar sesión" aria-label="Cerrar sesión"><i class="fa-solid fa-right-from-bracket"></i></button></form>
    </div>
</header>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="app.js?v=20261203-module-mosaic-1"></script>
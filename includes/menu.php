<?php $paginaActiva = isset($paginaActiva) ? $paginaActiva : ''; ?>
<aside id="sidebar" class="sidebar" role="dialog" aria-modal="true" aria-labelledby="sidebar-title" aria-hidden="true" inert>
    <div class="sidebar-header">
        <h3 class="sidebar-brand" id="sidebar-title"><a href="dashboard.php"><i class="fa-solid fa-leaf" aria-hidden="true"></i><span>Vivero Bugambilias</span></a></h3>
        <button class="close-btn" type="button" aria-label="Cerrar menú de módulos"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <nav class="sidebar-menu" aria-label="Módulos del sistema">
        <label class="sidebar-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input id="module-search" type="search" aria-label="Buscar módulo" placeholder="Buscar módulo" autocomplete="off">
        </label>
        <ul>
            <?php if (puede_acceder_modulo('dashboard')): ?>
                <li><a href="dashboard.php" class="module-card module-card--green <?php echo $paginaActiva === 'inicio' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'inicio' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--green"><i class="fa-solid fa-house" aria-hidden="true"></i></span><span class="module-card-label">Dashboard</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('usuarios')): ?>
                <li><a href="usuarios.php" class="module-card module-card--gray <?php echo $paginaActiva === 'usuarios' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'usuarios' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--gray"><i class="fa-solid fa-user-gear" aria-hidden="true"></i></span><span class="module-card-label">Usuarios</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('clientes')): ?>
                <li><a href="clientes.php" class="module-card module-card--green <?php echo $paginaActiva === 'clientes' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'clientes' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--green"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span class="module-card-label">Clientes</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('plantas')): ?>
                <li><a href="plantas.php" class="module-card module-card--green <?php echo $paginaActiva === 'plantas' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'plantas' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--green"><i class="fa-solid fa-seedling" aria-hidden="true"></i></span><span class="module-card-label">Plantas</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('insumos')): ?>
                <li><a href="insumos.php" class="module-card module-card--amber <?php echo $paginaActiva === 'insumos' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'insumos' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--amber"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span><span class="module-card-label">Insumos</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('produccion')): ?>
                <li><a href="produccion.php" class="module-card module-card--amber <?php echo $paginaActiva === 'produccion' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'produccion' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--amber"><i class="fa-solid fa-industry" aria-hidden="true"></i></span><span class="module-card-label">Producción</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('proveedores')): ?>
                <li><a href="proveedores.php" class="module-card module-card--amber <?php echo $paginaActiva === 'proveedores' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'proveedores' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--amber"><i class="fa-solid fa-truck-field" aria-hidden="true"></i></span><span class="module-card-label">Proveedores</span></a></li>
            <?php endif; ?>
            <?php if (puede_acceder_modulo('compras')): ?>
                <li><a href="compras.php" class="module-card module-card--teal <?php echo $paginaActiva === 'compras' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'compras' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--teal"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i></span><span class="module-card-label">Compras</span></a></li>
            <?php endif; ?>
            <li><span class="module-card module-card--teal" aria-disabled="true"><span class="module-card-icon module-card-icon--teal"><i class="fa-solid fa-money-bill-wave" aria-hidden="true"></i></span><span class="module-card-label">Ventas</span></span></li>
            <li><span class="module-card module-card--teal" aria-disabled="true"><span class="module-card-icon module-card-icon--teal"><i class="fa-solid fa-chart-line" aria-hidden="true"></i></span><span class="module-card-label">Reportes</span></span></li>
            <?php if (puede_acceder_modulo('perfil')): ?>
                <li><a href="perfil.php" class="module-card module-card--gray <?php echo $paginaActiva === 'perfil' ? 'active' : ''; ?>" <?php echo $paginaActiva === 'perfil' ? 'aria-current="page"' : ''; ?>><span class="module-card-icon module-card-icon--gray"><i class="fa-solid fa-gear" aria-hidden="true"></i></span><span class="module-card-label">Configuración</span></a></li>
            <?php endif; ?>
        </ul>
        <p class="sidebar-no-results" role="status" aria-live="polite" hidden>Sin resultados</p>
    </nav>
</aside>
<div id="overlay" class="overlay" aria-hidden="true"></div>

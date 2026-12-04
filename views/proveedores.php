<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(token_csrf()); ?>">
    <title>Proveedores - Vivero Bugambilias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
    <link rel="stylesheet" href="assets/css/proveedores-compras.css?v=1">
</head>
<body class="dashboard-body">
    <?php $paginaActiva = 'proveedores'; require __DIR__ . '/../includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/../includes/barra_superior.php'; ?>
        <main class="content-area commerce-page">
            <section class="commerce-hero">
                <div><span class="commerce-eyebrow"><i class="fa-solid fa-truck-field"></i> Gestión de abastecimiento</span><h1>Proveedores</h1><p>Administra tus contactos y consulta su historial de entregas y compras.</p></div>
                <button class="commerce-primary" id="provider-add" type="button"><i class="fa-solid fa-plus"></i> Nuevo proveedor</button>
            </section>
            <section class="commerce-panel">
                <div class="commerce-toolbar">
                    <label class="commerce-search"><span class="visually-hidden">Buscar proveedor</span><i class="fa-solid fa-magnifying-glass"></i><input id="provider-search" type="search" placeholder="Buscar por nombres, apellidos o cédula"></label>
                    <select id="provider-type" aria-label="Filtrar por tipo de abastecimiento"><option value="">Todos los tipos</option><option>Plantas</option><option>Materiales</option><option>Insumos</option><option>Mixto</option></select>
                </div>
                <div class="commerce-table-wrap"><table class="commerce-table"><thead><tr><th>Nombres</th><th>Apellidos</th><th>Cédula</th><th>Celular</th><th>Correo</th><th>Provincia</th><th>Ciudad / Cantón</th><th>Parroquia</th><th>Abastecimiento</th><th>Acciones</th></tr></thead><tbody id="providers-body"></tbody></table><div class="commerce-empty" id="providers-empty" hidden>No hay proveedores que coincidan con los filtros.</div></div>
            </section>
        </main>
    </div>

    <dialog class="vivero-dialog commerce-dialog" id="provider-dialog">
        <form id="provider-form" class="commerce-form">
            <div class="commerce-dialog-heading"><div><span class="commerce-eyebrow">Datos del contacto</span><h2 id="provider-dialog-title">Registrar proveedor</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div>
            <input id="provider-id" type="hidden">
            <label>Nombres<input id="provider-names" name="nombres" maxlength="150" required></label>
            <label>Apellidos<input id="provider-surnames" name="apellidos" maxlength="150" required></label>
            <label>Cédula<input id="provider-cedula" name="cedula" inputmode="numeric" maxlength="13" required></label>
            <label>Celular<input id="provider-phone" name="celular" type="tel" maxlength="20" required></label>
            <label>Correo electrónico<input id="provider-email" name="correo" type="email" maxlength="100" required></label>
            <label>Provincia<select id="provider-province" name="provincia" required></select></label>
            <label>Ciudad<select id="provider-city" name="ciudad" required disabled><option value="">Selecciona primero una provincia</option></select></label>
            <label>Cantón<select id="provider-canton" name="canton" required disabled><option value="">Selecciona primero una ciudad</option></select></label>
            <label>Parroquia<select id="provider-parish" name="parroquia" required disabled><option value="">Selecciona primero un cantón</option></select></label>
            <label class="commerce-wide">Tipo de abastecimiento<select id="provider-supply-type" name="tipo" required><option value="">Selecciona un tipo</option><option>Plantas</option><option>Materiales</option><option>Insumos</option><option>Mixto</option></select></label>
            <div class="commerce-form-actions commerce-wide"><button class="commerce-secondary" type="button" data-close-dialog>Cancelar</button><button class="commerce-primary" type="submit">Guardar proveedor</button></div>
        </form>
    </dialog>

    <dialog class="vivero-dialog commerce-dialog" id="provider-history-dialog">
        <div class="commerce-dialog-content">
            <div class="commerce-dialog-heading"><div><span class="commerce-eyebrow">Compras registradas</span><h2 id="provider-history-title">Historial de abastecimiento</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div>
            <div id="provider-history-content" class="history-list"></div>
        </div>
    </dialog>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
    <script src="assets/js/proveedores.js?v=5" defer></script>
</body>
</html>

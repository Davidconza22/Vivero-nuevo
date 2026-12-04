<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(token_csrf()); ?>">
    <title>Compras - Vivero Bugambilias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
    <link rel="stylesheet" href="assets/css/proveedores-compras.css?v=1">
</head>
<body class="dashboard-body">
    <?php $paginaActiva = 'compras'; require __DIR__ . '/../includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/../includes/barra_superior.php'; ?>
        <main class="content-area commerce-page">
            <section class="commerce-hero">
                <div><span class="commerce-eyebrow"><i class="fa-solid fa-cart-shopping"></i> Ingresos de vivero</span><h1>Compras</h1><p>Registra plantas para crecimiento e insumos para el inventario en una sola operación.</p></div>
                <button class="commerce-primary" id="purchase-add" type="button"><i class="fa-solid fa-plus"></i> Nueva compra</button>
            </section>
            <section class="commerce-panel">
                <div class="commerce-toolbar purchase-filters">
                    <label>Desde<input id="filter-from" type="date"></label><label>Hasta<input id="filter-to" type="date"></label>
                    <select id="filter-provider" aria-label="Filtrar por proveedor"><option value="">Todos los proveedores</option></select>
                    <select id="filter-item-type" aria-label="Filtrar por tipo de ítem"><option value="">Todos los tipos</option><option>Planta</option><option>Material</option><option>Insumo</option></select>
                    <button class="commerce-secondary" id="clear-filters" type="button">Limpiar</button>
                </div>
                <div class="commerce-table-wrap"><table class="commerce-table"><thead><tr><th>Fecha</th><th>Proveedor</th><th>Comprobante</th><th>Ítems</th><th>Total</th><th>Registrado por</th><th></th></tr></thead><tbody id="purchases-body"></tbody></table><div class="commerce-empty" id="purchases-empty" hidden>No hay compras para los filtros seleccionados.</div></div>
            </section>
        </main>
    </div>

    <dialog class="vivero-dialog commerce-dialog purchase-dialog" id="purchase-dialog">
        <form id="purchase-form" class="commerce-form">
            <div class="commerce-dialog-heading commerce-wide"><div><span class="commerce-eyebrow">Maestro - detalle</span><h2>Nueva compra</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div>
            <div class="provider-picker commerce-wide"><label>Proveedor<select id="purchase-provider" required><option value="">Selecciona proveedor activo</option></select></label><button class="commerce-secondary" id="quick-provider-open" type="button"><i class="fa-solid fa-user-plus"></i> Nuevo proveedor</button></div>
            <label>Fecha de compra<input id="purchase-date" type="date" required></label>
            <label>Número de comprobante<input id="purchase-receipt" maxlength="50" placeholder="Factura o referencia"></label>
            <label class="commerce-wide">Observaciones<textarea id="purchase-notes" maxlength="5000" rows="2"></textarea></label>
            <div class="commerce-wide items-heading"><h3>Detalle de compra</h3><div><button class="commerce-secondary" id="manage-sizes" type="button"><i class="fa-solid fa-ruler-combined"></i> Categorías</button> <button class="commerce-secondary" id="add-item" type="button"><i class="fa-solid fa-plus"></i> Agregar ítem</button></div></div>
            <div class="commerce-wide purchase-items" id="purchase-items"></div>
            <div class="commerce-wide purchase-total"><span>Total de compra</span><strong id="purchase-total">$0.00</strong></div>
            <div class="commerce-form-actions commerce-wide"><button class="commerce-secondary" type="button" data-close-dialog>Cancelar</button><button class="commerce-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i> Guardar compra</button></div>
        </form>
    </dialog>

    <dialog class="vivero-dialog commerce-dialog" id="quick-provider-dialog">
        <form id="quick-provider-form" class="commerce-form">
            <div class="commerce-dialog-heading commerce-wide"><div><span class="commerce-eyebrow">Registro rápido</span><h2>Nuevo proveedor</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div>
            <label>Nombres<input name="nombres" maxlength="150" required></label>
            <label>Apellidos<input name="apellidos" maxlength="150" required></label>
            <label>Cédula<input name="cedula" inputmode="numeric" maxlength="13" required></label>
            <label>Celular<input name="celular" type="tel" maxlength="20" required></label>
            <label>Correo<input name="correo" type="email" maxlength="100" required></label>
            <label>Provincia<select name="provincia" class="province-select" required></select></label>
            <label>Ciudad<select name="ciudad" class="city-select" required disabled><option value="">Selecciona primero una provincia</option></select></label>
            <label>Cantón<select name="canton" class="canton-select" required disabled><option value="">Selecciona primero una ciudad</option></select></label>
            <label>Parroquia<select name="parroquia" class="parish-select" required disabled><option value="">Selecciona primero un cantón</option></select></label>
            <label class="commerce-wide">Tipo de abastecimiento<select name="tipo" required><option value="">Selecciona un tipo</option><option>Plantas</option><option>Materiales</option><option>Insumos</option><option>Mixto</option></select></label>
            <div class="commerce-form-actions commerce-wide"><button class="commerce-secondary" type="button" data-close-dialog>Cancelar</button><button class="commerce-primary" type="submit">Guardar y seleccionar</button></div>
        </form>
    </dialog>

    <dialog class="vivero-dialog commerce-dialog" id="size-category-dialog">
        <form id="size-category-form" class="commerce-form">
            <div class="commerce-dialog-heading commerce-wide"><div><span class="commerce-eyebrow">Catálogo de tamaños</span><h2>Nueva categoría de planta</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div>
            <label class="commerce-wide">Editar categoría existente<select id="size-existing"><option value="">Crear una categoría nueva</option></select></label>
            <label>Nombre<input name="nombre" maxlength="50" placeholder="Ej. Pequeña" required></label>
            <label>Rango de tamaño<input name="rango" maxlength="50" placeholder="Ej. 10 - 25 cm" required></label>
            <label>Precio referencial<input name="precio" type="number" min="0" max="99999999.99" step="0.01" value="0" required></label>
            <label>Descripción<input name="descripcion" maxlength="150"></label>
            <div class="commerce-form-actions commerce-wide"><button class="commerce-secondary" id="size-new" type="button">Limpiar / nueva</button><button class="commerce-secondary" type="button" data-close-dialog>Cancelar</button><button class="commerce-primary" type="submit">Guardar categoría</button></div>
        </form>
    </dialog>

    <dialog class="vivero-dialog commerce-dialog" id="purchase-detail-dialog"><div class="commerce-dialog-content"><div class="commerce-dialog-heading"><div><span class="commerce-eyebrow">Desglose de operación</span><h2>Detalle de compra</h2></div><button class="dialog-close-button" type="button" data-close-dialog aria-label="Cerrar">&times;</button></div><div id="purchase-detail-content"></div></div></dialog>

    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
    <script src="assets/js/compras.js?v=2" defer></script>
</body>
</html>

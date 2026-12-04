<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('plantas');

$tituloPagina = 'Panel de Administración';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(token_csrf()); ?>">
    <title>Plantas - Vivero Bugambilias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="plantas.css?v=20261203-module-mosaic-1">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
</head>
<body class="dashboard-body plants-module">
    <?php $paginaActiva = 'plantas'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area plants-page">
            <section class="plants-intro">
                <div>
                    <span class="plants-eyebrow"><i class="fa-solid fa-leaf"></i> Inventario del vivero</span>
                    <h1>Catálogo de plantas</h1>
                    <p>Consulta, organiza y actualiza las plantas disponibles.</p>
                </div>
                <button class="plants-primary-button" id="add-plant-button" type="button" disabled><i class="fa-solid fa-plus"></i> Registrar nueva planta</button>
            </section>
            <p class="plants-notice" id="plants-notice" role="status" aria-live="polite" hidden></p>
            <section class="plants-layout" aria-label="Inventario de plantas">
                <aside class="plants-filter-panel" aria-label="Filtros de categorías">
                    <div class="plants-filter-heading"><div><h2>Categorías</h2><p>Filtra el catálogo</p></div><i class="fa-solid fa-sliders" aria-hidden="true"></i></div>
                    <label class="plants-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span class="visually-hidden">Buscar planta</span><input id="plant-search" type="search" placeholder="Buscar por nombre o especie..." autocomplete="off"></label>
                    <div class="plants-filter-dropdown" id="plants-filter-dropdown">
                        <button class="plants-filter-trigger" id="plants-filter-trigger" type="button" aria-expanded="false" aria-haspopup="listbox" aria-controls="plants-filter-popover"><i class="fa-solid fa-filter" aria-hidden="true"></i><span id="plants-filter-trigger-label">Todas las plantas</span><i class="fa-solid fa-chevron-down plants-filter-trigger-chevron" aria-hidden="true"></i></button>
                        <div class="plants-filter-popover" id="plants-filter-popover" role="listbox" aria-label="Filtrar por categoría o subcategoría" hidden></div>
                        <select id="plant-category-filter" class="plants-filter-native" tabindex="-1" aria-hidden="true"><option value="all">Todas las plantas</option></select>
                    </div>
                </aside>
                <section class="plants-inventory">
                    <div class="inventory-toolbar">
                        <div><h2>Inventario</h2><p><span id="visible-count">0</span> plantas en esta vista</p></div>
                    </div>
                    <div class="plants-card-grid" id="plants-card-grid" aria-live="polite"></div>
                    <div class="plants-empty-state" id="plants-empty-state" hidden><i class="fa-solid fa-leaf" aria-hidden="true"></i><h3>No hay plantas para mostrar</h3><p>Prueba otro filtro o registra una nueva planta.</p></div>
                    <p class="plants-price-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> El precio puede ingresarse manualmente o calcularse con costo unitario y margen. El stock refleja los movimientos registrados en el inventario.</p>
                </section>
            </section>
        </main>
    </div>
    <dialog class="vivero-dialog plant-dialog" id="plant-dialog" aria-labelledby="plant-dialog-title">
        <form id="plant-form" class="plant-form" data-confirm="¿Confirmas guardar los datos de esta planta?" data-confirm-title="Guardar cambios" data-confirm-label="Guardar" data-alert-entity="Planta" data-alert-state="Activo" data-can-adjust-stock="<?php echo es_administrador() ? '1' : '0'; ?>">
            <div class="plant-dialog-heading vivero-dialog__header"><div><span class="plants-eyebrow vivero-dialog__eyebrow">Catálogo</span><h2 class="vivero-dialog__title" id="plant-dialog-title">Registrar planta</h2></div><button class="dialog-close-button vivero-dialog__close" id="close-plant-dialog" type="button" aria-label="Cerrar formulario"><i class="fa-solid fa-xmark"></i></button></div>
            <input id="plant-id" type="hidden">
            <div class="plant-form-grid">
                <label class="plant-field plant-field-full" for="plant-common-name">Nombre común<input id="plant-common-name" name="commonName" type="text" maxlength="120"></label>
                <label class="plant-field plant-field-full" for="plant-scientific-name">Nombre científico<input id="plant-scientific-name" name="scientificName" type="text" maxlength="120"></label>
                <div class="plant-field plant-field-full">
                    <label for="plant-category">Categoría</label>
                    <div class="plant-select-action"><select id="plant-category" name="category" required></select><button class="plants-secondary-button plant-inline-button" id="show-add-category" type="button">Nueva categoría</button></div>
                    <div class="plant-quick-create" id="category-creator" hidden><input id="new-category-name" type="text" maxlength="80" placeholder="Nombre de la categoría" aria-label="Nombre de la nueva categoría"><button class="plants-secondary-button plant-inline-button" id="save-category" type="button">Agregar</button><button class="plant-quick-cancel" id="cancel-category" type="button">Cancelar</button></div>
                </div>
                <div class="plant-field plant-field-full">
                    <label for="plant-subcategory">Subcategoría</label>
                    <div class="plant-select-action"><select id="plant-subcategory" name="subcategory" required></select><button class="plants-secondary-button plant-inline-button" id="show-add-subcategory" type="button">Nueva subcategoría</button></div>
                    <div class="plant-quick-create" id="subcategory-creator" hidden><input id="new-subcategory-name" type="text" maxlength="100" placeholder="Nombre de la subcategoría" aria-label="Nombre de la nueva subcategoría"><button class="plants-secondary-button plant-inline-button" id="save-subcategory" type="button">Agregar</button><button class="plant-quick-cancel" id="cancel-subcategory" type="button">Cancelar</button></div>
                </div>
                <label class="plant-field plant-field-full" for="plant-price-mode">Forma de fijar precio<select id="plant-price-mode" name="priceMode"><option value="manual">Precio de venta manual</option><option value="margin">Costo unitario + margen</option></select></label>
                <label class="plant-field" for="plant-cost">Costo unitario (USD)<input id="plant-cost" name="cost" type="number" min="0" max="999999.99" step="0.01" value="0"></label>
                <label class="plant-field" for="plant-margin">Margen (%)<input id="plant-margin" name="margin" type="number" min="0" max="999999.99" step="0.01" value="0"></label>
                <label class="plant-field plant-field-full" for="plant-price">Precio de venta (USD)<input id="plant-price" name="price" type="number" min="0" max="999999.99" step="0.01" required></label>
                <label class="plant-field" for="plant-stock"><?php echo es_administrador() ? 'Stock inicial' : 'Stock disponible (solo lectura)'; ?><input id="plant-stock" name="stock" type="number" min="0" max="999999.999" step="0.001" required <?php echo es_administrador() ? '' : 'readonly aria-readonly="true"'; ?>></label>
                <label class="plant-field" for="plant-image">URL de imagen (opcional)<input id="plant-image" name="image" type="url" maxlength="500" placeholder="https://..."></label>
            </div>
            <p class="plant-form-error" id="plant-form-error" role="alert" hidden></p>
            <div class="plant-dialog-actions"><button class="plants-secondary-button" id="cancel-plant-dialog" type="button">Cancelar</button><button class="plants-primary-button" type="submit"><i class="fa-solid fa-floppy-disk"></i> Guardar planta</button></div>
        </form>
    </dialog>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
    <script src="plantas.js?v=20261202-stock-role-1" defer></script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('insumos');

$tituloPagina = 'Módulo de Insumos';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(token_csrf()); ?>">
    <title>Insumos - Vivero Bugambilias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="insumos.css?v=20261203-module-mosaic-1">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
</head>
<body class="dashboard-body supplies-module">
    <?php $paginaActiva = 'insumos'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area supplies-page">
            <section class="supplies-hero">
                <div><span class="supplies-eyebrow"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Control de materiales</span><h1>Inventario de insumos</h1><p>Consulta existencias, administra materiales y detecta a tiempo lo que necesita reposición.</p></div>
                <button class="supplies-primary-button" id="add-supply-button" type="button" disabled><i class="fa-solid fa-plus" aria-hidden="true"></i> Registrar nuevo insumo</button>
            </section>
            <p class="supplies-notice" id="supplies-notice" role="status" aria-live="polite" hidden></p>
            <section class="supplies-summary" aria-label="Resumen del inventario">
                <article class="supply-metric"><span class="supply-metric-icon"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span><div><span class="supply-metric-label">Insumos registrados</span><strong id="total-supplies">0</strong></div></article>
                <article class="supply-metric warning"><span class="supply-metric-icon"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span><div><span class="supply-metric-label">Requieren reposición</span><strong id="low-stock-count">0</strong></div></article>
                <article class="supply-metric"><span class="supply-metric-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span><div><span class="supply-metric-label">Categorías activas</span><strong id="category-count">0</strong></div></article>
            </section>
            <section class="supplies-layout" aria-label="Inventario de insumos">
                <section class="supplies-inventory">
                    <div class="supplies-toolbar"><div><h2>Insumos disponibles</h2><p><span id="visible-supply-count">0</span> insumos en esta vista</p></div><div class="supplies-controls"><label class="supplies-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span class="visually-hidden">Buscar insumo</span><input id="supply-search" type="search" placeholder="Buscar insumo..." autocomplete="off"></label><div class="supplies-filter-dropdown" id="supplies-filter-dropdown"><button class="supplies-filter-trigger" id="supplies-filter-trigger" type="button" aria-expanded="false" aria-haspopup="listbox" aria-controls="supplies-filter-popover"><i class="fa-solid fa-filter" aria-hidden="true"></i><span id="supplies-filter-trigger-label">Todos los insumos</span><i class="fa-solid fa-chevron-down supplies-filter-trigger-chevron" aria-hidden="true"></i></button><nav class="supplies-filter-popover" id="supply-category-filters" aria-label="Filtrar por categoría o subcategoría" role="listbox" hidden></nav></div></div></div>
                    <div class="supplies-table-wrap">
                        <table class="supplies-table">
                            <thead><tr><th scope="col"><span class="visually-hidden">Imagen</span></th><th scope="col">Insumo</th><th scope="col">Clasificación</th><th scope="col">Costo unitario</th><th scope="col">Disponible</th><th scope="col">Stock mínimo</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
                            <tbody id="supplies-table-body"></tbody>
                        </table>
                        <div class="supplies-empty-state" id="supplies-empty-state" hidden><i class="fa-solid fa-box-open" aria-hidden="true"></i><h3>No hay insumos para mostrar</h3><p>Cambia la búsqueda o registra un nuevo insumo.</p></div>
                    </div>
                    <p class="supplies-footnote"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> El stock disponible se calcula con movimientos de inventario. Los insumos nuevos solo aparecen cuando los registres.</p>
                </section>
            </section>
        </main>
    </div>
    <dialog class="vivero-dialog supply-dialog" id="supply-dialog" aria-labelledby="supply-dialog-title">
        <form class="supply-form" id="supply-form" data-confirm="¿Confirmas guardar los datos de este insumo?" data-confirm-title="Guardar cambios" data-confirm-label="Guardar" data-alert-entity="Insumo" data-alert-state="Activo">
            <div class="supply-dialog-heading vivero-dialog__header"><div><span class="supplies-eyebrow vivero-dialog__eyebrow">Inventario de insumos</span><h2 class="vivero-dialog__title" id="supply-dialog-title">Registrar nuevo insumo</h2></div><button class="supply-close-button vivero-dialog__close" id="close-supply-dialog" type="button" aria-label="Cerrar formulario"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
            <input id="supply-id" type="hidden">
            <div class="supply-form-grid">
                <label class="supply-field" for="supply-name">Nombre del insumo<input id="supply-name" type="text" maxlength="120" placeholder="Ej. Tierra de siembra" required></label>
                <label class="supply-field" for="supply-unit">Unidad de medida<select id="supply-unit" required><option value="unidad">Unidad</option><option value="paquete">Paquete</option><option value="saco">Saco</option><option value="kg">Kilogramo (kg)</option><option value="g">Gramo (g)</option><option value="litro">Litro</option><option value="ml">Mililitro</option><option value="metro">Metro</option><option value="m2">Metro cuadrado (m²)</option><option value="rollo">Rollo</option><option value="kit">Kit</option></select></label>
                <label class="supply-field supply-field-full" for="supply-description">Descripción (opcional)<input id="supply-description" type="text" maxlength="500" placeholder="Detalles del insumo"></label>
                <label class="supply-field supply-field-full" for="supply-image">URL directa de imagen (opcional)<input id="supply-image" type="url" maxlength="500" placeholder="https://sitio.com/imagen.jpg"></label>
                <div class="supply-field supply-field-full"><label for="supply-category">Categoría</label><div class="supply-select-action"><select id="supply-category" required></select><button class="supplies-secondary-button supply-inline-button" id="show-add-category" type="button">Nueva categoría</button></div><div class="supply-quick-create" id="category-creator" hidden><input id="new-category-name" type="text" maxlength="80" placeholder="Nombre de la categoría" aria-label="Nombre de la nueva categoría"><button class="supplies-secondary-button supply-inline-button" id="save-category" type="button">Agregar</button><button class="supply-quick-cancel" id="cancel-category" type="button">Cancelar</button></div></div>
                <div class="supply-field supply-field-full"><label for="supply-subcategory">Subcategoría</label><div class="supply-select-action"><select id="supply-subcategory" required></select><button class="supplies-secondary-button supply-inline-button" id="show-add-subcategory" type="button" disabled>Nueva subcategoría</button></div><div class="supply-quick-create" id="subcategory-creator" hidden><input id="new-subcategory-name" type="text" maxlength="100" placeholder="Nombre de la subcategoría" aria-label="Nombre de la nueva subcategoría"><button class="supplies-secondary-button supply-inline-button" id="save-subcategory" type="button">Agregar</button><button class="supply-quick-cancel" id="cancel-subcategory" type="button">Cancelar</button></div></div>
                <label class="supply-field" for="supply-cost">Costo unitario<input id="supply-cost" type="number" min="0" max="9999999999.99" step="0.01" value="0" required></label>
                <label class="supply-field" for="supply-quantity"><?php echo es_administrador() ? 'Stock inicial / disponible' : 'Stock disponible (solo lectura)'; ?><input id="supply-quantity" type="number" min="0" max="999999999.999" step="0.001" value="0" required <?php echo es_administrador() ? '' : 'readonly aria-readonly="true"'; ?>></label>
                <label class="supply-field" for="supply-minimum">Stock mínimo / alerta<input id="supply-minimum" type="number" min="0" max="999999999.999" step="0.001" value="0" required></label>
            </div>
            <p class="supply-form-error" id="supply-form-error" role="alert" hidden></p>
            <div class="supply-dialog-actions"><button class="supplies-secondary-button" id="cancel-supply-dialog" type="button">Cancelar</button><button class="supplies-primary-button" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar insumo</button></div>
        </form>
    </dialog>
    <dialog class="vivero-dialog supply-dialog supply-consumption-dialog" id="consumption-dialog" aria-labelledby="consumption-dialog-title">
        <form class="supply-form" id="consumption-form" data-confirm="¿Confirmas registrar esta salida de inventario?" data-confirm-title="Registrar consumo" data-confirm-label="Registrar" data-alert-entity="Insumo">
            <div class="supply-dialog-heading vivero-dialog__header"><div><span class="supplies-eyebrow vivero-dialog__eyebrow">Movimiento de inventario</span><h2 class="vivero-dialog__title" id="consumption-dialog-title">Registrar consumo interno</h2></div><button class="supply-close-button vivero-dialog__close" id="close-consumption-dialog" type="button" aria-label="Cerrar formulario"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></div>
            <p class="consumption-supply-name" id="consumption-supply-name"></p>
            <input id="consumption-supply-id" type="hidden">
            <label class="supply-field" for="consumption-quantity">Cantidad utilizada<input id="consumption-quantity" type="number" min="0.001" max="999999999.999" step="0.001" required></label>
            <label class="supply-field consumption-note-field" for="consumption-note">Detalle del uso (opcional)<input id="consumption-note" type="text" maxlength="180" placeholder="Detalle del uso interno"></label>
            <p class="supply-form-error" id="consumption-form-error" role="alert" hidden></p>
            <div class="supply-dialog-actions"><button class="supplies-secondary-button" id="cancel-consumption-dialog" type="button">Cancelar</button><button class="supplies-primary-button" type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Registrar salida</button></div>
        </form>
    </dialog>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
    <script src="insumos.js?v=20261203-matched-card-size-1" defer></script>
</body>
</html>

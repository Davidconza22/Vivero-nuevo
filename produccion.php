<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('produccion');

$tituloPagina = 'Módulo de Producción';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo escapar(token_csrf()); ?>">
    <title>Producción - Vivero Bugambilias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="produccion.css?v=20261126-production-1">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
</head>
<body class="dashboard-body production-module">
    <?php $paginaActiva = 'produccion'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area production-page">
            <section class="production-hero"><div><span class="production-eyebrow"><i class="fa-solid fa-seedling" aria-hidden="true"></i> Seguimiento del vivero</span><h1>Ciclos de producción</h1><p>Registra el desarrollo de plantas pequeñas, lotes, compras, traslados, pérdidas e insumos utilizados.</p></div></section>
            <p class="production-notice" id="production-notice" role="status" aria-live="polite" hidden></p>
            <section class="production-summary" aria-label="Resumen de producción"><article><span>Ciclos activos</span><strong id="active-cycle-count">0</strong><i class="fa-solid fa-seedling" aria-hidden="true"></i></article><article><span>Plantas disponibles</span><strong id="available-plant-count">0</strong><i class="fa-solid fa-leaf" aria-hidden="true"></i></article><article><span>Pérdidas registradas</span><strong id="total-loss-count">0</strong><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></article></section>
            <div class="production-actions" aria-label="Acciones de producción">
                <button class="production-primary-button" type="button" data-dialog-open="cycle-dialog" aria-haspopup="dialog" aria-controls="cycle-dialog"><i class="fa-solid fa-plus" aria-hidden="true"></i> Registrar plantas pequeñas</button>
                <button class="production-secondary-button" type="button" data-dialog-open="operation-dialog" aria-haspopup="dialog" aria-controls="operation-dialog"><i class="fa-solid fa-list-check" aria-hidden="true"></i> Registrar actividad</button>
            </div>
            <dialog class="vivero-dialog production-form-dialog" id="cycle-dialog" aria-labelledby="cycle-dialog-title">
                <div class="vivero-dialog__content">
                    <div class="vivero-dialog__header"><div><span class="vivero-dialog__eyebrow">Inicio de ciclo</span><h2 class="vivero-dialog__title" id="cycle-dialog-title">Registrar plantas pequeñas</h2><p class="production-dialog-description">Registra las plantas adquiridas pequeñas; el seguimiento no inicia desde semilla.</p></div><button class="vivero-dialog__close" type="button" data-dialog-close aria-label="Cerrar formulario"><span aria-hidden="true">&times;</span></button></div>
                    <form id="cycle-form" class="production-form" data-confirm="¿Confirmas registrar este ciclo de producción?" data-confirm-title="Registrar ciclo" data-confirm-label="Crear ciclo" data-alert-entity="Ciclo" data-alert-state="Activo">
                        <label for="cycle-plant-name">Nombre de la planta<input id="cycle-plant-name" name="plantName" type="text" maxlength="120" placeholder="Nombre común" required></label>
                        <label for="cycle-start-date">Fecha de adquisición<input id="cycle-start-date" name="startDate" type="date" required></label>
                        <label for="cycle-stage">Etapa inicial<input id="cycle-stage" name="stage" type="text" maxlength="80" placeholder="Ej. Planta pequeña en aclimatación" required></label>
                        <label for="cycle-initial-lot">Lote inicial<input id="cycle-initial-lot" name="lotName" type="text" maxlength="80" placeholder="Ej. Lote A" required></label>
                        <label for="cycle-location">Ubicación inicial<input id="cycle-location" name="location" type="text" maxlength="120" placeholder="Ubicación (opcional)"></label>
                        <label for="cycle-initial-quantity">Cantidad comprada<input id="cycle-initial-quantity" name="quantity" type="number" min="0.001" max="999999999.999" step="0.001" required></label>
                        <label class="production-field-full" for="cycle-observation">Observación inicial<textarea id="cycle-observation" name="observation" maxlength="500" rows="2" placeholder="Observación breve (opcional)"></textarea></label>
                        <div class="production-form-actions production-field-full"><button class="production-secondary-button" type="button" data-dialog-close>Cancelar</button><button class="production-primary-button" type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i> Crear ciclo</button></div>
                    </form>
                </div>
            </dialog>
            <dialog class="vivero-dialog production-form-dialog" id="operation-dialog" aria-labelledby="operation-dialog-title">
                <div class="vivero-dialog__content">
                    <div class="vivero-dialog__header"><div><span class="vivero-dialog__eyebrow">Control del ciclo</span><h2 class="vivero-dialog__title" id="operation-dialog-title">Registrar actividad</h2><p class="production-dialog-description">Elige un ciclo activo y registra su avance o movimientos.</p></div><button class="vivero-dialog__close" type="button" data-dialog-close aria-label="Cerrar formulario"><span aria-hidden="true">&times;</span></button></div>
                    <form id="operation-form" class="production-form" data-confirm="¿Confirmas registrar esta actividad del ciclo?" data-confirm-title="Registrar actividad" data-confirm-label="Guardar actividad" data-alert-entity="Actividad">
                        <label class="production-field-full" for="operation-cycle">Ciclo activo<select id="operation-cycle" name="cycleId" required><option value="">Selecciona un ciclo</option></select></label>
                        <label class="production-field-full" for="operation-type">Actividad<select id="operation-type" name="operation" required><option value="">Selecciona una actividad</option><option value="seguimiento">Seguimiento de crecimiento</option><option value="compra">Compra nueva</option><option value="traslado">Traslado entre lotes</option><option value="perdida">Registrar pérdida</option><option value="insumo">Registrar insumo utilizado</option><option value="lote">Crear lote</option></select></label>
                        <div class="production-dynamic-fields production-field-full" id="operation-fields"></div>
                        <div class="production-form-actions production-field-full"><button class="production-secondary-button" type="button" data-dialog-close>Cancelar</button><button class="production-primary-button" id="operation-submit" type="submit" disabled><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar actividad</button></div>
                    </form>
                </div>
            </dialog>
            <section class="production-panel production-cycle-panel"><div class="production-panel-heading"><div><span class="production-kicker">Inventario en desarrollo</span><h2>Ciclos registrados</h2><p id="cycle-count-label">0 ciclos registrados</p></div></div><div class="production-cycle-list" id="cycle-list" aria-live="polite"></div><div class="production-empty-state" id="production-empty-state" hidden><i class="fa-solid fa-seedling" aria-hidden="true"></i><h3>Aún no hay ciclos</h3><p>Registra plantas pequeñas para iniciar su seguimiento de producción.</p></div></section>
        </main>
    </div>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
    <script src="produccion.js?v=20261126-production-1" defer></script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('clientes');

$error = '';
$valores = ['id' => 0, 'nombre' => '', 'apellido' => '', 'cedula' => '', 'telefono' => '', 'correo' => '', 'direccion' => '', 'estado' => 'activo'];
$mostrarFormulario = isset($_GET['nuevo']) || isset($_GET['editar']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
    $clienteId = isset($_POST['cliente_id']) ? (int) $_POST['cliente_id'] : 0;

    if ($accion === 'guardar') {
        $valores = [
            'id' => $clienteId,
            'nombre' => trim(isset($_POST['nombre']) ? $_POST['nombre'] : ''),
            'apellido' => trim(isset($_POST['apellido']) ? $_POST['apellido'] : ''),
            'cedula' => trim(isset($_POST['cedula']) ? $_POST['cedula'] : ''),
            'telefono' => trim(isset($_POST['telefono']) ? $_POST['telefono'] : ''),
            'correo' => trim(isset($_POST['correo']) ? $_POST['correo'] : ''),
            'direccion' => trim(isset($_POST['direccion']) ? $_POST['direccion'] : ''),
            'estado' => 'activo',
        ];
        $mostrarFormulario = true;

        if ($valores['nombre'] === '' || $valores['apellido'] === '') {
            $error = 'Los nombres y el apellido del cliente son obligatorios.';
        } elseif (!preg_match('/^\d{10}$/D', $valores['cedula'])) {
            $error = 'Ingresa una cédula válida de 10 dígitos.';
        } elseif ($valores['correo'] !== '' && !filter_var($valores['correo'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo válido o deja el campo vacío.';
        } elseif (mb_strlen($valores['nombre']) > 120 || mb_strlen($valores['apellido']) > 120 || mb_strlen($valores['telefono']) > 30 || mb_strlen($valores['direccion']) > 255) {
            $error = 'Uno de los campos excede la longitud permitida.';
        } else {
            $correo = $valores['correo'] === '' ? null : $valores['correo'];
            $buscarCedula = $pdo->prepare('SELECT COUNT(*) FROM clientes WHERE cedula = :cedula AND id <> :id');
            $buscarCedula->execute(['cedula' => $valores['cedula'], 'id' => $clienteId]);
            $cedulaDuplicada = (int) $buscarCedula->fetchColumn() > 0;
            $correoDuplicado = false;
            if ($correo !== null) {
                $buscarCorreo = $pdo->prepare('SELECT COUNT(*) FROM clientes WHERE correo = :correo AND id <> :id');
                $buscarCorreo->execute(['correo' => $correo, 'id' => $clienteId]);
                $correoDuplicado = (int) $buscarCorreo->fetchColumn() > 0;
            }

            if ($cedulaDuplicada) {
                $error = 'Ya existe un cliente registrado con esa cédula.';
            } elseif ($correoDuplicado) {
                $error = 'Ya existe un cliente registrado con ese correo.';
            } else {
                try {
                    if ($clienteId > 0) {
                        $guardar = $pdo->prepare('UPDATE clientes SET nombre = :nombre, apellido = :apellido, cedula = :cedula, telefono = :telefono, correo = :correo, direccion = :direccion WHERE id = :id');
                        $guardar->execute([
                            'nombre' => $valores['nombre'],
                            'apellido' => $valores['apellido'],
                            'cedula' => $valores['cedula'],
                            'telefono' => $valores['telefono'] !== '' ? $valores['telefono'] : null,
                            'correo' => $correo,
                            'direccion' => $valores['direccion'] !== '' ? $valores['direccion'] : null,
                            'id' => $clienteId,
                        ]);
                    } else {
                        $guardar = $pdo->prepare('INSERT INTO clientes (nombre, apellido, cedula, telefono, correo, direccion) VALUES (:nombre, :apellido, :cedula, :telefono, :correo, :direccion)');
                        $guardar->execute([
                            'nombre' => $valores['nombre'],
                            'apellido' => $valores['apellido'],
                            'cedula' => $valores['cedula'],
                            'telefono' => $valores['telefono'] !== '' ? $valores['telefono'] : null,
                            'correo' => $correo,
                            'direccion' => $valores['direccion'] !== '' ? $valores['direccion'] : null,
                        ]);
                    }
                    redirigir('clientes.php?resultado=' . ($clienteId > 0 ? 'actualizado' : 'creado'));
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $error = 'No se pudieron guardar los datos. Revisa la cédula, el correo y vuelve a intentarlo.';
                }
            }
        }
    } elseif ($accion === 'eliminar' && $clienteId > 0) {
        $buscar = $pdo->prepare('SELECT id FROM clientes WHERE id = :id');
        $buscar->execute(['id' => $clienteId]);
        if ($buscar->fetchColumn() === false) {
            $error = 'No se encontró el cliente que intentas eliminar.';
        } else {
            try {
                $eliminar = $pdo->prepare('DELETE FROM clientes WHERE id = :id');
                $eliminar->execute(['id' => $clienteId]);
                redirigir('clientes.php?resultado=eliminado');
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $error = 'No se puede eliminar este cliente porque tiene registros relacionados en el sistema.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $editarId = (int) $_GET['editar'];
    $consultaEdicion = $pdo->prepare('SELECT id, nombre, apellido, cedula, telefono, correo, direccion, estado FROM clientes WHERE id = :id');
    $consultaEdicion->execute(['id' => $editarId]);
    $clienteEdicion = $consultaEdicion->fetch();
    if ($clienteEdicion) {
        $valores = $clienteEdicion;
    } else {
        $mostrarFormulario = false;
        $error = 'No se encontró el cliente solicitado.';
    }
}

$columnasClientes = $pdo->query('SHOW COLUMNS FROM `clientes`')->fetchAll(PDO::FETCH_COLUMN, 0);
$columnaApellido = in_array('apellido', $columnasClientes, true) ? 'apellido' : "'' AS apellido";
$columnaCedula = in_array('cedula', $columnasClientes, true) ? 'cedula' : 'NULL AS cedula';
$clientes = $pdo->query('SELECT id, nombre, ' . $columnaApellido . ', ' . $columnaCedula . ', telefono, correo, direccion, estado FROM clientes ORDER BY id DESC')->fetchAll();
$mensajesResultado = [
    'creado' => 'El cliente se registró correctamente.',
    'actualizado' => 'Los datos del cliente se actualizaron correctamente.',
    'eliminado' => 'El cliente se eliminó correctamente.',
];
$resultado = isset($_GET['resultado']) && is_string($_GET['resultado']) ? $_GET['resultado'] : '';
$mensajeExito = isset($mensajesResultado[$resultado]) ? $mensajesResultado[$resultado] : '';
$tituloPagina = 'Módulo de Gestión de Clientes';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Clientes - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
</head>
<body class="dashboard-body">
    <?php $paginaActiva = 'clientes'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area">
            <?php if ($error !== ''): ?><p class="notice notice-error" role="alert" data-swal-error><?php echo escapar($error); ?></p><?php endif; ?>
            <?php if ($mensajeExito !== ''): ?><p class="notice notice-success" role="status" data-swal-success><?php echo escapar($mensajeExito); ?></p><?php endif; ?>
            <div class="module-action-bar">
                <div class="module-title-desc"><h3>Directorio de clientes</h3><p>Administra los datos de contacto de tus clientes.</p></div>
                <a class="btn-primary-action" href="clientes.php?nuevo=1"><i class="fa-solid fa-user-plus"></i> Nuevo cliente</a>
            </div>

            <?php if ($mostrarFormulario): ?>
                <dialog class="vivero-dialog form-panel" open data-auto-open data-close-href="clientes.php" aria-labelledby="cliente-form-title">
                    <div class="vivero-dialog__content">
                    <div class="vivero-dialog__header"><div><span class="vivero-dialog__eyebrow">Directorio de clientes</span><h2 class="vivero-dialog__title" id="cliente-form-title"><?php echo $valores['id'] ? 'Editar cliente' : 'Registrar cliente'; ?></h2></div><a class="vivero-dialog__close" href="clientes.php" aria-label="Cerrar formulario"><span aria-hidden="true">&times;</span></a></div>
                    <form method="post" action="clientes.php" data-confirm="<?php echo $valores['id'] ? '¿Guardar los cambios de este cliente?' : '¿Confirmas el registro de este cliente?'; ?>" data-confirm-title="<?php echo $valores['id'] ? 'Guardar cambios' : 'Registrar cliente'; ?>" data-confirm-label="<?php echo $valores['id'] ? 'Guardar' : 'Registrar'; ?>" data-alert-entity="Cliente" data-alert-state="Activo">
                        <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                        <input type="hidden" name="accion" value="guardar">
                        <input type="hidden" name="cliente_id" value="<?php echo (int) $valores['id']; ?>">
                        <div class="form-grid">
                            <div class="input-group"><label for="nombre">Nombres</label><div class="input-wrapper"><input id="nombre" name="nombre" maxlength="120" value="<?php echo escapar($valores['nombre']); ?>" autocomplete="given-name" required></div></div>
                            <div class="input-group"><label for="apellido">Apellido</label><div class="input-wrapper"><input id="apellido" name="apellido" maxlength="120" value="<?php echo escapar($valores['apellido']); ?>" autocomplete="family-name" required></div></div>
                            <div class="input-group"><label for="cedula-cliente">Cédula</label><div class="input-wrapper"><input type="text" id="cedula-cliente" name="cedula" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="09XXXXXXXX" value="<?php echo escapar($valores['cedula']); ?>" autocomplete="off" required></div></div>
                            <div class="input-group"><label for="telefono">Teléfono</label><div class="input-wrapper"><input id="telefono" name="telefono" maxlength="30" value="<?php echo escapar($valores['telefono']); ?>"></div></div>
                            <div class="input-group"><label for="correo">Correo electrónico</label><div class="input-wrapper"><input type="email" id="correo" name="correo" maxlength="190" value="<?php echo escapar($valores['correo']); ?>"></div></div>
                            <div class="input-group"><label for="direccion">Dirección</label><div class="input-wrapper"><input id="direccion" name="direccion" maxlength="255" value="<?php echo escapar($valores['direccion']); ?>"></div></div>
                        </div>
                        <div class="modal-buttons"><a class="btn-secondary" href="clientes.php">Cancelar</a><button class="btn-primary" type="submit">Guardar cliente</button></div>
                    </form>
                    </div>
                </dialog>
            <?php endif; ?>

            <div class="data-table-card">
                <table class="styled-table">
                    <thead><tr><th>ID</th><th>Nombre</th><th>Apellido</th><th>Cédula</th><th>Teléfono</th><th>Correo</th><th>Dirección</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if (!$clientes): ?>
                        <tr><td colspan="9" class="empty-state">Todavía no hay clientes registrados.</td></tr>
                    <?php else: foreach ($clientes as $cliente): ?>
                        <tr>
                            <td><?php echo (int) $cliente['id']; ?></td>
                            <td><?php echo escapar($cliente['nombre']); ?></td>
                            <td><?php echo escapar($cliente['apellido']); ?></td>
                            <td><?php echo escapar($cliente['cedula'] ?: '—'); ?></td>
                            <td><?php echo escapar($cliente['telefono'] ?: '—'); ?></td>
                            <td><?php echo escapar($cliente['correo'] ?: '—'); ?></td>
                            <td><?php echo escapar($cliente['direccion'] ?: '—'); ?></td>
                            <td><span class="<?php echo $cliente['estado'] === 'activo' ? 'status-active' : 'status-inactive'; ?>"><?php echo escapar(ucfirst($cliente['estado'])); ?></span></td>
                            <td class="table-actions">
                                <a class="btn-icon-action edit" href="clientes.php?editar=<?php echo (int) $cliente['id']; ?>" title="Editar cliente" aria-label="Editar cliente"><i class="fa-solid fa-pen-to-square"></i></a>
                                <form method="post" action="clientes.php" data-confirm="¿Seguro que deseas eliminar este cliente? Esta acción no se puede deshacer." data-confirm-title="Eliminar cliente" data-confirm-label="Eliminar" data-alert-entity="Cliente">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="cliente_id" value="<?php echo (int) $cliente['id']; ?>">
                                    <button class="btn-icon-action delete" type="submit" title="Eliminar cliente" aria-label="Eliminar cliente"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
</body>
</html>
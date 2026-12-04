<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_administrador();

$error = '';
$valores = ['id' => 0, 'nombre' => '', 'apellido' => '', 'cedula' => '', 'correo' => '', 'rol_id' => '', 'estado' => 'activo'];
$mostrarFormulario = isset($_GET['nuevo']) || isset($_GET['editar']);
$roles = $pdo->query("SELECT id, nombre FROM roles WHERE nombre IN ('Administrador', 'Empleado') ORDER BY id")->fetchAll();
$modulosDisponibles = modulos_operativos_disponibles();
$modulosSeleccionados = array_keys($modulosDisponibles);
$rolesPorId = [];
$rolAdministradorId = 0;
foreach ($roles as $rol) {
    $rolesPorId[(int) $rol['id']] = $rol['nombre'];
    if ($rol['nombre'] === 'Administrador') {
        $rolAdministradorId = (int) $rol['id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
    $usuarioId = isset($_POST['usuario_id']) ? (int) $_POST['usuario_id'] : 0;
    $modulosSeleccionados = normalizar_modulos_usuario(isset($_POST['modulos']) ? $_POST['modulos'] : []);

    if ($accion === 'aprobar' || $accion === 'rechazar') {
        $rolId = isset($_POST['rol_id']) ? (int) $_POST['rol_id'] : 0;
        if ($usuarioId < 1) {
            $error = 'Selecciona una solicitud válida.';
        } elseif ($accion === 'aprobar' && !isset($rolesPorId[$rolId])) {
            $error = 'Selecciona el rol que se asignará a la cuenta.';
        } else {
            try {
                $pdo->beginTransaction();
                $buscarPendiente = $pdo->prepare("SELECT id FROM usuarios WHERE id = :id AND estado_aprobacion = 'pendiente' FOR UPDATE");
                $buscarPendiente->execute(['id' => $usuarioId]);
                if (!$buscarPendiente->fetchColumn()) {
                    throw new RuntimeException('La solicitud ya fue atendida o no existe.');
                }
                if ($accion === 'aprobar') {
                    $actualizar = $pdo->prepare("UPDATE usuarios SET rol_id = :rol_id, estado = 'activo', estado_aprobacion = 'aprobado' WHERE id = :id AND estado_aprobacion = 'pendiente'");
                    $actualizar->execute(['rol_id' => $rolId, 'id' => $usuarioId]);
                } else {
                    $actualizar = $pdo->prepare("UPDATE usuarios SET estado = 'inactivo', estado_aprobacion = 'rechazado' WHERE id = :id AND estado_aprobacion = 'pendiente'");
                    $actualizar->execute(['id' => $usuarioId]);
                }
                $rolAsignado = $accion === 'aprobar' ? $rolesPorId[$rolId] : '';
                guardar_modulos_usuario($pdo, $usuarioId, $rolAsignado, $modulosSeleccionados);
                $resolverNotificacion = $pdo->prepare("UPDATE notificaciones SET leida = 1, resuelta_en = CURRENT_TIMESTAMP WHERE usuario_id = :usuario_id AND tipo = 'nuevo_usuario'");
                $resolverNotificacion->execute(['usuario_id' => $usuarioId]);
                $pdo->commit();
                redirigir('usuarios.php?resultado=' . ($accion === 'aprobar' ? 'aprobado' : 'rechazado') . '#pendientes');
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $error = 'No se pudo actualizar la solicitud.';
            }
        }
    } elseif ($accion === 'guardar') {
        $valores = [
            'id' => $usuarioId,
            'nombre' => trim(isset($_POST['nombre']) ? $_POST['nombre'] : ''),
            'apellido' => trim(isset($_POST['apellido']) ? $_POST['apellido'] : ''),
            'cedula' => trim(isset($_POST['cedula']) ? $_POST['cedula'] : ''),
            'correo' => trim(isset($_POST['correo']) ? $_POST['correo'] : ''),
            'rol_id' => isset($_POST['rol_id']) ? (int) $_POST['rol_id'] : 0,
            'estado' => 'activo',
        ];
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $mostrarFormulario = true;

        if ($valores['nombre'] === '' || $valores['apellido'] === '' || mb_strlen($valores['nombre']) > 120 || mb_strlen($valores['apellido']) > 120 || !preg_match('/^\d{10}$/D', $valores['cedula']) || !filter_var($valores['correo'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa nombres, apellido, una cédula válida de 10 dígitos y un correo válido.';
        } elseif (!isset($rolesPorId[(int) $valores['rol_id']])) {
            $error = 'Selecciona un rol válido.';
        } elseif (($usuarioId === 0 && strlen($password) < 8) || ($password !== '' && strlen($password) < 8)) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } else {
            $cedulaUsada = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE cedula = :cedula AND id <> :id');
            $cedulaUsada->execute(['cedula' => $valores['cedula'], 'id' => $usuarioId]);
            $correoUsado = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = :correo AND id <> :id');
            $correoUsado->execute(['correo' => $valores['correo'], 'id' => $usuarioId]);
            $usuarioExistente = null;
            if ($usuarioId > 0) {
                $buscarExistente = $pdo->prepare('SELECT estado_aprobacion FROM usuarios WHERE id = :id');
                $buscarExistente->execute(['id' => $usuarioId]);
                $usuarioExistente = $buscarExistente->fetch();
            }

            if ($usuarioId > 0 && !$usuarioExistente) {
                $error = 'No se encontró el usuario que intentas editar.';
            } elseif ($usuarioId > 0 && $usuarioExistente['estado_aprobacion'] === 'pendiente') {
                $error = 'Asigna el rol y aprueba esta cuenta desde la sección de solicitudes pendientes.';
            } elseif ((int) $cedulaUsada->fetchColumn()) {
                $error = 'Ya existe un usuario con esa cédula.';
            } elseif ((int) $correoUsado->fetchColumn()) {
                $error = 'Ya existe un usuario con ese correo.';
            } elseif ($usuarioId === (int) $_SESSION['usuario_id'] && $rolesPorId[(int) $valores['rol_id']] !== 'Administrador') {
                $error = 'No puedes quitarte el rol de administrador desde tu propia cuenta.';
            } else {
                try {
                    $pdo->beginTransaction();
                    if ($rolAdministradorId > 0) {
                        $bloquearRolAdministrador = $pdo->prepare('SELECT id FROM roles WHERE id = :id FOR UPDATE');
                        $bloquearRolAdministrador->execute(['id' => $rolAdministradorId]);
                    }
                    if ($usuarioId > 0) {
                        $buscarExistente = $pdo->prepare('SELECT rol_id, estado, estado_aprobacion FROM usuarios WHERE id = :id FOR UPDATE');
                        $buscarExistente->execute(['id' => $usuarioId]);
                        $existenteBloqueado = $buscarExistente->fetch();
                        if (!$existenteBloqueado) {
                            throw new RuntimeException('No se encontró el usuario que intentas editar.');
                        }
                        if ((int) $existenteBloqueado['rol_id'] === $rolAdministradorId
                            && $existenteBloqueado['estado'] === 'activo'
                            && $existenteBloqueado['estado_aprobacion'] === 'aprobado'
                            && (int) $valores['rol_id'] !== $rolAdministradorId) {
                            $administradoresActivos = $pdo->prepare(
                                "SELECT id FROM usuarios
                                 WHERE rol_id = :rol_id AND estado = 'activo' AND estado_aprobacion = 'aprobado'
                                 FOR UPDATE"
                            );
                            $administradoresActivos->execute(['rol_id' => $rolAdministradorId]);
                            if (count($administradoresActivos->fetchAll()) <= 1) {
                                throw new RuntimeException('No puedes cambiar el rol del último administrador activo.');
                            }
                        }
                        $actualizar = $pdo->prepare("UPDATE usuarios SET nombre = :nombre, apellido = :apellido, cedula = :cedula, correo = :correo, rol_id = :rol_id, estado = 'activo', estado_aprobacion = 'aprobado' WHERE id = :id");
                        $actualizar->execute(['nombre' => $valores['nombre'], 'apellido' => $valores['apellido'], 'cedula' => $valores['cedula'], 'correo' => $valores['correo'], 'rol_id' => $valores['rol_id'], 'id' => $usuarioId]);
                        if ($password !== '') {
                            $actualizarPassword = $pdo->prepare('UPDATE usuarios SET password_hash = :password_hash WHERE id = :id');
                            $actualizarPassword->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $usuarioId]);
                        }
                    } else {
                        $crear = $pdo->prepare("INSERT INTO usuarios (nombre, apellido, cedula, correo, password_hash, rol_id, estado, estado_aprobacion) VALUES (:nombre, :apellido, :cedula, :correo, :password_hash, :rol_id, 'activo', 'aprobado')");
                        $crear->execute(['nombre' => $valores['nombre'], 'apellido' => $valores['apellido'], 'cedula' => $valores['cedula'], 'correo' => $valores['correo'], 'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'rol_id' => $valores['rol_id']]);
                    }
                    $idUsuarioModulos = $usuarioId > 0 ? $usuarioId : (int) $pdo->lastInsertId();
                    guardar_modulos_usuario(
                        $pdo,
                        $idUsuarioModulos,
                        $rolesPorId[(int) $valores['rol_id']],
                        $modulosSeleccionados
                    );
                    $pdo->commit();
                    redirigir('usuarios.php?resultado=' . ($usuarioId > 0 ? 'actualizado' : 'creado'));
                } catch (RuntimeException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = $exception->getMessage();
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log($exception->getMessage());
                    $error = 'No se pudieron guardar los datos. Verifica que la cédula y el correo no estén repetidos.';
                }
            }
        }
    } elseif ($accion === 'eliminar' && $usuarioId > 0) {
        if ($usuarioId === (int) $_SESSION['usuario_id']) {
            $error = 'No puedes eliminar tu propia cuenta.';
        } else {
            try {
                $pdo->beginTransaction();
                if ($rolAdministradorId > 0) {
                    $bloquearRolAdministrador = $pdo->prepare('SELECT id FROM roles WHERE id = :id FOR UPDATE');
                    $bloquearRolAdministrador->execute(['id' => $rolAdministradorId]);
                }
                $buscar = $pdo->prepare('SELECT estado, estado_aprobacion, rol_id FROM usuarios WHERE id = :id FOR UPDATE');
                $buscar->execute(['id' => $usuarioId]);
                $objetivo = $buscar->fetch();
                if (!$objetivo) {
                    throw new RuntimeException('No se encontró el usuario que intentas eliminar.');
                }
                if ($objetivo['estado'] === 'activo' && $objetivo['estado_aprobacion'] === 'aprobado' && (int) $objetivo['rol_id'] === $rolAdministradorId) {
                    $administradoresActivos = $pdo->prepare(
                        "SELECT id FROM usuarios
                         WHERE rol_id = :rol_id AND estado = 'activo' AND estado_aprobacion = 'aprobado'
                         FOR UPDATE"
                    );
                    $administradoresActivos->execute(['rol_id' => $rolAdministradorId]);
                    if (count($administradoresActivos->fetchAll()) <= 1) {
                        throw new RuntimeException('No puedes eliminar al último administrador activo.');
                    }
                }
                $eliminar = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
                $eliminar->execute(['id' => $usuarioId]);
                $pdo->commit();
                redirigir('usuarios.php?resultado=eliminado');
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $error = 'No se puede eliminar este usuario porque tiene registros relacionados en el sistema.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
    $editarId = (int) $_GET['editar'];
    $consultaEdicion = $pdo->prepare("SELECT id, nombre, apellido, cedula, correo, rol_id, estado, estado_aprobacion FROM usuarios WHERE id = :id");
    $consultaEdicion->execute(['id' => $editarId]);
    $usuarioEdicion = $consultaEdicion->fetch();
    if ($usuarioEdicion && $usuarioEdicion['estado_aprobacion'] !== 'pendiente') {
        $valores = $usuarioEdicion;
        $consultaModulos = $pdo->prepare('SELECT modulo, habilitado FROM usuario_modulos WHERE usuario_id = :usuario_id');
        $consultaModulos->execute(['usuario_id' => $editarId]);
        $modulosUsuario = $consultaModulos->fetchAll();
        $rolUsuarioEdicion = isset($rolesPorId[(int) $valores['rol_id']]) ? $rolesPorId[(int) $valores['rol_id']] : '';
        if ($modulosUsuario || $rolUsuarioEdicion === 'Empleado') {
            $modulosHabilitados = [];
            foreach ($modulosUsuario as $moduloUsuario) {
                if ((int) $moduloUsuario['habilitado'] === 1) {
                    $modulosHabilitados[] = $moduloUsuario['modulo'];
                }
            }
            $modulosSeleccionados = normalizar_modulos_usuario($modulosHabilitados);
        }
    } else {
        $mostrarFormulario = false;
        $error = $usuarioEdicion ? 'Asigna el rol y aprueba esta cuenta desde la sección de solicitudes pendientes.' : 'No se encontró el usuario solicitado.';
    }
}

$solicitudes = $pdo->query("SELECT id, nombre, apellido, cedula, correo, creado_en FROM usuarios WHERE estado_aprobacion = 'pendiente' ORDER BY creado_en ASC, id ASC")->fetchAll();
$usuarios = $pdo->query('SELECT id, nombre, apellido, cedula, correo, rol_id, estado, estado_aprobacion FROM usuarios ORDER BY id DESC')->fetchAll();
foreach ($usuarios as &$usuario) {
    $usuario['rol'] = isset($rolesPorId[(int) $usuario['rol_id']]) ? $rolesPorId[(int) $usuario['rol_id']] : '';
}
unset($usuario);
$mensajesResultado = [
    'creado' => 'El usuario se registró correctamente.',
    'actualizado' => 'Los cambios del usuario se guardaron correctamente.',
    'eliminado' => 'El usuario se eliminó correctamente.',
    'aprobado' => 'La cuenta fue aprobada y el rol quedó asignado.',
    'rechazado' => 'La solicitud fue rechazada.',
];
$resultado = isset($_GET['resultado']) && is_string($_GET['resultado']) ? $_GET['resultado'] : '';
$mensajeExito = isset($mensajesResultado[$resultado]) ? $mensajesResultado[$resultado] : '';
if ($mensajeExito === '' && isset($_GET['actualizado'])) {
    $mensajeExito = 'Los cambios se guardaron correctamente.';
}
$tituloPagina = 'Gestión de Usuarios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
    <link rel="stylesheet" href="form-dialogs.css?v=20261202-centered-forms-1">
</head>
<body class="dashboard-body">
    <?php $paginaActiva = 'usuarios'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area">
            <?php if ($error !== ''): ?><p class="notice notice-error" role="alert" data-swal-error><?php echo escapar($error); ?></p><?php endif; ?>
            <?php if ($mensajeExito !== ''): ?><p class="notice notice-success" role="status" data-swal-success><?php echo escapar($mensajeExito); ?></p><?php endif; ?>
            <div class="module-action-bar"><div class="module-title-desc"><h3>Control de accesos y roles</h3><p>Aprueba las solicitudes y administra las cuentas del equipo.</p></div><a class="btn-primary-action" href="usuarios.php?nuevo=1"><i class="fa-solid fa-user-plus"></i> Nuevo usuario</a></div>

            <section class="approval-section" id="pendientes">
                <div class="section-heading"><div><h3>Solicitudes pendientes</h3><p>Administrador: acceso a todos los módulos y gestión de usuarios. Empleado: dashboard, clientes, plantas, insumos, producción y su perfil, sin administrar cuentas.</p></div><span class="approval-count"><?php echo count($solicitudes); ?></span></div>
                <?php if (!$solicitudes): ?>
                    <p class="empty-state approval-empty">No hay solicitudes pendientes de aprobación.</p>
                <?php else: ?>
                    <div class="data-table-card">
                        <table class="styled-table">
                        <thead><tr><th>Nombres</th><th>Apellido</th><th>Cédula</th><th>Correo</th><th>Fecha de solicitud</th><th>Asignar rol y resolver</th></tr></thead>
                            <tbody><?php foreach ($solicitudes as $solicitud): ?>
                                <tr><td><?php echo escapar($solicitud['nombre']); ?></td><td><?php echo escapar($solicitud['apellido']); ?></td><td><?php echo escapar($solicitud['cedula'] ?: '—'); ?></td><td><?php echo escapar($solicitud['correo']); ?></td><td><?php echo escapar($solicitud['creado_en']); ?></td><td class="approval-actions">
                                    <button class="btn-approve" type="button" data-dialog-open="aprobacion-dialog-<?php echo (int) $solicitud['id']; ?>" aria-haspopup="dialog" aria-controls="aprobacion-dialog-<?php echo (int) $solicitud['id']; ?>"><i class="fa-solid fa-user-shield"></i> Asignar rol</button>
                                    <dialog class="vivero-dialog approval-dialog" id="aprobacion-dialog-<?php echo (int) $solicitud['id']; ?>" aria-labelledby="aprobacion-titulo-<?php echo (int) $solicitud['id']; ?>">
                                        <div class="vivero-dialog__content">
                                            <div class="vivero-dialog__header"><div><span class="vivero-dialog__eyebrow">Solicitudes pendientes</span><h2 class="vivero-dialog__title" id="aprobacion-titulo-<?php echo (int) $solicitud['id']; ?>">Asignar acceso a <?php echo escapar(nombre_completo($solicitud['nombre'], $solicitud['apellido'])); ?></h2></div><button class="vivero-dialog__close" type="button" data-dialog-close aria-label="Cerrar formulario"><span aria-hidden="true">&times;</span></button></div>
                                            <form class="approval-role-form" method="post" action="usuarios.php#pendientes" data-confirm="¿Aprobar esta cuenta y asignarle el rol seleccionado?" data-confirm-title="Aprobar usuario" data-confirm-label="Aprobar" data-alert-entity="Usuario" data-alert-state="Activo">
                                                <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>"><input type="hidden" name="accion" value="aprobar"><input type="hidden" name="usuario_id" value="<?php echo (int) $solicitud['id']; ?>">
                                                <label for="rol-solicitud-<?php echo (int) $solicitud['id']; ?>">Rol</label>
                                                <select id="rol-solicitud-<?php echo (int) $solicitud['id']; ?>" name="rol_id" aria-label="Rol para <?php echo escapar(nombre_completo($solicitud['nombre'], $solicitud['apellido'])); ?>" required><option value="">Selecciona rol</option><?php foreach ($roles as $rol): ?><option value="<?php echo (int) $rol['id']; ?>"><?php echo escapar($rol['nombre'] === 'Administrador' ? 'Administrador/a' : ($rol['nombre'] === 'Empleado' ? 'Empleado/a' : $rol['nombre'])); ?></option><?php endforeach; ?></select>
                                                <fieldset class="module-permissions approval-module-permissions">
                                                    <legend>Módulos para el rol Empleado</legend>
                                                    <div class="module-permission-options">
                                                        <?php foreach ($modulosDisponibles as $modulo => $nombreModulo): ?>
                                                            <label for="aprobacion-<?php echo (int) $solicitud['id']; ?>-<?php echo escapar($modulo); ?>"><input id="aprobacion-<?php echo (int) $solicitud['id']; ?>-<?php echo escapar($modulo); ?>" type="checkbox" name="modulos[]" value="<?php echo escapar($modulo); ?>" checked> <?php echo escapar($nombreModulo); ?></label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                    <small>Si asignas Administrador, tendrá acceso completo y esta selección no aplica.</small>
                                                </fieldset>
                                                <div class="modal-buttons"><button class="btn-secondary" type="button" data-dialog-close>Cancelar</button><button class="btn-approve" type="submit"><i class="fa-solid fa-check"></i> Aprobar</button></div>
                                            </form>
                                        </div>
                                    </dialog>
                                    <form method="post" action="usuarios.php#pendientes" data-confirm="¿Rechazar esta solicitud? La cuenta no podrá iniciar sesión." data-confirm-title="Rechazar solicitud" data-confirm-label="Rechazar" data-alert-entity="Usuario" data-alert-state="Rechazado"><input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>"><input type="hidden" name="accion" value="rechazar"><input type="hidden" name="usuario_id" value="<?php echo (int) $solicitud['id']; ?>"><button class="btn-reject" type="submit"><i class="fa-solid fa-xmark"></i> Rechazar</button></form>
                                </td></tr>
                            <?php endforeach; ?></tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($mostrarFormulario): ?>
                <dialog class="vivero-dialog form-panel" open data-auto-open data-close-href="usuarios.php" aria-labelledby="usuario-form-title">
                    <div class="vivero-dialog__content">
                    <div class="vivero-dialog__header"><div><span class="vivero-dialog__eyebrow">Administración de usuarios</span><h2 class="vivero-dialog__title" id="usuario-form-title"><?php echo $valores['id'] ? 'Editar usuario' : 'Registrar usuario'; ?></h2></div><a class="vivero-dialog__close" href="usuarios.php" aria-label="Cerrar formulario"><span aria-hidden="true">&times;</span></a></div>
                    <p>Administrador: acceso a todos los módulos. Empleado: dashboard, clientes, plantas, insumos, producción y su perfil; no puede administrar usuarios.</p>
                    <form method="post" action="usuarios.php" data-confirm="<?php echo $valores['id'] ? '¿Guardar los cambios de este usuario?' : '¿Confirmas el registro de este usuario?'; ?>" data-confirm-title="<?php echo $valores['id'] ? 'Guardar cambios' : 'Registrar usuario'; ?>" data-confirm-label="<?php echo $valores['id'] ? 'Guardar' : 'Registrar'; ?>" data-alert-entity="Usuario" data-alert-state="Activo">
                        <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>"><input type="hidden" name="accion" value="guardar"><input type="hidden" name="usuario_id" value="<?php echo (int) $valores['id']; ?>">
                        <div class="form-grid">
                            <div class="input-group"><label for="nombre">Nombres</label><div class="input-wrapper"><input id="nombre" name="nombre" maxlength="120" value="<?php echo escapar($valores['nombre']); ?>" autocomplete="given-name" required></div></div>
                            <div class="input-group"><label for="apellido">Apellido</label><div class="input-wrapper"><input id="apellido" name="apellido" maxlength="120" value="<?php echo escapar($valores['apellido']); ?>" autocomplete="family-name" required></div></div>
                            <div class="input-group"><label for="cedula">Cédula</label><div class="input-wrapper"><input type="text" id="cedula" name="cedula" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="09XXXXXXXX" value="<?php echo escapar($valores['cedula']); ?>" required></div></div>
                            <div class="input-group"><label for="correo">Correo</label><div class="input-wrapper"><input type="email" id="correo" name="correo" maxlength="190" value="<?php echo escapar($valores['correo']); ?>" required></div></div>
                            <div class="input-group"><label for="rol_id">Rol</label><div class="input-wrapper"><select id="rol_id" name="rol_id" required><option value="">Selecciona un rol</option><?php foreach ($roles as $rol): ?><option value="<?php echo (int) $rol['id']; ?>" <?php echo (int) $valores['rol_id'] === (int) $rol['id'] ? 'selected' : ''; ?>><?php echo escapar($rol['nombre'] === 'Administrador' ? 'Administrador/a' : ($rol['nombre'] === 'Empleado' ? 'Empleado/a' : $rol['nombre'])); ?></option><?php endforeach; ?></select></div></div>
                            <div class="input-group"><label for="password">Contraseña <?php echo $valores['id'] ? '(déjala vacía para conservarla)' : '(mínimo 8 caracteres)'; ?></label><div class="input-wrapper"><input type="password" id="password" name="password" minlength="8" <?php echo $valores['id'] ? '' : 'required'; ?> autocomplete="new-password"></div></div>
                        </div>
                        <fieldset class="module-permissions">
                            <legend>Módulos habilitados para el rol Empleado</legend>
                            <p>Dashboard y perfil siempre están disponibles. Administrador tiene acceso completo; esta selección se aplica a Empleado.</p>
                            <div class="module-permission-options">
                                <?php foreach ($modulosDisponibles as $modulo => $nombreModulo): ?>
                                    <label for="usuario-modulo-<?php echo escapar($modulo); ?>"><input id="usuario-modulo-<?php echo escapar($modulo); ?>" type="checkbox" name="modulos[]" value="<?php echo escapar($modulo); ?>" <?php echo in_array($modulo, $modulosSeleccionados, true) ? 'checked' : ''; ?>> <?php echo escapar($nombreModulo); ?></label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                        <div class="modal-buttons"><a class="btn-secondary" href="usuarios.php">Cancelar</a><button class="btn-primary" type="submit">Guardar usuario</button></div>
                    </form>
                    </div>
                </dialog>
            <?php endif; ?>

            <section class="approval-section">
                <div class="section-heading"><div><h3>Usuarios registrados</h3><p>Consulta y administra los perfiles habilitados o rechazados.</p></div></div>
                <div class="data-table-card">
                    <table class="styled-table">
                        <thead><tr><th>ID</th><th>Nombres</th><th>Apellido</th><th>Cédula</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
                        <tbody><?php if (!$usuarios): ?><tr><td colspan="8" class="empty-state">Todavía no hay usuarios.</td></tr><?php else: foreach ($usuarios as $usuario): ?>
                            <tr><td><?php echo (int) $usuario['id']; ?></td><td><?php echo escapar($usuario['nombre']); ?></td><td><?php echo escapar($usuario['apellido']); ?></td><td><?php echo escapar($usuario['cedula'] ?: '—'); ?></td><td><?php echo escapar($usuario['correo']); ?></td><td><?php if ($usuario['rol'] !== ''): ?><span class="role-badge <?php echo $usuario['rol'] === 'Administrador' ? 'admin' : 'employee'; ?>"><?php echo escapar($usuario['rol'] === 'Administrador' ? 'Administrador/a' : ($usuario['rol'] === 'Empleado' ? 'Empleado/a' : $usuario['rol'])); ?></span><?php else: ?><span class="role-badge">Sin asignar</span><?php endif; ?></td><td><span class="<?php echo $usuario['estado_aprobacion'] === 'aprobado' && $usuario['estado'] === 'activo' ? 'status-active' : 'status-inactive'; ?>"><?php echo escapar($usuario['estado_aprobacion'] === 'pendiente' ? 'Pendiente' : ($usuario['estado_aprobacion'] === 'rechazado' ? 'Rechazado' : ucfirst($usuario['estado']))); ?></span></td><td class="table-actions">
                                <?php if ($usuario['estado_aprobacion'] !== 'pendiente'): ?><a class="btn-icon-action edit" href="usuarios.php?editar=<?php echo (int) $usuario['id']; ?>" title="Editar usuario" aria-label="Editar usuario"><i class="fa-solid fa-pen-to-square"></i></a><?php endif; ?>
                                <?php if ((int) $usuario['id'] !== (int) $_SESSION['usuario_id']): ?><form method="post" action="usuarios.php" data-confirm="¿Seguro que deseas eliminar esta cuenta? Esta acción no se puede deshacer." data-confirm-title="Eliminar usuario" data-confirm-label="Eliminar" data-alert-entity="Usuario"><input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="usuario_id" value="<?php echo (int) $usuario['id']; ?>"><button class="btn-icon-action delete" type="submit" title="Eliminar usuario" aria-label="Eliminar usuario"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?>
                            </td></tr>
                        <?php endforeach; endif; ?></tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
    <script src="form-dialogs.js?v=20261202-centered-forms-1" defer></script>
</body>
</html>

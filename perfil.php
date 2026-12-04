<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('perfil');

$error = '';
$mensaje = '';
$usuarioId = (int) $_SESSION['usuario_id'];
$consulta = $pdo->prepare('SELECT nombre, apellido, cedula, telefono, correo, direccion, foto_perfil_url, estado, estado_aprobacion, creado_en, rol_id FROM usuarios WHERE id = :id LIMIT 1');
$consulta->execute(['id' => $usuarioId]);
$perfil = $consulta->fetch();
if (!$perfil) {
    http_response_code(404);
    exit('No se encontró el perfil solicitado.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $nombre = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');
    $apellido = trim(isset($_POST['apellido']) ? $_POST['apellido'] : '');
    $telefono = trim(isset($_POST['telefono']) ? $_POST['telefono'] : '');
    $correo = trim(isset($_POST['correo']) ? $_POST['correo'] : '');
    $direccion = trim(isset($_POST['direccion']) ? $_POST['direccion'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmarPassword = isset($_POST['confirmar_password']) ? $_POST['confirmar_password'] : '';
    $archivoFoto = isset($_FILES['foto_perfil']) ? $_FILES['foto_perfil'] : null;
    $fotoNueva = null;
    $rutaFotoNueva = null;

    if ($nombre === '' || $apellido === '' || mb_strlen($nombre) > 120 || mb_strlen($apellido) > 120 || mb_strlen($telefono) > 30 || mb_strlen($direccion) > 255 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Verifica nombres, apellido, teléfono, correo y dirección.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $error = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirmarPassword) {
        $error = 'La confirmación de contraseña no coincide.';
    } elseif ($archivoFoto !== null && $archivoFoto['error'] !== UPLOAD_ERR_NO_FILE && $archivoFoto['error'] !== UPLOAD_ERR_OK) {
        $error = $archivoFoto['error'] === UPLOAD_ERR_INI_SIZE || $archivoFoto['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'La imagen supera el tamaño máximo permitido de 5 MB.'
            : 'No se pudo recibir la imagen. Selecciona el archivo nuevamente.';
    } elseif ($archivoFoto !== null && $archivoFoto['error'] === UPLOAD_ERR_OK) {
        $maximoBytes = 5 * 1024 * 1024;
        $rutaTemporal = isset($archivoFoto['tmp_name']) ? $archivoFoto['tmp_name'] : '';
        $tamanoArchivo = is_uploaded_file($rutaTemporal) ? filesize($rutaTemporal) : false;
        if ($tamanoArchivo === false) {
            $error = 'No se pudo procesar la imagen seleccionada.';
        } elseif ($tamanoArchivo < 1 || $tamanoArchivo > $maximoBytes) {
            $error = 'La imagen debe pesar como máximo 5 MB.';
        } elseif (!class_exists('finfo')) {
            $error = 'El servidor no puede validar el tipo de imagen en este momento.';
        } else {
            $informacionArchivo = new finfo(FILEINFO_MIME_TYPE);
            $tipoImagen = $informacionArchivo->file($rutaTemporal);
            $tiposPermitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $datosImagen = @getimagesize($rutaTemporal);
            if (!isset($tiposPermitidos[$tipoImagen]) || $datosImagen === false || $datosImagen['mime'] !== $tipoImagen) {
                $error = 'El archivo debe ser una imagen JPG, PNG o WEBP válida.';
            } else {
                $directorioFotos = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'perfiles';
                if (!is_dir($directorioFotos) && !@mkdir($directorioFotos, 0755, true) && !is_dir($directorioFotos)) {
                    $error = 'No se pudo preparar la carpeta para guardar la foto.';
                } else {
                    try {
                        $nombreArchivo = bin2hex(random_bytes(16)) . '.' . $tiposPermitidos[$tipoImagen];
                        $rutaTemporalFinal = $directorioFotos . DIRECTORY_SEPARATOR . $nombreArchivo;
                        if (!move_uploaded_file($rutaTemporal, $rutaTemporalFinal)) {
                            $error = 'No se pudo guardar la imagen seleccionada.';
                        } else {
                            $fotoNueva = 'uploads/perfiles/' . $nombreArchivo;
                            $rutaFotoNueva = $rutaTemporalFinal;
                        }
                    } catch (Exception $exception) {
                        error_log($exception->getMessage());
                        $error = 'No se pudo generar un nombre seguro para la imagen.';
                    }
                }
            }
        }
    } else {
        $fotoNueva = null;
    }

    if ($error === '') {
        try {
            $correoUsado = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo = :correo AND id <> :id');
            $correoUsado->execute(['correo' => $correo, 'id' => $usuarioId]);
            if ((int) $correoUsado->fetchColumn() > 0) {
                $error = 'Ese correo ya está asociado a otra cuenta.';
            } else {
                $pdo->beginTransaction();
                if ($fotoNueva !== null) {
                    $actualizar = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, apellido = :apellido, telefono = :telefono, correo = :correo, direccion = :direccion, foto_perfil_url = :foto WHERE id = :id');
                    $actualizar->execute(['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono !== '' ? $telefono : null, 'correo' => $correo, 'direccion' => $direccion !== '' ? $direccion : null, 'foto' => $fotoNueva, 'id' => $usuarioId]);
                } else {
                    $actualizar = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, apellido = :apellido, telefono = :telefono, correo = :correo, direccion = :direccion WHERE id = :id');
                    $actualizar->execute(['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono !== '' ? $telefono : null, 'correo' => $correo, 'direccion' => $direccion !== '' ? $direccion : null, 'id' => $usuarioId]);
                }
                if ($password !== '') {
                    $actualizarPassword = $pdo->prepare('UPDATE usuarios SET password_hash = :password_hash WHERE id = :id');
                    $actualizarPassword->execute(['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $usuarioId]);
                }
                $pdo->commit();
                $fotoAnterior = isset($perfil['foto_perfil_url']) ? $perfil['foto_perfil_url'] : '';
                $_SESSION['usuario_nombre'] = nombre_completo($nombre, $apellido);
                $_SESSION['usuario_correo'] = $correo;
                $perfil['nombre'] = $nombre;
                $perfil['apellido'] = $apellido;
                $perfil['telefono'] = $telefono;
                $perfil['correo'] = $correo;
                $perfil['direccion'] = $direccion;
                if ($fotoNueva !== null) {
                    $_SESSION['foto_perfil_url'] = $fotoNueva;
                    $perfil['foto_perfil_url'] = $fotoNueva;
                    if ($fotoAnterior !== $fotoNueva && preg_match('/^uploads\/perfiles\/[a-f0-9]{32}\.(jpg|png|webp)$/', $fotoAnterior)) {
                        $rutaFotoAnterior = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $fotoAnterior);
                        if (is_file($rutaFotoAnterior) && !@unlink($rutaFotoAnterior)) {
                            error_log('No se pudo borrar la foto de perfil anterior: ' . $rutaFotoAnterior);
                        }
                    }
                }
                $mensaje = 'Tu perfil se actualizó correctamente.';
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($rutaFotoNueva !== null && is_file($rutaFotoNueva)) {
                @unlink($rutaFotoNueva);
            }
            error_log($exception->getMessage());
            $error = 'No se pudo actualizar el perfil. Verifica los datos e inténtalo nuevamente.';
        }
        if ($error !== '' && $rutaFotoNueva !== null && is_file($rutaFotoNueva)) {
            @unlink($rutaFotoNueva);
        }
    }
}

$rolVisible = $_SESSION['rol'] === 'Administrador' ? 'ADMINISTRADOR/A' : 'EMPLEADO/A';
$consultaRol = $pdo->prepare('SELECT descripcion FROM roles WHERE id = :id LIMIT 1');
$consultaRol->execute(['id' => (int) $perfil['rol_id']]);
$descripcionRol = $consultaRol->fetchColumn();
$descripcionRol = $descripcionRol ?: 'No hay una descripción registrada para este rol.';
$fotoVisible = foto_perfil_visible(isset($perfil['foto_perfil_url']) ? $perfil['foto_perfil_url'] : '');
$nombreVisible = nombre_completo($perfil['nombre'], $perfil['apellido']);
$partesNombre = preg_split('/\s+/', $nombreVisible, -1, PREG_SPLIT_NO_EMPTY);
$iniciales = !empty($partesNombre) ? mb_strtoupper(mb_substr($partesNombre[0], 0, 1, 'UTF-8'), 'UTF-8') : '?';
if (count($partesNombre) > 1) {
    $iniciales .= mb_strtoupper(mb_substr($partesNombre[count($partesNombre) - 1], 0, 1, 'UTF-8'), 'UTF-8');
}
$estadoUsuario = $perfil['estado_aprobacion'] === 'pendiente' ? 'Pendiente de aprobación' : ($perfil['estado'] === 'activo' ? 'Activo' : 'Inactivo');
$estadoClase = $perfil['estado_aprobacion'] === 'pendiente' ? 'pending' : ($perfil['estado'] === 'activo' ? 'active' : 'inactive');
$fechaRegistro = $perfil['creado_en'] ? date('d/m/Y', strtotime($perfil['creado_en'])) : 'No registrada';
$tituloPagina = 'Perfil de Usuario';

$totalProductos = (int) $pdo->query("SELECT COUNT(*) FROM productos WHERE estado = 'activo'")->fetchColumn();
$ventasUsuario = $pdo->prepare("SELECT COUNT(*) FROM ventas WHERE usuario_id = :usuario_id AND estado = 'completada'");
$ventasUsuario->execute(['usuario_id' => $usuarioId]);
$totalVentasUsuario = (int) $ventasUsuario->fetchColumn();
$totalClientes = (int) $pdo->query("SELECT COUNT(*) FROM clientes WHERE estado = 'activo'")->fetchColumn();

$actividad = [];
$consultaVentas = $pdo->prepare('SELECT numero, fecha, estado, total FROM ventas WHERE usuario_id = :usuario_id ORDER BY fecha DESC LIMIT 5');
$consultaVentas->execute(['usuario_id' => $usuarioId]);
foreach ($consultaVentas->fetchAll() as $venta) {
    $actividad[] = ['tipo' => 'Venta', 'detalle' => 'Venta ' . $venta['numero'], 'fecha' => $venta['fecha'], 'estado' => $venta['estado'], 'valor' => '$' . number_format((float) $venta['total'], 2)];
}
$consultaCompras = $pdo->prepare('SELECT id_compra AS id, fecha_compra AS fecha, total_compra AS total FROM compras WHERE id_usuario = :usuario_id ORDER BY fecha_compra DESC LIMIT 5');
$consultaCompras->execute(['usuario_id' => $usuarioId]);
foreach ($consultaCompras->fetchAll() as $compra) {
    $actividad[] = ['tipo' => 'Compra', 'detalle' => 'Compra #' . $compra['id'], 'fecha' => $compra['fecha'], 'estado' => '', 'valor' => '$' . number_format((float) $compra['total'], 2)];
}
$consultaProduccion = $pdo->prepare('SELECT nombre_planta, creado_en, estado FROM produccion_ciclos WHERE usuario_id = :usuario_id ORDER BY creado_en DESC LIMIT 5');
$consultaProduccion->execute(['usuario_id' => $usuarioId]);
foreach ($consultaProduccion->fetchAll() as $ciclo) {
    $actividad[] = ['tipo' => 'Producción', 'detalle' => 'Producción de ' . $ciclo['nombre_planta'], 'fecha' => $ciclo['creado_en'], 'estado' => $ciclo['estado'], 'valor' => ''];
}
$consultaMovimientos = $pdo->prepare('SELECT tipo, cantidad, creado_en FROM movimientos_inventario WHERE usuario_id = :usuario_id ORDER BY creado_en DESC LIMIT 5');
$consultaMovimientos->execute(['usuario_id' => $usuarioId]);
foreach ($consultaMovimientos->fetchAll() as $movimiento) {
    $actividad[] = ['tipo' => 'Inventario', 'detalle' => 'Movimiento de ' . $movimiento['tipo'], 'fecha' => $movimiento['creado_en'], 'estado' => '', 'valor' => number_format((float) $movimiento['cantidad'], 3) . ' unidades'];
}
usort($actividad, function ($a, $b) {
    return strtotime($b['fecha']) <=> strtotime($a['fecha']);
});
$actividad = array_slice($actividad, 0, 10);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil de Usuario - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
</head>
<body class="dashboard-body profile-page">
    <?php $paginaActiva = 'inicio'; require __DIR__ . '/includes/menu.php'; ?>
    <div class="main-wrapper">
        <?php require __DIR__ . '/includes/barra_superior.php'; ?>
        <main class="content-area profile-content">
            <div class="profile-breadcrumb"><h1>Perfil de Usuario</h1><nav aria-label="Ruta de navegación"><a href="dashboard.php"><i class="fa-solid fa-house"></i> Inicio</a><span>/</span><?php if (es_administrador()): ?><a href="usuarios.php">Usuarios</a><span>/</span><?php else: ?><span>Usuarios</span><span>/</span><?php endif; ?><span aria-current="page">Ver Perfil</span></nav></div>
            <?php if ($error !== ''): ?><p class="notice notice-error" role="alert" data-swal-error><?php echo escapar($error); ?></p><?php endif; ?>
            <?php if ($mensaje !== ''): ?><p class="notice notice-success" role="status" data-swal-success><?php echo escapar($mensaje); ?></p><?php endif; ?>
            <form id="perfil-formulario" class="profile-screen-layout" method="post" action="perfil.php" enctype="multipart/form-data" data-confirm="¿Confirmas guardar los cambios de tu perfil?" data-confirm-title="Guardar cambios" data-confirm-label="Guardar" data-alert-entity="Perfil">
                <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                <aside class="profile-identity-card">
                    <div class="profile-identity-photo">
                        <?php if ($fotoVisible !== ''): ?><img id="foto-perfil-actual" src="<?php echo escapar($fotoVisible); ?>" alt="Foto de perfil de <?php echo escapar($nombreVisible); ?>" onerror="this.style.display='none'"><?php endif; ?>
                        <span class="profile-identity-initials"><?php echo escapar($iniciales); ?></span>
                        <button class="profile-photo-camera" id="abrir-selector-foto" type="button" aria-label="Elegir foto de perfil"><i class="fa-solid fa-camera"></i></button>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" hidden>
                    </div>
                    <h2><?php echo escapar($nombreVisible); ?></h2>
                    <span class="profile-role-badge"><i class="fa-solid fa-shield-halved"></i> <?php echo escapar($rolVisible); ?></span>
                    <p class="profile-status <?php echo escapar($estadoClase); ?>"><i></i> Estado: <?php echo escapar($estadoUsuario); ?></p>
                    <div class="profile-contact-list">
                        <p><i class="fa-regular fa-envelope"></i><span><?php echo escapar($perfil['correo']); ?></span></p>
                        <p><i class="fa-solid fa-phone"></i><span><?php echo escapar($perfil['telefono'] ?: 'Teléfono no registrado'); ?></span></p>
                        <p><i class="fa-regular fa-calendar"></i><span>Registro: <?php echo escapar($fechaRegistro); ?></span></p>
                    </div>
                    <a class="profile-back-link" href="<?php echo es_administrador() ? 'usuarios.php' : 'dashboard.php'; ?>"><i class="fa-solid fa-arrow-left"></i> <?php echo es_administrador() ? 'Volver al listado' : 'Volver al panel'; ?></a>
                </aside>
                <section class="profile-details-column">
                    <div class="profile-tabs" role="tablist" aria-label="Secciones del perfil">
                        <button class="profile-tab active" id="tab-personal" type="button" role="tab" aria-selected="true" aria-controls="panel-personal" data-profile-tab="panel-personal"><i class="fa-regular fa-user"></i> Información Personal</button>
                        <button class="profile-tab" id="tab-access" type="button" role="tab" aria-selected="false" aria-controls="panel-access" data-profile-tab="panel-access"><i class="fa-solid fa-shield-halved"></i> Accesos y Permisos</button>
                        <button class="profile-tab" id="tab-activity" type="button" role="tab" aria-selected="false" aria-controls="panel-activity" data-profile-tab="panel-activity"><i class="fa-solid fa-clock-rotate-left"></i> Actividad</button>
                    </div>
                    <section class="profile-tab-panel active" id="panel-personal" role="tabpanel" aria-labelledby="tab-personal">
                        <article class="profile-detail-card">
                            <div class="profile-card-heading"><div><span class="profile-eyebrow">CUENTA INTERNA</span><h2>Datos Personales</h2></div><i class="fa-regular fa-id-card"></i></div>
                            <div class="profile-data-grid">
                                <div class="input-group"><label for="nombre">Nombres</label><div class="input-wrapper"><input id="nombre" name="nombre" maxlength="120" value="<?php echo escapar($perfil['nombre']); ?>" autocomplete="given-name" required></div></div>
                                <div class="input-group"><label for="apellido">Apellido</label><div class="input-wrapper"><input id="apellido" name="apellido" maxlength="120" value="<?php echo escapar($perfil['apellido']); ?>" autocomplete="family-name" required></div></div>
                                <div class="input-group"><label for="cedula">Cédula</label><div class="input-wrapper"><input id="cedula" value="<?php echo escapar($perfil['cedula'] ?: 'No registrada'); ?>" readonly></div></div>
                                <div class="input-group"><label for="telefono">Teléfono</label><div class="input-wrapper"><input id="telefono" name="telefono" maxlength="30" value="<?php echo escapar($perfil['telefono']); ?>" autocomplete="tel"></div></div>
                                <div class="input-group"><label for="correo">Correo Electrónico</label><div class="input-wrapper"><input type="email" id="correo" name="correo" maxlength="190" value="<?php echo escapar($perfil['correo']); ?>" autocomplete="email" required></div></div>
                                <div class="input-group"><label for="direccion">Dirección</label><div class="input-wrapper"><input id="direccion" name="direccion" maxlength="255" value="<?php echo escapar($perfil['direccion']); ?>" autocomplete="street-address"></div></div>
                                <div class="input-group"><label>Rol</label><div class="profile-role-field"><span class="profile-role-badge"><i class="fa-solid fa-shield-halved"></i> <?php echo escapar($rolVisible); ?></span></div></div>
                            </div>
                        </article>
                        <article class="profile-detail-card profile-password-card">
                            <div class="profile-card-heading"><div><span class="profile-eyebrow">SEGURIDAD</span><h2>Cambiar contraseña</h2></div><i class="fa-solid fa-lock"></i></div>
                            <div class="profile-data-grid">
                                <div class="input-group"><label for="password">Nueva contraseña <small>(opcional)</small></label><div class="input-wrapper"><input type="password" id="password" name="password" minlength="8" autocomplete="new-password"></div></div>
                                <div class="input-group"><label for="confirmar_password">Confirmar nueva contraseña</label><div class="input-wrapper"><input type="password" id="confirmar_password" name="confirmar_password" minlength="8" autocomplete="new-password"></div></div>
                            </div>
                            <button class="btn-primary profile-save-button" type="submit"><i class="fa-regular fa-floppy-disk"></i> Guardar cambios</button>
                        </article>
                        <article class="profile-detail-card">
                            <div class="profile-card-heading"><div><span class="profile-eyebrow">RESUMEN DEL USUARIO</span><h2>Actividad del vivero</h2></div><i class="fa-solid fa-chart-pie"></i></div>
                            <div class="profile-stat-grid">
                                <div class="profile-stat-card"><i class="fa-solid fa-seedling"></i><span>Productos</span><strong><?php echo $totalProductos; ?></strong><small>activos en el sistema</small></div>
                                <div class="profile-stat-card"><i class="fa-solid fa-receipt"></i><span>Ventas</span><strong><?php echo $totalVentasUsuario; ?></strong><small>registradas por este usuario</small></div>
                                <div class="profile-stat-card"><i class="fa-solid fa-users"></i><span>Clientes</span><strong><?php echo $totalClientes; ?></strong><small>activos en el sistema</small></div>
                                <div class="profile-stat-card profile-stat-unavailable"><i class="fa-regular fa-file-lines"></i><span>Reportes</span><strong>—</strong><small>no se almacena historial</small></div>
                            </div>
                        </article>
                        <article class="profile-about-card"><span class="profile-about-icon"><i class="fa-solid fa-leaf"></i></span><div><span class="profile-eyebrow">ACERCA DE ESTE USUARIO</span><h2><?php echo escapar($rolVisible); ?></h2><p><?php echo escapar($descripcionRol); ?></p></div></article>
                    </section>
                    <section class="profile-tab-panel" id="panel-access" role="tabpanel" aria-labelledby="tab-access" hidden>
                        <article class="profile-detail-card">
                            <div class="profile-card-heading"><div><span class="profile-eyebrow">CONTROL DE ACCESO</span><h2>Accesos y Permisos</h2></div><i class="fa-solid fa-shield-halved"></i></div>
                            <div class="profile-access-summary"><span class="profile-role-badge"><i class="fa-solid fa-shield-halved"></i> <?php echo escapar($rolVisible); ?></span><h3>Permisos asociados al rol</h3><p><?php echo escapar($descripcionRol); ?></p><p>El rol y los permisos de esta cuenta son administrados por la persona administradora del sistema.</p></div>
                            <div class="profile-access-facts"><p><span>Estado de la cuenta</span><strong><?php echo escapar($estadoUsuario); ?></strong></p><p><span>Fecha de registro</span><strong><?php echo escapar($fechaRegistro); ?></strong></p></div>
                        </article>
                    </section>
                    <section class="profile-tab-panel" id="panel-activity" role="tabpanel" aria-labelledby="tab-activity" hidden>
                        <article class="profile-detail-card">
                            <div class="profile-card-heading"><div><span class="profile-eyebrow">REGISTROS VINCULADOS A ESTA CUENTA</span><h2>Actividad reciente</h2></div><i class="fa-solid fa-clock-rotate-left"></i></div>
                            <?php if (!$actividad): ?><p class="profile-empty-activity">No hay actividad registrada para esta cuenta.</p><?php else: ?>
                                <ol class="profile-activity-list"><?php foreach ($actividad as $registroActividad): ?><li><span class="profile-activity-icon"><i class="<?php echo $registroActividad['tipo'] === 'Venta' ? 'fa-solid fa-receipt' : ($registroActividad['tipo'] === 'Compra' ? 'fa-solid fa-truck-ramp-box' : ($registroActividad['tipo'] === 'Producción' ? 'fa-solid fa-seedling' : 'fa-solid fa-boxes-stacked')); ?>"></i></span><div><strong><?php echo escapar($registroActividad['detalle']); ?></strong><small><?php echo escapar($registroActividad['tipo']); ?> · <?php echo escapar(date('d/m/Y H:i', strtotime($registroActividad['fecha']))); ?><?php if ($registroActividad['estado'] !== ''): ?> · <?php echo escapar(ucfirst($registroActividad['estado'])); ?><?php endif; ?></small></div><?php if ($registroActividad['valor'] !== ''): ?><span class="profile-activity-value"><?php echo escapar($registroActividad['valor']); ?></span><?php endif; ?></li><?php endforeach; ?></ol>
                            <?php endif; ?>
                        </article>
                    </section>
                </section>
            </form>
        </main>
    </div>
    <div class="profile-crop-modal" id="profile-crop-modal" role="dialog" aria-modal="true" aria-labelledby="profile-crop-title" aria-describedby="profile-crop-subtitle" hidden>
        <div class="profile-crop-dialog">
            <button class="profile-crop-close" id="profile-crop-close" type="button" aria-label="Cerrar editor de foto"><i class="fa-solid fa-xmark"></i></button>
            <div class="profile-crop-heading"><span>EDITAR FOTO DE PERFIL</span><h2 id="profile-crop-title">Ajusta tu imagen</h2><p id="profile-crop-subtitle">AJUSTA EL ENCUADRE DE TU FOTO DE PERFIL</p></div>
            <div class="profile-crop-stage" id="profile-crop-stage"><canvas id="profile-crop-canvas" aria-label="Vista de recorte. Arrastra la imagen para ajustar el encuadre."></canvas><div class="profile-crop-frame" aria-hidden="true"><span></span><span></span></div></div>
            <p class="profile-crop-error" id="profile-crop-error" role="alert" hidden></p>
            <div class="profile-crop-controls" aria-label="Controles para ajustar la imagen">
                <button type="button" data-crop-action="rotate-left" aria-label="Girar a la izquierda"><i class="fa-solid fa-rotate-left"></i></button>
                <button type="button" data-crop-action="rotate-right" aria-label="Girar a la derecha"><i class="fa-solid fa-rotate-right"></i></button>
                <button type="button" data-crop-action="zoom-out" aria-label="Alejar"><i class="fa-solid fa-minus"></i></button>
                <button type="button" data-crop-action="zoom-in" aria-label="Acercar"><i class="fa-solid fa-plus"></i></button>
            </div>
            <div class="profile-crop-actions"><button class="profile-crop-cancel" id="profile-crop-cancel" type="button">CANCELAR</button><button class="profile-crop-save" id="profile-crop-save" type="button">GUARDAR FOTO</button></div>
        </div>
    </div>
    <script src="perfil.js?v=20261126-1"></script>
</body>
</html>

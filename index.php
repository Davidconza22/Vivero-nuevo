<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/correo.php';

if (!empty($_SESSION['usuario_id'])) {
    redirigir('dashboard.php');
}

if (isset($_GET['registro'])
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registro')) {
    redirigir('index.php?iniciar=1&registro_restringido=1');
}

$aprobacionDisponible = (bool) $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'estado_aprobacion'")->fetch();
$apellidoDisponible = (bool) $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'apellido'")->fetch();
$rolAdministradorId = $pdo->query("SELECT id FROM roles WHERE nombre = 'Administrador' LIMIT 1")->fetchColumn();
$totalAdministradores = 0;
if ($rolAdministradorId && $aprobacionDisponible) {
    $contarAdministradores = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = :rol_id AND estado = 'activo' AND estado_aprobacion = 'aprobado'");
    $contarAdministradores->execute(['rol_id' => (int) $rolAdministradorId]);
    $totalAdministradores = (int) $contarAdministradores->fetchColumn();
}
$esRestablecer = false;
$enlaceRecuperacionAnterior = isset($_GET['token']);
$esSolicitudRecuperacion = isset($_GET['recuperar']) || $enlaceRecuperacionAnterior;
$esAcceso = (
    isset($_GET['iniciar'])
    || isset($_GET['recuperar'])
    || isset($_GET['token'])
    || isset($_GET['registro_restringido'])
    || isset($_GET['creado'])
    || isset($_GET['restablecido'])
);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionFormulario = isset($_POST['accion']) ? $_POST['accion'] : '';
    $esRestablecer = $accionFormulario === 'restablecer';
    $esSolicitudRecuperacion = $accionFormulario === 'solicitar_recuperacion';
    $esAcceso = true;
}
$esPortada = !$esAcceso;
$cedulaDisponible = (bool) $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'cedula'")->fetch();
$error = $cedulaDisponible
    ? ''
    : 'La base de datos aún no tiene la columna cedula. Ejecuta migracion_usuarios_cedula.sql para habilitar el acceso.';
if (!$aprobacionDisponible) {
    $error = 'Falta actualizar la base de datos. Ejecuta migracion_aprobacion_usuarios.sql para habilitar la aprobación de cuentas.';
} elseif (!$apellidoDisponible) {
    $error = 'Actualiza la base de datos con migracion_nombres_apellidos_clientes.sql antes de usar el sistema.';
}
if ($error === '' && isset($_GET['registro_restringido'])) {
    $error = 'La creación de usuarios está reservada al administrador del sistema.';
}
if ($error === '' && $enlaceRecuperacionAnterior) {
    $error = 'Los enlaces anteriores ya no son válidos. Solicita un nuevo código de recuperación.';
}
$cedula = '';
$correoRecuperacion = '';
$codigoRecuperacion = '';
$mensajeRecuperacion = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
    $esRestablecer = $accion === 'restablecer';
    $esSolicitudRecuperacion = $accion === 'solicitar_recuperacion';
    if ($accion === 'solicitar_recuperacion') {
        $correoRecuperacion = trim(isset($_POST['correo_recuperacion']) ? $_POST['correo_recuperacion'] : '');
        if (!filter_var($correoRecuperacion, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo electrónico válido.';
        } else {
            $configuracionCorreoValida = true;
            try {
                $configuracionCorreo = configuracion_correo_recuperacion();
            } catch (RuntimeException $exception) {
                error_log('Configuración de correo de recuperación: ' . $exception->getMessage());
                $error = 'El servicio de recuperación no está configurado. Contacta con el administrador del sistema.';
                $configuracionCorreoValida = false;
            }
            if ($configuracionCorreoValida) {
                try {
                    $buscarUsuario = $pdo->prepare(
                        "SELECT id FROM usuarios
                         WHERE correo = :correo AND estado = 'activo'
                           AND estado_aprobacion = 'aprobado' AND rol_id IS NOT NULL
                         LIMIT 1"
                    );
                    $buscarUsuario->execute(['correo' => $correoRecuperacion]);
                    $usuarioRecuperacion = $buscarUsuario->fetchColumn();
                    if ($usuarioRecuperacion !== false) {
                        $codigoPlano = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
                        $codigoHash = password_hash($codigoPlano, PASSWORD_DEFAULT);
                        $pdo->beginTransaction();
                        $borrarTokens = $pdo->prepare('DELETE FROM tokens_recuperacion WHERE usuario_id = :usuario_id');
                        $borrarTokens->execute(['usuario_id' => (int) $usuarioRecuperacion]);
                        $crearToken = $pdo->prepare(
                            'INSERT INTO tokens_recuperacion (usuario_id, token_hash, expira_en)
                             VALUES (:usuario_id, :token_hash, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 5 MINUTE))'
                        );
                        $crearToken->execute(['usuario_id' => (int) $usuarioRecuperacion, 'token_hash' => $codigoHash]);
                        $pdo->commit();

                        $asunto = 'Código para recuperar tu contraseña - Vivero Bugambilias';
                        $cuerpo = "Recibimos una solicitud para recuperar tu contraseña.\n\n"
                            . "Tu código de verificación es: {$codigoPlano}\n\n"
                            . "El código vence en 5 minutos y solo puede utilizarse una vez.\n"
                            . "Si no solicitaste el cambio, ignora este mensaje.";
                        try {
                            enviar_correo_recuperacion($configuracionCorreo, $correoRecuperacion, $asunto, $cuerpo);
                        } catch (Exception $exception) {
                            error_log('No se pudo enviar el correo de restablecimiento: ' . $exception->getMessage());
                            $invalidarCodigo = $pdo->prepare('DELETE FROM tokens_recuperacion WHERE token_hash = :token_hash');
                            $invalidarCodigo->execute(['token_hash' => $codigoHash]);
                            $error = 'No fue posible enviar las instrucciones. Intenta nuevamente más tarde o contacta al administrador.';
                        }
                    }
                    if ($error === '') {
                        $esRestablecer = true;
                        $esSolicitudRecuperacion = false;
                        $mensajeRecuperacion = 'Si el correo corresponde a una cuenta activa, recibirás un código válido durante 5 minutos.';
                    }
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log($exception->getMessage());
                    $error = 'No se pudo procesar la solicitud. Verifica que ejecutaste migracion_recuperacion_contrasena.sql.';
                } catch (Exception $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log($exception->getMessage());
                    $error = 'No se pudo generar la solicitud de restablecimiento. Inténtalo nuevamente.';
                }
            }
        }
    } elseif ($accion === 'restablecer') {
        $correoRecuperacion = trim(isset($_POST['correo_recuperacion']) ? $_POST['correo_recuperacion'] : '');
        $codigoRecuperacion = trim(isset($_POST['codigo_recuperacion']) ? $_POST['codigo_recuperacion'] : '');
        $passwordNueva = isset($_POST['password']) ? $_POST['password'] : '';
        $confirmarPassword = isset($_POST['confirmar_password']) ? $_POST['confirmar_password'] : '';
        if (!filter_var($correoRecuperacion, FILTER_VALIDATE_EMAIL)) {
            $error = 'El código no es válido o expiró. Solicita uno nuevo.';
        } elseif (!preg_match('/^\d{5}$/D', $codigoRecuperacion)) {
            $error = 'Ingresa el código de 5 dígitos que recibiste por correo.';
        } elseif (strlen($passwordNueva) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } elseif ($passwordNueva !== $confirmarPassword) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            try {
                $pdo->beginTransaction();
                $buscarToken = $pdo->prepare(
                    'SELECT t.id, t.usuario_id, t.token_hash, t.intentos
                     FROM tokens_recuperacion t
                     INNER JOIN usuarios u ON u.id = t.usuario_id
                     WHERE u.correo = :correo AND u.estado = \'activo\'
                       AND u.estado_aprobacion = \'aprobado\' AND u.rol_id IS NOT NULL
                       AND t.usado_en IS NULL AND t.expira_en > CURRENT_TIMESTAMP
                       AND t.intentos < 5
                     ORDER BY t.creado_en DESC
                     LIMIT 1 FOR UPDATE'
                );
                $buscarToken->execute(['correo' => $correoRecuperacion]);
                $tokenValido = $buscarToken->fetch();
                if (!$tokenValido) {
                    $pdo->rollBack();
                    $error = 'El código no es válido, expiró o superó el límite de intentos. Solicita uno nuevo.';
                } elseif (!password_verify($codigoRecuperacion, $tokenValido['token_hash'])) {
                    $aumentarIntentos = $pdo->prepare('UPDATE tokens_recuperacion SET intentos = intentos + 1 WHERE id = :id');
                    $aumentarIntentos->execute(['id' => (int) $tokenValido['id']]);
                    if ((int) $tokenValido['intentos'] + 1 >= 5) {
                        $eliminarCodigo = $pdo->prepare('DELETE FROM tokens_recuperacion WHERE id = :id');
                        $eliminarCodigo->execute(['id' => (int) $tokenValido['id']]);
                    }
                    $pdo->commit();
                    $error = 'El código no es válido, expiró o superó el límite de intentos. Solicita uno nuevo.';
                } else {
                    $actualizarPassword = $pdo->prepare('UPDATE usuarios SET password_hash = :password_hash WHERE id = :id');
                    $actualizarPassword->execute([
                        'password_hash' => password_hash($passwordNueva, PASSWORD_DEFAULT),
                        'id' => (int) $tokenValido['usuario_id'],
                    ]);
                    $marcarUsado = $pdo->prepare('UPDATE tokens_recuperacion SET usado_en = CURRENT_TIMESTAMP WHERE id = :id');
                    $marcarUsado->execute(['id' => (int) $tokenValido['id']]);
                    $borrarOtrosTokens = $pdo->prepare('DELETE FROM tokens_recuperacion WHERE usuario_id = :usuario_id AND id <> :id');
                    $borrarOtrosTokens->execute(['usuario_id' => (int) $tokenValido['usuario_id'], 'id' => (int) $tokenValido['id']]);
                    $pdo->commit();
                    redirigir('index.php?restablecido=1');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log($exception->getMessage());
                $error = 'No se pudo actualizar la contraseña. Verifica la migración de recuperación e inténtalo nuevamente.';
            }
        }
    } elseif ($accion === 'login' && $cedulaDisponible && $aprobacionDisponible && $apellidoDisponible) {
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $cedula = trim(isset($_POST['cedula']) ? $_POST['cedula'] : '');
        $usuario = false;
        if (preg_match('/^\d{10}$/D', $cedula)) {
            $consulta = $pdo->prepare(
                'SELECT id, nombre, apellido, correo, password_hash, rol_id, estado, estado_aprobacion, foto_perfil_url
                 FROM usuarios WHERE cedula = :cedula LIMIT 1'
            );
            $consulta->execute(['cedula' => $cedula]);
            $usuario = $consulta->fetch();
        }

        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            if ($usuario['estado_aprobacion'] === 'pendiente') {
                $error = 'Tu solicitud está pendiente de revisión. Podrás ingresar cuando la administradora asigne tu rol y apruebe la cuenta.';
            } elseif ($usuario['estado'] !== 'activo' || $usuario['estado_aprobacion'] !== 'aprobado' || empty($usuario['rol_id'])) {
                $error = 'La cuenta no está habilitada. Si necesitas ayuda, contacta a la administradora.';
            } else {
                $consultaRol = $pdo->prepare('SELECT nombre FROM roles WHERE id = :id LIMIT 1');
                $consultaRol->execute(['id' => (int) $usuario['rol_id']]);
                $rol = $consultaRol->fetchColumn();
                if ($rol && in_array($rol, ['Administrador', 'Empleado'], true)) {
                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = (int) $usuario['id'];
                    $_SESSION['usuario_nombre'] = nombre_completo($usuario['nombre'], $usuario['apellido']);
                    $_SESSION['usuario_correo'] = $usuario['correo'];
                    $_SESSION['foto_perfil_url'] = $usuario['foto_perfil_url'];
                    $_SESSION['rol'] = $rol;
                    $_SESSION['modulos'] = cargar_modulos_usuario((int) $usuario['id'], $rol);
                    redirigir('dashboard.php');
                }
                $error = 'Cédula o contraseña incorrectas, o cuenta inactiva.';
            }
        } else {
            $error = 'Cédula o contraseña incorrectas, o cuenta inactiva.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if ($esAcceso): ?>
        <script>document.documentElement.classList.add('splash-enabled');</script>
    <?php endif; ?>
    <title>Acceso al Sistema - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;0,800;1,700;1,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
</head>
<body class="login-page">
    <?php if ($esAcceso): ?>
        <div class="login-splash" id="login-splash" role="status" aria-label="Cargando el portal Vivero Bugambilias">
            <div class="login-splash-content">
                <svg class="login-splash-logo" viewBox="0 0 80 80" aria-hidden="true">
                    <circle cx="40" cy="40" r="37" fill="rgba(255,255,255,.96)"/>
                    <path d="M25 57c2-13 9-22 20-30M30 54c-8-4-11-10-10-17 8 1 13 5 15 13M37 45c-1-9 2-16 9-21 4 7 4 13-1 20M43 40c7-6 14-7 21-4-3 8-8 12-17 12" fill="none" stroke="#347b47" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M25 59c6 4 12 6 19 6" fill="none" stroke="#347b47" stroke-width="2" stroke-linecap="round"/>
                    <path d="M48 22c4-7 8-5 7 0 5-4 9 0 4 4 7 1 7 6 0 7 3 6-1 9-6 4-2 7-7 6-7 0-5 4-9 0-4-5-7-2-6-6 1-7-2-6 2-9 5-3z" fill="#cf3385"/>
                    <circle cx="51" cy="29" r="2" fill="#f3c55b"/>
                    <path d="M28 34c-7-8-6-13-5-15 7 3 10 8 9 15zM39 28c-2-9 1-14 3-16 5 6 5 11 1 17z" fill="#73a95a"/>
                </svg>
                <p class="login-splash-name">VIVERO <strong>BUGAMBILIAS</strong></p>
                <h1 class="login-splash-title"><span>PORTAL</span> <strong>VIVERO</strong> <em>BUGAMBILIAS</em></h1>
                <p class="login-splash-caption">Sistema web de control de producción y ventas</p>
                <div class="login-splash-progress" role="progressbar" aria-label="Cargando el sistema" aria-valuemin="0" aria-valuemax="100">
                    <span class="login-splash-progress-fill" id="login-splash-progress"></span>
                </div>
                <span class="login-splash-loading">Preparando tu vivero...</span>
            </div>
        </div>
    <?php endif; ?>
    <main class="login-screen auth-layout <?php echo $esPortada ? 'welcome-only' : 'form-only'; ?>">
        <?php if ($esPortada): ?>
        <section class="welcome-panel" aria-label="Bienvenida al Vivero Bugambilias">
            <div class="welcome-brand">
                <svg class="welcome-emblem" viewBox="0 0 80 80" role="img" aria-label="Emblema botánico de bugambilias">
                    <circle cx="40" cy="40" r="36" fill="rgba(255,255,255,.94)" stroke="white" stroke-width="2"/>
                    <path d="M25 57c2-13 9-22 20-30M30 54c-8-4-11-10-10-17 8 1 13 5 15 13M37 45c-1-9 2-16 9-21 4 7 4 13-1 20M43 40c7-6 14-7 21-4-3 8-8 12-17 12" fill="none" stroke="#347b47" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M25 59c6 4 12 6 19 6" fill="none" stroke="#347b47" stroke-width="2" stroke-linecap="round"/>
                    <path d="M48 22c4-7 8-5 7 0 5-4 9 0 4 4 7 1 7 6 0 7 3 6-1 9-6 4-2 7-7 6-7 0-5 4-9 0-4-5-7-2-6-6 1-7-2-6 2-9 5-3z" fill="#cf3385"/>
                    <circle cx="51" cy="29" r="2" fill="#f3c55b"/>
                    <path d="M28 34c-7-8-6-13-5-15 7 3 10 8 9 15zM39 28c-2-9 1-14 3-16 5 6 5 11 1 17z" fill="#73a95a"/>
                </svg>
                <span>VIVERO<br><strong>BUGAMBILIAS</strong></span>
            </div>
            <span class="welcome-eyebrow">SISTEMA WEB DE GESTIÓN</span>
            <h1>Bienvenido a<br><span>Bugambilias</span></h1>
            <p class="welcome-description">Control de producción y registro de ventas, en un solo lugar.</p>
            <svg class="welcome-botanical" viewBox="0 0 340 230" aria-hidden="true">
                <path d="M172 222c-4-65-11-120-17-172M166 168c-46-48-77-57-110-54 9 36 39 61 108 70M163 139c30-48 59-66 105-71-7 36-32 64-101 89M157 111c-32-37-61-47-94-41 13 31 41 49 97 55M160 90c22-35 45-48 79-49-5 29-25 49-76 64" fill="none" stroke="rgba(210,247,205,.74)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M72 105c-2-24 8-36 18-40 8 19 3 33-18 40zM192 76c7-24 21-33 33-33 1 21-9 34-33 33zM102 143c-6-25 1-39 11-45 12 18 10 34-11 45zM222 123c14-21 29-26 40-22-5 20-18 30-40 22zM146 54c4-23 16-34 28-36 5 20-3 34-28 36z" fill="#75ba68"/>
                <path d="M220 75c5-11 15-12 21-5 8-6 17 0 13 9 10 4 8 14-2 16-1 11-12 13-18 4-10 4-17-4-11-12-9-3-10-10-3-12zM93 85c3-8 11-9 15-3 6-4 12 1 9 7 7 3 6 10-1 12-1 8-9 9-13 3-7 3-12-3-8-9-6-2-7-8-2-10z" fill="#e24f9e"/>
                <circle cx="238" cy="87" r="3" fill="#f4d57d"/>
                <circle cx="106" cy="94" r="2.5" fill="#f4d57d"/>
                <path d="M52 219c61-20 142-18 231 3" fill="none" stroke="rgba(210,247,205,.4)" stroke-width="3" stroke-linecap="round"/>
            </svg>
            <nav class="welcome-actions" aria-label="Acciones de acceso">
                <a class="welcome-action welcome-action-primary" href="index.php?iniciar=1">Iniciar sesión <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </nav>
        </section>
        <?php else: ?>
        <section class="login-container auth-card" id="formulario-acceso" aria-label="<?php echo $esRestablecer ? 'Restablecimiento de contraseña' : ($esSolicitudRecuperacion ? 'Recuperación de contraseña' : 'Inicio de sesión'); ?>">
            <header class="auth-card-heading">
                <span><?php echo ($esRestablecer || $esSolicitudRecuperacion) ? 'RECUPERACIÓN SEGURA' : 'ACCESO SEGURO'; ?></span>
                <h2><?php echo $esRestablecer ? 'Elige una contraseña nueva' : ($esSolicitudRecuperacion ? 'Recupera tu contraseña' : 'Hola. Inicia sesión'); ?></h2>
                <p><?php echo $esRestablecer ? 'Ingresa el código de 5 dígitos recibido por correo y tu nueva contraseña.' : ($esSolicitudRecuperacion ? 'Te enviaremos un código válido durante 5 minutos al correo registrado.' : 'Ingresa con tu cédula y contraseña.'); ?></p>
            </header>
            <?php if ($error !== ''): ?>
                <p class="notice notice-error" role="alert" data-swal-error><?php echo escapar($error); ?></p>
            <?php endif; ?>
            <?php if (isset($_GET['creado'])): ?>
                <p class="notice notice-success" data-swal-success>Administrador creado. Ya puedes iniciar sesión.</p>
            <?php endif; ?>
            <?php if (isset($_GET['restablecido'])): ?>
                <p class="notice notice-success" data-swal-success>La contraseña se actualizó. Ya puedes iniciar sesión con tu cédula y la nueva contraseña.</p>
            <?php endif; ?>
            <?php if ($mensajeRecuperacion !== ''): ?>
                <p class="notice notice-info" role="status" data-swal-success><?php echo escapar($mensajeRecuperacion); ?></p>
            <?php endif; ?>

            <?php if ($esSolicitudRecuperacion): ?>
                <form method="post" class="auth-form active">
                    <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                    <input type="hidden" name="accion" value="solicitar_recuperacion">
                    <div class="input-group">
                        <label for="correo-recuperacion">Correo registrado</label>
                        <div class="input-wrapper"><input type="email" id="correo-recuperacion" name="correo_recuperacion" maxlength="190" value="<?php echo escapar($correoRecuperacion); ?>" autocomplete="email" required></div>
                    </div>
                    <button type="submit" class="btn-primary">Enviar código</button>
                </form>
                <p class="setup-link"><a href="index.php?iniciar=1">Volver al inicio de sesión</a></p>
            <?php elseif ($esRestablecer): ?>
                <form method="post" class="auth-form active">
                    <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                    <input type="hidden" name="accion" value="restablecer">
                    <div class="input-group">
                        <label for="correo-recuperacion">Correo registrado</label>
                        <div class="input-wrapper"><input type="email" id="correo-recuperacion" name="correo_recuperacion" maxlength="190" value="<?php echo escapar($correoRecuperacion); ?>" autocomplete="email" required></div>
                    </div>
                    <div class="input-group">
                        <label for="codigo-recuperacion">Código de verificación</label>
                        <div class="input-wrapper"><input type="text" id="codigo-recuperacion" name="codigo_recuperacion" inputmode="numeric" pattern="[0-9]{5}" maxlength="5" autocomplete="one-time-code" aria-describedby="codigo-ayuda" required></div>
                        <small id="codigo-ayuda">El código vence 5 minutos después de enviarse.</small>
                    </div>
                    <div class="input-group">
                        <label for="password">Nueva contraseña (mínimo 8 caracteres)</label>
                        <div class="input-wrapper"><input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                    <div class="input-group">
                        <label for="confirmar_password">Confirmar nueva contraseña</label>
                        <div class="input-wrapper"><input type="password" id="confirmar_password" name="confirmar_password" minlength="8" autocomplete="new-password" required></div>
                    </div>
                    <button type="submit" class="btn-primary">Actualizar contraseña</button>
                </form>
                <p class="setup-link"><a href="index.php?recuperar=1">Solicitar otro código</a></p>
            <?php else: ?>
                <form method="post" class="auth-form active">
                    <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
                    <input type="hidden" name="accion" value="login">
                    <div class="input-group">
                        <label for="cedula">CÉDULA</label>
                        <div class="input-wrapper credential-input">
                            <i class="fa-regular fa-id-card input-prefix" aria-hidden="true"></i>
                            <input type="text" id="cedula" name="cedula" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="09XXXXXXXX" value="<?php echo escapar($cedula); ?>" autocomplete="username" aria-label="Cédula de identidad" required>
                        </div>
                    </div>
                    <div class="password-label-row">
                        <label for="password">CONTRASEÑA</label>
                        <a class="forgot-password" href="index.php?recuperar=1">¿Olvidó su contraseña?</a>
                    </div>
                    <div class="input-group password-group">
                        <div class="input-wrapper credential-input">
                            <i class="fa-solid fa-lock input-prefix" aria-hidden="true"></i>
                            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                            <button type="button" class="toggle-password" onclick="togglePasswordVisibility('password', this)" aria-label="Mostrar contraseña" aria-pressed="false">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> ACCEDER AL SISTEMA</button>
                </form>

                <p class="setup-link"><a href="index.php">Volver</a></p>
            <?php endif; ?>

            <?php if ($totalAdministradores === 0): ?>
                <p class="setup-link initial-setup-link">Primera configuración: <a href="crear_admin.php">crear administrador inicial</a>.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>
        <footer class="login-footer">© 2026 SISTEMA WEB DE CONTROL DE PRODUCCIÓN Y VENTAS - VIVERO BUGAMBILIAS</footer>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="app.js?v=20261203-module-mosaic-1"></script>
    <?php if ($esAcceso): ?>
        <script src="splash.js?v=20261123-splash-2" defer></script>
    <?php endif; ?>
</body>
</html>
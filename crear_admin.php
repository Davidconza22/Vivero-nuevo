<?php
require_once __DIR__ . '/includes/bootstrap.php';

$rolAdministradorId = $pdo->query("SELECT id FROM roles WHERE nombre = 'Administrador' LIMIT 1")->fetchColumn();
$aprobacionDisponible = (bool) $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'estado_aprobacion'")->fetch();
$apellidoDisponible = (bool) $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'apellido'")->fetch();
$totalAdministradores = 0;
if ($rolAdministradorId && $aprobacionDisponible) {
    $contarAdministradores = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = :rol_id AND estado = 'activo' AND estado_aprobacion = 'aprobado'");
    $contarAdministradores->execute(['rol_id' => (int) $rolAdministradorId]);
    $totalAdministradores = (int) $contarAdministradores->fetchColumn();
}
if ($totalAdministradores > 0) {
    redirigir('index.php');
}

$error = $aprobacionDisponible ? '' : 'Ejecuta migracion_aprobacion_usuarios.sql antes de crear el administrador inicial.';
if ($apellidoDisponible === false && $error === '') {
    $error = 'Ejecuta migracion_nombres_apellidos_clientes.sql antes de crear el administrador inicial.';
}
$nombre = '';
$apellido = '';
$cedula = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (!$aprobacionDisponible) {
        $error = 'Ejecuta migracion_aprobacion_usuarios.sql antes de crear el administrador inicial.';
    } elseif (!$apellidoDisponible) {
        $error = 'Ejecuta migracion_nombres_apellidos_clientes.sql antes de crear el administrador inicial.';
    } else {
        $nombre = trim(isset($_POST['nombre']) ? $_POST['nombre'] : '');
        $apellido = trim(isset($_POST['apellido']) ? $_POST['apellido'] : '');
        $cedula = trim(isset($_POST['cedula']) ? $_POST['cedula'] : '');
        $correo = trim(isset($_POST['correo']) ? $_POST['correo'] : '');
        $password = isset($_POST['password']) ? $_POST['password'] : '';

        if ($nombre === '' || $apellido === '' || mb_strlen($nombre) > 120 || mb_strlen($apellido) > 120 || !preg_match('/^\d{10}$/D', $cedula) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa nombres, apellido, una cédula válida de 10 dígitos y un correo válido.';
        } elseif (strlen($password) < 8) {
            $error = 'La contraseña debe tener al menos 8 caracteres.';
        } else {
            $pdo->beginTransaction();
            try {
                $rolId = $pdo->query("SELECT id FROM roles WHERE nombre = 'Administrador' LIMIT 1")->fetchColumn();
                if (!$rolId) {
                    throw new RuntimeException('No existe el rol Administrador. Importa de nuevo los datos iniciales de roles.');
                }
                $verificar = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol_id = :rol_id AND estado = 'activo' AND estado_aprobacion = 'aprobado'");
                $verificar->execute(['rol_id' => (int) $rolId]);
                if ((int) $verificar->fetchColumn() > 0) {
                    $pdo->rollBack();
                    redirigir('index.php');
                }

                $verificarCedula = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE cedula = :cedula');
                $verificarCedula->execute(['cedula' => $cedula]);
                if ((int) $verificarCedula->fetchColumn() > 0) {
                    throw new RuntimeException('Ya existe una cuenta registrada con esa cédula.');
                }

                $crear = $pdo->prepare(
                    'INSERT INTO usuarios (nombre, apellido, cedula, correo, password_hash, rol_id, estado, estado_aprobacion) VALUES (:nombre, :apellido, :cedula, :correo, :password_hash, :rol_id, \'activo\', \'aprobado\')'
                );
                $crear->execute([
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                    'cedula' => $cedula,
                    'correo' => $correo,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'rol_id' => $rolId,
                ]);
                $pdo->commit();
                redirigir('index.php?creado=1');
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
                $error = 'No se pudo crear el administrador. Revisa que el esquema esté actualizado y que la cédula y el correo no estén registrados.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear administrador - Vivero Bugambilias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20261203-module-mosaic-2">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo-icon">🌱</div>
            <h2>Configuración inicial</h2>
            <p>Crea la cuenta administradora del vivero.</p>
        </div>
        <?php if ($error !== ''): ?>
            <p class="notice notice-error" role="alert" data-swal-error><?php echo escapar($error); ?></p>
        <?php endif; ?>
        <form method="post" data-confirm="¿Confirmas crear la cuenta administradora inicial?" data-confirm-title="Crear administrador" data-confirm-label="Crear" data-alert-entity="Administrador" data-alert-state="Activo">
            <input type="hidden" name="csrf_token" value="<?php echo escapar(token_csrf()); ?>">
            <div class="input-group">
                <label for="nombre">Nombres</label>
                <div class="input-wrapper"><input type="text" id="nombre" name="nombre" value="<?php echo escapar($nombre); ?>" maxlength="120" autocomplete="given-name" required></div>
            </div>
            <div class="input-group">
                <label for="apellido">Apellido</label>
                <div class="input-wrapper"><input type="text" id="apellido" name="apellido" value="<?php echo escapar($apellido); ?>" maxlength="120" autocomplete="family-name" required></div>
            </div>
            <div class="input-group">
                <label for="cedula">Cédula</label>
                <div class="input-wrapper"><input type="text" id="cedula" name="cedula" value="<?php echo escapar($cedula); ?>" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" placeholder="09XXXXXXXX" autocomplete="off" required></div>
            </div>
            <div class="input-group">
                <label for="correo">Correo</label>
                <div class="input-wrapper"><input type="email" id="correo" name="correo" value="<?php echo escapar($correo); ?>" maxlength="190" autocomplete="username" required></div>
            </div>
            <div class="input-group">
                <label for="password">Contraseña (mínimo 8 caracteres)</label>
                <div class="input-wrapper"><input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required></div>
            </div>
            <button type="submit" class="btn-primary">Crear administrador</button>
        </form>
        <p class="setup-link"><a href="index.php">Volver al acceso</a></p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="app.js?v=20261203-module-mosaic-1"></script>
</body>
</html>
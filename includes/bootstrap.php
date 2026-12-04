<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/conexion.php';

function escapar($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function nombre_completo($nombre, $apellido = '')
{
    $nombre = trim((string) $nombre);
    $apellido = trim((string) $apellido);

    return $apellido === '' ? $nombre : trim($nombre . ' ' . $apellido);
}

function foto_perfil_visible($foto)
{
    $foto = trim((string) $foto);
    if ($foto === '') {
        return '';
    }

    if (filter_var($foto, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $foto)) {
        return $foto;
    }

    return preg_match('/^uploads\/perfiles\/[a-f0-9]{32}\.(jpg|png|webp)$/', $foto) ? $foto : '';
}

function token_csrf()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function es_peticion_json()
{
    $accept = isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '';
    $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
    $requestedWith = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) : '';

    return strpos($accept, 'application/json') !== false
        || strpos($contentType, 'application/json') !== false
        || $requestedWith === 'xmlhttprequest';
}

function responder_error_acceso_json($status, $mensaje)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function validar_csrf()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals(token_csrf(), $token)) {
        http_response_code(403);
        exit('La solicitud expiró o no es válida. Regresa e inténtalo de nuevo.');
    }
}

function exigir_login()
{
    if (empty($_SESSION['usuario_id'])) {
        if (es_peticion_json()) {
            responder_error_acceso_json(401, 'Tu sesión expiró. Inicia sesión nuevamente.');
        }

        header('Location: index.php');
        exit;
    }

    global $pdo;
    static $usuariosTieneApellido = null;
    if ($usuariosTieneApellido === null) {
        $verificarApellido = $pdo->query("SHOW COLUMNS FROM `usuarios` LIKE 'apellido'");
        $usuariosTieneApellido = $verificarApellido->fetch(PDO::FETCH_ASSOC) !== false;
    }

    $columnasUsuario = 'id, nombre';
    if ($usuariosTieneApellido) {
        $columnasUsuario .= ', apellido';
    }
    $consulta = $pdo->prepare('SELECT ' . $columnasUsuario . ', correo, estado, estado_aprobacion, rol_id, foto_perfil_url FROM usuarios WHERE id = :id LIMIT 1');
    $consulta->execute(['id' => (int) $_SESSION['usuario_id']]);
    $usuario = $consulta->fetch();

    if (!$usuario || $usuario['estado'] !== 'activo' || $usuario['estado_aprobacion'] !== 'aprobado' || empty($usuario['rol_id'])) {
        $_SESSION = [];
        session_destroy();
        if (es_peticion_json()) {
            responder_error_acceso_json(401, 'La cuenta ya no está habilitada. Inicia sesión nuevamente.');
        }

        header('Location: index.php');
        exit;
    }

    $consultaRol = $pdo->prepare('SELECT nombre FROM roles WHERE id = :id LIMIT 1');
    $consultaRol->execute(['id' => (int) $usuario['rol_id']]);
    $rol = $consultaRol->fetchColumn();
    if (!$rol || !in_array($rol, ['Administrador', 'Empleado'], true)) {
        $_SESSION = [];
        session_destroy();
        if (es_peticion_json()) {
            responder_error_acceso_json(403, 'El rol de esta cuenta no tiene acceso al sistema.');
        }

        header('Location: index.php');
        exit;
    }

    $apellido = isset($usuario['apellido']) ? $usuario['apellido'] : '';
    $_SESSION['usuario_nombre'] = nombre_completo($usuario['nombre'], $apellido);
    $_SESSION['usuario_correo'] = $usuario['correo'];
    $_SESSION['foto_perfil_url'] = foto_perfil_visible($usuario['foto_perfil_url']);
    $_SESSION['rol'] = $rol;
    $_SESSION['modulos'] = cargar_modulos_usuario((int) $usuario['id'], $rol);
}

function es_administrador()
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador';
}

function modulos_operativos_disponibles()
{
    return [
        'clientes' => 'Clientes',
        'plantas' => 'Plantas',
        'insumos' => 'Inventario de insumos',
        'produccion' => 'Producción y crecimiento',
        'proveedores' => 'Proveedores',
        'compras' => 'Compras',
    ];
}

function normalizar_modulos_usuario($modulos)
{
    if (!is_array($modulos)) {
        return [];
    }

    $disponibles = array_keys(modulos_operativos_disponibles());
    $seleccionados = [];
    foreach ($modulos as $modulo) {
        if (is_string($modulo) && in_array($modulo, $disponibles, true)) {
            $seleccionados[] = $modulo;
        }
    }

    return array_values(array_unique($seleccionados));
}

function cargar_modulos_usuario($usuarioId, $rol)
{
    $modulosBase = ['dashboard', 'perfil'];
    if ($rol === 'Administrador') {
        return array_merge($modulosBase, ['usuarios'], array_keys(modulos_operativos_disponibles()));
    }
    if ($rol !== 'Empleado') {
        return [];
    }

    global $pdo;
    $consulta = $pdo->prepare('SELECT modulo FROM usuario_modulos WHERE usuario_id = :usuario_id AND habilitado = 1');
    $consulta->execute(['usuario_id' => $usuarioId]);

    return array_values(array_unique(array_merge(
        $modulosBase,
        normalizar_modulos_usuario($consulta->fetchAll(PDO::FETCH_COLUMN))
    )));
}

function guardar_modulos_usuario($pdo, $usuarioId, $rol, $modulos)
{
    $eliminar = $pdo->prepare('DELETE FROM usuario_modulos WHERE usuario_id = :usuario_id');
    $eliminar->execute(['usuario_id' => $usuarioId]);

    if (!in_array($rol, ['Administrador', 'Empleado'], true)) {
        return;
    }

    $seleccionados = normalizar_modulos_usuario($modulos);
    $insertar = $pdo->prepare('INSERT INTO usuario_modulos (usuario_id, modulo, habilitado) VALUES (:usuario_id, :modulo, :habilitado)');
    foreach (modulos_operativos_disponibles() as $modulo => $nombreModulo) {
        $insertar->execute([
            'usuario_id' => $usuarioId,
            'modulo' => $modulo,
            'habilitado' => in_array($modulo, $seleccionados, true) ? 1 : 0,
        ]);
    }
}

function puede_acceder_modulo($modulo)
{
    $habilitados = isset($_SESSION['modulos'])
        && is_array($_SESSION['modulos'])
        ? $_SESSION['modulos']
        : [];
    if ($modulo === 'proveedores' && in_array('compras', $habilitados, true)) {
        return true;
    }

    return in_array($modulo, $habilitados, true);
}

function exigir_modulo($modulo)
{
    exigir_login();

    if (puede_acceder_modulo($modulo)) {
        return;
    }

    $mensaje = 'No tienes permiso para acceder a este módulo.';
    if (es_peticion_json()) {
        responder_error_acceso_json(403, $mensaje);
    }

    redirigir('dashboard.php?sin_permiso=1');
}

function exigir_administrador()
{
    exigir_modulo('usuarios');
}

function redirigir($destino)
{
    header('Location: ' . $destino);
    exit;
}
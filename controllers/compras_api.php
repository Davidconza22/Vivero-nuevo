<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../models/Compra.php';
exigir_modulo('compras');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_compras($status, $data)
{
    global $pdo;
    if ($status >= 400 && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function entrada_compras()
{
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) responder_compras(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
    return $data;
}

function id_compra_valido($value)
{
    return is_scalar($value) && filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value > 0;
}

function validar_fecha_compra($value)
{
    $fecha = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
    if (!$fecha || $fecha->format('Y-m-d') !== $value) responder_compras(422, ['error' => 'Indica una fecha de compra válida.']);
    return $value;
}

function validar_detalles_compra($items)
{
    if (!is_array($items) || count($items) < 1 || count($items) > 100) {
        responder_compras(422, ['error' => 'Agrega entre 1 y 100 ítems a la compra.']);
    }
    $validos = [];
    foreach ($items as $item) {
        if (!is_array($item) || !in_array(isset($item['tipo']) ? $item['tipo'] : '', ['Planta', 'Material', 'Insumo'], true)
            || !id_compra_valido(isset($item['producto']) ? $item['producto'] : null)) {
            responder_compras(422, ['error' => 'Revisa el tipo y el producto de cada ítem.']);
        }
        $tipo = $item['tipo'];
        $cantidad = isset($item['cantidad']) && filter_var($item['cantidad'], FILTER_VALIDATE_INT) !== false ? (int) $item['cantidad'] : 0;
        $precio = isset($item['precio']) && is_numeric($item['precio']) ? (float) $item['precio'] : -1;
        if ($cantidad < 1 || $cantidad > 999999999 || !is_finite($precio) || $precio < 0 || $precio > 99999999.99) {
            responder_compras(422, ['error' => 'La cantidad debe ser un entero positivo y el precio debe estar entre 0 y 99,999,999.99.']);
        }
        $tamano = null;
        if ($tipo === 'Planta') {
            if (!id_compra_valido(isset($item['tamano']) ? $item['tamano'] : null)) {
                responder_compras(422, ['error' => 'Selecciona la categoría de tamaño de cada planta.']);
            }
            $tamano = (int) $item['tamano'];
        }
        $validos[] = ['tipo' => $tipo, 'producto' => (int) $item['producto'], 'tamano' => $tamano, 'cantidad' => $cantidad, 'precio' => round($precio, 2)];
    }
    return $validos;
}

$metodo = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
try {
    if ($metodo === 'GET') {
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        if ($action === 'catalogs') responder_compras(200, Compra::catalogos($pdo));
        if ($action === 'detail') {
            $id = filter_var(isset($_GET['id']) ? $_GET['id'] : null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) responder_compras(422, ['error' => 'Selecciona una compra válida.']);
            $compra = Compra::detalle($pdo, $id);
            if (!$compra) responder_compras(404, ['error' => 'No se encontró la compra.']);
            responder_compras(200, ['purchase' => $compra]);
        }
        $desde = isset($_GET['desde']) && is_string($_GET['desde']) ? $_GET['desde'] : '';
        $hasta = isset($_GET['hasta']) && is_string($_GET['hasta']) ? $_GET['hasta'] : '';
        $proveedorFiltro = isset($_GET['proveedor']) && is_string($_GET['proveedor']) ? $_GET['proveedor'] : '';
        $tipoFiltro = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
        if ((isset($_GET['desde']) && !is_string($_GET['desde']))
            || (isset($_GET['hasta']) && !is_string($_GET['hasta']))
            || (isset($_GET['proveedor']) && !is_string($_GET['proveedor']))
            || (isset($_GET['tipo']) && !is_string($_GET['tipo']))
            || !in_array($tipoFiltro, ['', 'Planta', 'Material', 'Insumo'], true)) {
            responder_compras(422, ['error' => 'Los filtros de compras no son válidos.']);
        }
        if ($desde !== '') validar_fecha_compra($desde);
        if ($hasta !== '') validar_fecha_compra($hasta);
        if ($desde !== '' && $hasta !== '' && $desde > $hasta) {
            responder_compras(422, ['error' => 'La fecha inicial no puede ser posterior a la fecha final.']);
        }
        if ($proveedorFiltro !== '' && !id_compra_valido($proveedorFiltro)) {
            responder_compras(422, ['error' => 'Selecciona un proveedor válido para el filtro.']);
        }
        responder_compras(200, ['purchases' => Compra::listar($pdo, [
            'desde' => $desde,
            'hasta' => $hasta,
            'proveedor' => $proveedorFiltro,
            'tipo' => $tipoFiltro,
        ])]);
    }
    if ($metodo !== 'POST') {
        header('Allow: GET, POST');
        responder_compras(405, ['error' => 'Método de solicitud no permitido.']);
    }
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($token === '' || !hash_equals(token_csrf(), $token)) {
        responder_compras(403, ['error' => 'La sesión expiró o la solicitud no es válida. Recarga la página.']);
    }
    $data = entrada_compras();
    $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';
    if ($action === 'create_category' || $action === 'update_category') {
        $nombre = isset($data['nombre']) && is_string($data['nombre']) ? trim($data['nombre']) : '';
        $rango = isset($data['rango']) && is_string($data['rango']) ? trim($data['rango']) : '';
        $descripcion = isset($data['descripcion']) && is_string($data['descripcion']) ? trim($data['descripcion']) : '';
        $precio = isset($data['precio']) && is_numeric($data['precio']) ? (float) $data['precio'] : -1;
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 50 || $rango === '' || mb_strlen($rango, 'UTF-8') > 50
            || mb_strlen($descripcion, 'UTF-8') > 150 || !is_finite($precio) || $precio < 0 || $precio > 99999999.99) {
            responder_compras(422, ['error' => 'Completa el nombre, rango y precio válido de la categoría.']);
        }
        if ($action === 'update_category') {
            $id = filter_var(isset($data['id']) ? $data['id'] : null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) responder_compras(422, ['error' => 'Selecciona una categoría de tamaño válida.']);
            $savedId = Compra::actualizarCategoria($pdo, $id, $nombre, $rango, round($precio, 2), $descripcion);
            if (!$savedId) responder_compras(404, ['error' => 'No se encontró la categoría de tamaño.']);
        } else {
            $savedId = Compra::crearCategoria($pdo, $nombre, $rango, round($precio, 2), $descripcion);
        }
        responder_compras(201, ['size' => ['id' => $savedId, 'nombre' => $nombre, 'rango' => $rango, 'precio' => round($precio, 2), 'descripcion' => $descripcion]]);
    }
    if ($action !== 'create') responder_compras(422, ['error' => 'La acción solicitada no es válida.']);
    if (!id_compra_valido(isset($data['proveedor']) ? $data['proveedor'] : null)) {
        responder_compras(422, ['error' => 'Selecciona un proveedor activo.']);
    }
    $comprobante = isset($data['comprobante']) && is_string($data['comprobante']) ? trim($data['comprobante']) : '';
    $observaciones = isset($data['observaciones']) && is_string($data['observaciones']) ? trim($data['observaciones']) : '';
    if (mb_strlen($comprobante, 'UTF-8') > 50 || mb_strlen($observaciones, 'UTF-8') > 5000) {
        responder_compras(422, ['error' => 'El comprobante o las observaciones exceden la longitud permitida.']);
    }
    $compra = [
        'proveedor' => (int) $data['proveedor'],
        'fecha' => validar_fecha_compra(isset($data['fecha']) ? $data['fecha'] : ''),
        'comprobante' => $comprobante,
        'observaciones' => $observaciones,
        'items' => validar_detalles_compra(isset($data['items']) ? $data['items'] : null),
    ];
    $result = Compra::crear($pdo, $compra, (int) $_SESSION['usuario_id']);
    responder_compras(201, ['created' => true, 'id' => $result['id'], 'total' => $result['total']]);
} catch (DomainException $exception) {
    responder_compras(409, ['error' => $exception->getMessage()]);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') responder_compras(409, ['error' => 'La categoría ya existe o un registro relacionado cambió.']);
    responder_compras(500, ['error' => 'No se pudo completar la compra. Verifica las migraciones de compras, insumos y producción.']);
}

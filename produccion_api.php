<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('produccion');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_produccion($status, $data)
{
    global $pdo;
    if ($status >= 400 && isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function entrada_produccion()
{
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        responder_produccion(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
    }
    return $data;
}

function texto_produccion($data, $key, $max, $required = true)
{
    $value = isset($data[$key]) && is_string($data[$key]) ? trim($data[$key]) : '';
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $max) {
        responder_produccion(422, ['error' => 'Revisa los campos de texto; hay un campo obligatorio vacío o demasiado largo.']);
    }
    return $value;
}

function id_produccion($value, $message = 'Selecciona un registro válido.')
{
    if (!is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 1) {
        responder_produccion(422, ['error' => $message]);
    }
    return (int) $value;
}

function cantidad_produccion($value)
{
    if (!is_numeric($value) || !is_finite((float) $value) || (float) $value <= 0 || (float) $value > 999999999.999) {
        responder_produccion(422, ['error' => 'La cantidad debe ser mayor que cero y no superar 999999999.999.']);
    }
    return round((float) $value, 3);
}

function fecha_produccion($value)
{
    $date = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
    if (!$date || $date->format('Y-m-d') !== $value) {
        responder_produccion(422, ['error' => 'Indica una fecha válida.']);
    }
    return $value;
}

function usuario_produccion()
{
    return (int) $_SESSION['usuario_id'];
}

function ciclo_activo_bloqueado($pdo, $cycleId)
{
    $query = $pdo->prepare("SELECT id, nombre_planta FROM produccion_ciclos WHERE id = :id AND estado = 'activo' FOR UPDATE");
    $query->execute(['id' => $cycleId]);
    $cycle = $query->fetch();
    if (!$cycle) {
        responder_produccion(409, ['error' => 'El ciclo no existe o ya no está activo.']);
    }
    return $cycle;
}

function lote_bloqueado($pdo, $cycleId, $lotId)
{
    $query = $pdo->prepare('SELECT id FROM produccion_lotes WHERE id = :lot_id AND ciclo_id = :cycle_id FOR UPDATE');
    $query->execute(['lot_id' => $lotId, 'cycle_id' => $cycleId]);
    if (!$query->fetchColumn()) {
        responder_produccion(422, ['error' => 'El lote no pertenece al ciclo seleccionado.']);
    }
}

function saldo_lote($pdo, $cycleId, $lotId)
{
    $query = $pdo->prepare('SELECT tipo, lote_origen_id, lote_destino_id, cantidad FROM produccion_movimientos WHERE ciclo_id = :cycle_id AND (lote_origen_id = :origin_id OR lote_destino_id = :destination_id)');
    $query->execute(['cycle_id' => $cycleId, 'origin_id' => $lotId, 'destination_id' => $lotId]);
    $balance = 0.0;
    foreach ($query->fetchAll() as $movement) {
        if ((int) $movement['lote_destino_id'] === $lotId && in_array($movement['tipo'], ['compra', 'traslado'], true)) {
            $balance += (float) $movement['cantidad'];
        }
        if ((int) $movement['lote_origen_id'] === $lotId && in_array($movement['tipo'], ['traslado', 'perdida'], true)) {
            $balance -= (float) $movement['cantidad'];
        }
    }
    return round($balance, 3);
}

function insertar_movimiento_produccion($pdo, $data)
{
    $query = $pdo->prepare("INSERT INTO produccion_movimientos (ciclo_id, tipo, lote_origen_id, lote_destino_id, cantidad, etapa, motivo, observacion, usuario_id) VALUES (:cycle_id, :type, :origin_id, :destination_id, :quantity, :stage, :reason, :observation, :user_id)");
    $query->execute([
        'cycle_id' => $data['cycleId'],
        'type' => $data['type'],
        'origin_id' => $data['originLotId'],
        'destination_id' => $data['destinationLotId'],
        'quantity' => $data['quantity'],
        'stage' => $data['stage'],
        'reason' => $data['reason'],
        'observation' => $data['observation'],
        'user_id' => usuario_produccion(),
    ]);
}

function registrar_ciclo($pdo, $data)
{
    $plantName = texto_produccion($data, 'plantName', 120);
    $startDate = fecha_produccion(isset($data['startDate']) ? $data['startDate'] : '');
    $stage = texto_produccion($data, 'stage', 80);
    $lotName = texto_produccion($data, 'lotName', 80);
    $location = texto_produccion($data, 'location', 120, false);
    $quantity = cantidad_produccion(isset($data['quantity']) ? $data['quantity'] : null);
    $observation = texto_produccion($data, 'observation', 500, false);
    $pdo->beginTransaction();
    $createCycle = $pdo->prepare("INSERT INTO produccion_ciclos (nombre_planta, fecha_inicio, etapa_actual, observacion, usuario_id) VALUES (:plant_name, :start_date, :stage, :observation, :user_id)");
    $createCycle->execute(['plant_name' => $plantName, 'start_date' => $startDate, 'stage' => $stage, 'observation' => $observation, 'user_id' => usuario_produccion()]);
    $cycleId = (int) $pdo->lastInsertId();
    $createLot = $pdo->prepare('INSERT INTO produccion_lotes (ciclo_id, nombre_lote, ubicacion) VALUES (:cycle_id, :lot_name, :location)');
    $createLot->execute(['cycle_id' => $cycleId, 'lot_name' => $lotName, 'location' => $location]);
    $lotId = (int) $pdo->lastInsertId();
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'compra', 'originLotId' => null, 'destinationLotId' => $lotId, 'quantity' => $quantity, 'stage' => $stage, 'reason' => 'Ingreso inicial de plantas pequeñas', 'observation' => $observation]);
    $pdo->commit();
    responder_produccion(201, ['created' => true]);
}

function registrar_lote($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $lotName = texto_produccion($data, 'lotName', 80);
    $location = texto_produccion($data, 'location', 120, false);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    $query = $pdo->prepare('INSERT INTO produccion_lotes (ciclo_id, nombre_lote, ubicacion) VALUES (:cycle_id, :name, :location)');
    $query->execute(['cycle_id' => $cycleId, 'name' => $lotName, 'location' => $location]);
    $pdo->commit();
    responder_produccion(201, ['created' => true]);
}

function registrar_seguimiento($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $stage = texto_produccion($data, 'stage', 80);
    $observation = texto_produccion($data, 'observation', 500, false);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    $update = $pdo->prepare('UPDATE produccion_ciclos SET etapa_actual = :stage, observacion = :observation WHERE id = :id');
    $update->execute(['stage' => $stage, 'observation' => $observation, 'id' => $cycleId]);
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'seguimiento', 'originLotId' => null, 'destinationLotId' => null, 'quantity' => 0, 'stage' => $stage, 'reason' => '', 'observation' => $observation]);
    $pdo->commit();
    responder_produccion(200, ['updated' => true]);
}

function registrar_compra($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $lotId = id_produccion(isset($data['lotId']) ? $data['lotId'] : null);
    $quantity = cantidad_produccion(isset($data['quantity']) ? $data['quantity'] : null);
    $observation = texto_produccion($data, 'observation', 500, false);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    lote_bloqueado($pdo, $cycleId, $lotId);
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'compra', 'originLotId' => null, 'destinationLotId' => $lotId, 'quantity' => $quantity, 'stage' => '', 'reason' => 'Compra nueva de plantas pequeñas', 'observation' => $observation]);
    $pdo->commit();
    responder_produccion(201, ['created' => true]);
}

function registrar_traslado($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $originId = id_produccion(isset($data['originLotId']) ? $data['originLotId'] : null);
    $destinationId = id_produccion(isset($data['destinationLotId']) ? $data['destinationLotId'] : null);
    $quantity = cantidad_produccion(isset($data['quantity']) ? $data['quantity'] : null);
    $observation = texto_produccion($data, 'observation', 500, false);
    if ($originId === $destinationId) {
        responder_produccion(422, ['error' => 'Selecciona dos lotes distintos para registrar el traslado.']);
    }
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    $lotIds = [$originId, $destinationId];
    sort($lotIds, SORT_NUMERIC);
    foreach ($lotIds as $lotId) {
        lote_bloqueado($pdo, $cycleId, $lotId);
    }
    if ($quantity > saldo_lote($pdo, $cycleId, $originId) + 0.000001) {
        responder_produccion(409, ['error' => 'La cantidad a trasladar supera las plantas disponibles en el lote de origen.']);
    }
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'traslado', 'originLotId' => $originId, 'destinationLotId' => $destinationId, 'quantity' => $quantity, 'stage' => '', 'reason' => 'Traslado entre lotes', 'observation' => $observation]);
    $pdo->commit();
    responder_produccion(201, ['created' => true]);
}

function registrar_perdida($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $lotId = id_produccion(isset($data['lotId']) ? $data['lotId'] : null);
    $quantity = cantidad_produccion(isset($data['quantity']) ? $data['quantity'] : null);
    $reason = texto_produccion($data, 'reason', 180);
    $observation = texto_produccion($data, 'observation', 500, false);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    lote_bloqueado($pdo, $cycleId, $lotId);
    if ($quantity > saldo_lote($pdo, $cycleId, $lotId) + 0.000001) {
        responder_produccion(409, ['error' => 'La pérdida supera las plantas disponibles en el lote seleccionado.']);
    }
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'perdida', 'originLotId' => $lotId, 'destinationLotId' => null, 'quantity' => $quantity, 'stage' => '', 'reason' => $reason, 'observation' => $observation]);
    $pdo->commit();
    responder_produccion(201, ['created' => true]);
}

function registrar_insumo($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $supplyId = id_produccion(isset($data['supplyId']) ? $data['supplyId'] : null);
    $quantity = cantidad_produccion(isset($data['quantity']) ? $data['quantity'] : null);
    $observation = texto_produccion($data, 'observation', 500, false);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    $supplyQuery = $pdo->prepare("SELECT id, nombre, unidad, costo_referencia FROM productos WHERE id = :id AND tipo = 'insumo' AND estado = 'activo' AND EXISTS (SELECT 1 FROM categorias_insumos c WHERE c.id_categoria_insumo = productos.categoria_insumo_id AND c.estado = 'activo') AND EXISTS (SELECT 1 FROM subcategorias_insumos s WHERE s.id_subcategoria_insumo = productos.subcategoria_insumo_id AND s.id_categoria_insumo = productos.categoria_insumo_id AND s.estado = 'activo') FOR UPDATE");
    $supplyQuery->execute(['id' => $supplyId]);
    $supply = $supplyQuery->fetch();
    if (!$supply) {
        responder_produccion(404, ['error' => 'No se encontró el insumo activo seleccionado.']);
    }
    $stockQuery = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE producto_id = :id');
    $stockQuery->execute(['id' => $supplyId]);
    $stock = (float) $stockQuery->fetchColumn();
    if ($quantity > $stock + 0.000001) {
        responder_produccion(409, ['error' => 'La cantidad utilizada supera la existencia disponible del insumo.']);
    }
    $createUse = $pdo->prepare('INSERT INTO produccion_insumos (ciclo_id, producto_insumo_id, cantidad, unidad, costo_unitario, observacion, usuario_id) VALUES (:cycle_id, :supply_id, :quantity, :unit, :unit_cost, :observation, :user_id)');
    $createUse->execute(['cycle_id' => $cycleId, 'supply_id' => $supplyId, 'quantity' => $quantity, 'unit' => $supply['unidad'], 'unit_cost' => $supply['costo_referencia'], 'observation' => $observation, 'user_id' => usuario_produccion()]);
    $note = 'Uso en ciclo de producción #' . $cycleId . ($observation !== '' ? ': ' . $observation : '');
    $movement = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota) VALUES (:supply_id, :user_id, 'salida', :quantity, 'produccion', :note)");
    $movement->execute(['supply_id' => $supplyId, 'user_id' => usuario_produccion(), 'quantity' => -$quantity, 'note' => $note]);
    $pdo->commit();
    responder_produccion(201, ['created' => true, 'remainingStock' => round($stock - $quantity, 3)]);
}

function completar_ciclo($pdo, $data)
{
    $cycleId = id_produccion(isset($data['cycleId']) ? $data['cycleId'] : null);
    $pdo->beginTransaction();
    ciclo_activo_bloqueado($pdo, $cycleId);
    $cantidadLiberada = 0.0;
    $compraLink = $pdo->query("SHOW COLUMNS FROM `produccion_ciclos` LIKE 'compra_detalle_id'")->fetch(PDO::FETCH_ASSOC);
    $detalleCompra = false;
    if ($compraLink) {
        $adquirido = $pdo->prepare(
            'SELECT d.id_planta, d.precio_unitario
             FROM produccion_ciclos c
             INNER JOIN detalle_compras d ON d.id_detalle = c.compra_detalle_id
             WHERE c.id = :id
             FOR UPDATE'
        );
        $adquirido->execute(['id' => $cycleId]);
        $detalleCompra = $adquirido->fetch();
    }
    if ($detalleCompra && $detalleCompra['id_planta'] !== null) {
        $lotesQuery = $pdo->prepare('SELECT id FROM produccion_lotes WHERE ciclo_id = :cycle_id ORDER BY id FOR UPDATE');
        $lotesQuery->execute(['cycle_id' => $cycleId]);
        $lotes = $lotesQuery->fetchAll(PDO::FETCH_COLUMN);
        foreach ($lotes as $lotId) {
            $saldo = saldo_lote($pdo, $cycleId, (int) $lotId);
            if ($saldo <= 0) {
                continue;
            }
            $cantidadLiberada += $saldo;
            insertar_movimiento_produccion($pdo, [
                'cycleId' => $cycleId,
                'type' => 'traslado',
                'originLotId' => (int) $lotId,
                'destinationLotId' => null,
                'quantity' => $saldo,
                'stage' => 'Disponible para venta',
                'reason' => 'Liberación a inventario de plantas',
                'observation' => 'Lote liberado al completar producción.',
            ]);
        }
        if ($cantidadLiberada > 0) {
            $inventario = $pdo->prepare(
                "INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, costo_unitario, referencia_tipo, referencia_id, nota)
                 VALUES (:producto, :usuario, 'entrada', :cantidad, :costo, 'produccion', :referencia, :nota)"
            );
            $inventario->execute([
                'producto' => (int) $detalleCompra['id_planta'],
                'usuario' => usuario_produccion(),
                'cantidad' => round($cantidadLiberada, 3),
                'costo' => $detalleCompra['precio_unitario'],
                'referencia' => $cycleId,
                'nota' => 'Liberación del ciclo de producción #' . $cycleId,
            ]);
        }
    }
    $update = $pdo->prepare("UPDATE produccion_ciclos SET estado = 'completado', etapa_actual = 'Ciclo completado' WHERE id = :id AND estado = 'activo'");
    $update->execute(['id' => $cycleId]);
    insertar_movimiento_produccion($pdo, ['cycleId' => $cycleId, 'type' => 'seguimiento', 'originLotId' => null, 'destinationLotId' => null, 'quantity' => 0, 'stage' => 'Ciclo completado', 'reason' => '', 'observation' => 'Se marcó el ciclo como completado.']);
    $pdo->commit();
    responder_produccion(200, ['updated' => true, 'releasedQuantity' => round($cantidadLiberada, 3)]);
}

function detalle_ciclo_produccion($pdo, $cycle)
{
    $cycleId = (int) $cycle['id'];
    $lotsQuery = $pdo->prepare('SELECT id, nombre_lote, ubicacion FROM produccion_lotes WHERE ciclo_id = :cycle_id ORDER BY id');
    $lotsQuery->execute(['cycle_id' => $cycleId]);
    $lots = $lotsQuery->fetchAll();
    $balances = [];
    foreach ($lots as $lot) {
        $balances[(int) $lot['id']] = 0.0;
    }
    $eventsQuery = $pdo->prepare('SELECT id, tipo, lote_origen_id, lote_destino_id, cantidad, etapa, motivo, observacion, creado_en FROM produccion_movimientos WHERE ciclo_id = :cycle_id ORDER BY id DESC');
    $eventsQuery->execute(['cycle_id' => $cycleId]);
    $events = $eventsQuery->fetchAll();
    foreach ($events as $event) {
        $originId = $event['lote_origen_id'] === null ? 0 : (int) $event['lote_origen_id'];
        $destinationId = $event['lote_destino_id'] === null ? 0 : (int) $event['lote_destino_id'];
        $quantity = (float) $event['cantidad'];
        if (isset($balances[$destinationId]) && in_array($event['tipo'], ['compra', 'traslado'], true)) {
            $balances[$destinationId] += $quantity;
        }
        if (isset($balances[$originId]) && in_array($event['tipo'], ['traslado', 'perdida'], true)) {
            $balances[$originId] -= $quantity;
        }
    }
    foreach ($lots as &$lot) {
        $lot['id'] = (int) $lot['id'];
        $lot['stock'] = round($balances[$lot['id']], 3);
    }
    unset($lot);
    $events = array_slice($events, 0, 20);
    foreach ($events as &$event) {
        $event['id'] = (int) $event['id'];
        $event['quantity'] = (float) $event['cantidad'];
        $event['originLotId'] = $event['lote_origen_id'] === null ? null : (int) $event['lote_origen_id'];
        $event['destinationLotId'] = $event['lote_destino_id'] === null ? null : (int) $event['lote_destino_id'];
        unset($event['cantidad'], $event['lote_origen_id'], $event['lote_destino_id']);
    }
    unset($event);
    $inputsQuery = $pdo->prepare('SELECT id, producto_insumo_id, cantidad, unidad, costo_unitario, observacion, creado_en FROM produccion_insumos WHERE ciclo_id = :cycle_id ORDER BY id DESC LIMIT 20');
    $inputsQuery->execute(['cycle_id' => $cycleId]);
    $inputs = $inputsQuery->fetchAll();
    $inputProductIds = array_values(array_unique(array_map(function ($item) { return (int) $item['producto_insumo_id']; }, $inputs)));
    $productNames = [];
    if ($inputProductIds) {
        $marks = implode(',', array_fill(0, count($inputProductIds), '?'));
        $namesQuery = $pdo->prepare("SELECT id, nombre FROM productos WHERE tipo = 'insumo' AND id IN ($marks)");
        $namesQuery->execute($inputProductIds);
        foreach ($namesQuery->fetchAll() as $item) {
            $productNames[(int) $item['id']] = $item['nombre'];
        }
    }
    foreach ($inputs as &$input) {
        $input['id'] = (int) $input['id'];
        $input['quantity'] = (float) $input['cantidad'];
        $input['unitCost'] = (float) $input['costo_unitario'];
        $input['productName'] = isset($productNames[(int) $input['producto_insumo_id']]) ? $productNames[(int) $input['producto_insumo_id']] : 'Insumo no disponible';
        unset($input['cantidad'], $input['costo_unitario'], $input['producto_insumo_id']);
    }
    unset($input);
    $inputCostQuery = $pdo->prepare('SELECT COALESCE(SUM(cantidad * costo_unitario), 0) FROM produccion_insumos WHERE ciclo_id = :cycle_id');
    $inputCostQuery->execute(['cycle_id' => $cycleId]);
    $cycle['id'] = $cycleId;
    $cycle['totalStock'] = round(array_sum($balances), 3);
    $cycle['totalInputCost'] = (float) $inputCostQuery->fetchColumn();
    $cycle['lots'] = $lots;
    $cycle['events'] = $events;
    $cycle['inputs'] = $inputs;
    return $cycle;
}

function obtener_panel_produccion($pdo)
{
    $cycles = $pdo->query('SELECT id, nombre_planta, fecha_inicio, etapa_actual, estado, observacion, creado_en FROM produccion_ciclos ORDER BY id DESC')->fetchAll();
    $availablePlants = 0.0;
    foreach ($cycles as &$cycle) {
        $cycle = detalle_ciclo_produccion($pdo, $cycle);
        $availablePlants += $cycle['totalStock'];
    }
    unset($cycle);
    $lossQuery = $pdo->query("SELECT COALESCE(SUM(cantidad), 0) FROM produccion_movimientos WHERE tipo = 'perdida'");
    $losses = (float) $lossQuery->fetchColumn();
    $supplies = $pdo->query("SELECT p.id, p.nombre, p.unidad, p.costo_referencia FROM productos p WHERE p.tipo = 'insumo' AND p.estado = 'activo' AND EXISTS (SELECT 1 FROM categorias_insumos c WHERE c.id_categoria_insumo = p.categoria_insumo_id AND c.estado = 'activo') AND EXISTS (SELECT 1 FROM subcategorias_insumos s WHERE s.id_subcategoria_insumo = p.subcategoria_insumo_id AND s.id_categoria_insumo = p.categoria_insumo_id AND s.estado = 'activo') ORDER BY p.nombre")->fetchAll();
    $supplyIds = array_map(function ($supply) { return (int) $supply['id']; }, $supplies);
    $supplyStocks = [];
    if ($supplyIds) {
        $marks = implode(',', array_fill(0, count($supplyIds), '?'));
        $stockQuery = $pdo->prepare("SELECT producto_id, SUM(cantidad) AS stock FROM movimientos_inventario WHERE producto_id IN ($marks) GROUP BY producto_id");
        $stockQuery->execute($supplyIds);
        foreach ($stockQuery->fetchAll() as $stock) {
            $supplyStocks[(int) $stock['producto_id']] = (float) $stock['stock'];
        }
    }
    foreach ($supplies as &$supply) {
        $supply['id'] = (int) $supply['id'];
        $supply['unitCost'] = (float) $supply['costo_referencia'];
        $supply['stock'] = round(isset($supplyStocks[$supply['id']]) ? $supplyStocks[$supply['id']] : 0, 3);
        unset($supply['costo_referencia']);
    }
    unset($supply);
    return ['cycles' => $cycles, 'supplies' => $supplies, 'summary' => ['activeCycles' => count(array_filter($cycles, function ($cycle) { return $cycle['estado'] === 'activo'; })), 'availablePlants' => round($availablePlants, 3), 'losses' => round($losses, 3)]];
}

$method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    responder_produccion(405, ['error' => 'Método de solicitud no permitido.']);
}
if ($method === 'POST') {
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($token === '' || !hash_equals(token_csrf(), $token)) {
        responder_produccion(403, ['error' => 'La sesión expiró o la solicitud no es válida. Recarga la página e inténtalo de nuevo.']);
    }
}

try {
    if ($method === 'GET') {
        responder_produccion(200, obtener_panel_produccion($pdo));
    }
    $data = entrada_produccion();
    $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';
    if ($action === 'crear_ciclo') registrar_ciclo($pdo, $data);
    if ($action === 'crear_lote') registrar_lote($pdo, $data);
    if ($action === 'seguimiento') registrar_seguimiento($pdo, $data);
    if ($action === 'compra') registrar_compra($pdo, $data);
    if ($action === 'traslado') registrar_traslado($pdo, $data);
    if ($action === 'perdida') registrar_perdida($pdo, $data);
    if ($action === 'insumo') registrar_insumo($pdo, $data);
    if ($action === 'completar_ciclo') completar_ciclo($pdo, $data);
    responder_produccion(422, ['error' => 'La actividad seleccionada no es válida.']);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') responder_produccion(409, ['error' => 'Ya existe un lote con ese nombre en el ciclo o la operación tiene un conflicto relacionado.']);
    responder_produccion(500, ['error' => 'No se pudo guardar la actividad de producción. Confirma que ejecutaste migracion_produccion.sql y migracion_insumos.sql.']);
}

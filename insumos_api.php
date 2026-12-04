<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('insumos');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_json_insumo($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function obtener_entrada_json_insumo()
{
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder_json_insumo(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
    }

    return $datos;
}

function id_insumo_valido($valor)
{
    return is_scalar($valor) && filter_var($valor, FILTER_VALIDATE_INT) !== false && (int) $valor > 0;
}

function nombre_insumo_valido($valor, $maximo, $mensaje)
{
    $nombre = is_string($valor) ? trim($valor) : '';
    if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > $maximo) {
        responder_json_insumo(422, ['error' => $mensaje]);
    }

    return $nombre;
}

function validar_datos_insumo($datos)
{
    $unidades = ['unidad', 'paquete', 'saco', 'kg', 'g', 'litro', 'ml', 'metro', 'm2', 'rollo', 'kit'];
    $nombre = isset($datos['name']) ? nombre_insumo_valido($datos['name'], 120, 'Escribe un nombre de insumo de hasta 120 caracteres.') : '';
    $descripcion = isset($datos['description']) && is_string($datos['description']) ? trim($datos['description']) : '';
    $imagen = isset($datos['image']) && is_string($datos['image']) ? trim($datos['image']) : '';
    $categoriaId = id_insumo_valido(isset($datos['categoryId']) ? $datos['categoryId'] : null) ? (int) $datos['categoryId'] : 0;
    $subcategoriaId = id_insumo_valido(isset($datos['subcategoryId']) ? $datos['subcategoryId'] : null) ? (int) $datos['subcategoryId'] : 0;
    $unidad = isset($datos['unit']) && is_string($datos['unit']) ? $datos['unit'] : '';
    $costo = isset($datos['cost']) && is_numeric($datos['cost']) ? (float) $datos['cost'] : -1;
    $stock = isset($datos['stock']) && is_numeric($datos['stock']) ? (float) $datos['stock'] : -1;
    $minimo = isset($datos['minimumStock']) && is_numeric($datos['minimumStock']) ? (float) $datos['minimumStock'] : -1;
    if (mb_strlen($descripcion, 'UTF-8') > 500 || $categoriaId < 1 || $subcategoriaId < 1
        || !in_array($unidad, $unidades, true) || !is_finite($costo) || $costo < 0 || $costo > 9999999999.99
        || !is_finite($stock) || $stock < 0 || $stock > 999999999.999
        || !is_finite($minimo) || $minimo < 0 || $minimo > 999999999.999 || strlen($imagen) > 500) {
        responder_json_insumo(422, ['error' => 'Revisa la categoría, subcategoría, unidad, costo, existencia y stock mínimo.']);
    }

    if ($imagen !== '' && (!filter_var($imagen, FILTER_VALIDATE_URL)
        || !in_array(strtolower((string) parse_url($imagen, PHP_URL_SCHEME)), ['http', 'https'], true))) {
        responder_json_insumo(422, ['error' => 'La imagen debe ser una URL válida que use HTTP o HTTPS.']);
    }

    return [
        'name' => $nombre,
        'description' => $descripcion,
        'image' => $imagen,
        'categoryId' => $categoriaId,
        'subcategoryId' => $subcategoriaId,
        'unit' => $unidad,
        'cost' => number_format(round($costo, 2), 2, '.', ''),
        'stock' => round($stock, 3),
        'minimumStock' => number_format(round($minimo, 3), 3, '.', ''),
    ];
}

function categoria_insumo_activa($pdo, $id)
{
    $consulta = $pdo->prepare("SELECT nombre_categoria FROM categorias_insumos WHERE id_categoria_insumo = :id AND estado = 'activo' LIMIT 1");
    $consulta->execute(['id' => $id]);
    $nombre = $consulta->fetchColumn();
    if ($nombre === false) {
        responder_json_insumo(422, ['error' => 'Selecciona una categoría de insumos activa.']);
    }

    return $nombre;
}

function subcategoria_insumo_activa($pdo, $categoriaId, $subcategoriaId)
{
    $consulta = $pdo->prepare("SELECT nombre_subcategoria FROM subcategorias_insumos WHERE id_subcategoria_insumo = :id_subcategoria AND id_categoria_insumo = :id_categoria AND estado = 'activo' LIMIT 1");
    $consulta->execute(['id_subcategoria' => $subcategoriaId, 'id_categoria' => $categoriaId]);
    $nombre = $consulta->fetchColumn();
    if ($nombre === false) {
        responder_json_insumo(422, ['error' => 'La subcategoría no pertenece a la categoría seleccionada o está inactiva.']);
    }

    return $nombre;
}

function categoria_compartida_id($pdo, $nombre)
{
    $consulta = $pdo->prepare("SELECT id FROM categorias WHERE nombre = :nombre AND tipo = 'insumo' LIMIT 1");
    $consulta->execute(['nombre' => $nombre]);
    $id = $consulta->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $crear = $pdo->prepare("INSERT INTO categorias (nombre, tipo) VALUES (:nombre, 'insumo')");
    $crear->execute(['nombre' => $nombre]);
    return (int) $pdo->lastInsertId();
}

function validar_insumo_no_duplicado($pdo, $datos, $excluirId = 0)
{
    $consulta = $pdo->prepare(
        "SELECT id FROM productos
         WHERE tipo = 'insumo' AND estado = 'activo'
             AND categoria_insumo_id = :categoria_id
             AND subcategoria_insumo_id = :subcategoria_id
             AND id <> :excluir_id
             AND LOWER(TRIM(nombre)) = LOWER(TRIM(:nombre))
         LIMIT 1"
    );
    $consulta->execute([
        'categoria_id' => $datos['categoryId'],
        'subcategoria_id' => $datos['subcategoryId'],
        'excluir_id' => $excluirId,
        'nombre' => $datos['name'],
    ]);
    return (bool) $consulta->fetchColumn();
}

function crear_categoria_insumo($pdo, $entrada)
{
    $nombre = nombre_insumo_valido(isset($entrada['name']) ? $entrada['name'] : '', 80, 'Escribe un nombre de categoría de hasta 80 caracteres.');
    $buscar = $pdo->prepare("SELECT id_categoria_insumo FROM categorias_insumos WHERE nombre_categoria = :nombre LIMIT 1");
    $buscar->execute(['nombre' => $nombre]);
    if ($buscar->fetchColumn()) {
        responder_json_insumo(409, ['error' => 'Ya existe una categoría de insumos con ese nombre.']);
    }

    $pdo->beginTransaction();
    categoria_compartida_id($pdo, $nombre);
    $crear = $pdo->prepare("INSERT INTO categorias_insumos (nombre_categoria, estado) VALUES (:nombre, 'activo')");
    $crear->execute(['nombre' => $nombre]);
    $id = (int) $pdo->lastInsertId();
    $pdo->commit();
    responder_json_insumo(201, ['category' => ['id' => $id, 'name' => $nombre, 'subcategories' => []]]);
}

function crear_subcategoria_insumo($pdo, $entrada)
{
    $categoriaId = id_insumo_valido(isset($entrada['categoryId']) ? $entrada['categoryId'] : null) ? (int) $entrada['categoryId'] : 0;
    if ($categoriaId < 1) {
        responder_json_insumo(422, ['error' => 'Selecciona una categoría antes de crear una subcategoría.']);
    }
    categoria_insumo_activa($pdo, $categoriaId);
    $nombre = nombre_insumo_valido(isset($entrada['name']) ? $entrada['name'] : '', 100, 'Escribe un nombre de subcategoría de hasta 100 caracteres.');
    $buscar = $pdo->prepare("SELECT id_subcategoria_insumo FROM subcategorias_insumos WHERE id_categoria_insumo = :categoria_id AND nombre_subcategoria = :nombre LIMIT 1");
    $buscar->execute(['categoria_id' => $categoriaId, 'nombre' => $nombre]);
    if ($buscar->fetchColumn()) {
        responder_json_insumo(409, ['error' => 'Ya existe esa subcategoría dentro de la categoría seleccionada.']);
    }
    $crear = $pdo->prepare("INSERT INTO subcategorias_insumos (id_categoria_insumo, nombre_subcategoria, estado) VALUES (:categoria_id, :nombre, 'activo')");
    $crear->execute(['categoria_id' => $categoriaId, 'nombre' => $nombre]);
    responder_json_insumo(201, ['subcategory' => ['id' => (int) $pdo->lastInsertId(), 'categoryId' => $categoriaId, 'name' => $nombre]]);
}

function obtener_catalogo_insumos($pdo)
{
    $consultaCategorias = $pdo->query("SELECT id_categoria_insumo, nombre_categoria FROM categorias_insumos WHERE estado = 'activo' ORDER BY CASE nombre_categoria WHEN 'Sustratos y Tierras' THEN 1 WHEN 'Fertilizantes y Abonos' THEN 2 ELSE 3 END, nombre_categoria");
    $categorias = [];
    $categoriasPorId = [];
    foreach ($consultaCategorias->fetchAll() as $fila) {
        $id = (int) $fila['id_categoria_insumo'];
        $categorias[] = ['id' => $id, 'name' => $fila['nombre_categoria'], 'subcategories' => []];
        $categoriasPorId[$id] = count($categorias) - 1;
    }

    $nombresSubcategorias = [];
    $subcategoriaCategoria = [];
    $consultaSubcategorias = $pdo->query("SELECT id_subcategoria_insumo, id_categoria_insumo, nombre_subcategoria FROM subcategorias_insumos WHERE estado = 'activo' ORDER BY CASE nombre_subcategoria WHEN 'Tierras' THEN 1 WHEN 'Abonos' THEN 2 ELSE 3 END, nombre_subcategoria");
    foreach ($consultaSubcategorias->fetchAll() as $fila) {
        $categoriaId = (int) $fila['id_categoria_insumo'];
        if (!isset($categoriasPorId[$categoriaId])) {
            continue;
        }
        $subcategoriaId = (int) $fila['id_subcategoria_insumo'];
        $nombre = $fila['nombre_subcategoria'];
        $categorias[$categoriasPorId[$categoriaId]]['subcategories'][] = ['id' => $subcategoriaId, 'name' => $nombre];
        $nombresSubcategorias[$subcategoriaId] = $nombre;
        $subcategoriaCategoria[$subcategoriaId] = $categoriaId;
    }

    $consulta = $pdo->query(
        "SELECT id, categoria_insumo_id, subcategoria_insumo_id, nombre, descripcion, imagen_url,
                unidad, costo_referencia, stock_minimo
         FROM productos
         WHERE tipo = 'insumo' AND estado = 'activo'
             AND categoria_insumo_id IS NOT NULL AND subcategoria_insumo_id IS NOT NULL
         ORDER BY nombre"
    );
    $filas = $consulta->fetchAll();
    $stocks = [];
    if ($filas) {
        $ids = array_map(function ($fila) { return (int) $fila['id']; }, $filas);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $consultaStock = $pdo->prepare("SELECT producto_id, SUM(cantidad) AS stock_disponible FROM movimientos_inventario WHERE producto_id IN ($marcas) GROUP BY producto_id");
        $consultaStock->execute($ids);
        foreach ($consultaStock->fetchAll() as $filaStock) {
            $stocks[(int) $filaStock['producto_id']] = (float) $filaStock['stock_disponible'];
        }
    }

    $insumos = [];
    foreach ($filas as $fila) {
        $categoriaId = (int) $fila['categoria_insumo_id'];
        $subcategoriaId = (int) $fila['subcategoria_insumo_id'];
        if (!isset($categoriasPorId[$categoriaId], $nombresSubcategorias[$subcategoriaId])
            || $subcategoriaCategoria[$subcategoriaId] !== $categoriaId) {
            continue;
        }
        $insumos[] = [
            'id' => (int) $fila['id'],
            'name' => $fila['nombre'],
            'description' => $fila['descripcion'],
            'image' => $fila['imagen_url'],
            'categoryId' => $categoriaId,
            'category' => $categorias[$categoriasPorId[$categoriaId]]['name'],
            'subcategoryId' => $subcategoriaId,
            'subcategory' => $nombresSubcategorias[$subcategoriaId],
            'unit' => $fila['unidad'],
            'cost' => (float) $fila['costo_referencia'],
            'stock' => isset($stocks[(int) $fila['id']]) ? (float) $stocks[(int) $fila['id']] : 0,
            'minimumStock' => (float) $fila['stock_minimo'],
        ];
    }

    return ['categories' => $categorias, 'supplies' => $insumos];
}

$metodo = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if (!in_array($metodo, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    responder_json_insumo(405, ['error' => 'Método de solicitud no permitido.']);
}

if ($metodo !== 'GET') {
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($token === '' || !hash_equals(token_csrf(), $token)) {
        responder_json_insumo(403, ['error' => 'La sesión expiró o la solicitud no es válida. Recarga la página e inténtalo de nuevo.']);
    }
}

try {
    if ($metodo === 'GET') {
        responder_json_insumo(200, obtener_catalogo_insumos($pdo));
    }

    if ($metodo === 'POST') {
        $entrada = obtener_entrada_json_insumo();
        if (isset($entrada['action']) && $entrada['action'] === 'createCategory') {
            crear_categoria_insumo($pdo, $entrada);
        }
        if (isset($entrada['action']) && $entrada['action'] === 'createSubcategory') {
            crear_subcategoria_insumo($pdo, $entrada);
        }
        if (isset($entrada['action']) && $entrada['action'] === 'consume') {
            $id = id_insumo_valido(isset($entrada['id']) ? $entrada['id'] : null) ? (int) $entrada['id'] : 0;
            $cantidad = isset($entrada['quantity']) && is_numeric($entrada['quantity']) ? (float) $entrada['quantity'] : 0;
            $nota = isset($entrada['note']) && is_string($entrada['note']) ? trim($entrada['note']) : '';
            if ($id < 1 || !is_finite($cantidad) || $cantidad <= 0 || $cantidad > 999999999.999 || mb_strlen($nota, 'UTF-8') > 180) {
                responder_json_insumo(422, ['error' => 'Indica un insumo, una cantidad de consumo válida y un detalle de hasta 180 caracteres.']);
            }
            $pdo->beginTransaction();
            $buscar = $pdo->prepare("SELECT id FROM productos WHERE id = :id AND tipo = 'insumo' AND estado = 'activo' FOR UPDATE");
            $buscar->execute(['id' => $id]);
            if (!$buscar->fetchColumn()) {
                $pdo->rollBack();
                responder_json_insumo(404, ['error' => 'No se encontró el insumo solicitado.']);
            }
            $consultaStock = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE producto_id = :id');
            $consultaStock->execute(['id' => $id]);
            $stock = (float) $consultaStock->fetchColumn();
            $cantidad = round($cantidad, 3);
            if ($cantidad > $stock + 0.000001) {
                $pdo->rollBack();
                responder_json_insumo(409, ['error' => 'La cantidad consumida supera la existencia disponible. Actualiza el inventario e inténtalo de nuevo.']);
            }
            $movimiento = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota) VALUES (:id, :usuario_id, 'salida', :cantidad, 'consumo_insumos', :nota)");
            $movimiento->execute([
                'id' => $id,
                'usuario_id' => (int) $_SESSION['usuario_id'],
                'cantidad' => number_format(-$cantidad, 3, '.', ''),
                'nota' => $nota !== '' ? $nota : 'Consumo interno de insumo',
            ]);
            $pdo->commit();
            responder_json_insumo(200, ['stock' => round($stock - $cantidad, 3)]);
        }

        if (isset($entrada['action'])) {
            responder_json_insumo(422, ['error' => 'La acción solicitada no es válida.']);
        }

        $datos = validar_datos_insumo($entrada);
        if (!es_administrador() && $datos['stock'] > 0) {
            responder_json_insumo(403, ['error' => 'Solo el Administrador puede asignar el stock inicial de un insumo.']);
        }
        $nombreCategoria = categoria_insumo_activa($pdo, $datos['categoryId']);
        $nombreSubcategoria = subcategoria_insumo_activa($pdo, $datos['categoryId'], $datos['subcategoryId']);
        $pdo->beginTransaction();
        if (validar_insumo_no_duplicado($pdo, $datos)) {
            $pdo->rollBack();
            responder_json_insumo(409, ['error' => 'Ya existe un insumo con ese nombre dentro de la categoría y subcategoría seleccionadas.']);
        }
        $categoriaGlobalId = categoria_compartida_id($pdo, $nombreCategoria);
        $crear = $pdo->prepare(
            "INSERT INTO productos
                (categoria_id, categoria_insumo_id, subcategoria_insumo_id, nombre, descripcion, imagen_url,
                 tipo, unidad, precio_venta, costo_referencia, stock_minimo, estado)
             VALUES
                (:categoria_global_id, :categoria_id, :subcategoria_id, :nombre, :descripcion, :imagen,
                 'insumo', :unidad, 0.00, :costo, :stock_minimo, 'activo')"
        );
        $crear->execute([
            'categoria_global_id' => $categoriaGlobalId,
            'categoria_id' => $datos['categoryId'],
            'subcategoria_id' => $datos['subcategoryId'],
            'nombre' => $datos['name'],
            'descripcion' => $datos['description'],
            'imagen' => $datos['image'],
            'unidad' => $datos['unit'],
            'costo' => $datos['cost'],
            'stock_minimo' => $datos['minimumStock'],
        ]);
        $id = (int) $pdo->lastInsertId();
        if ($datos['stock'] > 0) {
            $movimiento = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota) VALUES (:id, :usuario_id, 'entrada', :cantidad, 'catalogo_insumos', 'Existencia inicial del insumo')");
            $movimiento->execute([
                'id' => $id,
                'usuario_id' => (int) $_SESSION['usuario_id'],
                'cantidad' => number_format($datos['stock'], 3, '.', ''),
            ]);
        }
        $pdo->commit();
        responder_json_insumo(201, ['supply' => [
            'id' => $id, 'name' => $datos['name'], 'description' => $datos['description'], 'image' => $datos['image'],
            'categoryId' => $datos['categoryId'], 'category' => $nombreCategoria,
            'subcategoryId' => $datos['subcategoryId'], 'subcategory' => $nombreSubcategoria,
            'unit' => $datos['unit'], 'cost' => (float) $datos['cost'],
            'stock' => $datos['stock'], 'minimumStock' => (float) $datos['minimumStock'],
        ]]);
    }

    if ($metodo === 'PUT') {
        $entrada = obtener_entrada_json_insumo();
        $id = id_insumo_valido(isset($entrada['id']) ? $entrada['id'] : null) ? (int) $entrada['id'] : 0;
        if ($id < 1) {
            responder_json_insumo(422, ['error' => 'El identificador del insumo no es válido.']);
        }
        $datos = validar_datos_insumo($entrada);
        $nombreCategoria = categoria_insumo_activa($pdo, $datos['categoryId']);
        $nombreSubcategoria = subcategoria_insumo_activa($pdo, $datos['categoryId'], $datos['subcategoryId']);
        $pdo->beginTransaction();
        $buscar = $pdo->prepare("SELECT id FROM productos WHERE id = :id AND tipo = 'insumo' AND estado = 'activo' FOR UPDATE");
        $buscar->execute(['id' => $id]);
        if (!$buscar->fetchColumn()) {
            $pdo->rollBack();
            responder_json_insumo(404, ['error' => 'No se encontró el insumo solicitado.']);
        }
        if (validar_insumo_no_duplicado($pdo, $datos, $id)) {
            $pdo->rollBack();
            responder_json_insumo(409, ['error' => 'Ya existe un insumo con ese nombre dentro de la clasificación de destino.']);
        }
        $consultaStock = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE producto_id = :id');
        $consultaStock->execute(['id' => $id]);
        $stockActual = (float) $consultaStock->fetchColumn();
        $diferencia = round($datos['stock'] - $stockActual, 3);
        if (!es_administrador() && abs($diferencia) >= 0.001) {
            $pdo->rollBack();
            responder_json_insumo(403, ['error' => 'Solo el Administrador puede ajustar el stock de un insumo.']);
        }
        $categoriaGlobalId = categoria_compartida_id($pdo, $nombreCategoria);
        $actualizar = $pdo->prepare(
            "UPDATE productos SET categoria_id = :categoria_global_id, categoria_insumo_id = :categoria_id,
                subcategoria_insumo_id = :subcategoria_id, nombre = :nombre, descripcion = :descripcion,
                imagen_url = :imagen, unidad = :unidad, costo_referencia = :costo,
                stock_minimo = :stock_minimo
             WHERE id = :id AND tipo = 'insumo' AND estado = 'activo'"
        );
        $actualizar->execute([
            'categoria_global_id' => $categoriaGlobalId,
            'categoria_id' => $datos['categoryId'],
            'subcategoria_id' => $datos['subcategoryId'],
            'nombre' => $datos['name'],
            'descripcion' => $datos['description'],
            'imagen' => $datos['image'],
            'unidad' => $datos['unit'],
            'costo' => $datos['cost'],
            'stock_minimo' => $datos['minimumStock'],
            'id' => $id,
        ]);
        if (abs($diferencia) >= 0.001) {
            $movimiento = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota) VALUES (:id, :usuario_id, 'ajuste', :cantidad, 'catalogo_insumos', 'Ajuste de existencia desde el módulo de insumos')");
            $movimiento->execute([
                'id' => $id,
                'usuario_id' => (int) $_SESSION['usuario_id'],
                'cantidad' => number_format($diferencia, 3, '.', ''),
            ]);
        }
        $pdo->commit();
        responder_json_insumo(200, ['supply' => [
            'id' => $id, 'name' => $datos['name'], 'description' => $datos['description'], 'image' => $datos['image'],
            'categoryId' => $datos['categoryId'], 'category' => $nombreCategoria,
            'subcategoryId' => $datos['subcategoryId'], 'subcategory' => $nombreSubcategoria,
            'unit' => $datos['unit'], 'cost' => (float) $datos['cost'],
            'stock' => $datos['stock'], 'minimumStock' => (float) $datos['minimumStock'],
        ]]);
    }

    $id = id_insumo_valido(isset($_GET['id']) ? $_GET['id'] : null) ? (int) $_GET['id'] : 0;
    if ($id < 1) {
        responder_json_insumo(422, ['error' => 'El identificador del insumo no es válido.']);
    }
    $eliminar = $pdo->prepare("UPDATE productos SET estado = 'inactivo' WHERE id = :id AND tipo = 'insumo' AND estado = 'activo'");
    $eliminar->execute(['id' => $id]);
    if ($eliminar->rowCount() === 0) {
        responder_json_insumo(404, ['error' => 'No se encontró el insumo solicitado.']);
    }
    responder_json_insumo(200, ['deleted' => true]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') {
        responder_json_insumo(409, ['error' => 'La operación produciría un duplicado o conflicto con registros relacionados.']);
    }
    responder_json_insumo(500, ['error' => 'No se pudo acceder al inventario MySQL. Confirma que ejecutaste migracion_insumos.sql y revisa el registro de errores de PHP.']);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    responder_json_insumo(500, ['error' => $exception->getMessage()]);
}

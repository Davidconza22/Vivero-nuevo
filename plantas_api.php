<?php
require_once __DIR__ . '/includes/bootstrap.php';
exigir_modulo('plantas');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_json($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function obtener_entrada_json()
{
    $datos = json_decode(file_get_contents('php://input'), true);
    if (!is_array($datos)) {
        responder_json(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
    }

    return $datos;
}

function id_valido($valor)
{
    return is_scalar($valor) && filter_var($valor, FILTER_VALIDATE_INT) !== false && (int) $valor > 0;
}

function validar_nombre_catalogo($nombre, $maximo, $mensaje)
{
    $nombre = is_string($nombre) ? trim($nombre) : '';
    if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > $maximo) {
        responder_json(422, ['error' => $mensaje]);
    }

    return $nombre;
}

function nombre_categoria_canonico($nombre)
{
    $normalizado = mb_strtolower(trim($nombre), 'UTF-8');
    $alias = [
        'ornamentales' => 'Plantas Ornamentales',
        'plantas ornamentales' => 'Plantas Ornamentales',
        'frutales' => 'Plantas Frutales',
        'plantas frutales' => 'Plantas Frutales',
        'plantas de sombra' => 'Plantas de Sombra (Interior)',
        'plantas de sombra (interior)' => 'Plantas de Sombra (Interior)',
    ];
    return isset($alias[$normalizado]) ? $alias[$normalizado] : trim($nombre);
}

function clave_catalogo($nombre)
{
    $nombre = mb_strtolower(trim($nombre), 'UTF-8');
    return strtr($nombre, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

function nombre_subcategoria_canonico($nombre)
{
    $normalizado = mb_strtolower(trim($nombre), 'UTF-8');
    $alias = [
        'plantas de exterior' => 'Plantas de Exterior (Pleno Sol)',
        'plantas de exterior (pleno sol)' => 'Plantas de Exterior (Pleno Sol)',
        'plantas de semisombra' => 'Plantas de Semisombra',
        'palmeras y árboles de jardín' => 'Palmeras y Árboles de Jardín',
        'hojas grandes y tropicales' => 'Plantas de Hojas Grandes y Tropicales',
        'plantas de hojas grandes y tropicales' => 'Plantas de Hojas Grandes y Tropicales',
        'flores llamativas' => 'Flores Llamativas de Sombra',
        'flores llamativas de sombra' => 'Flores Llamativas de Sombra',
        'frutales tropicales' => 'Frutales Tropicales',
        'cítricos' => 'Cítricos',
        'helechos' => 'Helechos',
        'hierbas medicinales y aromáticas' => 'Hierbas Medicinales y Aromáticas',
    ];
    return isset($alias[$normalizado]) ? $alias[$normalizado] : trim($nombre);
}

function validar_datos_planta($datos)
{
    $nombreComun = isset($datos['commonName']) && is_string($datos['commonName']) ? trim($datos['commonName']) : '';
    $nombreCientifico = isset($datos['scientificName']) && is_string($datos['scientificName']) ? trim($datos['scientificName']) : '';
    $categoriaId = id_valido(isset($datos['categoryId']) ? $datos['categoryId'] : null) ? (int) $datos['categoryId'] : 0;
    $subcategoriaId = id_valido(isset($datos['subcategoryId']) ? $datos['subcategoryId'] : null) ? (int) $datos['subcategoryId'] : 0;
    $imagen = isset($datos['image']) && is_string($datos['image']) ? trim($datos['image']) : '';
    $modoPrecio = isset($datos['priceMode']) && is_string($datos['priceMode']) ? $datos['priceMode'] : '';
    $precioEntrada = isset($datos['price']) && is_numeric($datos['price']) ? (float) $datos['price'] : -1;
    $costo = isset($datos['cost']) && is_numeric($datos['cost']) ? (float) $datos['cost'] : -1;
    $margen = isset($datos['margin']) && is_numeric($datos['margin']) ? (float) $datos['margin'] : -1;
    $stock = isset($datos['stock']) && is_numeric($datos['stock']) ? (float) $datos['stock'] : -1;

    if (($nombreComun === '' && $nombreCientifico === '')
        || mb_strlen($nombreComun, 'UTF-8') > 120 || mb_strlen($nombreCientifico, 'UTF-8') > 120
        || $categoriaId < 1 || $subcategoriaId < 1
        || !in_array($modoPrecio, ['manual', 'margin'], true)
        || !is_finite($precioEntrada) || $precioEntrada < 0 || $precioEntrada > 999999.99
        || !is_finite($costo) || $costo < 0 || $costo > 999999.99
        || !is_finite($margen) || $margen < 0 || $margen > 999999.99
        || !is_finite($stock) || $stock < 0 || $stock > 999999.999
        || strlen($imagen) > 500) {
        responder_json(422, ['error' => 'Indica al menos un nombre y revisa la categoría, subcategoría, precio, costo, margen, stock e imagen.']);
    }

    if ($imagen !== '' && (!filter_var($imagen, FILTER_VALIDATE_URL)
        || !in_array(strtolower((string) parse_url($imagen, PHP_URL_SCHEME)), ['http', 'https'], true))) {
        responder_json(422, ['error' => 'La imagen debe ser una URL válida que use HTTP o HTTPS.']);
    }

    $precio = $modoPrecio === 'margin' ? round($costo * (1 + ($margen / 100)), 2) : round($precioEntrada, 2);
    if (!is_finite($precio) || $precio > 999999.99) {
        responder_json(422, ['error' => 'El precio calculado supera el máximo permitido.']);
    }

    return [
        'nombre' => $nombreComun !== '' ? $nombreComun : $nombreCientifico,
        'nombre_cientifico' => $nombreCientifico,
        'categoria_id' => $categoriaId,
        'subcategoria_id' => $subcategoriaId,
        'imagen_url' => $imagen,
        'precio_modo' => $modoPrecio === 'margin' ? 'margen' : 'manual',
        'precio' => number_format($precio, 2, '.', ''),
        'costo' => number_format($costo, 2, '.', ''),
        'margen' => number_format($margen, 2, '.', ''),
        'stock' => round($stock, 3),
    ];
}

function categoria_activa($pdo, $id)
{
    $consulta = $pdo->prepare("SELECT id FROM categorias WHERE id = :id AND tipo = 'planta' AND estado = 'activo' LIMIT 1");
    $consulta->execute(['id' => $id]);
    if (!$consulta->fetchColumn()) {
        responder_json(422, ['error' => 'Selecciona una categoría de plantas activa.']);
    }
}

function obtener_subcategoria($pdo, $categoriaId, $subcategoriaId)
{
    $consulta = $pdo->prepare("SELECT nombre_subcategoria FROM subcategorias WHERE id_subcategoria = :id_subcategoria AND id_categoria = :id_categoria AND estado = 'activo' LIMIT 1");
    $consulta->execute(['id_subcategoria' => $subcategoriaId, 'id_categoria' => $categoriaId]);
    $nombre = $consulta->fetchColumn();
    if ($nombre === false) {
        responder_json(422, ['error' => 'La subcategoría no pertenece a la categoría seleccionada o está inactiva.']);
    }

    return $nombre;
}

function validar_no_duplicada($pdo, $datos, $excluirId = 0)
{
    $consulta = $pdo->prepare(
        "SELECT id FROM productos
         WHERE tipo = 'planta' AND estado = 'activo' AND id <> :excluir_id
           AND (nombre = :nombre OR nombre_cientifico = :nombre_cientifico_match
                OR (:cientifico_no_vacio <> '' AND (nombre = :cientifico_como_nombre OR nombre_cientifico = :cientifico)))
         LIMIT 1"
    );
    $consulta->execute([
        'excluir_id' => $excluirId,
        'nombre' => $datos['nombre'],
        'nombre_cientifico_match' => $datos['nombre'],
        'cientifico_no_vacio' => $datos['nombre_cientifico'],
        'cientifico' => $datos['nombre_cientifico'],
        'cientifico_como_nombre' => $datos['nombre_cientifico'],
    ]);
    return (bool) $consulta->fetchColumn();
}

function normalizar_planta($fila, $categorias, $subcategorias, $stocks, $categoriaIdCanonico, $subcategoriaIdCanonica)
{
    $categoriaId = (int) $fila['categoria_id'];
    $subcategoriaId = (int) $fila['subcategoria_id'];
    $categoriaId = isset($categoriaIdCanonico[$categoriaId]) ? $categoriaIdCanonico[$categoriaId] : $categoriaId;
    $subcategoriaId = isset($subcategoriaIdCanonica[$subcategoriaId]) ? $subcategoriaIdCanonica[$subcategoriaId] : $subcategoriaId;
    $nombreSubcategoria = isset($subcategorias[(int) $fila['subcategoria_id']])
        ? $subcategorias[(int) $fila['subcategoria_id']]
        : nombre_subcategoria_canonico($fila['subcategoria']);
    return [
        'id' => (int) $fila['id'],
        'commonName' => $fila['nombre'],
        'scientificName' => $fila['nombre_cientifico'],
        'categoryId' => $categoriaId,
        'category' => isset($categorias[$categoriaId]) ? $categorias[$categoriaId] : 'Categoría no disponible',
        'subcategoryId' => $subcategoriaId,
        'subcategory' => $nombreSubcategoria,
        'price' => (float) $fila['precio_venta'],
        'priceMode' => $fila['precio_modo'] === 'margen' ? 'margin' : 'manual',
        'cost' => (float) $fila['costo_referencia'],
        'margin' => (float) $fila['margen_porcentaje'],
        'stock' => isset($stocks[(int) $fila['id']]) ? (float) $stocks[(int) $fila['id']] : 0,
        'image' => $fila['imagen_url'],
    ];
}

function obtener_catalogo($pdo)
{
    $consultaCategorias = $pdo->query("SELECT id, nombre FROM categorias WHERE tipo = 'planta' AND estado = 'activo' ORDER BY CASE nombre WHEN 'Plantas Ornamentales' THEN 1 WHEN 'Plantas de Sombra (Interior)' THEN 2 WHEN 'Plantas Frutales' THEN 3 WHEN 'Plantas Medicinales y Aromáticas' THEN 4 ELSE 5 END, nombre");
    $filasCategorias = $consultaCategorias->fetchAll();
    $categorias = [];
    $nombresCategorias = [];
    $categoriaIdCanonico = [];
    $indiceCategoria = [];
    foreach ($filasCategorias as $fila) {
        $id = (int) $fila['id'];
        $nombre = nombre_categoria_canonico($fila['nombre']);
        $clave = clave_catalogo($nombre);
        if (!isset($indiceCategoria[$clave])) {
            $indiceCategoria[$clave] = count($nombresCategorias);
            $nombresCategorias[] = ['id' => $id, 'name' => $nombre, 'subcategories' => []];
        }
        $categoriaIdCanonico[$id] = $nombresCategorias[$indiceCategoria[$clave]]['id'];
        $categorias[$id] = $nombre;
    }

    $consultaSubcategorias = $pdo->query("SELECT id_subcategoria, id_categoria, nombre_subcategoria FROM subcategorias WHERE estado = 'activo' ORDER BY CASE nombre_subcategoria WHEN 'Plantas de Exterior (Pleno Sol)' THEN 1 WHEN 'Plantas de Semisombra' THEN 2 WHEN 'Palmeras y Árboles de Jardín' THEN 3 WHEN 'Plantas de Hojas Grandes y Tropicales' THEN 4 WHEN 'Flores Llamativas de Sombra' THEN 5 WHEN 'Helechos' THEN 6 WHEN 'Cítricos' THEN 7 WHEN 'Frutales Tropicales' THEN 8 WHEN 'Hierbas Medicinales y Aromáticas' THEN 9 ELSE 10 END, nombre_subcategoria");
    $filasSubcategorias = $consultaSubcategorias->fetchAll();
    $nombresSubcategorias = [];
    $subcategoriaIdCanonica = [];
    foreach ($filasSubcategorias as $fila) {
        $idCategoria = (int) $fila['id_categoria'];
        $idSubcategoria = (int) $fila['id_subcategoria'];
        if (!isset($categorias[$idCategoria])) {
            continue;
        }
        $nombreSubcategoria = nombre_subcategoria_canonico($fila['nombre_subcategoria']);
        $categoriaId = $categoriaIdCanonico[$idCategoria];
        $indice = null;
        foreach ($nombresCategorias as $indiceActual => $categoria) {
            if ($categoria['id'] === $categoriaId) {
                $indice = $indiceActual;
                break;
            }
        }
        if ($indice === null) {
            continue;
        }
        $claveSubcategoria = clave_catalogo($nombreSubcategoria);
        $idCanonico = $idSubcategoria;
        foreach ($nombresCategorias[$indice]['subcategories'] as $subcategoria) {
            if (clave_catalogo($subcategoria['name']) === $claveSubcategoria) {
                $idCanonico = $subcategoria['id'];
                break;
            }
        }
        if ($idCanonico === $idSubcategoria) {
            $nombresCategorias[$indice]['subcategories'][] = ['id' => $idSubcategoria, 'name' => $nombreSubcategoria];
        }
        $nombresSubcategorias[$idSubcategoria] = $nombreSubcategoria;
        $subcategoriaIdCanonica[$idSubcategoria] = $idCanonico;
    }

    $consultaPlantas = $pdo->query(
        "SELECT id, categoria_id, subcategoria_id, nombre, nombre_cientifico, subcategoria,
                precio_venta, precio_modo, costo_referencia, margen_porcentaje, imagen_url
         FROM productos WHERE tipo = 'planta' AND estado = 'activo' ORDER BY id DESC"
    );
    $filasPlantas = $consultaPlantas->fetchAll();
    $stocks = [];
    if ($filasPlantas) {
        $ids = array_map(function ($fila) { return (int) $fila['id']; }, $filasPlantas);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $consultaStock = $pdo->prepare("SELECT producto_id, SUM(cantidad) AS stock_disponible FROM movimientos_inventario WHERE producto_id IN ($marcas) GROUP BY producto_id");
        $consultaStock->execute($ids);
        foreach ($consultaStock->fetchAll() as $filaStock) {
            $stocks[(int) $filaStock['producto_id']] = (float) $filaStock['stock_disponible'];
        }
    }

    $plantas = [];
    $nombresVistos = [];
    foreach ($filasPlantas as $fila) {
        $planta = normalizar_planta($fila, $categorias, $nombresSubcategorias, $stocks, $categoriaIdCanonico, $subcategoriaIdCanonica);
        $claveNombre = clave_catalogo($planta['commonName']);
        if ($claveNombre === '' || isset($nombresVistos[$claveNombre])) {
            continue;
        }
        $nombresVistos[$claveNombre] = true;
        $plantas[] = $planta;
    }
    usort($plantas, function ($izquierda, $derecha) { return $izquierda['id'] <=> $derecha['id']; });

    return [
        'categories' => $nombresCategorias,
        'plants' => $plantas,
    ];
}

function crear_categoria($pdo, $entrada)
{
    $nombre = nombre_categoria_canonico(validar_nombre_catalogo(isset($entrada['name']) ? $entrada['name'] : '', 80, 'Escribe un nombre de categoría de hasta 80 caracteres.'));
    $buscar = $pdo->query("SELECT nombre FROM categorias WHERE tipo = 'planta'");
    foreach ($buscar->fetchAll(PDO::FETCH_COLUMN) as $nombreExistente) {
        if (clave_catalogo(nombre_categoria_canonico($nombreExistente)) === clave_catalogo($nombre)) {
            responder_json(409, ['error' => 'Ya existe una categoría de plantas con ese nombre.']);
        }
    }
    $crear = $pdo->prepare("INSERT INTO categorias (nombre, tipo, estado) VALUES (:nombre, 'planta', 'activo')");
    $crear->execute(['nombre' => $nombre]);
    responder_json(201, ['category' => ['id' => (int) $pdo->lastInsertId(), 'name' => $nombre, 'subcategories' => []]]);
}

function crear_subcategoria($pdo, $entrada)
{
    $categoriaId = id_valido(isset($entrada['categoryId']) ? $entrada['categoryId'] : null) ? (int) $entrada['categoryId'] : 0;
    if ($categoriaId < 1) {
        responder_json(422, ['error' => 'Selecciona una categoría antes de crear una subcategoría.']);
    }
    categoria_activa($pdo, $categoriaId);
    $nombre = nombre_subcategoria_canonico(validar_nombre_catalogo(isset($entrada['name']) ? $entrada['name'] : '', 100, 'Escribe un nombre de subcategoría de hasta 100 caracteres.'));
    $buscar = $pdo->prepare("SELECT nombre_subcategoria FROM subcategorias WHERE id_categoria = :id_categoria AND estado = 'activo'");
    $buscar->execute(['id_categoria' => $categoriaId]);
    foreach ($buscar->fetchAll(PDO::FETCH_COLUMN) as $nombreExistente) {
        if (clave_catalogo(nombre_subcategoria_canonico($nombreExistente)) === clave_catalogo($nombre)) {
            responder_json(409, ['error' => 'Ya existe esa subcategoría dentro de la categoría seleccionada.']);
        }
    }
    $crear = $pdo->prepare("INSERT INTO subcategorias (id_categoria, nombre_subcategoria, estado) VALUES (:id_categoria, :nombre, 'activo')");
    $crear->execute(['id_categoria' => $categoriaId, 'nombre' => $nombre]);
    responder_json(201, ['subcategory' => ['id' => (int) $pdo->lastInsertId(), 'categoryId' => $categoriaId, 'name' => $nombre]]);
}

$metodo = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if (!in_array($metodo, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    responder_json(405, ['error' => 'Método de solicitud no permitido.']);
}

if ($metodo !== 'GET') {
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($token === '' || !hash_equals(token_csrf(), $token)) {
        responder_json(403, ['error' => 'La sesión expiró o la solicitud no es válida. Recarga la página e inténtalo de nuevo.']);
    }
}

try {
    if ($metodo === 'GET') {
        responder_json(200, obtener_catalogo($pdo));
    }

    if ($metodo === 'POST') {
        $entrada = obtener_entrada_json();
        if (isset($entrada['action']) && $entrada['action'] === 'createCategory') {
            crear_categoria($pdo, $entrada);
        }
        if (isset($entrada['action']) && $entrada['action'] === 'createSubcategory') {
            crear_subcategoria($pdo, $entrada);
        }

        $datos = validar_datos_planta($entrada);
        if (!es_administrador() && $datos['stock'] > 0) {
            responder_json(403, ['error' => 'Solo el Administrador puede asignar el stock inicial de una planta.']);
        }
        categoria_activa($pdo, $datos['categoria_id']);
        $nombreSubcategoria = obtener_subcategoria($pdo, $datos['categoria_id'], $datos['subcategoria_id']);
        $pdo->beginTransaction();
        if (validar_no_duplicada($pdo, $datos)) {
            $pdo->rollBack();
            responder_json(409, ['error' => 'Ya existe una planta con ese nombre común o científico en el catálogo.']);
        }
        $crear = $pdo->prepare(
            "INSERT INTO productos
                (categoria_id, subcategoria_id, nombre, nombre_cientifico, subcategoria, imagen_url,
                 tipo, unidad, precio_venta, costo_referencia, margen_porcentaje, precio_modo, estado)
             VALUES
                (:categoria_id, :subcategoria_id, :nombre, :nombre_cientifico, :subcategoria, :imagen_url,
                 'planta', 'unidad', :precio, :costo, :margen, :precio_modo, 'activo')"
        );
        $crear->execute([
            'categoria_id' => $datos['categoria_id'],
            'subcategoria_id' => $datos['subcategoria_id'],
            'nombre' => $datos['nombre'],
            'nombre_cientifico' => $datos['nombre_cientifico'],
            'subcategoria' => $nombreSubcategoria,
            'imagen_url' => $datos['imagen_url'],
            'precio' => $datos['precio'],
            'costo' => $datos['costo'],
            'margen' => $datos['margen'],
            'precio_modo' => $datos['precio_modo'],
        ]);
        $id = (int) $pdo->lastInsertId();
        if ($datos['stock'] > 0) {
            $movimiento = $pdo->prepare(
                "INSERT INTO movimientos_inventario
                    (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota)
                 VALUES (:producto_id, :usuario_id, 'entrada', :cantidad, 'catalogo_plantas', 'Stock inicial del catálogo')"
            );
            $movimiento->execute([
                'producto_id' => $id,
                'usuario_id' => (int) $_SESSION['usuario_id'],
                'cantidad' => number_format($datos['stock'], 3, '.', ''),
            ]);
        }
        $pdo->commit();
        responder_json(201, ['plant' => [
            'id' => $id, 'commonName' => $datos['nombre'], 'scientificName' => $datos['nombre_cientifico'],
            'categoryId' => $datos['categoria_id'], 'category' => '', 'subcategoryId' => $datos['subcategoria_id'],
            'subcategory' => $nombreSubcategoria, 'price' => (float) $datos['precio'],
            'priceMode' => $datos['precio_modo'] === 'margen' ? 'margin' : 'manual',
            'cost' => (float) $datos['costo'], 'margin' => (float) $datos['margen'],
            'stock' => $datos['stock'], 'image' => $datos['imagen_url'],
        ]]);
    }

    if ($metodo === 'PUT') {
        $entrada = obtener_entrada_json();
        $id = id_valido(isset($entrada['id']) ? $entrada['id'] : null) ? (int) $entrada['id'] : 0;
        if ($id < 1) {
            responder_json(422, ['error' => 'El identificador de la planta no es válido.']);
        }
        $datos = validar_datos_planta($entrada);
        categoria_activa($pdo, $datos['categoria_id']);
        $nombreSubcategoria = obtener_subcategoria($pdo, $datos['categoria_id'], $datos['subcategoria_id']);
        $pdo->beginTransaction();
        $buscar = $pdo->prepare("SELECT id FROM productos WHERE id = :id AND tipo = 'planta' AND estado = 'activo' FOR UPDATE");
        $buscar->execute(['id' => $id]);
        if (!$buscar->fetchColumn()) {
            $pdo->rollBack();
            responder_json(404, ['error' => 'No se encontró la planta solicitada.']);
        }
        if (validar_no_duplicada($pdo, $datos, $id)) {
            $pdo->rollBack();
            responder_json(409, ['error' => 'Ya existe una planta con ese nombre común o científico en el catálogo.']);
        }
        $consultaStock = $pdo->prepare('SELECT COALESCE(SUM(cantidad), 0) FROM movimientos_inventario WHERE producto_id = :id');
        $consultaStock->execute(['id' => $id]);
        $diferenciaStock = round($datos['stock'] - (float) $consultaStock->fetchColumn(), 3);
        if (!es_administrador() && abs($diferenciaStock) >= 0.001) {
            $pdo->rollBack();
            responder_json(403, ['error' => 'Solo el Administrador puede ajustar el stock de una planta.']);
        }
        $actualizar = $pdo->prepare(
            "UPDATE productos SET categoria_id = :categoria_id, subcategoria_id = :subcategoria_id,
                nombre = :nombre, nombre_cientifico = :nombre_cientifico, subcategoria = :subcategoria,
                imagen_url = :imagen_url, precio_venta = :precio, costo_referencia = :costo,
                margen_porcentaje = :margen, precio_modo = :precio_modo
             WHERE id = :id AND tipo = 'planta' AND estado = 'activo'"
        );
        $actualizar->execute([
            'categoria_id' => $datos['categoria_id'], 'subcategoria_id' => $datos['subcategoria_id'],
            'nombre' => $datos['nombre'], 'nombre_cientifico' => $datos['nombre_cientifico'],
            'subcategoria' => $nombreSubcategoria, 'imagen_url' => $datos['imagen_url'],
            'precio' => $datos['precio'], 'costo' => $datos['costo'], 'margen' => $datos['margen'],
            'precio_modo' => $datos['precio_modo'], 'id' => $id,
        ]);
        if (abs($diferenciaStock) >= 0.001) {
            $movimiento = $pdo->prepare(
                "INSERT INTO movimientos_inventario
                    (producto_id, usuario_id, tipo, cantidad, referencia_tipo, nota)
                 VALUES (:producto_id, :usuario_id, 'ajuste', :cantidad, 'catalogo_plantas', 'Ajuste de existencias desde el catálogo')"
            );
            $movimiento->execute([
                'producto_id' => $id,
                'usuario_id' => (int) $_SESSION['usuario_id'],
                'cantidad' => number_format($diferenciaStock, 3, '.', ''),
            ]);
        }
        $pdo->commit();
        responder_json(200, ['plant' => [
            'id' => $id, 'commonName' => $datos['nombre'], 'scientificName' => $datos['nombre_cientifico'],
            'categoryId' => $datos['categoria_id'], 'category' => '', 'subcategoryId' => $datos['subcategoria_id'],
            'subcategory' => $nombreSubcategoria, 'price' => (float) $datos['precio'],
            'priceMode' => $datos['precio_modo'] === 'margen' ? 'margin' : 'manual',
            'cost' => (float) $datos['costo'], 'margin' => (float) $datos['margen'],
            'stock' => $datos['stock'], 'image' => $datos['imagen_url'],
        ]]);
    }

    $id = id_valido(isset($_GET['id']) ? $_GET['id'] : null) ? (int) $_GET['id'] : 0;
    if ($id < 1) {
        responder_json(422, ['error' => 'El identificador de la planta no es válido.']);
    }
    $eliminar = $pdo->prepare("UPDATE productos SET estado = 'inactivo' WHERE id = :id AND tipo = 'planta' AND estado = 'activo'");
    $eliminar->execute(['id' => $id]);
    if ($eliminar->rowCount() === 0) {
        responder_json(404, ['error' => 'No se encontró la planta solicitada.']);
    }
    responder_json(200, ['deleted' => true]);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') {
        responder_json(409, ['error' => 'La operación produciría un duplicado o afectaría registros relacionados; verifica los datos e inténtalo nuevamente.']);
    }
    responder_json(500, ['error' => 'No se pudo acceder al catálogo MySQL. Confirma que ejecutaste migracion_catalogo_plantas.sql y revisa el registro de errores de PHP.']);
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    responder_json(500, ['error' => $exception->getMessage()]);
}

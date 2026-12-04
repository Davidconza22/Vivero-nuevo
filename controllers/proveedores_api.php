<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../models/Proveedor.php';
exigir_modulo('proveedores');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function responder_proveedores($status, $data)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function entrada_proveedores()
{
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        responder_proveedores(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
    }
    return $data;
}

function catalogo_ubicaciones_proveedor()
{
    $ruta = __DIR__ . '/../assets/data/ecuador_ubicaciones.json';
    if (!is_file($ruta)) {
        error_log('No se encontró assets/data/ecuador_ubicaciones.json.');
        responder_proveedores(500, ['error' => 'No está disponible el catálogo de ciudades y cantones.']);
    }
    $contenido = file_get_contents($ruta);
    $catalogo = $contenido === false ? null : json_decode($contenido, true);
    if (!is_array($catalogo) || !isset($catalogo['provincias']) || !is_array($catalogo['provincias'])) {
        error_log('El catálogo assets/data/ecuador_ubicaciones.json no contiene JSON válido.');
        responder_proveedores(500, ['error' => 'No se pudo cargar el catálogo de ciudades y cantones.']);
    }
    return $catalogo['provincias'];
}

function validar_cedula_ecuatoriana($valor)
{
    if (!preg_match('/^(?:\d{10}|\d{13})$/', $valor)) {
        return false;
    }
    $cedula = substr($valor, 0, 10);
    $provincia = (int) substr($cedula, 0, 2);
    $tipoPersona = (int) $cedula[2];
    if ($provincia < 1 || $provincia > 24) {
        return false;
    }
    if (strlen($valor) === 13) {
        if ((int) substr($valor, 10, 3) < 1) {
            return false;
        }
        if ($tipoPersona >= 0 && $tipoPersona <= 5) {
            return validar_cedula_ecuatoriana($cedula);
        }
        if ($tipoPersona === 6) {
            $pesos = [3, 2, 7, 6, 5, 4, 3, 2];
            $digitoVerificador = (int) $valor[8];
            $digitos = substr($valor, 0, 8);
        } elseif ($tipoPersona === 9) {
            $pesos = [4, 3, 2, 7, 6, 5, 4, 3, 2];
            $digitoVerificador = (int) $valor[9];
            $digitos = substr($valor, 0, 9);
        } else {
            return false;
        }
        $suma = 0;
        foreach ($pesos as $indice => $peso) {
            $suma += (int) $digitos[$indice] * $peso;
        }
        $residuo = $suma % 11;
        $verificador = $residuo === 0 ? 0 : 11 - $residuo;
        return $verificador === $digitoVerificador;
    }
    if ($tipoPersona > 5) {
        return false;
    }
    $suma = 0;
    for ($i = 0; $i < 9; $i++) {
        $digito = (int) $cedula[$i];
        if ($i % 2 === 0) {
            $digito *= 2;
            if ($digito > 9) {
                $digito -= 9;
            }
        }
        $suma += $digito;
    }
    return (($suma % 10 === 0 ? 0 : 10 - ($suma % 10)) === (int) $cedula[9]);
}

function validar_proveedor($data)
{
    $campos = ['nombres' => 150, 'apellidos' => 150, 'cedula' => 13, 'celular' => 20, 'correo' => 100];
    $resultado = [];
    foreach ($campos as $campo => $maximo) {
        $resultado[$campo] = isset($data[$campo]) && is_string($data[$campo]) ? trim($data[$campo]) : '';
        if ($resultado[$campo] === '' || mb_strlen($resultado[$campo], 'UTF-8') > $maximo) {
            responder_proveedores(422, ['error' => 'Completa todos los campos requeridos respetando sus longitudes máximas.']);
        }
    }
    $tipos = ['Plantas', 'Materiales', 'Insumos', 'Mixto'];
    $ubicaciones = catalogo_ubicaciones_proveedor();
    $codigos = [];
    foreach (['provincia', 'ciudad', 'canton', 'parroquia'] as $campo) {
        $codigos[$campo] = isset($data[$campo]) && is_string($data[$campo]) ? trim($data[$campo]) : '';
        if ($codigos[$campo] === '') {
            responder_proveedores(422, ['error' => 'Selecciona provincia, ciudad, cantón y parroquia.']);
        }
    }
    if (!validar_cedula_ecuatoriana($resultado['cedula'])) {
        responder_proveedores(422, ['error' => 'Ingresa una cédula ecuatoriana válida de 10 dígitos o un RUC válido de 13 dígitos.']);
    }
    if (!preg_match('/^[0-9+(). -]{7,20}$/', $resultado['celular'])) {
        responder_proveedores(422, ['error' => 'Ingresa un número de celular válido.']);
    }
    if (!filter_var($resultado['correo'], FILTER_VALIDATE_EMAIL)) {
        responder_proveedores(422, ['error' => 'Ingresa un correo electrónico válido.']);
    }
    $provincia = null;
    foreach ($ubicaciones as $opcionProvincia) {
        if (isset($opcionProvincia['codigo']) && (string) $opcionProvincia['codigo'] === $codigos['provincia']) {
            $provincia = $opcionProvincia;
            break;
        }
    }
    if (!$provincia) {
        responder_proveedores(422, ['error' => 'Selecciona una provincia válida del Ecuador.']);
    }
    $ciudad = null;
    foreach ($provincia['ciudades'] as $opcionCiudad) {
        if (isset($opcionCiudad['codigo']) && (string) $opcionCiudad['codigo'] === $codigos['ciudad']) {
            $ciudad = $opcionCiudad;
            break;
        }
    }
    $canton = null;
    foreach ($provincia['cantones'] as $opcionCanton) {
        if (isset($opcionCanton['codigo']) && (string) $opcionCanton['codigo'] === $codigos['canton']) {
            $canton = $opcionCanton;
            break;
        }
    }
    if (!$ciudad || !$canton || !isset($ciudad['canton_codigo']) || (string) $ciudad['canton_codigo'] !== $codigos['canton']) {
        responder_proveedores(422, ['error' => 'La ciudad y el cantón no corresponden a la provincia seleccionada.']);
    }
    $parroquia = null;
    foreach ($canton['parroquias'] as $opcionParroquia) {
        if (isset($opcionParroquia['codigo']) && (string) $opcionParroquia['codigo'] === $codigos['parroquia']) {
            $parroquia = $opcionParroquia;
            break;
        }
    }
    if (!$parroquia) {
        responder_proveedores(422, ['error' => 'La parroquia no pertenece a la ciudad y al cantón seleccionados.']);
    }
    $resultado['provincia'] = $provincia['nombre'];
    $resultado['ciudad'] = $ciudad['nombre'];
    $resultado['canton'] = $canton['nombre'];
    $resultado['parroquia'] = $parroquia['nombre'];
    $tipo = isset($data['tipo']) && is_string($data['tipo']) ? $data['tipo'] : '';
    if (!in_array($tipo, $tipos, true)) {
        responder_proveedores(422, ['error' => 'Selecciona un tipo de abastecimiento válido.']);
    }
    $resultado['tipo'] = $tipo;
    return $resultado;
}

$metodo = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
try {
    if ($metodo === 'GET') {
        $accion = isset($_GET['action']) ? $_GET['action'] : 'list';
        if ($accion === 'history') {
            $id = filter_var(isset($_GET['id']) ? $_GET['id'] : null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) responder_proveedores(422, ['error' => 'Selecciona un proveedor válido.']);
            responder_proveedores(200, ['purchases' => Proveedor::historial($pdo, $id)]);
        }
        $busqueda = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $tipo = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
        if ((isset($_GET['q']) && !is_string($_GET['q']))
            || (isset($_GET['tipo']) && !is_string($_GET['tipo']))
            || !in_array($tipo, ['', 'Plantas', 'Materiales', 'Insumos', 'Mixto'], true)) {
            responder_proveedores(422, ['error' => 'Los filtros de proveedores no son válidos.']);
        }
        responder_proveedores(200, ['providers' => Proveedor::listar($pdo, [
            'q' => $busqueda,
            'tipo' => $tipo,
        ])]);
    }
    if ($metodo !== 'POST') {
        header('Allow: GET, POST');
        responder_proveedores(405, ['error' => 'Método de solicitud no permitido.']);
    }
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    if ($token === '' || !hash_equals(token_csrf(), $token)) {
        responder_proveedores(403, ['error' => 'La sesión expiró o la solicitud no es válida. Recarga la página.']);
    }
    $data = entrada_proveedores();
    $action = isset($data['action']) && is_string($data['action']) ? $data['action'] : '';
    if ($action === 'delete') {
        $id = filter_var(isset($data['id']) ? $data['id'] : null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1 || !Proveedor::eliminarLogico($pdo, $id)) {
            responder_proveedores(404, ['error' => 'No se encontró el proveedor o ya fue eliminado.']);
        }
        responder_proveedores(200, ['deleted' => true, 'history_preserved' => true]);
    }
    if ($action === 'save') {
        $id = isset($data['id']) && $data['id'] !== '' ? filter_var($data['id'], FILTER_VALIDATE_INT) : 0;
        if ($id === false || $id < 0) responder_proveedores(422, ['error' => 'El proveedor seleccionado no es válido.']);
        $proveedor = validar_proveedor($data);
        $idGuardado = Proveedor::guardar($pdo, $proveedor, (int) $id);
        if ($idGuardado < 1) responder_proveedores(404, ['error' => 'No se encontró el proveedor que intentas editar.']);
        responder_proveedores(201, ['provider' => ['id_proveedor' => $idGuardado] + $proveedor]);
    }
    responder_proveedores(422, ['error' => 'La acción solicitada no es válida.']);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    if ($exception->getCode() === '23000') responder_proveedores(409, ['error' => 'La cédula/RUC ya está registrada o el proveedor tiene información relacionada.']);
    responder_proveedores(500, ['error' => 'No se pudo completar la operación de proveedores. Verifica la migración proveedores/compras.']);
}

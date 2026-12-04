<?php

class Proveedor
{
    public static function listar(PDO $pdo, $filtros)
    {
        $condiciones = ['eliminado_en IS NULL'];
        $parametros = [];
        if (isset($filtros['tipo']) && $filtros['tipo'] !== '') {
            $condiciones[] = 'tipo_abastecimiento = :tipo';
            $parametros['tipo'] = $filtros['tipo'];
        }
        if (isset($filtros['q']) && trim($filtros['q']) !== '') {
            $condiciones[] = '(CONCAT_WS(\' \', nombres, NULLIF(apellidos, \'\')) LIKE :busqueda_nombre OR cedula LIKE :busqueda_cedula)';
            $parametros['busqueda_nombre'] = '%' . trim($filtros['q']) . '%';
            $parametros['busqueda_cedula'] = '%' . trim($filtros['q']) . '%';
        }
        $sql = 'SELECT id_proveedor, nombres, apellidos, cedula, celular, correo, provincia, ciudad, canton, parroquia, tipo_abastecimiento, fecha_registro FROM proveedores WHERE ' . implode(' AND ', $condiciones);
        $sql .= ' ORDER BY nombres, apellidos';
        $consulta = $pdo->prepare($sql);
        $consulta->execute($parametros);
        return $consulta->fetchAll();
    }

    public static function guardar(PDO $pdo, $proveedor, $id = 0)
    {
        if ($id > 0) {
            $sql = 'UPDATE proveedores SET nombres = :nombres, apellidos = :apellidos, cedula = :cedula, celular = :celular, correo = :correo, provincia = :provincia, ciudad = :ciudad, canton = :canton, parroquia = :parroquia, tipo_abastecimiento = :tipo WHERE id_proveedor = :id AND eliminado_en IS NULL';
            $proveedor['id'] = $id;
        } else {
            $sql = 'INSERT INTO proveedores (nombres, apellidos, cedula, celular, correo, provincia, ciudad, canton, parroquia, tipo_abastecimiento) VALUES (:nombres, :apellidos, :cedula, :celular, :correo, :provincia, :ciudad, :canton, :parroquia, :tipo)';
        }
        $consulta = $pdo->prepare($sql);
        $consulta->execute($proveedor);
        if ($id > 0) {
            $existe = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE id_proveedor = :id AND eliminado_en IS NULL');
            $existe->execute(['id' => $id]);
            return $existe->fetchColumn() ? $id : 0;
        }
        return (int) $pdo->lastInsertId();
    }

    public static function eliminarLogico(PDO $pdo, $id)
    {
        $consulta = $pdo->prepare('UPDATE proveedores SET eliminado_en = CURRENT_TIMESTAMP WHERE id_proveedor = :id AND eliminado_en IS NULL');
        $consulta->execute(['id' => $id]);
        return $consulta->rowCount() > 0;
    }

    public static function historial(PDO $pdo, $id)
    {
        $cabeceras = $pdo->prepare('SELECT id_compra, fecha_compra, numero_comprobante, total_compra, observaciones FROM compras WHERE id_proveedor = :id ORDER BY fecha_compra DESC, id_compra DESC');
        $cabeceras->execute(['id' => $id]);
        $compras = $cabeceras->fetchAll();
        if (!$compras) {
            return [];
        }
        $ids = array_map(function ($compra) { return (int) $compra['id_compra']; }, $compras);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $detalle = $pdo->prepare(
            "SELECT d.id_compra, d.tipo_item, d.cantidad, d.precio_unitario, d.subtotal,
                    COALESCE(p.nombre, i.nombre, 'Producto no disponible') AS nombre_item,
                    c.nombre_categoria, c.rango_centimetros
             FROM detalle_compras d
             LEFT JOIN productos p ON p.id = d.id_planta
             LEFT JOIN productos i ON i.id = d.id_insumo
             LEFT JOIN categorias_tamano_planta c ON c.id_categoria_tamano = d.id_categoria_tamano
             WHERE d.id_compra IN ($marcas) ORDER BY d.id_detalle"
        );
        $detalle->execute($ids);
        $porCompra = [];
        foreach ($detalle->fetchAll() as $fila) {
            $porCompra[(int) $fila['id_compra']][] = $fila;
        }
        foreach ($compras as &$compra) {
            $compra['id_compra'] = (int) $compra['id_compra'];
            $compra['total_compra'] = (float) $compra['total_compra'];
            $compra['items'] = isset($porCompra[$compra['id_compra']]) ? $porCompra[$compra['id_compra']] : [];
        }
        unset($compra);
        return $compras;
    }
}

<?php

class Compra
{
    public static function catalogos(PDO $pdo)
    {
        return [
            'providers' => $pdo->query("SELECT id_proveedor AS id, CONCAT_WS(' ', nombres, NULLIF(apellidos, '')) AS nombre FROM proveedores WHERE estado = 1 AND eliminado_en IS NULL ORDER BY nombres, apellidos")->fetchAll(),
            'plants' => $pdo->query("SELECT id, nombre FROM productos WHERE tipo = 'planta' AND estado = 'activo' ORDER BY nombre")->fetchAll(),
            'supplies' => $pdo->query(
                "SELECT p.id, p.nombre, p.tipo, p.costo_referencia AS precio
                 FROM productos p
                 WHERE p.tipo = 'insumo'
                   AND p.estado = 'activo'
                   AND p.categoria_insumo_id IS NOT NULL
                   AND p.subcategoria_insumo_id IS NOT NULL
                   AND EXISTS (
                       SELECT 1 FROM categorias_insumos c
                       WHERE c.id_categoria_insumo = p.categoria_insumo_id
                         AND c.estado = 'activo'
                   )
                   AND EXISTS (
                       SELECT 1 FROM subcategorias_insumos s
                       WHERE s.id_subcategoria_insumo = p.subcategoria_insumo_id
                         AND s.id_categoria_insumo = p.categoria_insumo_id
                         AND s.estado = 'activo'
                   )
                 ORDER BY p.nombre"
            )->fetchAll(),
            'sizes' => $pdo->query('SELECT id_categoria_tamano AS id, nombre_categoria AS nombre, rango_centimetros AS rango, precio_referencial AS precio, descripcion FROM categorias_tamano_planta ORDER BY id_categoria_tamano')->fetchAll(),
        ];
    }

    public static function listar(PDO $pdo, $filtros)
    {
        $where = ['1 = 1'];
        $params = [];
        if (!empty($filtros['desde'])) {
            $where[] = 'c.fecha_compra >= :desde';
            $params['desde'] = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $where[] = 'c.fecha_compra <= :hasta';
            $params['hasta'] = $filtros['hasta'];
        }
        if (!empty($filtros['proveedor'])) {
            $where[] = 'c.id_proveedor = :proveedor';
            $params['proveedor'] = (int) $filtros['proveedor'];
        }
        if (!empty($filtros['tipo'])) {
            $where[] = 'EXISTS (SELECT 1 FROM detalle_compras f WHERE f.id_compra = c.id_compra AND f.tipo_item = :tipo)';
            $params['tipo'] = $filtros['tipo'];
        }
        $consulta = $pdo->prepare(
            'SELECT c.id_compra, c.fecha_compra, c.numero_comprobante, c.total_compra,
                    CONCAT_WS(\' \', p.nombres, NULLIF(p.apellidos, \'\')) AS proveedor, u.nombre AS usuario,
                    (SELECT COUNT(*) FROM detalle_compras d WHERE d.id_compra = c.id_compra) AS cantidad_items
             FROM compras c
             INNER JOIN proveedores p ON p.id_proveedor = c.id_proveedor
             INNER JOIN usuarios u ON u.id = c.id_usuario
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.fecha_compra DESC, c.id_compra DESC'
        );
        $consulta->execute($params);
        return $consulta->fetchAll();
    }

    public static function detalle(PDO $pdo, $id)
    {
        $cabecera = $pdo->prepare(
            'SELECT c.id_compra, c.fecha_compra, c.numero_comprobante, c.total_compra, c.observaciones,
                    CONCAT_WS(\' \', p.nombres, NULLIF(p.apellidos, \'\')) AS proveedor, p.cedula, u.nombre AS usuario
             FROM compras c
             INNER JOIN proveedores p ON p.id_proveedor = c.id_proveedor
             INNER JOIN usuarios u ON u.id = c.id_usuario
             WHERE c.id_compra = :id'
        );
        $cabecera->execute(['id' => $id]);
        $compra = $cabecera->fetch();
        if (!$compra) return null;
        $items = $pdo->prepare(
            "SELECT d.tipo_item, d.cantidad, d.precio_unitario, d.subtotal,
                    COALESCE(pl.nombre, ins.nombre, 'Producto no disponible') AS nombre_item,
                    t.nombre_categoria, t.rango_centimetros
             FROM detalle_compras d
             LEFT JOIN productos pl ON pl.id = d.id_planta
             LEFT JOIN productos ins ON ins.id = d.id_insumo
             LEFT JOIN categorias_tamano_planta t ON t.id_categoria_tamano = d.id_categoria_tamano
             WHERE d.id_compra = :id ORDER BY d.id_detalle"
        );
        $items->execute(['id' => $id]);
        $compra['items'] = $items->fetchAll();
        return $compra;
    }

    public static function crearCategoria(PDO $pdo, $nombre, $rango, $precio, $descripcion)
    {
        $insert = $pdo->prepare('INSERT INTO categorias_tamano_planta (nombre_categoria, rango_centimetros, precio_referencial, descripcion) VALUES (:nombre, :rango, :precio, :descripcion)');
        $insert->execute(['nombre' => $nombre, 'rango' => $rango, 'precio' => $precio, 'descripcion' => $descripcion]);
        return (int) $pdo->lastInsertId();
    }

    public static function actualizarCategoria(PDO $pdo, $id, $nombre, $rango, $precio, $descripcion)
    {
        $update = $pdo->prepare('UPDATE categorias_tamano_planta SET nombre_categoria = :nombre, rango_centimetros = :rango, precio_referencial = :precio, descripcion = :descripcion WHERE id_categoria_tamano = :id');
        $update->execute(['nombre' => $nombre, 'rango' => $rango, 'precio' => $precio, 'descripcion' => $descripcion, 'id' => $id]);
        $exists = $pdo->prepare('SELECT id_categoria_tamano FROM categorias_tamano_planta WHERE id_categoria_tamano = :id');
        $exists->execute(['id' => $id]);
        return $exists->fetchColumn() ? (int) $id : 0;
    }

    public static function crear(PDO $pdo, $compra, $usuarioId)
    {
        $pdo->beginTransaction();
        $proveedor = $pdo->prepare('SELECT id_proveedor FROM proveedores WHERE id_proveedor = :id AND estado = 1 AND eliminado_en IS NULL FOR UPDATE');
        $proveedor->execute(['id' => $compra['proveedor']]);
        if (!$proveedor->fetchColumn()) {
            throw new DomainException('El proveedor no existe, está inactivo o fue eliminado.');
        }
        $insertarCabecera = $pdo->prepare(
            'INSERT INTO compras (id_proveedor, id_usuario, fecha_compra, numero_comprobante, total_compra, observaciones)
             VALUES (:proveedor, :usuario, :fecha, :comprobante, 0, :observaciones)'
        );
        $insertarCabecera->execute([
            'proveedor' => $compra['proveedor'],
            'usuario' => $usuarioId,
            'fecha' => $compra['fecha'],
            'comprobante' => $compra['comprobante'],
            'observaciones' => $compra['observaciones'],
        ]);
        $compraId = (int) $pdo->lastInsertId();
        $insertarDetalle = $pdo->prepare(
            'INSERT INTO detalle_compras (id_compra, tipo_item, id_planta, id_categoria_tamano, id_insumo, cantidad, precio_unitario, subtotal)
             VALUES (:compra, :tipo, :planta, :tamano, :insumo, :cantidad, :precio, :subtotal)'
        );
        $total = 0.0;
        foreach ($compra['items'] as $item) {
            $subtotal = round($item['cantidad'] * $item['precio'], 2);
            $total = round($total + $subtotal, 2);
            if ($total > 99999999.99) throw new DomainException('El total de la compra supera el máximo permitido.');
            $plantaId = null;
            $tamanoId = null;
            $insumoId = null;
            if ($item['tipo'] === 'Planta') {
                $catalogo = $pdo->prepare("SELECT id, nombre FROM productos WHERE id = :id AND tipo = 'planta' AND estado = 'activo' FOR UPDATE");
                $catalogo->execute(['id' => $item['producto']]);
                $planta = $catalogo->fetch();
                if (!$planta) throw new DomainException('Una de las plantas seleccionadas ya no está disponible.');
                $tamanoQuery = $pdo->prepare('SELECT id_categoria_tamano, nombre_categoria, rango_centimetros FROM categorias_tamano_planta WHERE id_categoria_tamano = :id FOR UPDATE');
                $tamanoQuery->execute(['id' => $item['tamano']]);
                $tamano = $tamanoQuery->fetch();
                if (!$tamano) throw new DomainException('La categoría de tamaño seleccionada no existe.');
                $plantaId = (int) $planta['id'];
                $tamanoId = (int) $tamano['id_categoria_tamano'];
            } else {
                $catalogo = $pdo->prepare(
                    "SELECT p.id
                     FROM productos p
                     WHERE p.id = :id
                       AND p.tipo = 'insumo'
                       AND p.estado = 'activo'
                       AND p.categoria_insumo_id IS NOT NULL
                       AND p.subcategoria_insumo_id IS NOT NULL
                       AND EXISTS (
                           SELECT 1 FROM categorias_insumos c
                           WHERE c.id_categoria_insumo = p.categoria_insumo_id
                             AND c.estado = 'activo'
                       )
                       AND EXISTS (
                           SELECT 1 FROM subcategorias_insumos s
                           WHERE s.id_subcategoria_insumo = p.subcategoria_insumo_id
                             AND s.id_categoria_insumo = p.categoria_insumo_id
                             AND s.estado = 'activo'
                       )
                     FOR UPDATE"
                );
                $catalogo->execute(['id' => $item['producto']]);
                $insumoId = $catalogo->fetchColumn();
                if (!$insumoId) throw new DomainException('Uno de los materiales/insumos seleccionados ya no está disponible.');
                $insumoId = (int) $insumoId;
            }
            $insertarDetalle->execute([
                'compra' => $compraId, 'tipo' => $item['tipo'], 'planta' => $plantaId, 'tamano' => $tamanoId,
                'insumo' => $insumoId, 'cantidad' => $item['cantidad'], 'precio' => $item['precio'], 'subtotal' => $subtotal,
            ]);
            $detalleId = (int) $pdo->lastInsertId();
            if ($item['tipo'] === 'Planta') {
                $observacion = 'Ingreso por compra #' . $compraId . ' · tamaño ' . $tamano['nombre_categoria'] . ' (' . $tamano['rango_centimetros'] . ')';
                $crearCiclo = $pdo->prepare(
                    "INSERT INTO produccion_ciclos (nombre_planta, categoria_tamano_id, compra_detalle_id, fecha_inicio, etapa_actual, estado, observacion, usuario_id)
                     VALUES (:planta, :tamano, :detalle, :fecha, 'En crecimiento', 'activo', :observacion, :usuario)"
                );
                $crearCiclo->execute([
                    'planta' => $planta['nombre'], 'tamano' => $tamanoId, 'detalle' => $detalleId,
                    'fecha' => $compra['fecha'], 'observacion' => $observacion, 'usuario' => $usuarioId,
                ]);
                $cicloId = (int) $pdo->lastInsertId();
                $crearLote = $pdo->prepare('INSERT INTO produccion_lotes (ciclo_id, nombre_lote, ubicacion) VALUES (:ciclo, :lote, :ubicacion)');
                $crearLote->execute(['ciclo' => $cicloId, 'lote' => 'Compra ' . $compraId . ' / línea ' . $detalleId, 'ubicacion' => 'Ingreso por compra']);
                $loteId = (int) $pdo->lastInsertId();
                $movimiento = $pdo->prepare(
                    "INSERT INTO produccion_movimientos (ciclo_id, tipo, lote_destino_id, cantidad, etapa, motivo, observacion, usuario_id)
                     VALUES (:ciclo, 'compra', :lote, :cantidad, 'En crecimiento', 'Ingreso de proveedor', :observacion, :usuario)"
                );
                $movimiento->execute([
                    'ciclo' => $cicloId, 'lote' => $loteId, 'cantidad' => $item['cantidad'],
                    'observacion' => $observacion, 'usuario' => $usuarioId,
                ]);
            } else {
                $stock = $pdo->prepare(
                    "INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, costo_unitario, referencia_tipo, referencia_id, nota)
                     VALUES (:producto, :usuario, 'entrada', :cantidad, :costo, 'compra', :compra, :nota)"
                );
                $stock->execute([
                    'producto' => $insumoId, 'usuario' => $usuarioId, 'cantidad' => $item['cantidad'],
                    'costo' => $item['precio'], 'compra' => $compraId, 'nota' => 'Ingreso por compra registrada',
                ]);
                $costo = $pdo->prepare('UPDATE productos SET costo_referencia = :costo WHERE id = :id');
                $costo->execute(['costo' => $item['precio'], 'id' => $insumoId]);
            }
        }
        $actualizarTotal = $pdo->prepare('UPDATE compras SET total_compra = :total WHERE id_compra = :id');
        $actualizarTotal->execute(['total' => $total, 'id' => $compraId]);
        $pdo->commit();
        return ['id' => $compraId, 'total' => $total];
    }
}

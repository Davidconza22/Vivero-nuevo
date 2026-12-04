-- Ejecutar después de migracion_catalogo_plantas.sql, migracion_insumos.sql,
-- migracion_produccion.sql y migracion_usuario_modulos.sql en vivero_bugambilias.
-- Conserva las antiguas tablas de compras/proveedores como respaldo si existen.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

SET @ddl := IF(
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detalle_compras') > 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detalle_compras' AND COLUMN_NAME = 'id_detalle') = 0
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detalle_compras_legacy') = 0,
    'RENAME TABLE `detalle_compras` TO `detalle_compras_legacy`',
    'SELECT 1'
);
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl := IF(
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'compras') > 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'id_compra') = 0
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'compras_legacy') = 0,
    'RENAME TABLE `compras` TO `compras_legacy`',
    'SELECT 1'
);
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl := IF(
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores') > 0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'id_proveedor') = 0
    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores_legacy') = 0,
    'RENAME TABLE `proveedores` TO `proveedores_legacy`',
    'SELECT 1'
);
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `proveedores` (
    `id_proveedor` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombres` VARCHAR(150) NOT NULL,
    `apellidos` VARCHAR(150) NOT NULL DEFAULT '',
    `cedula` VARCHAR(13) NOT NULL,
    `celular` VARCHAR(20) NOT NULL,
    `correo` VARCHAR(100) NOT NULL,
    `provincia` VARCHAR(80) NOT NULL,
    `ciudad` VARCHAR(80) NOT NULL,
    `canton` VARCHAR(80) NOT NULL,
    `parroquia` VARCHAR(100) NOT NULL,
    `tipo_abastecimiento` ENUM('Plantas','Materiales','Insumos','Mixto') NOT NULL,
    `estado` TINYINT(1) NOT NULL DEFAULT 1,
    `eliminado_en` TIMESTAMP NULL DEFAULT NULL,
    `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_proveedor`),
    UNIQUE KEY `uq_proveedores_cedula` (`cedula`),
    KEY `idx_proveedores_estado_tipo` (`estado`,`tipo_abastecimiento`),
    KEY `idx_proveedores_nombres_apellidos` (`nombres`,`apellidos`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Compatibilidad con la primera versión de este módulo, que guardaba nombre
-- completo en una columna y ciudad/cantón en un solo campo.
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'nombres') = 0, CONCAT('ALTER TABLE `proveedores` ADD COLUMN `nombres` VARCHAR(150) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `id_proveedor`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'apellidos') = 0, CONCAT('ALTER TABLE `proveedores` ADD COLUMN `apellidos` VARCHAR(150) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `nombres`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'celular') = 0, CONCAT('ALTER TABLE `proveedores` ADD COLUMN `celular` VARCHAR(20) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `cedula`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'canton') = 0, CONCAT('ALTER TABLE `proveedores` ADD COLUMN `canton` VARCHAR(80) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `ciudad`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'parroquia') = 0, CONCAT('ALTER TABLE `proveedores` ADD COLUMN `parroquia` VARCHAR(100) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `canton`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'eliminado_en') = 0, 'ALTER TABLE `proveedores` ADD COLUMN `eliminado_en` TIMESTAMP NULL DEFAULT NULL AFTER `estado`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'nombres_razon_social') > 0, CONCAT('UPDATE `proveedores` SET `nombres` = TRIM(`nombres_razon_social`) WHERE `nombres` = ', QUOTE(''), ' AND `nombres_razon_social` IS NOT NULL'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'telefono') > 0, CONCAT('UPDATE `proveedores` SET `celular` = `telefono` WHERE `celular` = ', QUOTE(''), ' AND `telefono` IS NOT NULL'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'nombres_razon_social') > 0, 'ALTER TABLE `proveedores` MODIFY COLUMN `nombres_razon_social` VARCHAR(150) NULL', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'telefono') > 0, 'ALTER TABLE `proveedores` MODIFY COLUMN `telefono` VARCHAR(20) NULL', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'proveedores' AND INDEX_NAME = 'idx_proveedores_nombres_apellidos') = 0, 'ALTER TABLE `proveedores` ADD KEY `idx_proveedores_nombres_apellidos` (`nombres`,`apellidos`)', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `categorias_tamano_planta` (
    `id_categoria_tamano` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre_categoria` VARCHAR(50) NOT NULL,
    `rango_centimetros` VARCHAR(50) NOT NULL,
    `precio_referencial` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `descripcion` VARCHAR(150) NOT NULL DEFAULT '',
    PRIMARY KEY (`id_categoria_tamano`),
    UNIQUE KEY `uq_categoria_tamano_nombre` (`nombre_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `categorias_tamano_planta` (`nombre_categoria`,`rango_centimetros`,`precio_referencial`,`descripcion`) VALUES
('Pequeña','10 - 25 cm',0.00,'Planta adquirida para iniciar su crecimiento'),
('Mediana','26 - 60 cm',0.00,'Planta en etapa intermedia de crecimiento'),
('Grande','Más de 60 cm',0.00,'Planta de tamaño avanzado');

CREATE TABLE IF NOT EXISTS `compras` (
    `id_compra` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_proveedor` INT UNSIGNED NOT NULL,
    `id_usuario` INT UNSIGNED NOT NULL,
    `fecha_compra` DATE NOT NULL,
    `numero_comprobante` VARCHAR(50) NOT NULL DEFAULT '',
    `total_compra` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `observaciones` TEXT NULL,
    `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_compra`),
    KEY `idx_compras_fecha` (`fecha_compra`),
    KEY `idx_compras_proveedor_fecha` (`id_proveedor`,`fecha_compra`),
    CONSTRAINT `fk_compras_vivero_proveedor` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id_proveedor`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_compras_vivero_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detalle_compras` (
    `id_detalle` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_compra` INT UNSIGNED NOT NULL,
    `tipo_item` ENUM('Planta','Material','Insumo') NOT NULL,
    `id_planta` INT UNSIGNED NULL,
    `id_categoria_tamano` INT UNSIGNED NULL,
    `id_insumo` INT UNSIGNED NULL,
    `cantidad` INT UNSIGNED NOT NULL,
    `precio_unitario` DECIMAL(10,2) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id_detalle`),
    KEY `idx_detalle_compra_compra` (`id_compra`),
    KEY `idx_detalle_compra_planta` (`id_planta`),
    KEY `idx_detalle_compra_insumo` (`id_insumo`),
    CONSTRAINT `fk_detalle_compras_vivero_compra` FOREIGN KEY (`id_compra`) REFERENCES `compras` (`id_compra`) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_detalle_compras_vivero_planta` FOREIGN KEY (`id_planta`) REFERENCES `productos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_detalle_compras_vivero_tamano` FOREIGN KEY (`id_categoria_tamano`) REFERENCES `categorias_tamano_planta` (`id_categoria_tamano`) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_detalle_compras_vivero_insumo` FOREIGN KEY (`id_insumo`) REFERENCES `productos` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produccion_ciclos' AND COLUMN_NAME = 'categoria_tamano_id') = 0, 'ALTER TABLE `produccion_ciclos` ADD COLUMN `categoria_tamano_id` INT UNSIGNED NULL AFTER `nombre_planta`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produccion_ciclos' AND COLUMN_NAME = 'compra_detalle_id') = 0, 'ALTER TABLE `produccion_ciclos` ADD COLUMN `compra_detalle_id` INT UNSIGNED NULL AFTER `categoria_tamano_id`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produccion_ciclos' AND INDEX_NAME = 'uq_produccion_ciclo_compra_detalle') = 0, 'ALTER TABLE `produccion_ciclos` ADD UNIQUE KEY `uq_produccion_ciclo_compra_detalle` (`compra_detalle_id`)', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produccion_ciclos' AND CONSTRAINT_NAME = 'fk_produccion_ciclo_tamano_compra') = 0, 'ALTER TABLE `produccion_ciclos` ADD CONSTRAINT `fk_produccion_ciclo_tamano_compra` FOREIGN KEY (`categoria_tamano_id`) REFERENCES `categorias_tamano_planta` (`id_categoria_tamano`) ON UPDATE CASCADE ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produccion_ciclos' AND CONSTRAINT_NAME = 'fk_produccion_ciclo_detalle_compra') = 0, 'ALTER TABLE `produccion_ciclos` ADD CONSTRAINT `fk_produccion_ciclo_detalle_compra` FOREIGN KEY (`compra_detalle_id`) REFERENCES `detalle_compras` (`id_detalle`) ON UPDATE CASCADE ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `usuario_modulos` (`usuario_id`,`modulo`,`habilitado`)
SELECT `u`.`id`, `m`.`modulo`, 1
FROM `usuarios` `u`
INNER JOIN `roles` `r` ON `r`.`id` = `u`.`rol_id`
CROSS JOIN (SELECT 'proveedores' AS `modulo` UNION ALL SELECT 'compras') `m`
WHERE `r`.`nombre` = 'Empleado' AND `u`.`estado` = 'activo' AND `u`.`estado_aprobacion` = 'aprobado';

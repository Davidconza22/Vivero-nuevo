-- Ejecutar en vivero_bugambilias. Se puede volver a ejecutar sin borrar productos ni movimientos.
-- Los productos nuevos usan precio y stock inicial iguales a cero; los registros existentes conservan sus IDs e historial.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND INDEX_NAME = 'uq_productos_planta_clasificacion') > 0, 'ALTER TABLE `productos` DROP INDEX `uq_productos_planta_clasificacion`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categorias' AND COLUMN_NAME = 'estado') = 0, 'ALTER TABLE `categorias` ADD COLUMN `estado` ENUM(''activo'',''inactivo'') NOT NULL DEFAULT ''activo''', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'nombre_cientifico') = 0, CONCAT('ALTER TABLE `productos` ADD COLUMN `nombre_cientifico` VARCHAR(120) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `nombre`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'subcategoria') = 0, CONCAT('ALTER TABLE `productos` ADD COLUMN `subcategoria` VARCHAR(80) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `nombre_cientifico`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'imagen_url') = 0, CONCAT('ALTER TABLE `productos` ADD COLUMN `imagen_url` VARCHAR(500) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `subcategoria`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'subcategoria_id') = 0, 'ALTER TABLE `productos` ADD COLUMN `subcategoria_id` INT UNSIGNED NULL AFTER `categoria_id`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'margen_porcentaje') = 0, 'ALTER TABLE `productos` ADD COLUMN `margen_porcentaje` DECIMAL(9,2) NOT NULL DEFAULT 0.00 AFTER `costo_referencia`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'precio_modo') = 0, 'ALTER TABLE `productos` ADD COLUMN `precio_modo` ENUM(''manual'',''margen'') NOT NULL DEFAULT ''manual'' AFTER `margen_porcentaje`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `subcategorias` (
    `id_subcategoria` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_categoria` INT UNSIGNED NOT NULL,
    `nombre_subcategoria` VARCHAR(100) NOT NULL,
    `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    PRIMARY KEY (`id_subcategoria`),
    UNIQUE KEY `uq_subcategorias_categoria_nombre` (`id_categoria`, `nombre_subcategoria`),
    UNIQUE KEY `uq_subcategorias_id_categoria` (`id_subcategoria`, `id_categoria`),
    CONSTRAINT `fk_subcategorias_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE IGNORE `categorias` SET `nombre` = 'Plantas Ornamentales' WHERE `nombre` = 'Ornamentales' AND `tipo` = 'planta';
UPDATE IGNORE `categorias` SET `nombre` = 'Plantas Frutales' WHERE `nombre` = 'Frutales' AND `tipo` = 'planta';
UPDATE IGNORE `categorias` SET `nombre` = 'Plantas de Sombra (Interior)' WHERE `nombre` IN ('Plantas de sombra', 'Plantas de Sombra') AND `tipo` = 'planta';
INSERT IGNORE INTO `categorias` (`nombre`, `tipo`) VALUES ('Plantas Ornamentales', 'planta'), ('Plantas de Sombra (Interior)', 'planta'), ('Plantas Frutales', 'planta'), ('Plantas Medicinales y Aromáticas', 'planta');

UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Plantas de Exterior (Pleno Sol)' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Plantas de Exterior';
UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Plantas de Semisombra' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Plantas de semisombra';
UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Palmeras y Árboles de Jardín' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Palmeras y árboles de jardín';
UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Plantas de Hojas Grandes y Tropicales' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas de Sombra (Interior)' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Hojas grandes y tropicales';
UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Flores Llamativas de Sombra' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas de Sombra (Interior)' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Flores llamativas';
UPDATE IGNORE `subcategorias` SET `nombre_subcategoria` = 'Frutales Tropicales' WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = 'Plantas Frutales' AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = 'Frutales tropicales';
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Plantas de Exterior (Pleno Sol)' FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Plantas de Semisombra' FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Palmeras y Árboles de Jardín' FROM `categorias` WHERE `nombre` = 'Plantas Ornamentales' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Plantas de Hojas Grandes y Tropicales' FROM `categorias` WHERE `nombre` = 'Plantas de Sombra (Interior)' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Flores Llamativas de Sombra' FROM `categorias` WHERE `nombre` = 'Plantas de Sombra (Interior)' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Helechos' FROM `categorias` WHERE `nombre` = 'Plantas de Sombra (Interior)' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Cítricos' FROM `categorias` WHERE `nombre` = 'Plantas Frutales' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Frutales Tropicales' FROM `categorias` WHERE `nombre` = 'Plantas Frutales' AND `tipo` = 'planta' LIMIT 1;
INSERT IGNORE INTO `subcategorias` (`id_categoria`, `nombre_subcategoria`) SELECT `id`, 'Hierbas Medicinales y Aromáticas' FROM `categorias` WHERE `nombre` = 'Plantas Medicinales y Aromáticas' AND `tipo` = 'planta' LIMIT 1;

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND CONSTRAINT_NAME = 'fk_productos_subcategoria_categoria') = 0, 'ALTER TABLE `productos` ADD CONSTRAINT `fk_productos_subcategoria_categoria` FOREIGN KEY (`subcategoria_id`, `categoria_id`) REFERENCES `subcategorias` (`id_subcategoria`, `id_categoria`) ON UPDATE CASCADE ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE IGNORE `productos` SET `subcategoria_id` = (SELECT `id_subcategoria` FROM `subcategorias` WHERE `id_categoria` = `productos`.`categoria_id` AND `nombre_subcategoria` = CASE `productos`.`subcategoria` WHEN 'Plantas de exterior' THEN 'Plantas de Exterior (Pleno Sol)' WHEN 'Hojas grandes y tropicales' THEN 'Plantas de Hojas Grandes y Tropicales' WHEN 'Flores llamativas' THEN 'Flores Llamativas de Sombra' WHEN 'Frutales tropicales' THEN 'Frutales Tropicales' ELSE `productos`.`subcategoria` END LIMIT 1) WHERE `tipo` = 'planta' AND `subcategoria_id` IS NULL AND `subcategoria` <> '';

DROP TEMPORARY TABLE IF EXISTS `catalogo_plantas_oficial`;
CREATE TEMPORARY TABLE `catalogo_plantas_oficial` (`nombre_planta` VARCHAR(120) NOT NULL, `nombre_alias` VARCHAR(120) NULL, `categoria` VARCHAR(80) NOT NULL, `subcategoria` VARCHAR(100) NOT NULL) ENGINE=MEMORY;
INSERT INTO `catalogo_plantas_oficial` (`nombre_planta`, `nombre_alias`, `categoria`, `subcategoria`) VALUES
('Buganvillas','Buganvilla','Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Ixoras','Ixora','Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Crotos','Croto','Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Cactus',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Suculentas',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Pino Limón',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Pino Vela',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Pino Borrego',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Planta de Rosa',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Planta Trino',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Quinceañera',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Geranio',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Margarita',NULL,'Plantas Ornamentales','Plantas de Exterior (Pleno Sol)'),
('Anturios','Anturio','Plantas Ornamentales','Plantas de Semisombra'),
('Potos',NULL,'Plantas Ornamentales','Plantas de Semisombra'),
('Hortensia',NULL,'Plantas Ornamentales','Plantas de Semisombra'),
('Lazo de amor','Telas de araña','Plantas Ornamentales','Plantas de Semisombra'),
('Lengua de suegra',NULL,'Plantas Ornamentales','Plantas de Semisombra'),
('Planta caucho',NULL,'Plantas Ornamentales','Plantas de Semisombra'),
('Eugenias','Eugenia','Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Olivos negros','Olivero negro','Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Guacinto',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Botella',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Viajera',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Roja',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Azul',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Abanico',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Pata Roja',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Cica',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Fénix / Areca','Palmera areca','Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Peni',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Kentia',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Palma Pata de elefante',NULL,'Plantas Ornamentales','Palmeras y Árboles de Jardín'),
('Costilla de Adán',NULL,'Plantas de Sombra (Interior)','Plantas de Hojas Grandes y Tropicales'),
('Calateas','Calatea','Plantas de Sombra (Interior)','Plantas de Hojas Grandes y Tropicales'),
('Marantas','Maranta','Plantas de Sombra (Interior)','Plantas de Hojas Grandes y Tropicales'),
('Filodendros','Filodendro','Plantas de Sombra (Interior)','Plantas de Hojas Grandes y Tropicales'),
('Zamioculca',NULL,'Plantas de Sombra (Interior)','Plantas de Hojas Grandes y Tropicales'),
('Cuna de Moisés',NULL,'Plantas de Sombra (Interior)','Flores Llamativas de Sombra'),
('Orquídeas','Orquídea','Plantas de Sombra (Interior)','Flores Llamativas de Sombra'),
('Helecho Boston',NULL,'Plantas de Sombra (Interior)','Helechos'),
('Limón Sutil','Limón sutil','Plantas Frutales','Cítricos'),
('Naranja',NULL,'Plantas Frutales','Cítricos'),
('Mandarina',NULL,'Plantas Frutales','Cítricos'),
('Toronja',NULL,'Plantas Frutales','Cítricos'),
('Mango',NULL,'Plantas Frutales','Frutales Tropicales'),
('Zapote',NULL,'Plantas Frutales','Frutales Tropicales'),
('Aguacate',NULL,'Plantas Frutales','Frutales Tropicales'),
('Higo',NULL,'Plantas Frutales','Frutales Tropicales'),
('Carambola',NULL,'Plantas Frutales','Frutales Tropicales'),
('Grosella',NULL,'Plantas Frutales','Frutales Tropicales'),
('Guabo',NULL,'Plantas Frutales','Frutales Tropicales'),
('Achotillo',NULL,'Plantas Frutales','Frutales Tropicales'),
('Hierbabuena',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Albahaca',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Albahaca morada',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Albahaca canela',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Tomillo',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Orégano',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Menta',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Toronjil',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Chillangua',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Perejil',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas'),
('Apio',NULL,'Plantas Medicinales y Aromáticas','Hierbas Medicinales y Aromáticas');

DROP TEMPORARY TABLE IF EXISTS `catalogo_plantas_mapeo`;
CREATE TEMPORARY TABLE `catalogo_plantas_mapeo` (`producto_id` INT UNSIGNED NOT NULL PRIMARY KEY, `nombre_planta` VARCHAR(120) NOT NULL, `categoria_id` INT UNSIGNED NOT NULL, `subcategoria_id` INT UNSIGNED NOT NULL, `subcategoria` VARCHAR(100) NOT NULL) ENGINE=MEMORY;
INSERT INTO `catalogo_plantas_mapeo` (`producto_id`, `nombre_planta`, `categoria_id`, `subcategoria_id`, `subcategoria`)
SELECT p.`id`,
    (SELECT c.`nombre_planta` FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`) LIMIT 1),
    (SELECT `id` FROM `categorias` WHERE `tipo` = 'planta' AND `nombre` = (SELECT c.`categoria` FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`) LIMIT 1) LIMIT 1),
    (SELECT `id_subcategoria` FROM `subcategorias` WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `tipo` = 'planta' AND `nombre` = (SELECT c.`categoria` FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`) LIMIT 1) LIMIT 1) AND `nombre_subcategoria` = (SELECT c.`subcategoria` FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`) LIMIT 1) LIMIT 1),
    (SELECT c.`subcategoria` FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`) LIMIT 1)
FROM `productos` p
WHERE p.`tipo` = 'planta' AND p.`estado` = 'activo' AND EXISTS (SELECT 1 FROM `catalogo_plantas_oficial` c WHERE c.`nombre_planta` = p.`nombre` OR (c.`nombre_alias` IS NOT NULL AND c.`nombre_alias` = p.`nombre`));

UPDATE IGNORE `productos` SET
    `categoria_id` = (SELECT m.`categoria_id` FROM `catalogo_plantas_mapeo` m WHERE m.`producto_id` = `productos`.`id`),
    `subcategoria_id` = (SELECT m.`subcategoria_id` FROM `catalogo_plantas_mapeo` m WHERE m.`producto_id` = `productos`.`id`),
    `nombre` = (SELECT m.`nombre_planta` FROM `catalogo_plantas_mapeo` m WHERE m.`producto_id` = `productos`.`id`),
    `subcategoria` = (SELECT m.`subcategoria` FROM `catalogo_plantas_mapeo` m WHERE m.`producto_id` = `productos`.`id`)
WHERE `productos`.`id` IN (SELECT `producto_id` FROM `catalogo_plantas_mapeo`);

DROP TEMPORARY TABLE IF EXISTS `catalogo_plantas_duplicados`;
CREATE TEMPORARY TABLE `catalogo_plantas_duplicados` (`producto_duplicado` INT UNSIGNED NOT NULL PRIMARY KEY, `producto_canonico` INT UNSIGNED NOT NULL, `stock_transferir` DECIMAL(12,3) NOT NULL) ENGINE=MEMORY;
INSERT INTO `catalogo_plantas_duplicados` (`producto_duplicado`, `producto_canonico`, `stock_transferir`)
SELECT m.`producto_id`,
    (SELECT p.`id` FROM `productos` p WHERE p.`tipo` = 'planta' AND p.`estado` = 'activo' AND p.`id` < m.`producto_id` AND p.`nombre` = m.`nombre_planta` AND p.`categoria_id` = m.`categoria_id` AND p.`subcategoria_id` = m.`subcategoria_id` ORDER BY p.`id` LIMIT 1),
    COALESCE((SELECT SUM(`cantidad`) FROM `movimientos_inventario` WHERE `producto_id` = m.`producto_id`), 0)
FROM `catalogo_plantas_mapeo` m
WHERE (SELECT p.`id` FROM `productos` p WHERE p.`tipo` = 'planta' AND p.`estado` = 'activo' AND p.`id` < m.`producto_id` AND p.`nombre` = m.`nombre_planta` AND p.`categoria_id` = m.`categoria_id` AND p.`subcategoria_id` = m.`subcategoria_id` ORDER BY p.`id` LIMIT 1) IS NOT NULL;

INSERT INTO `movimientos_inventario` (`producto_id`, `usuario_id`, `tipo`, `cantidad`, `referencia_tipo`, `referencia_id`, `nota`)
SELECT d.`producto_duplicado`, COALESCE((SELECT `id` FROM `usuarios` WHERE `estado` = 'activo' ORDER BY `id` LIMIT 1), (SELECT `usuario_id` FROM `movimientos_inventario` WHERE `producto_id` = d.`producto_duplicado` ORDER BY `id` LIMIT 1)), 'ajuste', -d.`stock_transferir`, 'catalogo_merge_salida', d.`producto_duplicado`, 'Salida por consolidación del catálogo de plantas'
FROM `catalogo_plantas_duplicados` d
WHERE d.`stock_transferir` <> 0 AND NOT EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado`);
UPDATE `catalogo_plantas_duplicados` d SET d.`stock_transferir` = COALESCE((SELECT -m.`cantidad` FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado` ORDER BY m.`id` DESC LIMIT 1), d.`stock_transferir`);
INSERT INTO `movimientos_inventario` (`producto_id`, `usuario_id`, `tipo`, `cantidad`, `referencia_tipo`, `referencia_id`, `nota`)
SELECT d.`producto_canonico`, COALESCE((SELECT `id` FROM `usuarios` WHERE `estado` = 'activo' ORDER BY `id` LIMIT 1), (SELECT `usuario_id` FROM `movimientos_inventario` WHERE `producto_id` = d.`producto_duplicado` ORDER BY `id` LIMIT 1)), 'ajuste', d.`stock_transferir`, 'catalogo_merge_entrada', d.`producto_duplicado`, 'Entrada por consolidación del catálogo de plantas'
FROM `catalogo_plantas_duplicados` d
WHERE (d.`stock_transferir` <> 0 OR EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado`)) AND NOT EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_entrada' AND m.`referencia_id` = d.`producto_duplicado`);

UPDATE `productos` SET `estado` = 'inactivo' WHERE `id` IN (SELECT `producto_duplicado` FROM `catalogo_plantas_duplicados`);

DROP TEMPORARY TABLE IF EXISTS `catalogo_plantas_duplicados_generales`;
CREATE TEMPORARY TABLE `catalogo_plantas_duplicados_generales` (`producto_duplicado` INT UNSIGNED NOT NULL PRIMARY KEY, `producto_canonico` INT UNSIGNED NOT NULL, `stock_transferir` DECIMAL(12,3) NOT NULL) ENGINE=MEMORY;
INSERT INTO `catalogo_plantas_duplicados_generales` (`producto_duplicado`, `producto_canonico`, `stock_transferir`)
SELECT p.`id`, (SELECT q.`id` FROM `productos` q WHERE q.`tipo` = 'planta' AND q.`estado` = 'activo' AND q.`id` < p.`id` AND q.`categoria_id` <=> p.`categoria_id` AND q.`subcategoria_id` <=> p.`subcategoria_id` AND LOWER(TRIM(q.`nombre`)) = LOWER(TRIM(p.`nombre`)) ORDER BY q.`id` LIMIT 1), COALESCE((SELECT SUM(`cantidad`) FROM `movimientos_inventario` WHERE `producto_id` = p.`id`), 0)
FROM `productos` p
WHERE p.`tipo` = 'planta' AND p.`estado` = 'activo'
AND EXISTS (SELECT 1 FROM `productos` q WHERE q.`tipo` = 'planta' AND q.`estado` = 'activo' AND q.`id` < p.`id` AND q.`categoria_id` <=> p.`categoria_id` AND q.`subcategoria_id` <=> p.`subcategoria_id` AND LOWER(TRIM(q.`nombre`)) = LOWER(TRIM(p.`nombre`)));
INSERT INTO `movimientos_inventario` (`producto_id`, `usuario_id`, `tipo`, `cantidad`, `referencia_tipo`, `referencia_id`, `nota`)
SELECT d.`producto_duplicado`, COALESCE((SELECT `id` FROM `usuarios` WHERE `estado` = 'activo' ORDER BY `id` LIMIT 1), (SELECT `usuario_id` FROM `movimientos_inventario` WHERE `producto_id` = d.`producto_duplicado` ORDER BY `id` LIMIT 1)), 'ajuste', -d.`stock_transferir`, 'catalogo_merge_salida', d.`producto_duplicado`, 'Salida por consolidación de plantas duplicadas'
FROM `catalogo_plantas_duplicados_generales` d
WHERE d.`stock_transferir` <> 0 AND NOT EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado`);
UPDATE `catalogo_plantas_duplicados_generales` d SET d.`stock_transferir` = COALESCE((SELECT -m.`cantidad` FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado` ORDER BY m.`id` DESC LIMIT 1), d.`stock_transferir`);
INSERT INTO `movimientos_inventario` (`producto_id`, `usuario_id`, `tipo`, `cantidad`, `referencia_tipo`, `referencia_id`, `nota`)
SELECT d.`producto_canonico`, COALESCE((SELECT `id` FROM `usuarios` WHERE `estado` = 'activo' ORDER BY `id` LIMIT 1), (SELECT `usuario_id` FROM `movimientos_inventario` WHERE `producto_id` = d.`producto_duplicado` ORDER BY `id` LIMIT 1)), 'ajuste', d.`stock_transferir`, 'catalogo_merge_entrada', d.`producto_duplicado`, 'Entrada por consolidación de plantas duplicadas'
FROM `catalogo_plantas_duplicados_generales` d
WHERE (d.`stock_transferir` <> 0 OR EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_salida' AND m.`referencia_id` = d.`producto_duplicado`)) AND NOT EXISTS (SELECT 1 FROM `movimientos_inventario` m WHERE m.`referencia_tipo` = 'catalogo_merge_entrada' AND m.`referencia_id` = d.`producto_duplicado`);
UPDATE `productos` SET `estado` = 'inactivo' WHERE `id` IN (SELECT `producto_duplicado` FROM `catalogo_plantas_duplicados_generales`);

INSERT INTO `productos` (`categoria_id`, `subcategoria_id`, `nombre`, `nombre_cientifico`, `subcategoria`, `imagen_url`, `tipo`, `unidad`, `precio_venta`, `costo_referencia`, `estado`)
SELECT
    (SELECT `id` FROM `categorias` WHERE `nombre` = c.`categoria` AND `tipo` = 'planta' LIMIT 1),
    (SELECT `id_subcategoria` FROM `subcategorias` WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = c.`categoria` AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = c.`subcategoria` LIMIT 1),
    c.`nombre_planta`, '', c.`subcategoria`, '', 'planta', 'unidad', 0.00, 0.00, 'activo'
FROM `catalogo_plantas_oficial` c
WHERE NOT EXISTS (
    SELECT 1 FROM `productos` p
    WHERE p.`tipo` = 'planta' AND p.`estado` = 'activo'
        AND p.`categoria_id` = (SELECT `id` FROM `categorias` WHERE `nombre` = c.`categoria` AND `tipo` = 'planta' LIMIT 1)
        AND p.`subcategoria_id` = (SELECT `id_subcategoria` FROM `subcategorias` WHERE `id_categoria` = (SELECT `id` FROM `categorias` WHERE `nombre` = c.`categoria` AND `tipo` = 'planta' LIMIT 1) AND `nombre_subcategoria` = c.`subcategoria` LIMIT 1)
        AND p.`nombre` = c.`nombre_planta`
);

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'nombre_planta_activa') = 0, 'ALTER TABLE `productos` ADD COLUMN `nombre_planta_activa` VARCHAR(120) GENERATED ALWAYS AS (CASE WHEN `tipo` = ''planta'' AND `estado` = ''activo'' THEN LOWER(TRIM(`nombre`)) ELSE NULL END) STORED', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND INDEX_NAME = 'uq_productos_planta_clasificacion') = 0, 'ALTER TABLE `productos` ADD UNIQUE KEY `uq_productos_planta_clasificacion` (`categoria_id`, `subcategoria_id`, `nombre_planta_activa`)', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

DROP TEMPORARY TABLE `catalogo_plantas_oficial`;
DROP TEMPORARY TABLE `catalogo_plantas_mapeo`;
DROP TEMPORARY TABLE `catalogo_plantas_duplicados`;
DROP TEMPORARY TABLE `catalogo_plantas_duplicados_generales`;

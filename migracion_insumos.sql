-- Ejecutar en vivero_bugambilias. Crea solo categorías y subcategorías; no inserta insumos.
-- Los registros operativos permanecen en productos para conservar su integración con el inventario compartido.
-- Los insumos históricos sin esta clasificación se conservan y no aparecen hasta ser clasificados.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `categorias_insumos` (
    `id_categoria_insumo` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre_categoria` VARCHAR(80) NOT NULL,
    `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    PRIMARY KEY (`id_categoria_insumo`),
    UNIQUE KEY `uq_categorias_insumos_nombre` (`nombre_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subcategorias_insumos` (
    `id_subcategoria_insumo` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_categoria_insumo` INT UNSIGNED NOT NULL,
    `nombre_subcategoria` VARCHAR(100) NOT NULL,
    `estado` ENUM('activo','inactivo') NOT NULL DEFAULT 'activo',
    PRIMARY KEY (`id_subcategoria_insumo`),
    UNIQUE KEY `uq_subcategorias_insumos_categoria_nombre` (`id_categoria_insumo`,`nombre_subcategoria`),
    UNIQUE KEY `uq_subcategorias_insumos_id_categoria` (`id_subcategoria_insumo`,`id_categoria_insumo`),
    CONSTRAINT `fk_subcategorias_insumos_categoria` FOREIGN KEY (`id_categoria_insumo`) REFERENCES `categorias_insumos` (`id_categoria_insumo`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'categoria_insumo_id') = 0, 'ALTER TABLE `productos` ADD COLUMN `categoria_insumo_id` INT UNSIGNED NULL AFTER `categoria_id`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'subcategoria_insumo_id') = 0, 'ALTER TABLE `productos` ADD COLUMN `subcategoria_insumo_id` INT UNSIGNED NULL AFTER `categoria_insumo_id`', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'descripcion') = 0, CONCAT('ALTER TABLE `productos` ADD COLUMN `descripcion` VARCHAR(500) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `nombre`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'imagen_url') = 0, CONCAT('ALTER TABLE `productos` ADD COLUMN `imagen_url` VARCHAR(500) NOT NULL DEFAULT ', QUOTE(''), ' AFTER `descripcion`'), 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `categorias` (`nombre`,`tipo`) VALUES ('Sustratos y Tierras','insumo'),('Fertilizantes y Abonos','insumo');
INSERT IGNORE INTO `categorias_insumos` (`nombre_categoria`) VALUES ('Sustratos y Tierras'),('Fertilizantes y Abonos');
INSERT IGNORE INTO `subcategorias_insumos` (`id_categoria_insumo`,`nombre_subcategoria`)
SELECT `id_categoria_insumo`,'Tierras' FROM `categorias_insumos` WHERE `nombre_categoria` = 'Sustratos y Tierras' LIMIT 1;
INSERT IGNORE INTO `subcategorias_insumos` (`id_categoria_insumo`,`nombre_subcategoria`)
SELECT `id_categoria_insumo`,'Abonos' FROM `categorias_insumos` WHERE `nombre_categoria` = 'Fertilizantes y Abonos' LIMIT 1;

SET @ddl := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND CONSTRAINT_NAME = 'fk_productos_categoria_insumo') = 0, 'ALTER TABLE `productos` ADD CONSTRAINT `fk_productos_categoria_insumo` FOREIGN KEY (`categoria_insumo_id`) REFERENCES `categorias_insumos` (`id_categoria_insumo`) ON UPDATE CASCADE ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND CONSTRAINT_NAME = 'fk_productos_subcategoria_insumo_categoria') = 0, 'ALTER TABLE `productos` ADD CONSTRAINT `fk_productos_subcategoria_insumo_categoria` FOREIGN KEY (`subcategoria_insumo_id`,`categoria_insumo_id`) REFERENCES `subcategorias_insumos` (`id_subcategoria_insumo`,`id_categoria_insumo`) ON UPDATE CASCADE ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'nombre_insumo_activo') = 0, 'ALTER TABLE `productos` ADD COLUMN `nombre_insumo_activo` VARCHAR(120) GENERATED ALWAYS AS (CASE WHEN `tipo` = ''insumo'' AND `estado` = ''activo'' THEN LOWER(TRIM(`nombre`)) ELSE NULL END) STORED', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @ddl := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'productos' AND INDEX_NAME = 'uq_productos_insumo_clasificacion') = 0, 'ALTER TABLE `productos` ADD UNIQUE KEY `uq_productos_insumo_clasificacion` (`categoria_insumo_id`,`subcategoria_insumo_id`,`nombre_insumo_activo`)', 'SELECT 1');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

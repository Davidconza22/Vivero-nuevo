-- Agrega datos opcionales de contacto al perfil sin modificar usuarios existentes.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

SELECT COUNT(*) INTO @col_telefono FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'telefono';
SET @ddl_telefono = IF(@col_telefono = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `telefono` VARCHAR(30) NULL AFTER `cedula`',
    'SELECT 1');
PREPARE stmt_telefono FROM @ddl_telefono;
EXECUTE stmt_telefono;
DEALLOCATE PREPARE stmt_telefono;

SELECT COUNT(*) INTO @col_direccion FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'direccion';
SET @ddl_direccion = IF(@col_direccion = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `direccion` VARCHAR(255) NULL AFTER `telefono`',
    'SELECT 1');
PREPARE stmt_direccion FROM @ddl_direccion;
EXECUTE stmt_direccion;
DEALLOCATE PREPARE stmt_direccion;

-- Agrega apellidos para usuarios/clientes y cedula para clientes.
-- Conserva los nombres existentes y permite varios registros historicos sin cedula.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

SELECT COUNT(*) INTO @col_usuarios_apellido
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'apellido';
SET @ddl_usuarios_apellido = IF(@col_usuarios_apellido = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `apellido` VARCHAR(120) NOT NULL DEFAULT '''' AFTER `nombre`',
    'SELECT 1');
PREPARE stmt_usuarios_apellido FROM @ddl_usuarios_apellido;
EXECUTE stmt_usuarios_apellido;
DEALLOCATE PREPARE stmt_usuarios_apellido;

SELECT COUNT(*) INTO @col_clientes_apellido
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'apellido';
SET @ddl_clientes_apellido = IF(@col_clientes_apellido = 0,
    'ALTER TABLE `clientes` ADD COLUMN `apellido` VARCHAR(120) NOT NULL DEFAULT '''' AFTER `nombre`',
    'SELECT 1');
PREPARE stmt_clientes_apellido FROM @ddl_clientes_apellido;
EXECUTE stmt_clientes_apellido;
DEALLOCATE PREPARE stmt_clientes_apellido;

SELECT COUNT(*) INTO @col_clientes_cedula
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'cedula';
SET @ddl_clientes_cedula = IF(@col_clientes_cedula = 0,
    'ALTER TABLE `clientes` ADD COLUMN `cedula` VARCHAR(10) NULL AFTER `apellido`',
    'SELECT 1');
PREPARE stmt_clientes_cedula FROM @ddl_clientes_cedula;
EXECUTE stmt_clientes_cedula;
DEALLOCATE PREPARE stmt_clientes_cedula;

SELECT COUNT(*) INTO @idx_clientes_cedula
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND INDEX_NAME = 'uq_clientes_cedula';
SET @ddl_idx_clientes_cedula = IF(@idx_clientes_cedula = 0,
    'ALTER TABLE `clientes` ADD UNIQUE KEY `uq_clientes_cedula` (`cedula`)',
    'SELECT 1');
PREPARE stmt_idx_clientes_cedula FROM @ddl_idx_clientes_cedula;
EXECUTE stmt_idx_clientes_cedula;
DEALLOCATE PREPARE stmt_idx_clientes_cedula;

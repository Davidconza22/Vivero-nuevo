-- Códigos de recuperación de un solo uso, almacenados como hash y limitados a 5 minutos.
-- Ejecutar sobre vivero_bugambilias antes de habilitar el formulario de recuperación.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `tokens_recuperacion` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `expira_en` DATETIME NOT NULL,
    `usado_en` DATETIME DEFAULT NULL,
    `intentos` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_tokens_recuperacion_hash` (`token_hash`),
    KEY `idx_tokens_recuperacion_usuario_expira` (`usuario_id`, `expira_en`),
    CONSTRAINT `fk_tokens_recuperacion_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @ddl := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tokens_recuperacion'
       AND COLUMN_NAME = 'token_hash' AND DATA_TYPE = 'varchar'
       AND CHARACTER_MAXIMUM_LENGTH = 255) = 0,
    'ALTER TABLE `tokens_recuperacion` MODIFY COLUMN `token_hash` VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',
    'SELECT 1'
);
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ddl := IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tokens_recuperacion'
       AND COLUMN_NAME = 'intentos') = 0,
    'ALTER TABLE `tokens_recuperacion` ADD COLUMN `intentos` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `usado_en`',
    'SELECT 1'
);
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

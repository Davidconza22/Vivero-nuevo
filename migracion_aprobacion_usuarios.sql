-- Agrega aprobación de cuentas y notificaciones sin alterar usuarios existentes.
-- Las cuentas existentes quedan aprobadas por el valor predeterminado; las nuevas solicitudes se insertan como pendientes.
USE `vivero_bugambilias`;
SET NAMES utf8mb4;

ALTER TABLE `usuarios` MODIFY COLUMN `rol_id` INT UNSIGNED NULL;

SELECT COUNT(*) INTO @col_estado_aprobacion FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'estado_aprobacion';
SET @ddl_estado_aprobacion = IF(@col_estado_aprobacion = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `estado_aprobacion` ENUM(\'pendiente\', \'aprobado\', \'rechazado\') NOT NULL DEFAULT \'aprobado\' AFTER `estado`',
    'SELECT 1');
PREPARE stmt_estado_aprobacion FROM @ddl_estado_aprobacion;
EXECUTE stmt_estado_aprobacion;
DEALLOCATE PREPARE stmt_estado_aprobacion;

SELECT COUNT(*) INTO @col_foto_perfil FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_perfil_url';
SET @ddl_foto_perfil = IF(@col_foto_perfil = 0,
    'ALTER TABLE `usuarios` ADD COLUMN `foto_perfil_url` VARCHAR(500) DEFAULT NULL AFTER `estado_aprobacion`',
    'SELECT 1');
PREPARE stmt_foto_perfil FROM @ddl_foto_perfil;
EXECUTE stmt_foto_perfil;
DEALLOCATE PREPARE stmt_foto_perfil;

CREATE TABLE IF NOT EXISTS `notificaciones` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `usuario_id` INT UNSIGNED NOT NULL,
    `tipo` VARCHAR(40) NOT NULL,
    `mensaje` VARCHAR(180) NOT NULL,
    `leida` TINYINT(1) NOT NULL DEFAULT 0,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `resuelta_en` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_notificaciones_usuario_tipo` (`usuario_id`, `tipo`),
    KEY `idx_notificaciones_tipo_leida` (`tipo`, `leida`),
    CONSTRAINT `fk_notificaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

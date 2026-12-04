-- Permisos de módulos operativos por usuario.
-- Ejecutar después de migracion_usuarios_roles.sql sobre vivero_bugambilias.

USE `vivero_bugambilias`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `usuario_modulos` (
    `usuario_id` INT UNSIGNED NOT NULL,
    `modulo` VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `habilitado` TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`usuario_id`, `modulo`),
    KEY `idx_usuario_modulos_modulo` (`modulo`),
    CONSTRAINT `fk_usuario_modulos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `usuario_modulos` (`usuario_id`, `modulo`, `habilitado`)
SELECT `u`.`id`, `m`.`modulo`, 1
FROM `usuarios` AS `u`
INNER JOIN `roles` AS `r` ON `r`.`id` = `u`.`rol_id`
CROSS JOIN (
    SELECT 'clientes' AS `modulo`
    UNION ALL SELECT 'plantas'
    UNION ALL SELECT 'insumos'
    UNION ALL SELECT 'produccion'
    UNION ALL SELECT 'proveedores'
    UNION ALL SELECT 'compras'
) AS `m`
WHERE `r`.`nombre` = 'Empleado'
  AND `u`.`estado` = 'activo'
  AND `u`.`estado_aprobacion` = 'aprobado';

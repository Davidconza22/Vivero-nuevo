-- Migracion incremental para el sistema actual.
-- Agrega roles y usuarios a vivero_bugambilias sin modificar clientes.
-- Compatible con MariaDB 10.4 / MySQL.

USE `vivero_bugambilias`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(40) NOT NULL,
    `descripcion` VARCHAR(150) DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_roles_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `roles` (`nombre`, `descripcion`) VALUES
    ('Administrador', 'Acceso completo al sistema'),
    ('Empleado', 'Acceso operativo al sistema');

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre` VARCHAR(120) NOT NULL,
    `apellido` VARCHAR(120) NOT NULL DEFAULT '',
    `cedula` VARCHAR(10) DEFAULT NULL,
    `correo` VARCHAR(190) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol_id` INT UNSIGNED NULL,
    `estado` ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    `estado_aprobacion` ENUM('pendiente', 'aprobado', 'rechazado') NOT NULL DEFAULT 'aprobado',
    `foto_perfil_url` VARCHAR(500) DEFAULT NULL,
    `creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_usuarios_cedula` (`cedula`),
    UNIQUE KEY `uq_usuarios_correo` (`correo`),
    KEY `idx_usuarios_rol_id` (`rol_id`),
    CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

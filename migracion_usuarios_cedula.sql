-- Migracion aditiva para habilitar el acceso de usuarios por cedula.
-- Ejecutar una sola vez en las instalaciones existentes, despues de respaldar la BD.
-- No elimina ni modifica los datos existentes. Los usuarios antiguos quedan con cedula NULL
-- hasta que se les asigne su numero desde usuarios.php o mediante UPDATE.

USE `vivero_bugambilias`;
SET NAMES utf8mb4;

ALTER TABLE `usuarios`
    ADD COLUMN `cedula` VARCHAR(10) DEFAULT NULL AFTER `nombre`,
    ADD UNIQUE KEY `uq_usuarios_cedula` (`cedula`);

-- Antes de iniciar sesion por cedula, asigna a cada cuenta existente su numero unico:
-- UPDATE `usuarios` SET `cedula` = '0912345678' WHERE `id` = 1;

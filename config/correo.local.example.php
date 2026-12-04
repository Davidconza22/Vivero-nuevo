<?php
// Copia este archivo como config/correo.local.php y completa los datos.
// correo.local.php no se sube a git porque contiene la contraseña del correo.
//
// Gmail: activa la verificación en dos pasos y crea una "contraseña de aplicación"
// en https://myaccount.google.com/apppasswords (16 letras). No uses tu contraseña normal.
return [
    'host' => 'smtp.gmail.com',
    'port' => '587',
    'encryption' => 'tls',
    'username' => 'tucorreo@gmail.com',
    'password' => 'xxxx xxxx xxxx xxxx',
    'from' => 'tucorreo@gmail.com',
    'from_name' => 'Vivero Bugambilias',
];

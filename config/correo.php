<?php

function configuracion_correo_recuperacion()
{
    $configuracion = [
        'host' => trim((string) getenv('VIVERO_SMTP_HOST')),
        'port' => trim((string) getenv('VIVERO_SMTP_PORT')),
        'username' => trim((string) getenv('VIVERO_SMTP_USER')),
        'password' => (string) getenv('VIVERO_SMTP_PASSWORD'),
        'encryption' => strtolower(trim((string) getenv('VIVERO_SMTP_ENCRYPTION'))),
        'from' => trim((string) getenv('VIVERO_MAIL_FROM')),
        'from_name' => trim((string) getenv('VIVERO_MAIL_FROM_NAME')) ?: 'Vivero Bugambilias',
    ];

    foreach ($configuracion as $valor) {
        if ($valor === '') {
            throw new RuntimeException('Falta una variable de configuración SMTP.');
        }
    }

    if (!ctype_digit($configuracion['port'])
        || (int) $configuracion['port'] < 1
        || (int) $configuracion['port'] > 65535
        || !in_array($configuracion['encryption'], ['tls', 'ssl'], true)
        || !filter_var($configuracion['from'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('La configuración SMTP no es válida.');
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        $directorioFuente = __DIR__ . '/../vendor/phpmailer/phpmailer/src/';
        foreach (['Exception.php', 'SMTP.php', 'PHPMailer.php'] as $archivo) {
            $rutaArchivo = $directorioFuente . $archivo;
            if (!is_file($rutaArchivo)) {
                throw new RuntimeException('No está instalado PHPMailer. Ejecuta composer install o instala la carpeta src en vendor/phpmailer/phpmailer.');
            }
            require_once $rutaArchivo;
        }
    }

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        throw new RuntimeException('PHPMailer no está disponible en el autoloader o en vendor/phpmailer/phpmailer/src.');
    }

    return $configuracion;
}

function enviar_correo_recuperacion($configuracion, $destinatario, $asunto, $cuerpo)
{
    $correo = new \PHPMailer\PHPMailer\PHPMailer(true);
    $correo->isSMTP();
    $correo->Host = $configuracion['host'];
    $correo->SMTPAuth = true;
    $correo->Username = $configuracion['username'];
    $correo->Password = $configuracion['password'];
    $correo->Port = (int) $configuracion['port'];
    $correo->SMTPSecure = $configuracion['encryption'] === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $correo->CharSet = 'UTF-8';
    $correo->setFrom($configuracion['from'], $configuracion['from_name']);
    $correo->addAddress($destinatario);
    $correo->Subject = $asunto;
    $correo->Body = $cuerpo;
    $correo->isHTML(false);
    $correo->send();
}

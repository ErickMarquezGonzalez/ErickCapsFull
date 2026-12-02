<?php

require_once __DIR__ . '/../lib/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function enviar_correo(string $para, string $asunto, string $html): bool
{
    try {
        $correo = new PHPMailer(true);
        $correo->isSMTP();
        $correo->Host = SMTP_HOST;
        $correo->Port = SMTP_PUERTO;
        $correo->SMTPAuth = true;
        $correo->Username = SMTP_USUARIO;
        $correo->Password = SMTP_CLAVE;
        $correo->SMTPSecure = SMTP_PUERTO === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $correo->Timeout = 10;
        $correo->CharSet = 'UTF-8';
        $correo->setFrom(SMTP_REMITENTE, SMTP_NOMBRE);
        $correo->addAddress($para);
        $correo->isHTML(true);
        $correo->Subject = $asunto;
        $correo->Body = $html;
        $correo->AltBody = strip_tags($html);
        $correo->send();
        return true;
    } catch (Throwable $e) {
        registrar_error('Correo a ' . $para . ' falló: ' . $e->getMessage());
        return false;
    }
}

function avisar_inicio_sesion(string $correo, string $nombre): bool
{
    $navegador = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'desconocido'), 0, 150);
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $html = '<div style="font-family:Arial,sans-serif;background:#0b0b0b;color:#f4f2ee;padding:32px">'
        . '<h1 style="font-size:24px">ERICK CAP’S</h1>'
        . '<p>Hola, ' . e($nombre) . '.</p>'
        . '<p>Se inició sesión en tu cuenta el <strong>' . date('d/m/Y') . '</strong> a las <strong>' . date('H:i') . '</strong>.</p>'
        . '<p style="color:#b8b5af">Navegador: ' . e($navegador) . '<br>IP: ' . e($ip) . '</p>'
        . '<p>Si no fuiste tú, cambia tu contraseña de inmediato.</p></div>';
    return enviar_correo($correo, "Nuevo inicio de sesión en Erick Cap's", $html);
}

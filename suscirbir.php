<?php
require_once __DIR__ . '/includes/funciones.php';

if (!es_post()) {
    redirigir('index.php#ofertas');
}
csrf_verificar();

$correo = mb_strtolower(campo('correo'));

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 254) {
    aviso('error', 'Escribe un correo válido para suscribirte.');
    redirigir('index.php#ofertas');
}

try {
    $existe = consulta('SELECT 1 FROM suscriptores WHERE correo = ?', [$correo])->fetchColumn();
    if ($existe) {
        aviso('info', 'Ya estabas suscrito. ¡Gracias por seguir con nosotros!');
    } else {
        consulta('INSERT INTO suscriptores (correo) VALUES (?)', [$correo]);
        aviso('exito', '¡Listo! Te avisaremos de lanzamientos y ofertas.');
    }
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1062) {
        aviso('info', 'Ya estabas suscrito. ¡Gracias por seguir con nosotros!');
    } else {
        registrar_error('suscribir: ' . $e->getMessage());
        aviso('error', 'No pudimos suscribirte. Inténtalo de nuevo en un momento.');
    }
}

redirigir('index.php#ofertas');

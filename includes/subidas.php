<?php

const SUBIDAS_CARPETA = 'img/productos/subidas';
const SUBIDAS_MAX_BYTES = 2 * 1024 * 1024;
const SUBIDAS_TIPOS = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

function guardar_imagen(array $archivo): string
{
    $error = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('La imagen pesa más de 2 MB.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir la imagen. Inténtalo de nuevo.');
    }

    $temporal = (string) ($archivo['tmp_name'] ?? '');
    $tamano = (int) ($archivo['size'] ?? 0);
    if ($temporal === '' || !is_file($temporal)) {
        throw new RuntimeException('No se pudo subir la imagen. Inténtalo de nuevo.');
    }
    if ($tamano > SUBIDAS_MAX_BYTES || filesize($temporal) > SUBIDAS_MAX_BYTES) {
        throw new RuntimeException('La imagen pesa más de 2 MB.');
    }

    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($temporal);
    if (!isset(SUBIDAS_TIPOS[$tipo])) {
        throw new RuntimeException('Formato no permitido. Usa JPG, PNG o WebP.');
    }

    $carpeta = __DIR__ . '/../' . SUBIDAS_CARPETA;
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }

    $nombre = bin2hex(random_bytes(16)) . '.' . SUBIDAS_TIPOS[$tipo];
    if (!move_uploaded_file($temporal, $carpeta . '/' . $nombre)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }
    return SUBIDAS_CARPETA . '/' . $nombre;
}

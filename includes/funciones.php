<?php

require_once __DIR__ . '/db.php';

date_default_timezone_set(ZONA_HORARIA);

//Sesion segura
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => str_starts_with(URL_BASE, 'https://'),
    ]);
    session_name('erickcaps');
    session_start();
}

require_once __DIR__ . '/sesion.php';

//Escapar
function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

//Formato de dinero
function dinero(float|int|string $monto): string
{
    return '$' . number_format((float) $monto, 2) . ' MXN';
}

//Formato de fecha
function fecha(?string $fecha): string
{
    return $fecha ? date('d/m/Y H:i', strtotime($fecha)) : '';
}

//Url limpia
function url(string $ruta = ''): string
{
    return URL_BASE . ltrim($ruta, '/');
}

//Redirigir
function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

function es_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

//Peticion de JavaScript
function quiere_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

//Responder JSON
function responder_json(array $datos, int $codigo = 200): never
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

//Limpiar campo string
function campo(string $nombre, string $origen = 'post'): string
{
    $datos = $origen === 'get' ? $_GET : $_POST;
    return trim((string) ($datos[$nombre] ?? ''));
}

//Limpiar campo string
function entero(string $nombre, string $origen = 'get'): int
{
    $datos = $origen === 'get' ? $_GET : $_POST;
    return (int) ($datos[$nombre] ?? 0);
}

// ---- CSRF ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}


function csrf_verificar(): void
{
    $enviado = (string) ($_POST['csrf'] ?? '');
    if ($enviado === '' || !hash_equals(csrf_token(), $enviado)) {
        http_response_code(400);
        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }
}

// ---- Avisos (mensajes que se muestran una vez) --------------------------

/** $tipo: 'exito' | 'error' | 'info' */
function aviso(string $tipo, string $texto): void
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'texto' => $texto];
}

function mostrar_avisos(): string
{
    $html = '';
    foreach ($_SESSION['avisos'] ?? [] as $a) {
        $html .= '<p class="aviso aviso-' . e($a['tipo']) . '" role="status">' . e($a['texto']) . '</p>';
    }
    unset($_SESSION['avisos']);
    return $html;
}

// ---- Configuración guardada en la BD -------------------------------------

function config_valor(string $clave, string $por_defecto = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = consulta('SELECT clave, valor FROM configuracion')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$clave] ?? $por_defecto;
}

/** Responde 404 con la página de error del sitio. */
function no_encontrado(): never
{
    http_response_code(404);
    $titulo = 'No encontrado';
    require __DIR__ . '/encabezado.php';
    echo '<main><div class="contenedor seccion centrado"><p class="etiqueta">Error 404</p><h1>No encontramos esa página</h1>'
        . '<p class="texto-gris">Puede que el producto ya no esté disponible.</p>'
        . '<div class="botones" style="justify-content:center"><a class="boton" href="' . e(url('catalogo.php')) . '">Ir al catálogo</a></div></div></main>';
    require __DIR__ . '/pie.php';
    exit;
}

/** Registra un error interno sin mostrarlo al usuario. */
function registrar_error(string $mensaje): void
{
    $carpeta = __DIR__ . '/../registros';
    if (!is_dir($carpeta)) {
        @mkdir($carpeta, 0775, true);
    }
    @file_put_contents($carpeta . '/errores.log', '[' . date('Y-m-d H:i:s') . "] $mensaje\n", FILE_APPEND);
}

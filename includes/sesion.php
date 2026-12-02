<?php

function cliente_actual(): ?array
{
    return $_SESSION['cliente'] ?? null;
}

function empleado_actual(): ?array
{
    return $_SESSION['empleado'] ?? null;
}

//Verificar cliente
function requiere_cliente(): array
{
    $cliente = cliente_actual();
    if ($cliente === null) {
        $volver = basename($_SERVER['SCRIPT_NAME']) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        aviso('info', 'Inicia sesión para continuar.');
        redirigir('login.php?volver=' . urlencode($volver));
    }
    return $cliente;
}

//Verificar empleado
function requiere_empleado(): array
{
    $empleado = empleado_actual();
    if ($empleado === null) {
        redirigir('admin/login.php');
    }
    return $empleado;
}

//Verificar gerente
function requiere_gerente(): array
{
    $empleado = requiere_empleado();
    if ($empleado['puesto'] !== 'Gerente') {
        aviso('error', 'Solo la gerencia puede entrar a esa sección.');
        redirigir('admin/index.php');
    }
    return $empleado;
}

//Inicio de sesion segura
function iniciar_sesion(string $tipo, array $datos): void
{
    session_regenerate_id(true);
    $_SESSION[$tipo] = $datos;
}

//Cerrar sesion
function cerrar_sesion(string $tipo): void
{
    unset($_SESSION[$tipo]);
    session_regenerate_id(true);
}

//Solo volver al sitio
function ruta_segura(string $ruta, string $por_defecto): string
{
    if ($ruta !== '' && preg_match('#^[a-z][a-z0-9_\-]*\.php(\?[^\s:]*)?$#i', $ruta) && !str_contains($ruta, '//')) {
        return $ruta;
    }
    return $por_defecto;
}

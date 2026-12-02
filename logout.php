<?php
require_once __DIR__ . '/includes/funciones.php';

if (!es_post()) {
    redirigir(cliente_actual() ? 'cuenta.php' : 'index.php');
}

csrf_verificar();
cerrar_sesion('cliente');
aviso('info', 'Cerraste sesión. ¡Vuelve pronto!');
redirigir('index.php');

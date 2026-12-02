<?php
require_once __DIR__ . '/../includes/funciones.php';

if (es_post()) {
    csrf_verificar();
    cerrar_sesion('empleado');
    aviso('info', 'Cerraste sesión del panel.');
}
redirigir('admin/login.php');

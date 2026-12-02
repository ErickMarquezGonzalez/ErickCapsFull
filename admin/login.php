<?php
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/correo.php';

if (empleado_actual()) {
    redirigir('admin/index.php');
}

$error = '';
$correo = '';

if (es_post()) {
    csrf_verificar();
    $correo = strtolower(campo('correo'));
    $clave = (string) ($_POST['contrasena'] ?? '');

    $empleado = consulta(
        'SELECT id_empleado, nombre, apellido_paterno, correo, puesto, contrasena_hash FROM empleados WHERE correo = ? AND activo = 1',
        [$correo]
    )->fetch();

    if ($empleado && password_verify($clave, $empleado['contrasena_hash'])) {
        iniciar_sesion('empleado', [
            'id_empleado' => (int) $empleado['id_empleado'],
            'nombre' => $empleado['nombre'] . ' ' . $empleado['apellido_paterno'],
            'puesto' => $empleado['puesto'],
        ]);
        avisar_inicio_sesion($empleado['correo'], $empleado['nombre']);
        aviso('exito', 'Bienvenido(a), ' . $empleado['nombre'] . '.');
        redirigir('admin/index.php');
    }
    $error = 'Correo o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title>Entrar al panel · Erick Cap's</title>
  <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
  <link href="https://fonts.googleapis.com/css2?family=Abhaya+Libre:wght@800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<?php foreach (['base', 'botones', 'formularios', 'utilidades', 'tienda', 'admin'] as $hoja): ?>
  <link rel="stylesheet" href="<?= e(url("css/$hoja.css")) ?>">
<?php endforeach; ?>
</head>
<body class="panel-cuerpo">
  <main class="login-panel">
    <div class="tarjeta formulario-angosto" style="width:100%">
      <a href="<?= e(url('index.php')) ?>" class="logo">ERICK CAP’S</a>
      <p class="etiqueta" style="margin-top:16px">Panel de administración</p>
      <h1 style="font-size:36px;margin-bottom:20px">Acceso de empleados</h1>
<?= mostrar_avisos() ?>
<?php if ($error): ?>
      <p class="aviso aviso-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
      <form method="post">
        <?= csrf_campo() ?>
        <div class="campo">
          <label for="correo">Correo</label>
          <input type="email" id="correo" name="correo" value="<?= e($correo) ?>" autocomplete="username" required>
        </div>
        <div class="campo">
          <label for="contrasena">Contraseña</label>
          <input type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
        </div>
        <button type="submit" class="boton boton-ancho">Entrar</button>
      </form>
    </div>
  </main>
</body>
</html>

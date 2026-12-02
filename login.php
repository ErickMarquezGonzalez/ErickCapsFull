<?php
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/correo.php';

if (cliente_actual()) {
    redirigir('cuenta.php');
}

$error = '';
$correo = '';
$volver = ruta_segura(campo('volver', 'get'), '');

if (es_post()) {
    csrf_verificar();
    $correo = strtolower(campo('correo'));
    $clave = (string) ($_POST['contrasena'] ?? '');
    $volver = ruta_segura(campo('volver'), '');

    $cliente = consulta(
        'SELECT id_cliente, nombre, correo, contrasena_hash FROM clientes WHERE correo = ?',
        [$correo]
    )->fetch();

    if ($cliente && password_verify($clave, $cliente['contrasena_hash'])) {
        iniciar_sesion('cliente', ['id_cliente' => (int) $cliente['id_cliente'], 'nombre' => $cliente['nombre']]);
        try {
            avisar_inicio_sesion($cliente['correo'], $cliente['nombre']);
        } catch (Throwable $e) {
            // Si el correo falla, el inicio de sesión sigue igual.
            registrar_error('Aviso de inicio de sesión: ' . $e->getMessage());
        }
        aviso('exito', 'Bienvenido(a), ' . $cliente['nombre'] . '.');
        redirigir(ruta_segura($volver, 'cuenta.php'));
    }
    $error = 'Correo o contraseña incorrectos.';
}

$titulo = 'Entrar';
$menu_activo = 'cuenta';
$css = ['cuenta'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="contenedor seccion">
      <div class="tarjeta formulario-angosto">
        <p class="etiqueta">Mi cuenta</p>
        <h1 class="titulo-cuenta">Entrar</h1>
<?php if ($error): ?>
        <p class="aviso aviso-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
        <form method="post" action="<?= e(url('login.php')) ?>">
          <?= csrf_campo() ?>
          <input type="hidden" name="volver" value="<?= e($volver) ?>">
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
        <p class="pie-formulario">¿Todavía no tienes cuenta? <a class="enlace-acento" href="<?= e(url('registro.php')) ?>">Regístrate</a></p>
        <p class="pie-formulario discreto"><a href="<?= e(url('admin/login.php')) ?>">¿Eres empleado?</a></p>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

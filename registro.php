<?php
require_once __DIR__ . '/includes/funciones.php';

if (cliente_actual()) {
    redirigir('cuenta.php');
}

$datos = [
    'nombre' => '', 'apellido_paterno' => '', 'apellido_materno' => '',
    'correo' => '', 'telefono' => '',
];
$errores = [];

if (es_post()) {
    csrf_verificar();
    foreach ($datos as $nombre => $_) {
        $datos[$nombre] = campo($nombre);
    }
    $datos['correo'] = strtolower($datos['correo']);
    $clave = (string) ($_POST['contrasena'] ?? '');
    $clave2 = (string) ($_POST['contrasena2'] ?? '');

    if ($datos['nombre'] === '' || mb_strlen($datos['nombre']) > 100) {
        $errores['nombre'] = 'Escribe tu nombre.';
    }
    if ($datos['apellido_paterno'] === '' || mb_strlen($datos['apellido_paterno']) > 50) {
        $errores['apellido_paterno'] = 'Escribe tu apellido paterno.';
    }
    if (mb_strlen($datos['apellido_materno']) > 50) {
        $errores['apellido_materno'] = 'El apellido es demasiado largo.';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || strlen($datos['correo']) > 254) {
        $errores['correo'] = 'Escribe un correo válido.';
    }
    if (!preg_match('/^[0-9 +()\-]{7,15}$/', $datos['telefono'])) {
        $errores['telefono'] = 'Escribe un teléfono válido (solo números, de 7 a 15 caracteres).';
    }
    if (strlen($clave) < 8) {
        $errores['contrasena'] = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($clave !== $clave2) {
        $errores['contrasena2'] = 'Las contraseñas no coinciden.';
    }
    if (!isset($errores['correo']) && consulta('SELECT 1 FROM clientes WHERE correo = ?', [$datos['correo']])->fetchColumn()) {
        $errores['correo'] = 'Ese correo ya tiene una cuenta. ¿Quieres entrar?';
    }

    if (!$errores) {
        try {
            $fila = llamar('sp_registrar_cliente', [
                $datos['nombre'], $datos['apellido_paterno'], $datos['apellido_materno'],
                $datos['correo'], $datos['telefono'], password_hash($clave, PASSWORD_DEFAULT),
            ]);
            iniciar_sesion('cliente', ['id_cliente' => (int) $fila[0]['id_cliente'], 'nombre' => $datos['nombre']]);
            aviso('exito', '¡Bienvenido(a) a Erick Cap’s, ' . $datos['nombre'] . '! Tu cuenta está lista.');
            redirigir('cuenta.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {
                $errores['correo'] = 'Ese correo ya tiene una cuenta. ¿Quieres entrar?';
            } else {
                registrar_error('Registro de cliente: ' . $e->getMessage());
                $errores['general'] = 'No pudimos crear tu cuenta. Inténtalo de nuevo en un momento.';
            }
        }
    }
}

function error_de(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error-campo">' . e($errores[$campo]) . '</p>' : '';
}

$titulo = 'Crear cuenta';
$menu_activo = 'cuenta';
$css = ['cuenta'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="contenedor seccion">
      <div class="tarjeta formulario-angosto">
        <p class="etiqueta">Mi cuenta</p>
        <h1 class="titulo-cuenta">Crear cuenta</h1>
<?php if (isset($errores['general'])): ?>
        <p class="aviso aviso-error" role="alert"><?= e($errores['general']) ?></p>
<?php endif; ?>
        <form method="post" action="<?= e(url('registro.php')) ?>" novalidate>
          <?= csrf_campo() ?>
          <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" maxlength="100" autocomplete="given-name" required>
            <?= error_de($errores, 'nombre') ?>
          </div>
          <div class="campos-dos">
            <div class="campo">
              <label for="apellido_paterno">Apellido paterno</label>
              <input type="text" id="apellido_paterno" name="apellido_paterno" value="<?= e($datos['apellido_paterno']) ?>" maxlength="50" autocomplete="family-name" required>
              <?= error_de($errores, 'apellido_paterno') ?>
            </div>
            <div class="campo">
              <label for="apellido_materno">Apellido materno</label>
              <input type="text" id="apellido_materno" name="apellido_materno" value="<?= e($datos['apellido_materno']) ?>" maxlength="50">
              <?= error_de($errores, 'apellido_materno') ?>
            </div>
          </div>
          <div class="campo">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" value="<?= e($datos['correo']) ?>" maxlength="254" autocomplete="email" required>
            <?= error_de($errores, 'correo') ?>
          </div>
          <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono" value="<?= e($datos['telefono']) ?>" maxlength="15" autocomplete="tel" required>
            <?= error_de($errores, 'telefono') ?>
          </div>
          <div class="campo">
            <label for="contrasena">Contraseña <span class="texto-gris">(mínimo 8 caracteres)</span></label>
            <input type="password" id="contrasena" name="contrasena" minlength="8" autocomplete="new-password" required>
            <?= error_de($errores, 'contrasena') ?>
          </div>
          <div class="campo">
            <label for="contrasena2">Repite la contraseña</label>
            <input type="password" id="contrasena2" name="contrasena2" minlength="8" autocomplete="new-password" required>
            <?= error_de($errores, 'contrasena2') ?>
          </div>
          <button type="submit" class="boton boton-ancho">Crear cuenta</button>
        </form>
        <p class="pie-formulario">¿Ya tienes cuenta? <a class="enlace-acento" href="<?= e(url('login.php')) ?>">Entra aquí</a></p>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

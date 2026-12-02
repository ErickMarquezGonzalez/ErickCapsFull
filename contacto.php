<?php
require_once __DIR__ . '/includes/funciones.php';

$cliente = cliente_actual();
$datos = ['nombre' => '', 'correo' => '', 'id_venta' => '', 'mensaje' => ''];
$errores = [];

if ($cliente) {
    $fila = consulta('SELECT nombre, apellido_paterno, correo FROM clientes WHERE id_cliente = ?', [$cliente['id_cliente']])->fetch();
    if ($fila) {
        $datos['nombre'] = $fila['nombre'] . ' ' . $fila['apellido_paterno'];
        $datos['correo'] = $fila['correo'];
    }
}

if (es_post()) {
    csrf_verificar();
    foreach (array_keys($datos) as $clave) {
        $datos[$clave] = campo($clave);
    }

    if ($datos['nombre'] === '') {
        $errores['nombre'] = 'Escribe tu nombre.';
    } elseif (mb_strlen($datos['nombre']) > 100) {
        $errores['nombre'] = 'El nombre es muy largo (máximo 100 caracteres).';
    }
    if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($datos['correo']) > 254) {
        $errores['correo'] = 'Escribe un correo válido.';
    }
    if ($datos['id_venta'] !== '' && !preg_match('/^[1-9][0-9]{0,9}$/', $datos['id_venta'])) {
        $errores['id_venta'] = 'El número de pedido solo lleva números.';
    }
    if ($datos['mensaje'] === '') {
        $errores['mensaje'] = 'Escribe tu mensaje.';
    } elseif (mb_strlen($datos['mensaje']) > 2000) {
        $errores['mensaje'] = 'El mensaje es muy largo (máximo 2000 caracteres).';
    }

    if (!$errores) {
        try {
            consulta(
                'INSERT INTO mensajes (nombre, correo, id_venta, mensaje) VALUES (?, ?, ?, ?)',
                [$datos['nombre'], $datos['correo'], $datos['id_venta'] === '' ? null : (int) $datos['id_venta'], $datos['mensaje']]
            );
            aviso('exito', 'Mensaje enviado. Te responderemos pronto.');
            redirigir('contacto.php');
        } catch (PDOException $e) {
            registrar_error('contacto: ' . $e->getMessage());
            aviso('error', 'No pudimos enviar tu mensaje. Inténtalo de nuevo en un momento.');
        }
    }
}

$correo_soporte = config_valor('correo_soporte');
$telefono = config_valor('telefono');

$error = fn(string $campo) => isset($errores[$campo]) ? '<p class="error-campo" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>' : '';
$invalido = fn(string $campo) => isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . e($campo) . '"' : '';

$titulo = 'Contacto';
$menu_activo = 'contacto';
$css = ['encabezado-pagina', 'contacto'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <div class="contenedor">

      <div class="encabezado-pagina centrado">
        <p class="etiqueta">Soporte</p>
        <h1>Contáctanos</h1>
        <p class="texto-gris">¿Quieres hacer un pedido o tienes dudas? Escríbenos y te respondemos.</p>
      </div>

      <div class="contacto">

        <section class="panel">
          <h2>Estamos para ayudarte</h2>
          <p class="texto-gris">Cuéntanos qué modelo, color y talla te interesa. Si ya compraste, incluye tu número de pedido.</p>
          <ul class="datos-contacto">
<?php if ($correo_soporte !== ''): ?>
            <li>
              <img src="<?= e(url('img/icono-correo.svg')) ?>" alt="" width="24" height="24">
              <a href="mailto:<?= e($correo_soporte) ?>"><?= e($correo_soporte) ?></a>
            </li>
<?php endif; ?>
<?php if ($telefono !== ''): ?>
            <li>
              <span class="icono-telefono" aria-hidden="true">☎</span>
              <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $telefono)) ?>"><?= e($telefono) ?></a>
            </li>
<?php endif; ?>
            <li>
              <img src="<?= e(url('img/icono-instagram.svg')) ?>" alt="" width="24" height="24">
              <a href="<?= e(config_valor('instagram', 'https://www.instagram.com/')) ?>">Instagram</a>
            </li>
            <li>
              <img src="<?= e(url('img/icono-tiktok.svg')) ?>" alt="" width="24" height="24">
              <a href="<?= e(config_valor('tiktok', 'https://www.tiktok.com/')) ?>">TikTok</a>
            </li>
          </ul>
        </section>

        <section class="panel">
          <h2>Envíanos un mensaje</h2>
          <form action="<?= e(url('contacto.php')) ?>" method="post" novalidate>
            <?= csrf_campo() ?>
            <div class="dos-campos">
              <div class="campo">
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="<?= e($datos['nombre']) ?>" placeholder="Tu nombre" autocomplete="name" maxlength="100" required<?= $invalido('nombre') ?>>
                <?= $error('nombre') ?>
              </div>
              <div class="campo">
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="<?= e($datos['correo']) ?>" placeholder="tucorreo@ejemplo.com" autocomplete="email" maxlength="254" required<?= $invalido('correo') ?>>
                <?= $error('correo') ?>
              </div>
            </div>
            <div class="campo">
              <label for="id_venta">Número de pedido (opcional)</label>
              <input type="text" id="id_venta" name="id_venta" value="<?= e($datos['id_venta']) ?>" placeholder="Ej. 1024" inputmode="numeric" pattern="[0-9]*" maxlength="10"<?= $invalido('id_venta') ?>>
              <?= $error('id_venta') ?>
            </div>
            <div class="campo">
              <label for="mensaje">Mensaje</label>
              <textarea id="mensaje" name="mensaje" placeholder="¿En qué podemos ayudarte?" maxlength="2000" required<?= $invalido('mensaje') ?>><?= e($datos['mensaje']) ?></textarea>
              <?= $error('mensaje') ?>
            </div>
            <button type="submit" class="boton boton-ancho">Enviar mensaje</button>
          </form>
        </section>

      </div>

    </div>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

<?php
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/carrito.php';

$sesion = requiere_cliente();
$id_cliente = (int) $sesion['id_cliente'];

$articulos = carrito_contenido($id_cliente);
if (!$articulos) {
    aviso('info', 'Tu carrito está vacío. Agrega algo antes de confirmar tu pedido.');
    redirigir('carrito.php');
}
$total = carrito_total($articulos);

// Dirección y teléfono precargados desde el perfil
$cliente = llamar('sp_obtener_cliente', [$id_cliente])[0] ?? [];
$partes = array_filter([
    $cliente['direccion'] ?? '',
    $cliente['ciudad'] ?? '',
    $cliente['estado'] ?? '',
    ($cliente['codigo_postal'] ?? '') !== '' ? 'CP ' . $cliente['codigo_postal'] : '',
], fn($v) => (string) $v !== '');
$direccion = implode(', ', $partes);
$telefono = (string) ($cliente['telefono'] ?? '');
$errores = [];

if (es_post()) {
    csrf_verificar();
    $direccion = campo('direccion');
    $telefono = campo('telefono');

    if (mb_strlen($direccion) < 8 || mb_strlen($direccion) > 255) {
        $errores['direccion'] = 'Escribe la dirección completa de envío (calle, número, ciudad, estado y CP).';
    }
    if (!preg_match('/^[0-9 +()\-]{7,15}$/', $telefono)) {
        $errores['telefono'] = 'Escribe un teléfono válido (solo números, de 7 a 15 caracteres).';
    }

    if (!$errores) {
        try {
            // OUT en una variable de sesión de MySQL: se lee en la MISMA conexión
            $pdo = db();
            $pdo->exec('SET @id_venta = NULL');
            $st = $pdo->prepare('CALL sp_confirmar_carrito(?, ?, ?, @id_venta)');
            $st->execute([$id_cliente, $direccion, $telefono]);
            $st->closeCursor();
            $id_venta = (int) $pdo->query('SELECT @id_venta')->fetchColumn();
            if ($id_venta <= 0) {
                throw new RuntimeException('sp_confirmar_carrito no devolvió id de venta');
            }
            redirigir('confirmacion.php?id=' . $id_venta);
        } catch (PDOException $e) {
            $mensaje = mensaje_signal($e);
            if ($mensaje === null) {
                registrar_error('Checkout cliente ' . $id_cliente . ': ' . $e->getMessage());
                $mensaje = 'No pudimos confirmar tu pedido. Inténtalo de nuevo en un momento.';
            }
            aviso('error', $mensaje . '. Revisa tu carrito.');
            redirigir('carrito.php');
        } catch (RuntimeException $e) {
            registrar_error('Checkout cliente ' . $id_cliente . ': ' . $e->getMessage());
            aviso('error', 'No pudimos confirmar tu pedido. Inténtalo de nuevo en un momento.');
            redirigir('carrito.php');
        }
    }
}

function error_de(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error-campo">' . e($errores[$campo]) . '</p>' : '';
}

$titulo = 'Confirmar pedido';
$css = ['encabezado-pagina', 'carrito'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="encabezado-pagina">
      <div class="contenedor">
        <p class="ruta"><a href="<?= e(url('carrito.php')) ?>">Carrito</a> / Confirmar pedido</p>
        <h1>Confirmar pedido</h1>
      </div>
    </section>

    <section class="contenedor checkout">
      <div class="tarjeta">
        <h2>Datos de envío</h2>
        <p class="aviso aviso-info">El pago se acordará después de confirmar tu pedido.</p>
        <form method="post" action="<?= e(url('checkout.php')) ?>" novalidate>
          <?= csrf_campo() ?>
          <div class="campo">
            <label for="direccion">Dirección de envío</label>
            <textarea id="direccion" name="direccion" maxlength="255" required class="checkout-direccion"><?= e($direccion) ?></textarea>
            <?= error_de($errores, 'direccion') ?>
          </div>
          <div class="campo">
            <label for="telefono">Teléfono de contacto</label>
            <input type="tel" id="telefono" name="telefono" value="<?= e($telefono) ?>" maxlength="15" autocomplete="tel" required>
            <?= error_de($errores, 'telefono') ?>
          </div>
          <button type="submit" class="boton boton-ancho">Confirmar pedido</button>
        </form>
      </div>

      <div class="tarjeta">
        <h2>Resumen</h2>
        <ul class="resumen-lista">
<?php foreach ($articulos as $a): ?>
          <li>
            <img src="<?= e(url($a['imagen'])) ?>" alt="" width="56" height="56">
            <span><?= e($a['nombre']) ?> <span class="texto-gris">· <?= e($a['color']) ?> · ×<?= (int) $a['cantidad'] ?></span></span>
            <strong><?= e(dinero($a['subtotal'])) ?></strong>
          </li>
<?php endforeach; ?>
        </ul>
        <p class="carrito-total"><span>Total</span> <strong><?= e(dinero($total)) ?></strong></p>
        <p><a class="enlace-acento" href="<?= e(url('carrito.php')) ?>">Modificar carrito</a></p>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

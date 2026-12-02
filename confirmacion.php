<?php
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/carrito.php';

$sesion = requiere_cliente();
$venta = venta_del_cliente(entero('id'), (int) $sesion['id_cliente']);
if ($venta === null) {
    no_encontrado();
}
$articulos = venta_articulos((int) $venta['id_venta']);

$titulo = 'Pedido recibido';
$css = ['carrito'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="contenedor seccion">
      <div class="tarjeta confirmacion">
        <p class="etiqueta">Gracias por tu compra</p>
        <h1>¡Pedido #<?= (int) $venta['id_venta'] ?> recibido!</h1>
        <p>Estado: <span class="estado estado-<?= e($venta['estado']) ?>"><?= e($venta['estado'] === 'pendiente' ? 'pendiente de pago' : $venta['estado']) ?></span></p>
        <p class="texto-gris">Te contactaremos al <?= e($venta['telefono_contacto']) ?> para acordar el pago y el envío.</p>

        <ul class="resumen-lista">
<?php foreach ($articulos as $a): ?>
          <li>
            <img src="<?= e(url($a['imagen'])) ?>" alt="" width="56" height="56">
            <span><?= e($a['nombre']) ?> <span class="texto-gris">· <?= e($a['color']) ?> · ×<?= (int) $a['cantidad'] ?></span></span>
            <strong><?= e(dinero($a['subtotal'])) ?></strong>
          </li>
<?php endforeach; ?>
        </ul>
        <p class="carrito-total"><span>Total</span> <strong><?= e(dinero($venta['total'])) ?></strong></p>
        <p class="texto-gris">Enviaremos a: <?= e($venta['direccion_envio']) ?></p>

        <div class="botones">
          <a class="boton" href="<?= e(url('venta.php?id=' . (int) $venta['id_venta'])) ?>">Ver mi pedido</a>
          <a class="boton boton-borde" href="<?= e(url('catalogo.php')) ?>">Seguir comprando</a>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

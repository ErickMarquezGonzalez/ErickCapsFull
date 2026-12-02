<?php
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/carrito.php';

$sesion = requiere_cliente();
$venta = venta_del_cliente(entero('id'), (int) $sesion['id_cliente']);
if ($venta === null) {
    no_encontrado();
}
$articulos = venta_articulos((int) $venta['id_venta']);

$estados = [
    'pendiente' => 'Pendiente de pago: te contactaremos para acordar el pago.',
    'pagada' => 'Pagada: estamos preparando tu envío.',
    'enviada' => 'Enviada: tu pedido va en camino.',
    'cancelada' => 'Cancelada.',
];

$titulo = 'Pedido #' . (int) $venta['id_venta'];
$menu_activo = 'cuenta';
$css = ['encabezado-pagina', 'carrito'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="encabezado-pagina">
      <div class="contenedor">
        <p class="ruta"><a href="<?= e(url('cuenta.php')) ?>">Mi cuenta</a> / Pedido #<?= (int) $venta['id_venta'] ?></p>
        <h1>Pedido #<?= (int) $venta['id_venta'] ?></h1>
        <p class="texto-gris">Hecho el <?= e(fecha($venta['creado_en'])) ?></p>
      </div>
    </section>

    <section class="contenedor carrito-seccion">
      <div class="venta-datos">
        <div class="tarjeta">
          <p class="etiqueta">Estado</p>
          <p><span class="estado estado-<?= e($venta['estado']) ?>"><?= e($venta['estado']) ?></span></p>
          <p class="texto-gris"><?= e($estados[$venta['estado']] ?? '') ?></p>
        </div>
        <div class="tarjeta">
          <p class="etiqueta">Envío</p>
          <p><?= e($venta['direccion_envio']) ?></p>
          <p class="texto-gris">Tel. <?= e($venta['telefono_contacto']) ?></p>
        </div>
      </div>

      <div class="tabla-contenedor">
        <table class="tabla tabla-tarjetas">
          <thead>
            <tr>
              <th>Producto</th>
              <th>Color</th>
              <th class="numero">Cantidad</th>
              <th class="numero">Precio</th>
              <th class="numero">Subtotal</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($articulos as $a): ?>
            <tr>
              <td><?= e($a['nombre']) ?> <span class="texto-gris">· <?= e($a['marca']) ?></span></td>
              <td data-etiqueta="Color"><?= e($a['color']) ?></td>
              <td class="numero" data-etiqueta="Cantidad"><?= (int) $a['cantidad'] ?></td>
              <td class="numero" data-etiqueta="Precio"><?= e(dinero($a['precio_unitario'])) ?></td>
              <td class="numero" data-etiqueta="Subtotal"><?= e(dinero($a['subtotal'])) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="carrito-resumen tarjeta">
        <p class="carrito-total"><span>Total</span> <strong><?= e(dinero($venta['total'])) ?></strong></p>
        <div class="botones">
          <a class="boton boton-borde" href="<?= e(url('cuenta.php#pedidos')) ?>">Volver a mis pedidos</a>
          <a class="boton boton-borde" href="<?= e(url('contacto.php')) ?>">¿Dudas? Contáctanos</a>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

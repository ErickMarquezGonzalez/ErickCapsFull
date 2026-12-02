<?php
require_once __DIR__ . '/includes/funciones.php';
require_once __DIR__ . '/includes/carrito.php';

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');

    if ($accion === 'agregar') {
        $id_producto = entero('id_producto', 'post');
        $cantidad = max(1, entero('cantidad', 'post'));
        $cliente = cliente_actual();
        if ($cliente === null) {
            aviso('info', 'Inicia sesión para agregar productos a tu carrito.');
            $login = 'login.php?volver=' . urlencode('producto.php?id=' . $id_producto);
            if (quiere_json()) {
                responder_json(['ok' => false, 'ir_a' => url($login)], 401);
            }
            redirigir($login);
        }
        $error = carrito_agregar((int) $cliente['id_cliente'], $id_producto, $cantidad);
        if (quiere_json()) {
            $resumen = carrito_resumen((int) $cliente['id_cliente']);
            responder_json(['ok' => $error === null, 'mensaje' => $error ?? 'Se agregó al carrito.', 'articulos' => $resumen['articulos']]);
        }
        if ($error !== null) {
            aviso('error', $error);
            redirigir($id_producto > 0 ? 'producto.php?id=' . $id_producto : 'catalogo.php');
        }
        aviso('exito', 'Se agregó al carrito.');
        redirigir('carrito.php');
    }

    $cliente = cliente_actual();
    if ($cliente === null && quiere_json()) {
        responder_json(['ok' => false, 'ir_a' => url('login.php?volver=carrito.php')], 401);
    }
    $cliente = requiere_cliente();
    $id_cliente = (int) $cliente['id_cliente'];
    $id_detalle = entero('id_carrito_detalle', 'post');

    $error = null;
    if ($accion === 'actualizar') {
        $error = carrito_actualizar($id_cliente, $id_detalle, entero('cantidad', 'post'));
        $mensaje = $error ?? 'Se actualizó tu carrito.';
    } elseif ($accion === 'quitar') {
        carrito_quitar($id_cliente, $id_detalle);
        $mensaje = 'Se quitó el artículo de tu carrito.';
    } else {
        $error = $mensaje = 'Acción no válida.';
    }

    if (quiere_json()) {
        responder_json(['ok' => $error === null, 'mensaje' => $mensaje] + carrito_resumen($id_cliente));
    }
    aviso($error === null ? 'exito' : 'error', $mensaje);
    redirigir('carrito.php');
}

$cliente = requiere_cliente();
$articulos = carrito_contenido((int) $cliente['id_cliente']);
$total = carrito_total($articulos);

$titulo = 'Carrito';
$css = ['encabezado-pagina', 'carrito'];
$js = ['carrito'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="encabezado-pagina">
      <div class="contenedor">
        <p class="ruta"><a href="<?= e(url('index.php')) ?>">Inicio</a> / Carrito</p>
        <h1>Tu carrito</h1>
      </div>
    </section>

    <section class="contenedor carrito-seccion">
<?php if (!$articulos): ?>
      <div class="tarjeta centrado carrito-vacio">
        <h2>Tu carrito está vacío</h2>
        <p class="texto-gris">Descubre nuestras gorras y agrega tus favoritas.</p>
        <div class="botones"><a class="boton" href="<?= e(url('catalogo.php')) ?>">Ir al catálogo</a></div>
      </div>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla tabla-carrito tabla-tarjetas">
          <thead>
            <tr>
              <th colspan="2">Producto</th>
              <th class="numero">Precio</th>
              <th>Cantidad</th>
              <th class="numero">Subtotal</th>
              <th><span class="oculto">Quitar</span></th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($articulos as $a): ?>
            <tr data-detalle="<?= (int) $a['id_carrito_detalle'] ?>">
              <td class="carrito-imagen">
                <img src="<?= e(url($a['imagen'])) ?>" alt="<?= e($a['nombre'] . ' ' . $a['color']) ?>" width="72" height="72">
              </td>
              <td>
                <a class="carrito-producto" href="<?= e(url('producto.php?id=' . (int) $a['id_producto'])) ?>"><?= e($a['nombre']) ?></a>
                <span class="texto-gris carrito-detalle"><?= e($a['marca']) ?> · <?= e($a['color']) ?></span>
<?php if ((int) $a['cantidad'] > (int) $a['existencias']): ?>
                <span class="error-campo">Solo quedan <?= (int) $a['existencias'] ?> piezas. Ajusta la cantidad.</span>
<?php endif; ?>
              </td>
              <td class="numero" data-etiqueta="Precio"><?= e(dinero($a['precio'])) ?></td>
              <td data-etiqueta="Cantidad">
                <form method="post" action="<?= e(url('carrito.php')) ?>" class="carrito-cantidad">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="actualizar">
                  <input type="hidden" name="id_carrito_detalle" value="<?= (int) $a['id_carrito_detalle'] ?>">
                  <label class="oculto" for="cantidad-<?= (int) $a['id_carrito_detalle'] ?>">Cantidad de <?= e($a['nombre']) ?></label>
                  <input type="number" id="cantidad-<?= (int) $a['id_carrito_detalle'] ?>" name="cantidad" value="<?= (int) $a['cantidad'] ?>" min="0" max="<?= max(1, (int) $a['existencias']) ?>">
                  <button type="submit" class="boton boton-borde boton-chico">Actualizar</button>
                </form>
              </td>
              <td class="numero" data-etiqueta="Subtotal" data-subtotal><?= e(dinero($a['subtotal'])) ?></td>
              <td>
                <form method="post" action="<?= e(url('carrito.php')) ?>" class="carrito-quitar">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="quitar">
                  <input type="hidden" name="id_carrito_detalle" value="<?= (int) $a['id_carrito_detalle'] ?>">
                  <button type="submit" class="boton boton-peligro boton-chico">Quitar</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="carrito-resumen tarjeta">
        <p class="carrito-total"><span>Total</span> <strong data-total><?= e(dinero($total)) ?></strong></p>
        <p class="texto-gris">El envío y el pago se acuerdan después de confirmar tu pedido.</p>
        <div class="botones">
          <a class="boton boton-borde" href="<?= e(url('catalogo.php')) ?>">Seguir comprando</a>
          <a class="boton" href="<?= e(url('checkout.php')) ?>">Continuar al pago</a>
        </div>
      </div>
<?php endif; ?>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

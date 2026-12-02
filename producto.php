<?php

require_once __DIR__ . '/includes/funciones.php';

$id = entero('id');
$producto = $id > 0 ? consulta('SELECT * FROM vista_catalogo WHERE id_producto = ?', [$id])->fetch() : false;
if (!$producto) {
    no_encontrado();
}

$colores = consulta(
    'SELECT id_producto, color, imagen FROM vista_catalogo WHERE nombre = ? ORDER BY id_producto',
    [$producto['nombre']]
)->fetchAll();

$existencias = (int) $producto['existencias'];
$agotado = $existencias === 0;

$titulo = $producto['nombre'] . ' ' . $producto['color'];
$menu_activo = 'catalogo';
$css = ['encabezado-pagina', 'detalles'];
$js = ['producto'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <div class="contenedor">

      <div class="encabezado-pagina">
        <p class="ruta">
          <a href="<?= e(url('index.php')) ?>">Inicio</a> /
          <a href="<?= e(url('catalogo.php')) ?>">Catálogo</a> /
          <a href="<?= e(url('catalogo.php?categoria=' . $producto['id_categoria'])) ?>"><?= e($producto['categoria']) ?></a> /
          <?= e($producto['nombre']) ?>
        </p>
      </div>

      <article class="detalle">

        <div>
          <div class="galeria-grande">
            <img src="<?= e(url($producto['imagen'])) ?>" alt="Gorra <?= e($producto['nombre']) ?> color <?= e(mb_strtolower($producto['color'])) ?>" width="800" height="800">
          </div>
<?php if (count($colores) > 1): ?>
          <ul class="galeria-chicas">
<?php foreach ($colores as $c): ?>
            <li<?= (int) $c['id_producto'] === $id ? ' class="actual"' : '' ?>>
              <a href="<?= e(url('producto.php?id=' . $c['id_producto'])) ?>" title="<?= e($c['color']) ?>">
                <img src="<?= e(url($c['imagen'])) ?>" alt="Color <?= e(mb_strtolower($c['color'])) ?>" width="800" height="800" loading="lazy">
              </a>
            </li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </div>

        <div class="detalle-info">
          <p class="etiqueta"><?= e($producto['marca']) ?> · <?= e($producto['categoria']) ?></p>
          <h1><?= e($producto['nombre']) ?></h1>
          <p class="precio"><?= e(dinero($producto['precio'])) ?></p>
          <p class="texto-gris"><?= e($producto['descripcion']) ?></p>
<?php if ($agotado): ?>
          <p class="existencias existencias-agotado">Agotado</p>
<?php else: ?>
          <p class="existencias">Quedan <?= $existencias ?></p>
<?php endif; ?>

<?php if (count($colores) > 1): ?>
          <div class="otros-colores">
            <p class="etiqueta-campo">Otros colores</p>
            <ul class="opciones">
<?php foreach ($colores as $c): ?>
<?php if ((int) $c['id_producto'] === $id): ?>
              <li><span class="opcion opcion-actual" aria-current="true"><?= e($c['color']) ?></span></li>
<?php else: ?>
              <li><a class="opcion" href="<?= e(url('producto.php?id=' . $c['id_producto'])) ?>"><?= e($c['color']) ?></a></li>
<?php endif; ?>
<?php endforeach; ?>
            </ul>
          </div>
<?php endif; ?>

          <form action="<?= e(url('carrito.php')) ?>" method="post" class="form-agregar">
            <?= csrf_campo() ?>
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
            <div class="compra">
              <div class="cantidad">
                <label for="cantidad">Cantidad</label>
                <input type="number" id="cantidad" name="cantidad" value="1" min="1" max="<?= max(1, $existencias) ?>"<?= $agotado ? ' disabled' : '' ?> required>
              </div>
              <button type="submit" class="boton"<?= $agotado ? ' disabled' : '' ?>>
                <img src="<?= e(url('img/icono-bolsa.svg')) ?>" alt="" width="24" height="24">
                <?= $agotado ? 'Agotado' : 'Agregar al carrito' ?>
              </button>
            </div>
          </form>

          <dl class="ficha">
            <div>
              <dt>Marca</dt>
              <dd><?= e($producto['marca']) ?></dd>
            </div>
            <div>
              <dt>Color</dt>
              <dd><?= e($producto['color']) ?></dd>
            </div>
            <div>
              <dt>Talla</dt>
              <dd><?= e($producto['talla']) ?></dd>
            </div>
            <div>
              <dt>SKU</dt>
              <dd><?= e($producto['sku']) ?></dd>
            </div>
          </dl>
        </div>

      </article>

    </div>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

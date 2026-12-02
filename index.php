<?php
require_once __DIR__ . '/includes/funciones.php';

$destacados = consulta('SELECT * FROM vista_catalogo WHERE destacado = 1 ORDER BY id_producto')->fetchAll();
$exclusivo = consulta('SELECT * FROM vista_catalogo WHERE exclusivo = 1 ORDER BY id_producto LIMIT 1')->fetch();

$menu_activo = 'inicio';
$css = ['productos', 'inicio'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="hero">
      <img class="hero-fondo" src="<?= e(url('img/hero-1600.webp')) ?>" srcset="<?= e(url('img/hero-800.webp')) ?> 800w, <?= e(url('img/hero-1600.webp')) ?> 1600w" sizes="100vw" alt="Joven con gorra negra sentado frente a las luces de la ciudad" width="1600" height="873">
      <div class="contenedor">
        <div class="hero-texto">
          <p class="etiqueta">Gorras premium</p>
          <h1>Las mejores gorras, en un solo lugar</h1>
          <p>Descubre las marcas más buscadas y encuentra el modelo perfecto para complementar tu estilo.</p>
          <div class="botones">
            <a href="<?= e(url('catalogo.php')) ?>" class="boton">Explorar gorras</a>
            <a href="#colecciones" class="boton boton-borde">Ver colecciones</a>
          </div>
        </div>
      </div>
    </section>

    <section class="seccion" id="colecciones">
      <div class="contenedor">
        <div class="titulo-seccion">
          <div>
            <p class="etiqueta">Lo más buscado</p>
            <h2>Colección destacada</h2>
          </div>
          <a href="<?= e(url('catalogo.php')) ?>" class="boton boton-borde">Ver todo el catálogo</a>
        </div>

<?php if ($destacados): ?>
        <ul class="productos">
<?php foreach ($destacados as $p): ?>
          <li>
            <article class="producto">
              <div class="producto-foto">
                <img src="<?= e(url($p['imagen'])) ?>" alt="Gorra <?= e($p['nombre']) ?> color <?= e(mb_strtolower($p['color'])) ?>" width="800" height="800" loading="lazy">
              </div>
              <div class="producto-datos">
                <p class="texto-gris"><?= e($p['marca']) ?></p>
                <h3><?= e($p['nombre']) ?></h3>
                <p class="texto-gris"><?= e($p['color']) ?></p>
                <p class="precio"><?= e(dinero($p['precio'])) ?></p>
<?php if ((int) $p['existencias'] === 0): ?>
                <p class="agotado">Agotado</p>
<?php endif; ?>
                <a href="<?= e(url('producto.php?id=' . $p['id_producto'])) ?>" class="boton boton-ancho">Ver detalles</a>
              </div>
            </article>
          </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p class="texto-gris">Pronto tendremos nuevos destacados. Mientras, explora el catálogo.</p>
<?php endif; ?>
      </div>
    </section>

<?php if ($exclusivo): ?>
    <section class="seccion">
      <div class="contenedor">
        <div class="exclusiva">
          <div class="exclusiva-foto">
            <img src="<?= e(url($exclusivo['imagen'])) ?>" alt="<?= e($exclusivo['nombre']) ?> color <?= e(mb_strtolower($exclusivo['color'])) ?>" width="800" height="800" loading="lazy">
          </div>
          <div class="exclusiva-texto">
            <p class="etiqueta">Edición exclusiva</p>
            <h2 id="titulo-exclusiva"><?= e($exclusivo['nombre']) ?></h2>
            <p class="texto-gris"><?= e($exclusivo['descripcion']) ?></p>
            <p class="precio"><?= e(dinero($exclusivo['precio'])) ?></p>
            <a href="<?= e(url('producto.php?id=' . $exclusivo['id_producto'])) ?>" class="boton">Ver detalles</a>
          </div>
        </div>
      </div>
    </section>
<?php endif; ?>

    <section class="seccion boletin" id="ofertas">
      <div class="contenedor">
        <p class="etiqueta">Ofertas</p>
        <h2>Únete al culto</h2>
        <p class="texto-gris">Suscríbete para lanzamientos exclusivos y 10% de descuento.</p>
        <form action="<?= e(url('suscribir.php')) ?>" method="post">
          <?= csrf_campo() ?>
          <label for="correo-boletin" class="oculto">Correo electrónico</label>
          <input type="email" id="correo-boletin" name="correo" placeholder="Tu correo electrónico" autocomplete="email" maxlength="254" required>
          <button type="submit" class="boton">Suscribirse</button>
        </form>
      </div>
    </section>

  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

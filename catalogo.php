<?php
require_once __DIR__ . '/includes/funciones.php';

$q = mb_substr(campo('q', 'get'), 0, 100);
$id_marca = max(0, entero('marca'));
$id_categoria = max(0, entero('categoria'));

$marcas = consulta('SELECT id_marca, nombre FROM marcas ORDER BY nombre')->fetchAll();
$categorias = consulta('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll();

if ($q !== '') {
    $productos = llamar('sp_buscar_productos', [$q]);
} elseif ($id_marca > 0) {
    $productos = llamar('sp_productos_por_marca', [$id_marca]);
} else {
    $productos = consulta('SELECT * FROM vista_catalogo ORDER BY nombre, color')->fetchAll();
}

if ($id_marca > 0) {
    $productos = array_filter($productos, fn($p) => (int) $p['id_marca'] === $id_marca);
}
if ($id_categoria > 0) {
    $productos = array_filter($productos, fn($p) => (int) $p['id_categoria'] === $id_categoria);
}
$productos = array_values($productos);

$total = count($productos);
$contador = $total === 1 ? '1 producto' : "$total productos";
$hay_filtros = $q !== '' || $id_marca > 0 || $id_categoria > 0;

$titulo = 'Catálogo';
$menu_activo = 'catalogo';
$css = ['encabezado-pagina', 'productos', 'catalogo'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <div class="contenedor">

      <div class="encabezado-pagina">
        <p class="ruta"><a href="<?= e(url('index.php')) ?>">Inicio</a> / Catálogo</p>
        <h1>Catálogo</h1>
        <p class="texto-gris">Gorras premium · <?= e($contador) ?></p>
      </div>

      <form class="filtros" id="buscar" action="<?= e(url('catalogo.php')) ?>" method="get" role="search">
        <div class="filtro-busqueda">
          <label for="q" class="oculto">Buscar</label>
          <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Buscar por modelo, marca, color o categoría" maxlength="100">
        </div>
        <div>
          <label for="marca" class="oculto">Marca</label>
          <select id="marca" name="marca">
            <option value="0">Todas las marcas</option>
<?php foreach ($marcas as $m): ?>
            <option value="<?= (int) $m['id_marca'] ?>"<?= (int) $m['id_marca'] === $id_marca ? ' selected' : '' ?>><?= e($m['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="categoria" class="oculto">Categoría</label>
          <select id="categoria" name="categoria">
            <option value="0">Todas las categorías</option>
<?php foreach ($categorias as $c): ?>
            <option value="<?= (int) $c['id_categoria'] ?>"<?= (int) $c['id_categoria'] === $id_categoria ? ' selected' : '' ?>><?= e($c['nombre']) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="boton">Filtrar</button>
<?php if ($hay_filtros): ?>
        <a href="<?= e(url('catalogo.php')) ?>" class="boton boton-borde">Quitar filtros</a>
<?php endif; ?>
      </form>

      <section class="seccion sin-espacio-arriba">
<?php if ($productos): ?>
        <ul class="productos productos-4">
<?php foreach ($productos as $i => $p): ?>
          <li>
            <article class="producto">
              <div class="producto-foto">
                <img src="<?= e(url($p['imagen'])) ?>" alt="Gorra <?= e($p['nombre']) ?> color <?= e(mb_strtolower($p['color'])) ?>" width="800" height="800"<?= $i >= 4 ? ' loading="lazy"' : '' ?>>
              </div>
              <div class="producto-datos">
                <p class="texto-gris"><?= e($p['marca']) ?></p>
                <h2 class="nombre-producto"><?= e($p['nombre']) ?></h2>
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
        <div class="sin-resultados centrado">
          <h2>No encontramos gorras con esos filtros</h2>
          <p class="texto-gris">Prueba con otra palabra o quita los filtros para ver todo el catálogo.</p>
          <div class="botones">
            <a href="<?= e(url('catalogo.php')) ?>" class="boton">Ver todo el catálogo</a>
          </div>
        </div>
<?php endif; ?>
      </section>

    </div>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

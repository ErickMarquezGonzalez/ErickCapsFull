<?php

$titulo = isset($titulo) ? $titulo . " · Erick Cap's" : "Erick Cap's";
$menu_activo = $menu_activo ?? '';
$css = $css ?? [];
$hojas = array_merge(['base', 'botones', 'formularios', 'encabezado', 'pie'], $css, ['utilidades', 'tienda']);

$cliente_menu = cliente_actual();
$articulos_carrito = 0;
if ($cliente_menu) {
    $articulos_carrito = (int) consulta(
        'SELECT COALESCE(SUM(d.cantidad), 0) FROM carritos c JOIN carrito_detalles d ON d.id_carrito = c.id_carrito WHERE c.id_cliente = ?',
        [$cliente_menu['id_cliente']]
    )->fetchColumn();
}

$enlaces_menu = [
    'inicio' => ['index.php', 'Inicio'],
    'colecciones' => ['index.php#colecciones', 'Colecciones'],
    'catalogo' => ['catalogo.php', 'Catálogo'],
    'ofertas' => ['index.php#ofertas', 'Ofertas'],
    'contacto' => ['contacto.php', 'Contacto'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titulo) ?></title>
  <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
  <link href="https://fonts.googleapis.com/css2?family=Abhaya+Libre:wght@800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<?php foreach ($hojas as $hoja): ?>
  <link rel="stylesheet" href="<?= e(url("css/$hoja.css") . "?v=" . filemtime(__DIR__ . "/../css/$hoja.css")) ?>">
<?php endforeach; ?>
</head>
<body>

  <p class="promo"><?= e(config_valor('promo')) ?></p>

  <header class="encabezado" data-menu>
    <div class="contenedor">
      <a href="<?= e(url('index.php')) ?>" class="logo">ERICK CAP’S</a>
      <nav class="menu" id="menu-principal" aria-label="Principal">
        <ul>
<?php foreach ($enlaces_menu as $clave => [$ruta, $texto]): ?>
          <li><a href="<?= e(url($ruta)) ?>"<?= $clave === $menu_activo ? ' class="activo"' : '' ?>><?= e($texto) ?></a></li>
<?php endforeach; ?>
          <li class="menu-cuenta">
<?php if ($cliente_menu): ?>
            <a href="<?= e(url('cuenta.php')) ?>"<?= $menu_activo === 'cuenta' ? ' class="activo"' : '' ?>>Hola, <?= e($cliente_menu['nombre']) ?></a>
<?php else: ?>
            <a href="<?= e(url('login.php')) ?>">Entrar</a>
<?php endif; ?>
          </li>
        </ul>
      </nav>
      <div class="acciones-encabezado">
        <a href="<?= e(url('catalogo.php#buscar')) ?>" class="boton-icono" title="Buscar">
          <img src="<?= e(url('img/icono-buscar.svg')) ?>" alt="Buscar" width="24" height="24">
        </a>
        <a href="<?= e(url('carrito.php')) ?>" class="boton-icono carrito-icono" title="Carrito">
          <img src="<?= e(url('img/icono-carrito.svg')) ?>" alt="Carrito" width="24" height="24">
<?php if ($articulos_carrito > 0): ?>
          <span class="contador-carrito"><?= $articulos_carrito ?></span>
<?php endif; ?>
        </a>
<?php if ($cliente_menu): ?>
        <a href="<?= e(url('cuenta.php')) ?>" class="saludo<?= $menu_activo === 'cuenta' ? ' activo' : '' ?>">Hola, <?= e($cliente_menu['nombre']) ?></a>
<?php else: ?>
        <a href="<?= e(url('login.php')) ?>" class="boton boton-borde boton-chico">Entrar</a>
<?php endif; ?>
        <button type="button" class="boton-icono boton-menu" aria-controls="menu-principal" aria-expanded="false" aria-label="Abrir menú">
          <span class="barras" aria-hidden="true"></span>
        </button>
      </div>
    </div>
  </header>
<?= ($avisos_html = mostrar_avisos()) !== '' ? '<div class="contenedor avisos">' . $avisos_html . '</div>' : '' ?>

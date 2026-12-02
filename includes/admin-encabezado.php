<?php
$titulo_pestana = ($titulo ?? 'Panel') . " · Panel Erick Cap's";
$seccion = $seccion ?? '';
$hojas = array_merge(['base', 'botones', 'formularios', 'utilidades', 'tienda', 'admin'], $css ?? []);

$mensajes_sin_leer = (int) consulta('SELECT COUNT(*) FROM mensajes WHERE leido = 0')->fetchColumn();

$menu_panel = [
    'inicio' => ['admin/index.php', 'Inicio'],
    'productos' => ['admin/productos.php', 'Productos'],
    'categorias' => ['admin/categorias.php', 'Categorías y marcas'],
    'proveedores' => ['admin/proveedores.php', 'Proveedores'],
    'ventas' => ['admin/ventas.php', 'Ventas'],
    'compras' => ['admin/compras.php', 'Compras'],
    'mensajes' => ['admin/mensajes.php', 'Mensajes'],
    'suscriptores' => ['admin/suscriptores.php', 'Suscriptores'],
    'bitacora' => ['admin/bitacora.php', 'Bitácora'],
];
if ($empleado['puesto'] === 'Gerente') {
    $menu_panel['empleados'] = ['admin/empleados.php', 'Empleados y clientes'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= e($titulo_pestana) ?></title>
  <link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
  <link href="https://fonts.googleapis.com/css2?family=Abhaya+Libre:wght@800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<?php foreach ($hojas as $hoja): ?>
  <link rel="stylesheet" href="<?= e(url("css/$hoja.css") . "?v=" . filemtime(__DIR__ . "/../css/$hoja.css")) ?>">
<?php endforeach; ?>
</head>
<body class="panel-cuerpo">

  <aside class="panel-lateral" data-menu>
    <a href="<?= e(url('admin/index.php')) ?>" class="logo">ERICK CAP’S</a>
    <p class="etiqueta">Panel</p>
    <button type="button" class="boton-icono boton-menu" aria-controls="menu-panel" aria-expanded="false" aria-label="Abrir menú">
      <span class="barras" aria-hidden="true"></span>
    </button>
    <nav id="menu-panel" aria-label="Panel">
      <ul>
<?php foreach ($menu_panel as $clave => [$ruta, $texto]): ?>
        <li>
          <a href="<?= e(url($ruta)) ?>"<?= $clave === $seccion ? ' class="activo"' : '' ?>>
            <?= e($texto) ?>
<?php if ($clave === 'mensajes' && $mensajes_sin_leer > 0): ?>
            <span class="contador-carrito contador-menu"><?= $mensajes_sin_leer ?></span>
<?php endif; ?>
          </a>
        </li>
<?php endforeach; ?>
      </ul>
    </nav>
    <div class="panel-usuario">
      <p><strong><?= e($empleado['nombre']) ?></strong><br><span class="texto-gris"><?= e($empleado['puesto']) ?></span></p>
      <a href="<?= e(url('index.php')) ?>" class="boton boton-borde boton-chico boton-ancho">Ver tienda</a>
      <form method="post" action="<?= e(url('admin/logout.php')) ?>">
        <?= csrf_campo() ?>
        <button type="submit" class="boton boton-borde boton-chico boton-ancho">Salir</button>
      </form>
    </div>
  </aside>

  <main class="panel-principal">
    <h1 class="panel-titulo"><?= e($titulo ?? 'Panel') ?></h1>
<?= mostrar_avisos() ?>

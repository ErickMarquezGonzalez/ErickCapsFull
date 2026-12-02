<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();
$titulo = 'Inicio';
$seccion = 'inicio';
$css = ['admin-catalogo'];

const LIMITE_POCAS_EXISTENCIAS = 5;

$datos_empleado = consulta(
    'SELECT nombre, apellido_paterno, apellido_materno, puesto, correo, telefono
     FROM empleados WHERE id_empleado = ?',
    [$empleado['id_empleado']]
)->fetch();

$ventas_estado = llamar('sp_reporte_ventas_estado');
$mas_vendidos = array_slice(llamar('sp_reporte_ventas_producto'), 0, 5);

$productos_activos = (int) consulta('SELECT COUNT(*) FROM productos WHERE activo = 1')->fetchColumn();
$mensajes_nuevos = (int) consulta('SELECT COUNT(*) FROM mensajes WHERE leido = 0')->fetchColumn();
$clientes = (int) consulta('SELECT COUNT(*) FROM clientes')->fetchColumn();

$existencias_bajas = consulta(
    'SELECT p.id_producto, p.sku, p.nombre, p.color, p.existencias, m.nombre AS marca
     FROM productos p
     INNER JOIN marcas m ON m.id_marca = p.id_marca
     WHERE p.activo = 1 AND p.existencias <= ?
     ORDER BY p.existencias, p.nombre',
    [LIMITE_POCAS_EXISTENCIAS]
)->fetchAll();

$ultimas_ventas = consulta(
    'SELECT v.id_venta, v.estado, v.total, v.creado_en,
            c.nombre, c.apellido_paterno
     FROM ventas v
     INNER JOIN clientes c ON c.id_cliente = v.id_cliente
     ORDER BY v.creado_en DESC, v.id_venta DESC
     LIMIT 5'
)->fetchAll();

require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion tarjeta tarjeta-sesion">
      <p class="etiqueta">Sesión iniciada como</p>
<?php if ($datos_empleado): ?>
      <h2><?= e(trim($datos_empleado['nombre'] . ' ' . $datos_empleado['apellido_paterno'] . ' ' . ($datos_empleado['apellido_materno'] ?? ''))) ?></h2>
      <dl class="lista-datos">
        <div><dt>Puesto</dt><dd><?= e($datos_empleado['puesto']) ?></dd></div>
        <div><dt>Correo</dt><dd><?= e($datos_empleado['correo']) ?></dd></div>
        <div><dt>Teléfono</dt><dd><?= e($datos_empleado['telefono']) ?></dd></div>
      </dl>
<?php else: ?>
      <h2><?= e($empleado['nombre']) ?></h2>
<?php endif; ?>
    </section>

    <section class="panel-seccion">
      <h2>Ventas por estado</h2>
      <div class="tarjetas-datos">
<?php if ($ventas_estado === []): ?>
        <p class="texto-gris">Todavía no hay ventas.</p>
<?php endif; ?>
<?php foreach ($ventas_estado as $fila): ?>
        <div class="dato">
          <span class="estado estado-<?= e($fila['estado']) ?>"><?= e(ucfirst($fila['estado'])) ?></span>
          <strong><?= (int) $fila['ventas'] ?></strong>
          <span class="texto-gris"><?= e(dinero($fila['total'] ?? 0)) ?></span>
        </div>
<?php endforeach; ?>
      </div>

      <h2>La tienda hoy</h2>
      <div class="tarjetas-datos">
        <div class="dato"><span class="texto-gris">Productos activos</span><strong><?= $productos_activos ?></strong></div>
        <div class="dato"><span class="texto-gris">Con pocas existencias (≤ <?= LIMITE_POCAS_EXISTENCIAS ?>)</span><strong><?= count($existencias_bajas) ?></strong></div>
        <div class="dato"><span class="texto-gris">Mensajes sin leer</span><strong><?= $mensajes_nuevos ?></strong></div>
        <div class="dato"><span class="texto-gris">Clientes registrados</span><strong><?= $clientes ?></strong></div>
      </div>
    </section>

    <section class="panel-seccion">
      <h2>Más vendidos</h2>
<?php if ($mas_vendidos === []): ?>
      <p class="texto-gris">Aún no hay ventas registradas.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Producto</th><th>Marca</th><th>Color</th><th class="numero">Unidades</th><th class="numero">Total</th></tr>
          </thead>
          <tbody>
<?php foreach ($mas_vendidos as $fila): ?>
            <tr>
              <td><?= e($fila['producto']) ?></td>
              <td><?= e($fila['marca']) ?></td>
              <td><?= e($fila['color']) ?></td>
              <td class="numero"><?= (int) $fila['unidades'] ?></td>
              <td class="numero"><?= e(dinero($fila['total'])) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>

    <section class="panel-seccion">
      <h2>Últimas ventas</h2>
<?php if ($ultimas_ventas === []): ?>
      <p class="texto-gris">Todavía no hay ventas.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Venta</th><th>Cliente</th><th>Fecha</th><th>Estado</th><th class="numero">Total</th></tr>
          </thead>
          <tbody>
<?php foreach ($ultimas_ventas as $venta): ?>
            <tr>
              <td><a class="enlace-acento" href="<?= e(url('admin/venta.php?id=' . (int) $venta['id_venta'])) ?>">#<?= (int) $venta['id_venta'] ?></a></td>
              <td><?= e($venta['nombre'] . ' ' . $venta['apellido_paterno']) ?></td>
              <td><?= e(fecha($venta['creado_en'])) ?></td>
              <td><span class="estado estado-<?= e($venta['estado']) ?>"><?= e($venta['estado']) ?></span></td>
              <td class="numero"><?= e(dinero($venta['total'])) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>

    <section class="panel-seccion">
      <h2>Existencias bajas</h2>
<?php if ($existencias_bajas === []): ?>
      <p class="texto-gris">Todos los productos activos tienen más de <?= LIMITE_POCAS_EXISTENCIAS ?> piezas.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>SKU</th><th>Producto</th><th>Marca</th><th>Color</th><th class="numero">Existencias</th><th></th></tr>
          </thead>
          <tbody>
<?php foreach ($existencias_bajas as $p): ?>
            <tr>
              <td><?= e($p['sku']) ?></td>
              <td><?= e($p['nombre']) ?></td>
              <td><?= e($p['marca']) ?></td>
              <td><?= e($p['color']) ?></td>
              <td class="numero"><?= (int) $p['existencias'] ?></td>
              <td><a class="boton boton-borde boton-chico" href="<?= e(url('admin/producto-form.php?id=' . (int) $p['id_producto'])) ?>">Ver</a></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

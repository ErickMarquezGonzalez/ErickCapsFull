<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

$registros = consulta(
    "SELECT b.creado_en, b.id_venta, b.estado_anterior, b.estado_nuevo,
            c.nombre AS cliente_nombre, c.apellido_paterno AS cliente_apellido,
            CONCAT(e.nombre, ' ', e.apellido_paterno) AS empleado
     FROM bitacora_ventas b
     INNER JOIN ventas v ON v.id_venta = b.id_venta
     INNER JOIN clientes c ON c.id_cliente = v.id_cliente
     LEFT JOIN empleados e ON e.id_empleado = b.id_empleado
     ORDER BY b.creado_en DESC, b.id_bitacora DESC"
)->fetchAll();

$titulo = 'Bitácora de ventas';
$seccion = 'bitacora';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion">
      <p class="texto-gris">Cada cambio de estado de una venta queda registrado automáticamente, con la fecha y el empleado que lo hizo.</p>
<?php if (!$registros): ?>
      <p class="texto-gris">Todavía no hay cambios registrados.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Fecha</th><th>Venta</th><th>Cliente</th><th>Cambio</th><th>Empleado</th></tr></thead>
          <tbody>
<?php foreach ($registros as $r): ?>
            <tr class="fila-bitacora">
              <td><?= e(fecha($r['creado_en'])) ?></td>
              <td><a href="<?= e(url('admin/venta.php?id=' . $r['id_venta'])) ?>">V-<?= e(str_pad((string) $r['id_venta'], 5, '0', STR_PAD_LEFT)) ?></a></td>
              <td><?= e($r['cliente_nombre'] . ' ' . $r['cliente_apellido']) ?></td>
              <td><span class="estado estado-<?= e($r['estado_anterior']) ?>"><?= e($r['estado_anterior']) ?></span> → <span class="estado estado-<?= e($r['estado_nuevo']) ?>"><?= e($r['estado_nuevo']) ?></span></td>
              <td><?= e($r['empleado'] ?? 'Sistema') ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

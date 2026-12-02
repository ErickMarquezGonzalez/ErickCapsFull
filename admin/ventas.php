<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

$estados = ['pendiente', 'pagada', 'enviada', 'cancelada'];
$estado = campo('estado', 'get');
if (!in_array($estado, $estados, true)) {
    $estado = '';
}
$buscar = campo('buscar', 'get');

$condiciones = [];
$parametros = [];
if ($estado !== '') {
    $condiciones[] = 'v.estado = ?';
    $parametros[] = $estado;
}
if ($buscar !== '') {
    $condiciones[] = "(CONCAT_WS(' ', c.nombre, c.apellido_paterno, c.apellido_materno) LIKE ? OR c.correo LIKE ?)";
    $parametros[] = "%$buscar%";
    $parametros[] = "%$buscar%";
}
$donde = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$ventas = consulta(
    "SELECT v.id_venta, v.creado_en, v.estado, v.total,
            c.nombre, c.apellido_paterno, c.correo,
            CONCAT(e.nombre, ' ', e.apellido_paterno) AS atendio,
            (SELECT COALESCE(SUM(d.cantidad), 0) FROM venta_detalles d WHERE d.id_venta = v.id_venta) AS articulos
     FROM ventas v
     INNER JOIN clientes c ON c.id_cliente = v.id_cliente
     LEFT JOIN empleados e ON e.id_empleado = v.id_empleado
     $donde
     ORDER BY v.creado_en DESC, v.id_venta DESC",
    $parametros
)->fetchAll();

$titulo = 'Ventas';
$seccion = 'ventas';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion">
      <div class="panel-barra">
        <form method="get">
          <input type="search" name="buscar" value="<?= e($buscar) ?>" placeholder="Buscar cliente o correo" aria-label="Buscar cliente">
          <select name="estado" aria-label="Estado">
            <option value="">Todos los estados</option>
<?php foreach ($estados as $opcion): ?>
            <option value="<?= e($opcion) ?>"<?= $opcion === $estado ? ' selected' : '' ?>><?= e(ucfirst($opcion)) ?></option>
<?php endforeach; ?>
          </select>
          <button type="submit" class="boton boton-chico">Filtrar</button>
<?php if ($estado !== '' || $buscar !== ''): ?>
          <a href="<?= e(url('admin/ventas.php')) ?>" class="boton boton-borde boton-chico">Quitar filtros</a>
<?php endif; ?>
        </form>
        <p class="texto-gris"><?= count($ventas) ?> venta(s)</p>
      </div>

<?php if (!$ventas): ?>
      <p class="texto-gris">No hay ventas con esos filtros.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Folio</th><th>Fecha</th><th>Cliente</th><th class="numero">Artículos</th><th>Estado</th><th class="numero">Total</th><th>Atendió</th><th></th></tr>
          </thead>
          <tbody>
<?php foreach ($ventas as $v): ?>
            <tr>
              <td><?= e(folio_venta((int) $v['id_venta'])) ?></td>
              <td><?= e(fecha($v['creado_en'])) ?></td>
              <td><?= e($v['nombre'] . ' ' . $v['apellido_paterno']) ?><br><span class="texto-gris texto-chico"><?= e($v['correo']) ?></span></td>
              <td class="numero"><?= e($v['articulos']) ?></td>
              <td><span class="estado estado-<?= e($v['estado']) ?>"><?= e($v['estado']) ?></span></td>
              <td class="numero"><?= e(dinero($v['total'])) ?></td>
              <td><?= $v['atendio'] !== null ? e($v['atendio']) : '<span class="texto-gris">—</span>' ?></td>
              <td><a href="<?= e(url('admin/venta.php?id=' . $v['id_venta'])) ?>" class="boton boton-borde boton-chico">Ver</a></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

function folio_venta(int $id): string
{
    return 'V-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

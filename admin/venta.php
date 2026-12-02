<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

$estados = ['pendiente', 'pagada', 'enviada', 'cancelada'];
$id = entero('id');

$venta = consulta(
    "SELECT v.*, c.nombre, c.apellido_paterno, c.apellido_materno, c.correo,
            CONCAT(e.nombre, ' ', e.apellido_paterno) AS atendio
     FROM ventas v
     INNER JOIN clientes c ON c.id_cliente = v.id_cliente
     LEFT JOIN empleados e ON e.id_empleado = v.id_empleado
     WHERE v.id_venta = ?",
    [$id]
)->fetch();

if (!$venta) {
    no_encontrado();
}

if (es_post()) {
    csrf_verificar();
    $nuevo = campo('estado');
    if (!in_array($nuevo, $estados, true)) {
        aviso('error', 'Elige un estado válido.');
    } elseif ($nuevo === $venta['estado']) {
        aviso('info', 'La venta ya estaba en ese estado.');
    } else {
        try {
            consulta('SET @id_empleado = ?', [$empleado['id_empleado']]);
            consulta('UPDATE ventas SET estado = ?, id_empleado = ? WHERE id_venta = ?', [$nuevo, $empleado['id_empleado'], $id]);
            consulta('SET @id_empleado = NULL');
            aviso('exito', $nuevo === 'cancelada'
                ? 'Estado actualizado. La venta se canceló y las existencias regresaron al inventario.'
                : 'Estado actualizado.');
        } catch (PDOException $e) {
            $mensaje = mensaje_signal($e);
            if ($mensaje === null) {
                registrar_error('venta.php estado: ' . $e->getMessage());
                $mensaje = 'No se pudo cambiar el estado. Inténtalo de nuevo.';
            }
            aviso('error', $mensaje . '.');
        }
    }
    redirigir('admin/venta.php?id=' . $id);
}

$articulos = consulta(
    'SELECT p.nombre, p.color, p.sku, m.nombre AS marca, d.cantidad, d.precio_unitario, d.subtotal
     FROM venta_detalles d
     INNER JOIN productos p ON p.id_producto = d.id_producto
     INNER JOIN marcas m ON m.id_marca = p.id_marca
     WHERE d.id_venta = ?
     ORDER BY d.id_venta_detalle',
    [$id]
)->fetchAll();

$historial = consulta(
    "SELECT b.creado_en, b.estado_anterior, b.estado_nuevo, CONCAT(e.nombre, ' ', e.apellido_paterno) AS empleado
     FROM bitacora_ventas b
     LEFT JOIN empleados e ON e.id_empleado = b.id_empleado
     WHERE b.id_venta = ?
     ORDER BY b.creado_en DESC, b.id_bitacora DESC",
    [$id]
)->fetchAll();

$folio = 'V-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
$cancelada = $venta['estado'] === 'cancelada';

$titulo = 'Venta ' . $folio;
$seccion = 'ventas';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <p><a href="<?= e(url('admin/ventas.php')) ?>" class="enlace-acento">← Volver a ventas</a></p>

    <div class="tarjetas-datos">
      <div class="dato"><span class="texto-gris">Estado</span><strong><span class="estado estado-<?= e($venta['estado']) ?>"><?= e($venta['estado']) ?></span></strong></div>
      <div class="dato"><span class="texto-gris">Total</span><strong><?= e(dinero($venta['total'])) ?></strong></div>
      <div class="dato"><span class="texto-gris">Fecha</span><strong class="dato-texto"><?= e(fecha($venta['creado_en'])) ?></strong></div>
      <div class="dato"><span class="texto-gris">Atendió</span><strong class="dato-texto"><?= e($venta['atendio'] ?? '—') ?></strong></div>
    </div>

    <section class="panel-seccion rejilla-detalle">
      <div class="tarjeta">
        <h2>Cliente</h2>
        <p><strong><?= e(trim($venta['nombre'] . ' ' . $venta['apellido_paterno'] . ' ' . ($venta['apellido_materno'] ?? ''))) ?></strong></p>
        <p class="texto-gris"><?= e($venta['correo']) ?></p>
        <p>Teléfono: <?= e($venta['telefono_contacto']) ?></p>
        <p>Envío: <?= e($venta['direccion_envio']) ?></p>
      </div>
      <div class="tarjeta">
        <h2>Cambiar estado</h2>
        <form method="post">
          <?= csrf_campo() ?>
          <div class="campo">
            <label for="estado">Estado de la venta</label>
            <select id="estado" name="estado"<?= $cancelada ? ' disabled' : '' ?>>
<?php foreach ($estados as $opcion): ?>
              <option value="<?= e($opcion) ?>"<?= $opcion === $venta['estado'] ? ' selected' : '' ?>><?= e(ucfirst($opcion)) ?></option>
<?php endforeach; ?>
            </select>
          </div>
<?php if ($cancelada): ?>
          <p class="texto-gris">Esta venta está cancelada: su estado ya no puede cambiar.</p>
<?php else: ?>
          <p class="texto-gris">Si la cancelas, las existencias regresan al inventario.</p>
          <button type="submit" class="boton boton-chico">Guardar estado</button>
<?php endif; ?>
        </form>
      </div>
    </section>

    <section class="panel-seccion">
      <h2>Artículos</h2>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Producto</th><th>Marca</th><th>SKU</th><th class="numero">Cantidad</th><th class="numero">Precio</th><th class="numero">Subtotal</th></tr></thead>
          <tbody>
<?php foreach ($articulos as $a): ?>
            <tr>
              <td><?= e($a['nombre']) ?> <span class="texto-gris">(<?= e($a['color']) ?>)</span></td>
              <td><?= e($a['marca']) ?></td>
              <td><?= e($a['sku']) ?></td>
              <td class="numero"><?= e($a['cantidad']) ?></td>
              <td class="numero"><?= e(dinero($a['precio_unitario'])) ?></td>
              <td class="numero"><?= e(dinero($a['subtotal'])) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel-seccion">
      <h2>Historial</h2>
<?php if (!$historial): ?>
      <p class="texto-gris">Esta venta no ha cambiado de estado.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Fecha</th><th>Cambio</th><th>Quién</th></tr></thead>
          <tbody>
<?php foreach ($historial as $h): ?>
            <tr>
              <td><?= e(fecha($h['creado_en'])) ?></td>
              <td><span class="estado estado-<?= e($h['estado_anterior']) ?>"><?= e($h['estado_anterior']) ?></span> → <span class="estado estado-<?= e($h['estado_nuevo']) ?>"><?= e($h['estado_nuevo']) ?></span></td>
              <td><?= e($h['empleado'] ?? 'Sistema') ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

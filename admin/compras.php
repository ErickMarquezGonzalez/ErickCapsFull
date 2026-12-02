<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

const FILAS_COMPRA = 5;

$errores = [];
$valores = ['id_proveedor' => 0, 'producto' => [], 'cantidad' => [], 'costo' => []];

if (es_post()) {
    csrf_verificar();
    $id_proveedor = entero('id_proveedor', 'post');
    $lista = fn(string $nombre): array => array_values(array_map(
        fn($x) => is_scalar($x) ? trim((string) $x) : '',
        (array) ($_POST[$nombre] ?? [])
    ));
    $productos_post = $lista('producto');
    $cantidades_post = $lista('cantidad');
    $costos_post = $lista('costo');
    $valores = ['id_proveedor' => $id_proveedor, 'producto' => $productos_post, 'cantidad' => $cantidades_post, 'costo' => $costos_post];

    if (!consulta('SELECT 1 FROM proveedores WHERE id_proveedor = ?', [$id_proveedor])->fetchColumn()) {
        $errores[] = 'Elige un proveedor.';
    }

    $filas = [];
    for ($i = 0; $i < FILAS_COMPRA; $i++) {
        $producto = trim((string) ($productos_post[$i] ?? ''));
        $cantidad = trim((string) ($cantidades_post[$i] ?? ''));
        $costo = trim((string) ($costos_post[$i] ?? ''));
        if ($producto === '' && $cantidad === '' && $costo === '') {
            continue;
        }
        $n = $i + 1;
        if (!ctype_digit($producto) || !consulta('SELECT 1 FROM productos WHERE id_producto = ? AND activo = 1', [(int) $producto])->fetchColumn()) {
            $errores[] = "Fila $n: elige un producto.";
        }
        if (!ctype_digit($cantidad) || (int) $cantidad < 1 || (int) $cantidad > 100000) {
            $errores[] = "Fila $n: la cantidad debe ser un entero mayor que cero.";
        }
        if (!is_numeric($costo) || (float) $costo < 0 || (float) $costo > 99999999) {
            $errores[] = "Fila $n: el costo unitario no es válido.";
        }
        $filas[] = [(int) $producto, (int) $cantidad, round((float) $costo, 2)];
    }
    if (!$filas) {
        $errores[] = 'Agrega al menos un artículo a la compra.';
    }

    if (!$errores) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            consulta('INSERT INTO compras (id_proveedor, id_empleado) VALUES (?, ?)', [$id_proveedor, $empleado['id_empleado']]);
            $id_compra = (int) $pdo->lastInsertId();
            foreach ($filas as [$producto, $cantidad, $costo]) {
                consulta('INSERT INTO compra_detalles (id_compra, id_producto, cantidad, costo_unitario) VALUES (?, ?, ?, ?)',
                    [$id_compra, $producto, $cantidad, $costo]);
            }
            $pdo->commit();
            aviso('exito', 'Compra registrada: las existencias se actualizaron.');
            redirigir('admin/compras.php?id=' . $id_compra);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            registrar_error('compras.php: ' . $e->getMessage());
            $errores[] = mensaje_signal($e) ?? 'No se pudo registrar la compra. Inténtalo de nuevo.';
        }
    }
}

$detalle = null;
$id_ver = entero('id');
if ($id_ver > 0) {
    $detalle = consulta(
        "SELECT co.id_compra, co.total, co.creado_en, pr.empresa, pr.contacto,
                CONCAT(e.nombre, ' ', e.apellido_paterno) AS empleado
         FROM compras co
         INNER JOIN proveedores pr ON pr.id_proveedor = co.id_proveedor
         LEFT JOIN empleados e ON e.id_empleado = co.id_empleado
         WHERE co.id_compra = ?",
        [$id_ver]
    )->fetch();
    if (!$detalle) {
        no_encontrado();
    }
    $detalle['articulos'] = consulta(
        'SELECT p.nombre, p.color, p.sku, d.cantidad, d.costo_unitario, d.cantidad * d.costo_unitario AS importe
         FROM compra_detalles d
         INNER JOIN productos p ON p.id_producto = d.id_producto
         WHERE d.id_compra = ?
         ORDER BY d.id_compra_detalle',
        [$id_ver]
    )->fetchAll();
}

$compras = consulta(
    "SELECT co.id_compra, co.total, co.creado_en, pr.empresa,
            CONCAT(e.nombre, ' ', e.apellido_paterno) AS empleado,
            COALESCE(SUM(d.cantidad), 0) AS piezas,
            GROUP_CONCAT(CONCAT(d.cantidad, ' × ', p.nombre, ' (', p.color, ')') ORDER BY d.id_compra_detalle SEPARATOR ', ') AS resumen
     FROM compras co
     INNER JOIN proveedores pr ON pr.id_proveedor = co.id_proveedor
     LEFT JOIN empleados e ON e.id_empleado = co.id_empleado
     LEFT JOIN compra_detalles d ON d.id_compra = co.id_compra
     LEFT JOIN productos p ON p.id_producto = d.id_producto
     GROUP BY co.id_compra, co.total, co.creado_en, pr.empresa, e.nombre, e.apellido_paterno
     ORDER BY co.creado_en DESC, co.id_compra DESC"
)->fetchAll();

$proveedores = consulta('SELECT id_proveedor, empresa FROM proveedores ORDER BY empresa')->fetchAll();
$productos = consulta('SELECT id_producto, nombre, color, sku, existencias FROM productos WHERE activo = 1 ORDER BY nombre, color')->fetchAll();

$titulo = 'Compras a proveedores';
$seccion = 'compras';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
<?php if ($detalle): ?>
    <section class="panel-seccion tarjeta">
      <div class="panel-barra">
        <h2>Compra C-<?= e(str_pad((string) $detalle['id_compra'], 5, '0', STR_PAD_LEFT)) ?></h2>
        <a href="<?= e(url('admin/compras.php')) ?>" class="boton boton-borde boton-chico">Cerrar detalle</a>
      </div>
      <p><strong><?= e($detalle['empresa']) ?></strong> · <?= e($detalle['contacto']) ?></p>
      <p class="texto-gris"><?= e(fecha($detalle['creado_en'])) ?> · Registró: <?= e($detalle['empleado'] ?? '—') ?></p>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Producto</th><th>SKU</th><th class="numero">Cantidad</th><th class="numero">Costo unitario</th><th class="numero">Importe</th></tr></thead>
          <tbody>
<?php foreach ($detalle['articulos'] as $a): ?>
            <tr>
              <td><?= e($a['nombre']) ?> <span class="texto-gris">(<?= e($a['color']) ?>)</span></td>
              <td><?= e($a['sku']) ?></td>
              <td class="numero"><?= e($a['cantidad']) ?></td>
              <td class="numero"><?= e(dinero($a['costo_unitario'])) ?></td>
              <td class="numero"><?= e(dinero($a['importe'])) ?></td>
            </tr>
<?php endforeach; ?>
            <tr><td colspan="4" class="numero"><strong>Total</strong></td><td class="numero"><strong><?= e(dinero($detalle['total'])) ?></strong></td></tr>
          </tbody>
        </table>
      </div>
    </section>
<?php endif; ?>

    <section class="panel-seccion">
      <h2>Compras registradas</h2>
<?php if (!$compras): ?>
      <p class="texto-gris">Todavía no hay compras.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Folio</th><th>Fecha</th><th>Proveedor</th><th>Artículos</th><th class="numero">Piezas</th><th class="numero">Total</th><th>Registró</th><th></th></tr></thead>
          <tbody>
<?php foreach ($compras as $c): ?>
            <tr>
              <td>C-<?= e(str_pad((string) $c['id_compra'], 5, '0', STR_PAD_LEFT)) ?></td>
              <td><?= e(fecha($c['creado_en'])) ?></td>
              <td><?= e($c['empresa']) ?></td>
              <td class="texto-chico"><?= e($c['resumen'] ?? '') ?></td>
              <td class="numero"><?= e($c['piezas']) ?></td>
              <td class="numero"><?= e(dinero($c['total'])) ?></td>
              <td><?= e($c['empleado'] ?? '—') ?></td>
              <td><a href="<?= e(url('admin/compras.php?id=' . $c['id_compra'])) ?>" class="boton boton-borde boton-chico">Ver</a></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>

    <section class="panel-seccion tarjeta" id="registrar">
      <h2>Registrar compra</h2>
<?php foreach ($errores as $error): ?>
      <p class="aviso aviso-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
      <form method="post" action="<?= e(url('admin/compras.php')) ?>#registrar">
        <?= csrf_campo() ?>
        <div class="campo">
          <label for="id_proveedor">Proveedor</label>
          <select id="id_proveedor" name="id_proveedor" required>
            <option value="">Elige un proveedor</option>
<?php foreach ($proveedores as $p): ?>
            <option value="<?= e($p['id_proveedor']) ?>"<?= (int) $valores['id_proveedor'] === (int) $p['id_proveedor'] ? ' selected' : '' ?>><?= e($p['empresa']) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <p class="texto-gris">Llena una fila por producto; las filas vacías se ignoran.</p>
        <div class="tabla-contenedor">
          <table class="tabla filas-compra">
            <thead><tr><th>Producto</th><th>Cantidad</th><th>Costo unitario</th></tr></thead>
            <tbody>
<?php for ($i = 0; $i < FILAS_COMPRA; $i++): ?>
              <tr>
                <td>
                  <select name="producto[]" aria-label="Producto de la fila <?= $i + 1 ?>">
                    <option value="">—</option>
<?php foreach ($productos as $p): ?>
                    <option value="<?= e($p['id_producto']) ?>"<?= (string) ($valores['producto'][$i] ?? '') === (string) $p['id_producto'] ? ' selected' : '' ?>><?= e($p['nombre'] . ' (' . $p['color'] . ') · ' . $p['sku'] . ' · ' . $p['existencias'] . ' en existencia') ?></option>
<?php endforeach; ?>
                  </select>
                </td>
                <td><input type="number" name="cantidad[]" min="1" step="1" class="entrada-chica" value="<?= e($valores['cantidad'][$i] ?? '') ?>" aria-label="Cantidad de la fila <?= $i + 1 ?>"></td>
                <td><input type="number" name="costo[]" min="0" step="0.01" class="entrada-chica" value="<?= e($valores['costo'][$i] ?? '') ?>" aria-label="Costo unitario de la fila <?= $i + 1 ?>"></td>
              </tr>
<?php endfor; ?>
            </tbody>
          </table>
        </div>
        <button type="submit" class="boton">Registrar compra</button>
      </form>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

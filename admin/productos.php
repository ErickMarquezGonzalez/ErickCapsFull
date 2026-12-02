<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();
$titulo = 'Productos';
$seccion = 'productos';
$css = ['admin-catalogo'];

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');
    $id = entero('id_producto', 'post');
    $volver = 'admin/productos.php' . (preg_match('/^\?[A-Za-z0-9_=&%.+\-]*$/', campo('volver')) ? campo('volver') : '');

    $existe = $id > 0 && consulta('SELECT 1 FROM productos WHERE id_producto = ?', [$id])->fetchColumn();
    if (!$existe) {
        aviso('error', 'Ese producto no existe.');
        redirigir($volver);
    }

    try {
        switch ($accion) {
            case 'precio':
                $texto = campo('precio');
                if (!is_numeric($texto) || (float) $texto < 0 || (float) $texto > 99999999) {
                    aviso('error', 'El precio debe ser un número mayor o igual a 0.');
                    break;
                }
                llamar('sp_actualizar_precio', [$id, round((float) $texto, 2)]);
                aviso('exito', 'Precio actualizado.');
                break;

            case 'eliminar':
                $resultado = llamar('sp_eliminar_producto', [$id])[0]['resultado'] ?? '';
                if ($resultado === 'eliminado') {
                    aviso('exito', 'Producto eliminado.');
                } else {
                    aviso('info', 'El producto tiene ventas o compras: se desactivó y ya no aparece en la tienda.');
                }
                break;

            case 'activar':
                consulta('UPDATE productos SET activo = 1 WHERE id_producto = ?', [$id]);
                aviso('exito', 'Producto reactivado: ya aparece en la tienda.');
                break;

            default:
                aviso('error', 'Acción no válida.');
        }
    } catch (PDOException $ex) {
        registrar_error('admin/productos.php: ' . $ex->getMessage());
        aviso('error', mensaje_signal($ex) ?? 'No se pudo completar la acción. Inténtalo de nuevo.');
    }
    redirigir($volver);
}

$q = campo('q', 'get');
$filtro_activo = campo('activo', 'get');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.nombre LIKE ? OR p.sku LIKE ? OR m.nombre LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($filtro_activo === '1' || $filtro_activo === '0') {
    $where[] = 'p.activo = ?';
    $params[] = (int) $filtro_activo;
}

$productos = consulta(
    'SELECT p.id_producto, p.sku, p.nombre, p.color, p.talla, p.precio, p.existencias, p.imagen,
            p.destacado, p.exclusivo, p.activo,
            m.nombre AS marca, c.nombre AS categoria, pr.empresa AS proveedor
     FROM productos p
     INNER JOIN marcas m       ON m.id_marca = p.id_marca
     INNER JOIN categorias c   ON c.id_categoria = p.id_categoria
     INNER JOIN proveedores pr ON pr.id_proveedor = p.id_proveedor'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . ' ORDER BY p.activo DESC, p.nombre, p.color',
    $params
)->fetchAll();

$consulta_actual = $_GET ? '?' . http_build_query(array_intersect_key($_GET, ['q' => 1, 'activo' => 1])) : '';

require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <div class="panel-barra">
      <form method="get" role="search">
        <label class="oculto" for="q">Buscar</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nombre, SKU o marca">
        <label class="oculto" for="activo">Estado</label>
        <select id="activo" name="activo">
          <option value="">Todos</option>
          <option value="1"<?= $filtro_activo === '1' ? ' selected' : '' ?>>Solo activos</option>
          <option value="0"<?= $filtro_activo === '0' ? ' selected' : '' ?>>Solo inactivos</option>
        </select>
        <button type="submit" class="boton boton-borde boton-chico">Filtrar</button>
<?php if ($q !== '' || $filtro_activo !== ''): ?>
        <a href="<?= e(url('admin/productos.php')) ?>" class="boton boton-borde boton-chico">Quitar filtros</a>
<?php endif; ?>
      </form>
      <a href="<?= e(url('admin/producto-form.php')) ?>" class="boton boton-chico">Nuevo producto</a>
    </div>

    <p class="texto-gris resumen-lista"><?= count($productos) ?> producto(s)</p>

<?php if ($productos === []): ?>
    <p class="texto-gris">No hay productos con esos filtros.</p>
<?php else: ?>
    <div class="tabla-contenedor">
      <table class="tabla tabla-productos">
        <thead>
          <tr>
            <th>Foto</th><th>Producto</th><th>Marca</th><th>Categoría</th><th>Proveedor</th>
            <th>Precio</th><th class="numero">Existencias</th><th>Estado</th><th>Acciones</th>
          </tr>
        </thead>
        <tbody>
<?php foreach ($productos as $p): $id = (int) $p['id_producto']; ?>
          <tr<?= $p['activo'] ? '' : ' class="fila-inactiva"' ?>>
            <td><img class="miniatura" src="<?= e(url($p['imagen'])) ?>" alt="" width="56" height="56" loading="lazy"></td>
            <td><strong><?= e($p['nombre']) ?></strong><br><span class="texto-gris"><?= e($p['color']) ?> · <?= e($p['talla']) ?></span><br><span class="sku"><?= e($p['sku']) ?></span></td>
            <td><?= e($p['marca']) ?></td>
            <td><?= e($p['categoria']) ?></td>
            <td><?= e($p['proveedor']) ?></td>
            <td>
              <form method="post" class="form-precio">
                <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="precio">
                <input type="hidden" name="id_producto" value="<?= $id ?>">
                <input type="hidden" name="volver" value="<?= e($consulta_actual) ?>">
                <label class="oculto" for="precio-<?= $id ?>">Precio de <?= e($p['nombre']) ?></label>
                <input type="number" id="precio-<?= $id ?>" name="precio" class="entrada-chica" value="<?= e($p['precio']) ?>" min="0" step="0.01" required>
                <button type="submit" class="boton boton-borde boton-chico">Guardar</button>
              </form>
            </td>
            <td class="numero"><?= (int) $p['existencias'] ?></td>
            <td>
              <div class="etiquetas-producto">
<?php if ($p['activo']): ?>
                <span class="estado estado-pagada">Activo</span>
<?php else: ?>
                <span class="estado estado-cancelada">Inactivo</span>
<?php endif; ?>
<?php if ($p['destacado']): ?>
                <span class="estado estado-enviada">Destacado</span>
<?php endif; ?>
<?php if ($p['exclusivo']): ?>
                <span class="estado estado-pendiente">Exclusivo</span>
<?php endif; ?>
              </div>
            </td>
            <td>
              <div class="acciones-fila">
                <a href="<?= e(url('admin/producto-form.php?id=' . $id)) ?>" class="boton boton-borde boton-chico">Editar</a>
<?php if ($p['activo']): ?>
                <form method="post" onsubmit="return confirm('¿Eliminar este producto? Si tiene ventas o compras solo se desactivará.')">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id_producto" value="<?= $id ?>">
                  <input type="hidden" name="volver" value="<?= e($consulta_actual) ?>">
                  <button type="submit" class="boton boton-peligro boton-chico">Eliminar</button>
                </form>
<?php else: ?>
                <form method="post">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="activar">
                  <input type="hidden" name="id_producto" value="<?= $id ?>">
                  <input type="hidden" name="volver" value="<?= e($consulta_actual) ?>">
                  <button type="submit" class="boton boton-chico">Reactivar</button>
                </form>
<?php endif; ?>
              </div>
            </td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin-pie.php';

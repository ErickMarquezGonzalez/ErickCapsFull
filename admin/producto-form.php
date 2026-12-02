<?php
require_once __DIR__ . '/../includes/funciones.php';
require_once __DIR__ . '/../includes/subidas.php';
$empleado = requiere_empleado();
$seccion = 'productos';
$css = ['admin-catalogo'];

$id = entero('id');
$editando = $id > 0;

$producto = null;
if ($editando) {
    $producto = consulta('SELECT * FROM productos WHERE id_producto = ?', [$id])->fetch();
    if (!$producto) {
        no_encontrado();
    }
}
$titulo = $editando ? 'Editar producto' : 'Nuevo producto';

$marcas = consulta('SELECT id_marca, nombre FROM marcas ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
$categorias = consulta('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll(PDO::FETCH_KEY_PAIR);
$proveedores = consulta('SELECT id_proveedor, empresa FROM proveedores ORDER BY empresa')->fetchAll(PDO::FETCH_KEY_PAIR);

$v = [
    'sku' => $producto['sku'] ?? '',
    'nombre' => $producto['nombre'] ?? '',
    'descripcion' => $producto['descripcion'] ?? '',
    'id_marca' => (int) ($producto['id_marca'] ?? 0),
    'id_categoria' => (int) ($producto['id_categoria'] ?? 0),
    'id_proveedor' => (int) ($producto['id_proveedor'] ?? 0),
    'color' => $producto['color'] ?? '',
    'talla' => $producto['talla'] ?? 'Unitalla',
    'precio' => $producto['precio'] ?? '',
    'existencias' => $producto['existencias'] ?? '0',
    'destacado' => (int) ($producto['destacado'] ?? 0),
    'exclusivo' => (int) ($producto['exclusivo'] ?? 0),
    'activo' => (int) ($producto['activo'] ?? 1),
];
$errores = [];

if (es_post()) {
    csrf_verificar();

    foreach (['sku', 'nombre', 'descripcion', 'color', 'talla', 'precio', 'existencias'] as $c) {
        $v[$c] = campo($c);
    }
    $v['sku'] = strtoupper($v['sku']);
    foreach (['id_marca', 'id_categoria', 'id_proveedor'] as $c) {
        $v[$c] = entero($c, 'post');
    }
    foreach (['destacado', 'exclusivo', 'activo'] as $c) {
        $v[$c] = isset($_POST[$c]) ? 1 : 0;
    }
    if ($editando) {
        $v['existencias'] = (string) $producto['existencias'];
    }

    if ($v['sku'] === '') {
        $errores['sku'] = 'Escribe el SKU.';
    } elseif (!preg_match('/^[A-Z0-9][A-Z0-9\-]{1,29}$/', $v['sku'])) {
        $errores['sku'] = 'Solo letras, números y guiones (2 a 30 caracteres).';
    }
    if ($v['nombre'] === '') {
        $errores['nombre'] = 'Escribe el nombre.';
    } elseif (mb_strlen($v['nombre']) > 100) {
        $errores['nombre'] = 'Máximo 100 caracteres.';
    }
    if (mb_strlen($v['descripcion']) > 5000) {
        $errores['descripcion'] = 'Máximo 5000 caracteres.';
    }
    if (!isset($marcas[$v['id_marca']])) {
        $errores['id_marca'] = 'Elige una marca.';
    }
    if (!isset($categorias[$v['id_categoria']])) {
        $errores['id_categoria'] = 'Elige una categoría.';
    }
    if (!isset($proveedores[$v['id_proveedor']])) {
        $errores['id_proveedor'] = 'Elige un proveedor.';
    }
    if ($v['color'] === '') {
        $errores['color'] = 'Escribe el color.';
    } elseif (mb_strlen($v['color']) > 30) {
        $errores['color'] = 'Máximo 30 caracteres.';
    }
    if ($v['talla'] === '') {
        $errores['talla'] = 'Escribe la talla (por ejemplo Unitalla).';
    } elseif (mb_strlen($v['talla']) > 15) {
        $errores['talla'] = 'Máximo 15 caracteres.';
    }
    if (!is_numeric($v['precio']) || (float) $v['precio'] < 0 || (float) $v['precio'] > 99999999) {
        $errores['precio'] = 'El precio debe ser un número mayor o igual a 0.';
    }
    if (!$editando && !preg_match('/^\d{1,6}$/', $v['existencias'])) {
        $errores['existencias'] = 'Las existencias deben ser un número entero de 0 en adelante.';
    }
    if (!isset($errores['sku'])) {
        $repetido = consulta('SELECT 1 FROM productos WHERE sku = ? AND id_producto <> ?', [$v['sku'], $id])->fetchColumn();
        if ($repetido) {
            $errores['sku'] = 'Ya existe un producto con ese SKU.';
        }
    }

    $imagen = $producto['imagen'] ?? 'img/productos/generica.svg';
    $hay_archivo = isset($_FILES['imagen']) && ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($errores === [] && $hay_archivo) {
        try {
            $imagen = guardar_imagen($_FILES['imagen']);
        } catch (RuntimeException $ex) {
            $errores['imagen'] = $ex->getMessage();
        }
    }

    if ($errores === []) {
        $precio = round((float) $v['precio'], 2);
        try {
            if ($editando) {
                consulta(
                    'UPDATE productos SET sku = ?, nombre = ?, descripcion = ?, id_marca = ?, id_categoria = ?, id_proveedor = ?,
                            color = ?, talla = ?, precio = ?, imagen = ?, destacado = ?, exclusivo = ?, activo = ?
                     WHERE id_producto = ?',
                    [$v['sku'], $v['nombre'], $v['descripcion'] !== '' ? $v['descripcion'] : null, $v['id_marca'], $v['id_categoria'],
                     $v['id_proveedor'], $v['color'], $v['talla'], $precio, $imagen, $v['destacado'], $v['exclusivo'], $v['activo'], $id]
                );
                aviso('exito', 'Producto actualizado.');
            } else {
                $nuevo = (int) (llamar('sp_registrar_producto', [
                    $v['sku'], $v['nombre'], $v['descripcion'] !== '' ? $v['descripcion'] : null, $v['id_marca'], $v['id_categoria'],
                    $v['id_proveedor'], $v['color'], $v['talla'], $precio, (int) $v['existencias'], $imagen,
                ])[0]['id_producto'] ?? 0);
                consulta(
                    'UPDATE productos SET destacado = ?, exclusivo = ?, activo = ? WHERE id_producto = ?',
                    [$v['destacado'], $v['exclusivo'], $v['activo'], $nuevo]
                );
                aviso('exito', 'Producto «' . $v['nombre'] . '» dado de alta.');
            }
            redirigir('admin/productos.php');
        } catch (PDOException $ex) {
            if ($imagen !== ($producto['imagen'] ?? 'img/productos/generica.svg') && str_starts_with($imagen, 'img/productos/subidas/')) {
                @unlink(__DIR__ . '/../' . $imagen);
            }
            if (($ex->errorInfo[1] ?? 0) === 1062) {
                $errores['sku'] = 'Ya existe un producto con ese SKU.';
            } else {
                registrar_error('admin/producto-form.php: ' . $ex->getMessage());
                $errores['general'] = mensaje_signal($ex) ?? 'No se pudo guardar el producto. Inténtalo de nuevo.';
            }
        }
    }
}

function error_de(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error-campo" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>' : '';
}

function aria_error(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' aria-invalid="true" aria-describedby="error-' . e($campo) . '"' : '';
}

require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <p><a class="enlace-acento" href="<?= e(url('admin/productos.php')) ?>">← Volver a productos</a></p>

<?php if ($errores): ?>
    <p class="aviso aviso-error" role="alert"><?= e($errores['general'] ?? 'Revisa los campos marcados.') ?></p>
<?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="tarjeta form-producto" novalidate>
      <?= csrf_campo() ?>
      <input type="hidden" name="MAX_FILE_SIZE" value="<?= SUBIDAS_MAX_BYTES ?>">
      <div class="rejilla-form">
        <div class="campo">
          <label for="sku">SKU</label>
          <input type="text" id="sku" name="sku" value="<?= e($v['sku']) ?>" maxlength="30" required<?= aria_error($errores, 'sku') ?>>
          <?= error_de($errores, 'sku') ?>
        </div>
        <div class="campo">
          <label for="nombre">Nombre</label>
          <input type="text" id="nombre" name="nombre" value="<?= e($v['nombre']) ?>" maxlength="100" required<?= aria_error($errores, 'nombre') ?>>
          <?= error_de($errores, 'nombre') ?>
        </div>
        <div class="campo completo">
          <label for="descripcion">Descripción</label>
          <textarea id="descripcion" name="descripcion" maxlength="5000"<?= aria_error($errores, 'descripcion') ?>><?= e($v['descripcion']) ?></textarea>
          <?= error_de($errores, 'descripcion') ?>
        </div>
        <div class="campo">
          <label for="id_marca">Marca</label>
          <select id="id_marca" name="id_marca" required<?= aria_error($errores, 'id_marca') ?>>
            <option value="">Elige…</option>
<?php foreach ($marcas as $clave => $nombre): ?>
            <option value="<?= (int) $clave ?>"<?= $clave === $v['id_marca'] ? ' selected' : '' ?>><?= e($nombre) ?></option>
<?php endforeach; ?>
          </select>
          <?= error_de($errores, 'id_marca') ?>
        </div>
        <div class="campo">
          <label for="id_categoria">Categoría</label>
          <select id="id_categoria" name="id_categoria" required<?= aria_error($errores, 'id_categoria') ?>>
            <option value="">Elige…</option>
<?php foreach ($categorias as $clave => $nombre): ?>
            <option value="<?= (int) $clave ?>"<?= $clave === $v['id_categoria'] ? ' selected' : '' ?>><?= e($nombre) ?></option>
<?php endforeach; ?>
          </select>
          <?= error_de($errores, 'id_categoria') ?>
        </div>
        <div class="campo">
          <label for="id_proveedor">Proveedor</label>
          <select id="id_proveedor" name="id_proveedor" required<?= aria_error($errores, 'id_proveedor') ?>>
            <option value="">Elige…</option>
<?php foreach ($proveedores as $clave => $nombre): ?>
            <option value="<?= (int) $clave ?>"<?= $clave === $v['id_proveedor'] ? ' selected' : '' ?>><?= e($nombre) ?></option>
<?php endforeach; ?>
          </select>
          <?= error_de($errores, 'id_proveedor') ?>
        </div>
        <div class="campo">
          <label for="color">Color</label>
          <input type="text" id="color" name="color" value="<?= e($v['color']) ?>" maxlength="30" required<?= aria_error($errores, 'color') ?>>
          <?= error_de($errores, 'color') ?>
        </div>
        <div class="campo">
          <label for="talla">Talla</label>
          <input type="text" id="talla" name="talla" value="<?= e($v['talla']) ?>" maxlength="15" required<?= aria_error($errores, 'talla') ?>>
          <?= error_de($errores, 'talla') ?>
        </div>
        <div class="campo">
          <label for="precio">Precio (MXN)</label>
          <input type="number" id="precio" name="precio" value="<?= e($v['precio']) ?>" min="0" step="0.01" required<?= aria_error($errores, 'precio') ?>>
          <?= error_de($errores, 'precio') ?>
        </div>
        <div class="campo">
          <label for="existencias">Existencias</label>
<?php if ($editando): ?>
          <input type="number" id="existencias" value="<?= (int) $v['existencias'] ?>" readonly aria-describedby="nota-existencias">
          <p class="texto-gris nota-campo" id="nota-existencias">Las existencias cambian con las compras a proveedores y las ventas.</p>
<?php else: ?>
          <input type="number" id="existencias" name="existencias" value="<?= e($v['existencias']) ?>" min="0" step="1" required<?= aria_error($errores, 'existencias') ?>>
          <?= error_de($errores, 'existencias') ?>
<?php endif; ?>
        </div>
        <div class="campo completo">
          <label for="imagen">Imagen <span class="texto-gris">(JPG, PNG o WebP, máximo 2 MB<?= $editando ? '; déjala vacía para conservar la actual' : '' ?>)</span></label>
          <div class="campo-imagen">
<?php if ($editando): ?>
            <img class="miniatura" src="<?= e(url($producto['imagen'])) ?>" alt="Imagen actual" width="56" height="56">
<?php endif; ?>
            <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp"<?= aria_error($errores, 'imagen') ?>>
          </div>
          <?= error_de($errores, 'imagen') ?>
        </div>
        <div class="campo completo casillas-producto">
          <label class="casilla"><input type="checkbox" name="destacado" value="1"<?= $v['destacado'] ? ' checked' : '' ?>> Destacado (sale en el inicio)</label>
          <label class="casilla"><input type="checkbox" name="exclusivo" value="1"<?= $v['exclusivo'] ? ' checked' : '' ?>> Exclusivo</label>
          <label class="casilla"><input type="checkbox" name="activo" value="1"<?= $v['activo'] ? ' checked' : '' ?>> Activo (visible en la tienda)</label>
        </div>
      </div>
      <div class="botones">
        <button type="submit" class="boton"><?= $editando ? 'Guardar cambios' : 'Dar de alta' ?></button>
        <a href="<?= e(url('admin/productos.php')) ?>" class="boton boton-borde">Cancelar</a>
      </div>
    </form>
<?php require __DIR__ . '/../includes/admin-pie.php';

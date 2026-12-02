<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();
$titulo = 'Categorías y marcas';
$seccion = 'categorias';
$css = ['admin-catalogo'];

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');
    $nombre = campo('nombre');
    $descripcion = campo('descripcion');

    try {
        switch ($accion) {
            case 'categoria_crear':
            case 'categoria_editar':
                if ($nombre === '' || mb_strlen($nombre) > 50) {
                    aviso('error', 'El nombre de la categoría es obligatorio (máximo 50 caracteres).');
                    break;
                }
                if (mb_strlen($descripcion) > 255) {
                    aviso('error', 'La descripción admite máximo 255 caracteres.');
                    break;
                }
                if ($accion === 'categoria_crear') {
                    consulta('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)', [$nombre, $descripcion !== '' ? $descripcion : null]);
                    aviso('exito', 'Categoría «' . $nombre . '» creada.');
                } else {
                    consulta('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id_categoria = ?',
                        [$nombre, $descripcion !== '' ? $descripcion : null, entero('id_categoria', 'post')]);
                    aviso('exito', 'Categoría actualizada.');
                }
                break;

            case 'categoria_eliminar':
                $borradas = consulta('DELETE FROM categorias WHERE id_categoria = ?', [entero('id_categoria', 'post')])->rowCount();
                aviso($borradas ? 'exito' : 'error', $borradas ? 'Categoría eliminada.' : 'Esa categoría no existe.');
                break;

            case 'marca_crear':
            case 'marca_editar':
                if ($nombre === '' || mb_strlen($nombre) > 50) {
                    aviso('error', 'El nombre de la marca es obligatorio (máximo 50 caracteres).');
                    break;
                }
                if ($accion === 'marca_crear') {
                    consulta('INSERT INTO marcas (nombre) VALUES (?)', [$nombre]);
                    aviso('exito', 'Marca «' . $nombre . '» creada.');
                } else {
                    consulta('UPDATE marcas SET nombre = ? WHERE id_marca = ?', [$nombre, entero('id_marca', 'post')]);
                    aviso('exito', 'Marca actualizada.');
                }
                break;

            case 'marca_eliminar':
                $borradas = consulta('DELETE FROM marcas WHERE id_marca = ?', [entero('id_marca', 'post')])->rowCount();
                aviso($borradas ? 'exito' : 'error', $borradas ? 'Marca eliminada.' : 'Esa marca no existe.');
                break;

            default:
                aviso('error', 'Acción no válida.');
        }
    } catch (PDOException $ex) {
        $codigo = $ex->errorInfo[1] ?? 0;
        if ($codigo === 1062) {
            aviso('error', str_starts_with($accion, 'marca') ? 'Ya existe una marca con ese nombre.' : 'Ya existe una categoría con ese nombre.');
        } elseif ($codigo === 1451) {
            aviso('error', 'No se puede borrar: tiene productos.');
        } else {
            registrar_error('admin/categorias.php: ' . $ex->getMessage());
            aviso('error', 'No se pudo completar la acción. Inténtalo de nuevo.');
        }
    }
    redirigir('admin/categorias.php');
}

$categorias = consulta(
    'SELECT c.id_categoria, c.nombre, c.descripcion, COUNT(p.id_producto) AS productos
     FROM categorias c
     LEFT JOIN productos p ON p.id_categoria = c.id_categoria
     GROUP BY c.id_categoria, c.nombre, c.descripcion
     ORDER BY c.nombre'
)->fetchAll();

$marcas = consulta(
    'SELECT m.id_marca, m.nombre, COUNT(p.id_producto) AS productos
     FROM marcas m
     LEFT JOIN productos p ON p.id_marca = m.id_marca
     GROUP BY m.id_marca, m.nombre
     ORDER BY m.nombre'
)->fetchAll();

require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion" id="categorias">
      <h2>Categorías</h2>
      <form method="post" class="tarjeta form-alta">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="categoria_crear">
        <div class="campo">
          <label for="cat-nombre">Nombre</label>
          <input type="text" id="cat-nombre" name="nombre" maxlength="50" required>
        </div>
        <div class="campo">
          <label for="cat-descripcion">Descripción</label>
          <input type="text" id="cat-descripcion" name="descripcion" maxlength="255">
        </div>
        <button type="submit" class="boton boton-chico">Agregar categoría</button>
      </form>

      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Nombre y descripción</th><th class="numero">Productos</th><th>Eliminar</th></tr>
          </thead>
          <tbody>
<?php foreach ($categorias as $c): $id = (int) $c['id_categoria']; ?>
            <tr>
              <td>
                <form method="post" class="form-en-linea">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="categoria_editar">
                  <input type="hidden" name="id_categoria" value="<?= $id ?>">
                  <label class="oculto" for="cat-nombre-<?= $id ?>">Nombre</label>
                  <input type="text" id="cat-nombre-<?= $id ?>" name="nombre" value="<?= e($c['nombre']) ?>" maxlength="50" required>
                  <label class="oculto" for="cat-desc-<?= $id ?>">Descripción</label>
                  <input type="text" id="cat-desc-<?= $id ?>" name="descripcion" value="<?= e($c['descripcion']) ?>" maxlength="255" placeholder="Descripción">
                  <button type="submit" class="boton boton-borde boton-chico">Guardar</button>
                </form>
              </td>
              <td class="numero"><?= (int) $c['productos'] ?></td>
              <td>
                <form method="post" onsubmit="return confirm('¿Eliminar esta categoría?')">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="categoria_eliminar">
                  <input type="hidden" name="id_categoria" value="<?= $id ?>">
                  <button type="submit" class="boton boton-peligro boton-chico"<?= $c['productos'] > 0 ? ' title="Tiene productos: no se puede borrar"' : '' ?>>Eliminar</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="panel-seccion" id="marcas">
      <h2>Marcas</h2>
      <form method="post" class="tarjeta form-alta">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="marca_crear">
        <div class="campo">
          <label for="marca-nombre">Nombre</label>
          <input type="text" id="marca-nombre" name="nombre" maxlength="50" required>
        </div>
        <button type="submit" class="boton boton-chico">Agregar marca</button>
      </form>

      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Nombre</th><th class="numero">Productos</th><th>Eliminar</th></tr>
          </thead>
          <tbody>
<?php foreach ($marcas as $m): $id = (int) $m['id_marca']; ?>
            <tr>
              <td>
                <form method="post" class="form-en-linea">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="marca_editar">
                  <input type="hidden" name="id_marca" value="<?= $id ?>">
                  <label class="oculto" for="marca-nombre-<?= $id ?>">Nombre</label>
                  <input type="text" id="marca-nombre-<?= $id ?>" name="nombre" value="<?= e($m['nombre']) ?>" maxlength="50" required>
                  <button type="submit" class="boton boton-borde boton-chico">Guardar</button>
                </form>
              </td>
              <td class="numero"><?= (int) $m['productos'] ?></td>
              <td>
                <form method="post" onsubmit="return confirm('¿Eliminar esta marca?')">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="marca_eliminar">
                  <input type="hidden" name="id_marca" value="<?= $id ?>">
                  <button type="submit" class="boton boton-peligro boton-chico"<?= $m['productos'] > 0 ? ' title="Tiene productos: no se puede borrar"' : '' ?>>Eliminar</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

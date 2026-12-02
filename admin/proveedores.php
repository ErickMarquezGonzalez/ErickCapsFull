<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();
$titulo = 'Proveedores';
$seccion = 'proveedores';
$css = ['admin-catalogo'];

$id_editar = entero('editar');
$proveedor = null;
if ($id_editar > 0) {
    $proveedor = consulta('SELECT * FROM proveedores WHERE id_proveedor = ?', [$id_editar])->fetch();
    if (!$proveedor) {
        aviso('error', 'Ese proveedor no existe.');
        redirigir('admin/proveedores.php');
    }
}

$v = [
    'empresa' => $proveedor['empresa'] ?? '',
    'contacto' => $proveedor['contacto'] ?? '',
    'telefono' => $proveedor['telefono'] ?? '',
    'correo' => $proveedor['correo'] ?? '',
];
$errores = [];

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');
    $id = entero('id_proveedor', 'post');

    if ($accion === 'eliminar') {
        try {
            $borrados = consulta('DELETE FROM proveedores WHERE id_proveedor = ?', [$id])->rowCount();
            aviso($borrados ? 'exito' : 'error', $borrados ? 'Proveedor eliminado.' : 'Ese proveedor no existe.');
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) === 1451) {
                aviso('error', 'No se puede borrar: tiene productos o compras registradas.');
            } else {
                registrar_error('admin/proveedores.php: ' . $ex->getMessage());
                aviso('error', 'No se pudo borrar el proveedor. Inténtalo de nuevo.');
            }
        }
        redirigir('admin/proveedores.php');
    }

    if ($accion === 'crear' || $accion === 'editar') {
        foreach (array_keys($v) as $c) {
            $v[$c] = campo($c);
        }
        $v['correo'] = strtolower($v['correo']);

        if ($v['empresa'] === '' || mb_strlen($v['empresa']) > 100) {
            $errores['empresa'] = 'Escribe la empresa (máximo 100 caracteres).';
        }
        if ($v['contacto'] === '' || mb_strlen($v['contacto']) > 150) {
            $errores['contacto'] = 'Escribe el nombre del contacto (máximo 150 caracteres).';
        }
        if (!preg_match('/^\d{10}$/', $v['telefono'])) {
            $errores['telefono'] = 'El teléfono debe tener 10 dígitos.';
        }
        if (!filter_var($v['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['correo']) > 254) {
            $errores['correo'] = 'Escribe un correo válido.';
        }

        if ($errores === []) {
            try {
                if ($accion === 'crear') {
                    consulta('INSERT INTO proveedores (empresa, contacto, telefono, correo) VALUES (?, ?, ?, ?)',
                        [$v['empresa'], $v['contacto'], $v['telefono'], $v['correo']]);
                    aviso('exito', 'Proveedor «' . $v['empresa'] . '» agregado.');
                } else {
                    consulta('UPDATE proveedores SET empresa = ?, contacto = ?, telefono = ?, correo = ? WHERE id_proveedor = ?',
                        [$v['empresa'], $v['contacto'], $v['telefono'], $v['correo'], $id]);
                    aviso('exito', 'Proveedor actualizado.');
                }
                redirigir('admin/proveedores.php');
            } catch (PDOException $ex) {
                if (($ex->errorInfo[1] ?? 0) === 1062) {
                    $errores['general'] = 'Ya existe un proveedor con ese teléfono o correo.';
                } else {
                    registrar_error('admin/proveedores.php: ' . $ex->getMessage());
                    $errores['general'] = 'No se pudo guardar el proveedor. Inténtalo de nuevo.';
                }
            }
        }
        if ($accion === 'editar' && $proveedor === null) {
            $proveedor = consulta('SELECT * FROM proveedores WHERE id_proveedor = ?', [$id])->fetch() ?: null;
            $id_editar = $proveedor ? $id : 0;
        }
    } else {
        aviso('error', 'Acción no válida.');
        redirigir('admin/proveedores.php');
    }
}

$proveedores = consulta(
    'SELECT pr.id_proveedor, pr.empresa, pr.contacto, pr.telefono, pr.correo, COUNT(p.id_producto) AS productos
     FROM proveedores pr
     LEFT JOIN productos p ON p.id_proveedor = pr.id_proveedor
     GROUP BY pr.id_proveedor, pr.empresa, pr.contacto, pr.telefono, pr.correo
     ORDER BY pr.empresa'
)->fetchAll();

function error_proveedor(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error-campo" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>' : '';
}

require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion">
      <h2><?= $proveedor ? 'Editar proveedor' : 'Nuevo proveedor' ?></h2>
<?php if ($errores): ?>
      <p class="aviso aviso-error" role="alert"><?= e($errores['general'] ?? 'Revisa los campos marcados.') ?></p>
<?php endif; ?>
      <form method="post" action="<?= e(url('admin/proveedores.php' . ($proveedor ? '?editar=' . (int) $id_editar : ''))) ?>" class="tarjeta" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="<?= $proveedor ? 'editar' : 'crear' ?>">
<?php if ($proveedor): ?>
        <input type="hidden" name="id_proveedor" value="<?= (int) $id_editar ?>">
<?php endif; ?>
        <div class="rejilla-form">
          <div class="campo">
            <label for="empresa">Empresa</label>
            <input type="text" id="empresa" name="empresa" value="<?= e($v['empresa']) ?>" maxlength="100" required<?= isset($errores['empresa']) ? ' aria-invalid="true" aria-describedby="error-empresa"' : '' ?>>
            <?= error_proveedor($errores, 'empresa') ?>
          </div>
          <div class="campo">
            <label for="contacto">Contacto</label>
            <input type="text" id="contacto" name="contacto" value="<?= e($v['contacto']) ?>" maxlength="150" required<?= isset($errores['contacto']) ? ' aria-invalid="true" aria-describedby="error-contacto"' : '' ?>>
            <?= error_proveedor($errores, 'contacto') ?>
          </div>
          <div class="campo">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono" value="<?= e($v['telefono']) ?>" maxlength="10" inputmode="numeric" required<?= isset($errores['telefono']) ? ' aria-invalid="true" aria-describedby="error-telefono"' : '' ?>>
            <?= error_proveedor($errores, 'telefono') ?>
          </div>
          <div class="campo">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" value="<?= e($v['correo']) ?>" maxlength="254" required<?= isset($errores['correo']) ? ' aria-invalid="true" aria-describedby="error-correo"' : '' ?>>
            <?= error_proveedor($errores, 'correo') ?>
          </div>
        </div>
        <div class="botones">
          <button type="submit" class="boton boton-chico"><?= $proveedor ? 'Guardar cambios' : 'Agregar proveedor' ?></button>
<?php if ($proveedor): ?>
          <a href="<?= e(url('admin/proveedores.php')) ?>" class="boton boton-borde boton-chico">Cancelar</a>
<?php endif; ?>
        </div>
      </form>
    </section>

    <section class="panel-seccion">
      <h2>Lista de proveedores</h2>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead>
            <tr><th>Empresa</th><th>Contacto</th><th>Teléfono</th><th>Correo</th><th class="numero">Productos</th><th>Acciones</th></tr>
          </thead>
          <tbody>
<?php foreach ($proveedores as $pr): $id = (int) $pr['id_proveedor']; ?>
            <tr>
              <td><?= e($pr['empresa']) ?></td>
              <td><?= e($pr['contacto']) ?></td>
              <td><?= e($pr['telefono']) ?></td>
              <td><?= e($pr['correo']) ?></td>
              <td class="numero"><?= (int) $pr['productos'] ?></td>
              <td>
                <div class="acciones-fila">
                  <a href="<?= e(url('admin/proveedores.php?editar=' . $id)) ?>" class="boton boton-borde boton-chico">Editar</a>
                  <form method="post" action="<?= e(url('admin/proveedores.php')) ?>" onsubmit="return confirm('¿Eliminar este proveedor?')">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="id_proveedor" value="<?= $id ?>">
                    <button type="submit" class="boton boton-peligro boton-chico">Eliminar</button>
                  </form>
                </div>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

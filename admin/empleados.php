<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_gerente();

$puestos = ['Gerente', 'Vendedor', 'Almacenista'];
$errores = [];
$id_editar = entero('editar');

function leer_empleado(array $puestos): array
{
    $d = [
        'nombre' => campo('nombre'),
        'apellido_paterno' => campo('apellido_paterno'),
        'apellido_materno' => campo('apellido_materno'),
        'telefono' => campo('telefono'),
        'correo' => strtolower(campo('correo')),
        'puesto' => campo('puesto'),
        'contrasena' => (string) ($_POST['contrasena'] ?? ''),
    ];
    $err = [];
    if ($d['nombre'] === '' || mb_strlen($d['nombre']) > 100) {
        $err[] = 'Escribe el nombre (máximo 100 caracteres).';
    }
    if ($d['apellido_paterno'] === '' || mb_strlen($d['apellido_paterno']) > 50) {
        $err[] = 'Escribe el apellido paterno (máximo 50 caracteres).';
    }
    if (mb_strlen($d['apellido_materno']) > 50) {
        $err[] = 'El apellido materno es muy largo.';
    }
    if (!preg_match('/^[0-9]{10,15}$/', $d['telefono'])) {
        $err[] = 'El teléfono debe tener de 10 a 15 dígitos.';
    }
    if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['correo']) > 254) {
        $err[] = 'Escribe un correo válido.';
    }
    if (!in_array($d['puesto'], $puestos, true)) {
        $err[] = 'Elige un puesto válido.';
    }
    return [$d, $err];
}

function salario_valido(string $texto): ?float
{
    if (!is_numeric($texto) || (float) $texto < 0 || (float) $texto > 99999999) {
        return null;
    }
    return round((float) $texto, 2);
}

function error_empleado(PDOException $e): string
{
    if (($e->errorInfo[1] ?? 0) == 1062) {
        return str_contains($e->getMessage(), 'telefono')
            ? 'Ya hay un empleado con ese teléfono.'
            : 'Ya hay un empleado con ese correo.';
    }
    registrar_error('empleados.php: ' . $e->getMessage());
    return 'No se pudo guardar. Inténtalo de nuevo.';
}

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');

    if ($accion === 'alta') {
        [$datos, $errores] = leer_empleado($puestos);
        $salario = salario_valido(campo('salario'));
        if ($salario === null) {
            $errores[] = 'Escribe un salario válido.';
        }
        if (strlen($datos['contrasena']) < 8) {
            $errores[] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if (!$errores) {
            try {
                consulta(
                    'INSERT INTO empleados (nombre, apellido_paterno, apellido_materno, telefono, correo, contrasena_hash, puesto, salario)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$datos['nombre'], $datos['apellido_paterno'], $datos['apellido_materno'] !== '' ? $datos['apellido_materno'] : null,
                        $datos['telefono'], $datos['correo'], password_hash($datos['contrasena'], PASSWORD_DEFAULT), $datos['puesto'], $salario]
                );
                aviso('exito', 'Empleado dado de alta: ' . $datos['nombre'] . ' ' . $datos['apellido_paterno'] . '.');
                redirigir('admin/empleados.php');
            } catch (PDOException $e) {
                $errores[] = error_empleado($e);
            }
        }
    } elseif ($accion === 'editar') {
        $id = entero('id_empleado', 'post');
        $id_editar = $id;
        [$datos, $errores] = leer_empleado($puestos);
        $activo = isset($_POST['activo']) ? 1 : 0;
        if ($datos['contrasena'] !== '' && strlen($datos['contrasena']) < 8) {
            $errores[] = 'La contraseña nueva debe tener al menos 8 caracteres.';
        }
        if ($id === (int) $empleado['id_empleado']) {
            if (!$activo) {
                $errores[] = 'No puedes desactivar tu propia cuenta.';
            }
            if ($datos['puesto'] !== 'Gerente') {
                $errores[] = 'No puedes quitarte el puesto de Gerente.';
            }
        }
        if (!consulta('SELECT 1 FROM empleados WHERE id_empleado = ?', [$id])->fetchColumn()) {
            $errores[] = 'Ese empleado no existe.';
        }
        if (!$errores) {
            try {
                consulta(
                    'UPDATE empleados SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?, correo = ?, puesto = ?, activo = ?
                     WHERE id_empleado = ?',
                    [$datos['nombre'], $datos['apellido_paterno'], $datos['apellido_materno'] !== '' ? $datos['apellido_materno'] : null,
                        $datos['telefono'], $datos['correo'], $datos['puesto'], $activo, $id]
                );
                if ($datos['contrasena'] !== '') {
                    consulta('UPDATE empleados SET contrasena_hash = ? WHERE id_empleado = ?', [password_hash($datos['contrasena'], PASSWORD_DEFAULT), $id]);
                }
                if ($id === (int) $empleado['id_empleado']) {
                    $_SESSION['empleado']['nombre'] = $datos['nombre'] . ' ' . $datos['apellido_paterno'];
                }
                aviso('exito', 'Datos del empleado actualizados.');
                redirigir('admin/empleados.php');
            } catch (PDOException $e) {
                $errores[] = error_empleado($e);
            }
        }
    } elseif ($accion === 'salario') {
        $id = entero('id_empleado', 'post');
        $salario = salario_valido(campo('salario'));
        if ($salario === null) {
            aviso('error', 'Escribe un salario válido.');
        } else {
            try {
                llamar('sp_actualizar_salario', [$id, $salario]);
                aviso('exito', 'Salario actualizado.');
            } catch (PDOException $e) {
                aviso('error', mensaje_signal($e) ?? error_empleado($e));
            }
        }
        redirigir('admin/empleados.php');
    }
}

$empleados = consulta(
    'SELECT id_empleado, nombre, apellido_paterno, apellido_materno, puesto, correo, telefono, salario, activo
     FROM empleados ORDER BY activo DESC, puesto, nombre'
)->fetchAll();

$editando = null;
if ($id_editar > 0) {
    $editando = consulta('SELECT * FROM empleados WHERE id_empleado = ?', [$id_editar])->fetch() ?: null;
    if ($editando && es_post() && campo('accion') === 'editar') {
        foreach (['nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'correo', 'puesto'] as $c) {
            $editando[$c] = campo($c);
        }
        $editando['activo'] = isset($_POST['activo']) ? 1 : 0;
    }
}
$alta = (es_post() && campo('accion') === 'alta') ? $_POST : [];

$buscar = campo('buscar', 'get');
$clientes = llamar('sp_buscar_clientes', [mb_substr($buscar, 0, 50)]);
$compras_por_cliente = consulta(
    "SELECT id_cliente, COUNT(*) FROM ventas WHERE estado <> 'cancelada' GROUP BY id_cliente"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$titulo = 'Empleados y clientes';
$seccion = 'empleados';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';

$valor_alta = fn(string $c) => e(is_scalar($alta[$c] ?? '') ? (string) ($alta[$c] ?? '') : '');
?>
    <section class="panel-seccion">
      <h2>Empleados</h2>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Nombre</th><th>Puesto</th><th>Correo</th><th>Teléfono</th><th>Salario</th><th>Activo</th><th></th></tr></thead>
          <tbody>
<?php foreach ($empleados as $em): ?>
            <tr<?= $em['activo'] ? '' : ' class="fila-inactiva"' ?>>
              <td><?= e(trim($em['nombre'] . ' ' . $em['apellido_paterno'] . ' ' . ($em['apellido_materno'] ?? ''))) ?></td>
              <td><?= e($em['puesto']) ?></td>
              <td><?= e($em['correo']) ?></td>
              <td><?= e($em['telefono']) ?></td>
              <td>
                <form method="post" class="acciones-fila">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="accion" value="salario">
                  <input type="hidden" name="id_empleado" value="<?= e($em['id_empleado']) ?>">
                  <input type="number" name="salario" min="0" step="0.01" value="<?= e($em['salario']) ?>" class="entrada-chica" aria-label="Salario de <?= e($em['nombre']) ?>">
                  <button type="submit" class="boton boton-borde boton-chico">Guardar</button>
                </form>
              </td>
              <td><?= $em['activo'] ? 'Sí' : '<span class="texto-gris">No</span>' ?></td>
              <td><a href="<?= e(url('admin/empleados.php?editar=' . $em['id_empleado'])) ?>#editar" class="boton boton-borde boton-chico">Editar</a></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

<?php if ($errores): ?>
    <div id="errores">
<?php foreach ($errores as $error): ?>
      <p class="aviso aviso-error" role="alert"><?= e($error) ?></p>
<?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($editando): ?>
    <section class="panel-seccion tarjeta" id="editar">
      <div class="panel-barra">
        <h2>Editar a <?= e($editando['nombre']) ?></h2>
        <a href="<?= e(url('admin/empleados.php')) ?>" class="boton boton-borde boton-chico">Cancelar</a>
      </div>
      <form method="post" action="<?= e(url('admin/empleados.php?editar=' . $editando['id_empleado'])) ?>#editar" class="rejilla-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id_empleado" value="<?= e($editando['id_empleado']) ?>">
        <div class="campo"><label for="e-nombre">Nombre</label><input id="e-nombre" name="nombre" required maxlength="100" value="<?= e($editando['nombre']) ?>"></div>
        <div class="campo"><label for="e-ap">Apellido paterno</label><input id="e-ap" name="apellido_paterno" required maxlength="50" value="<?= e($editando['apellido_paterno']) ?>"></div>
        <div class="campo"><label for="e-am">Apellido materno</label><input id="e-am" name="apellido_materno" maxlength="50" value="<?= e($editando['apellido_materno'] ?? '') ?>"></div>
        <div class="campo"><label for="e-tel">Teléfono</label><input id="e-tel" name="telefono" required pattern="[0-9]{10,15}" value="<?= e($editando['telefono']) ?>"></div>
        <div class="campo"><label for="e-correo">Correo</label><input id="e-correo" type="email" name="correo" required value="<?= e($editando['correo']) ?>"></div>
        <div class="campo">
          <label for="e-puesto">Puesto</label>
          <select id="e-puesto" name="puesto">
<?php foreach ($puestos as $p): ?>
            <option<?= $p === $editando['puesto'] ? ' selected' : '' ?>><?= e($p) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="campo"><label for="e-clave">Contraseña nueva (opcional)</label><input id="e-clave" type="password" name="contrasena" minlength="8" autocomplete="new-password"></div>
        <div class="campo">
          <label class="casilla"><input type="checkbox" name="activo" value="1"<?= $editando['activo'] ? ' checked' : '' ?>> Activo (puede entrar al panel)</label>
        </div>
        <div class="completo"><button type="submit" class="boton">Guardar cambios</button></div>
      </form>
    </section>
<?php endif; ?>

    <section class="panel-seccion tarjeta" id="alta">
      <h2>Dar de alta un empleado</h2>
      <form method="post" action="<?= e(url('admin/empleados.php')) ?>#alta" class="rejilla-form">
        <?= csrf_campo() ?>
        <input type="hidden" name="accion" value="alta">
        <div class="campo"><label for="a-nombre">Nombre</label><input id="a-nombre" name="nombre" required maxlength="100" value="<?= $valor_alta('nombre') ?>"></div>
        <div class="campo"><label for="a-ap">Apellido paterno</label><input id="a-ap" name="apellido_paterno" required maxlength="50" value="<?= $valor_alta('apellido_paterno') ?>"></div>
        <div class="campo"><label for="a-am">Apellido materno</label><input id="a-am" name="apellido_materno" maxlength="50" value="<?= $valor_alta('apellido_materno') ?>"></div>
        <div class="campo"><label for="a-tel">Teléfono</label><input id="a-tel" name="telefono" required pattern="[0-9]{10,15}" value="<?= $valor_alta('telefono') ?>"></div>
        <div class="campo"><label for="a-correo">Correo</label><input id="a-correo" type="email" name="correo" required value="<?= $valor_alta('correo') ?>"></div>
        <div class="campo">
          <label for="a-puesto">Puesto</label>
          <select id="a-puesto" name="puesto">
<?php foreach ($puestos as $p): ?>
            <option<?= $p === ($alta['puesto'] ?? 'Vendedor') ? ' selected' : '' ?>><?= e($p) ?></option>
<?php endforeach; ?>
          </select>
        </div>
        <div class="campo"><label for="a-salario">Salario mensual</label><input id="a-salario" type="number" name="salario" min="0" step="0.01" required value="<?= $valor_alta('salario') ?>"></div>
        <div class="campo"><label for="a-clave">Contraseña (mínimo 8 caracteres)</label><input id="a-clave" type="password" name="contrasena" required minlength="8" autocomplete="new-password"></div>
        <div class="completo"><button type="submit" class="boton">Dar de alta</button></div>
      </form>
    </section>

    <section class="panel-seccion" id="clientes">
      <h2>Clientes</h2>
      <div class="panel-barra">
        <form method="get" action="<?= e(url('admin/empleados.php')) ?>#clientes">
          <input type="search" name="buscar" value="<?= e($buscar) ?>" maxlength="50" placeholder="Nombre, apellido o correo" aria-label="Buscar cliente">
          <button type="submit" class="boton boton-chico">Buscar</button>
<?php if ($buscar !== ''): ?>
          <a href="<?= e(url('admin/empleados.php')) ?>#clientes" class="boton boton-borde boton-chico">Ver todos</a>
<?php endif; ?>
        </form>
        <p class="texto-gris"><?= count($clientes) ?> cliente(s)</p>
      </div>
<?php if (!$clientes): ?>
      <p class="texto-gris">No se encontraron clientes con «<?= e($buscar) ?>».</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Registro</th><th class="numero">Compras</th></tr></thead>
          <tbody>
<?php foreach ($clientes as $c): ?>
            <tr>
              <td><?= e(trim($c['nombre'] . ' ' . $c['apellido_paterno'] . ' ' . ($c['apellido_materno'] ?? ''))) ?></td>
              <td><?= e($c['correo']) ?></td>
              <td><?= e($c['telefono']) ?></td>
              <td><?= e(fecha($c['creado_en'])) ?></td>
              <td class="numero"><?= (int) ($compras_por_cliente[$c['id_cliente']] ?? 0) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

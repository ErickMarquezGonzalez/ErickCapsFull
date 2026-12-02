<?php
require_once __DIR__ . '/includes/funciones.php';

$sesion = requiere_cliente();
$id_cliente = (int) $sesion['id_cliente'];

$cliente = llamar('sp_obtener_cliente', [$id_cliente])[0] ?? null;
if ($cliente === null) {
    cerrar_sesion('cliente');
    redirigir('login.php');
}

$campos_perfil = ['nombre', 'apellido_paterno', 'apellido_materno', 'telefono', 'direccion', 'ciudad', 'estado', 'codigo_postal'];
$perfil = array_intersect_key($cliente, array_flip($campos_perfil));
$perfil = array_map(fn($v) => (string) $v, $perfil);
$errores = [];
$accion = '';

if (es_post()) {
    csrf_verificar();
    $accion = campo('accion');

    if ($accion === 'perfil') {
        foreach ($campos_perfil as $nombre) {
            $perfil[$nombre] = campo($nombre);
        }
        if ($perfil['nombre'] === '' || mb_strlen($perfil['nombre']) > 100) {
            $errores['nombre'] = 'Escribe tu nombre.';
        }
        if ($perfil['apellido_paterno'] === '' || mb_strlen($perfil['apellido_paterno']) > 50) {
            $errores['apellido_paterno'] = 'Escribe tu apellido paterno.';
        }
        if (mb_strlen($perfil['apellido_materno']) > 50) {
            $errores['apellido_materno'] = 'El apellido es demasiado largo.';
        }
        if (!preg_match('/^[0-9 +()\-]{7,15}$/', $perfil['telefono'])) {
            $errores['telefono'] = 'Escribe un teléfono válido (solo números, de 7 a 15 caracteres).';
        }
        if (mb_strlen($perfil['direccion']) > 255) {
            $errores['direccion'] = 'La dirección es demasiado larga.';
        }
        foreach (['ciudad', 'estado'] as $nombre) {
            if (mb_strlen($perfil[$nombre]) > 100) {
                $errores[$nombre] = 'Es demasiado largo.';
            }
        }
        if ($perfil['codigo_postal'] !== '' && !preg_match('/^[0-9]{4,10}$/', $perfil['codigo_postal'])) {
            $errores['codigo_postal'] = 'El código postal solo lleva números.';
        }

        if (!$errores) {
            $nulo = fn(string $v) => $v === '' ? null : $v;
            consulta(
                'UPDATE clientes
                 SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?,
                     direccion = ?, ciudad = ?, estado = ?, codigo_postal = ?
                 WHERE id_cliente = ?',
                [
                    $perfil['nombre'], $perfil['apellido_paterno'], $nulo($perfil['apellido_materno']), $perfil['telefono'],
                    $nulo($perfil['direccion']), $nulo($perfil['ciudad']), $nulo($perfil['estado']), $nulo($perfil['codigo_postal']),
                    $id_cliente,
                ]
            );
            $_SESSION['cliente']['nombre'] = $perfil['nombre'];
            aviso('exito', 'Tus datos se guardaron.');
            redirigir('cuenta.php');
        }
    } elseif ($accion === 'contrasena') {
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['nueva'] ?? '');
        $nueva2 = (string) ($_POST['nueva2'] ?? '');
        $hash = (string) consulta('SELECT contrasena_hash FROM clientes WHERE id_cliente = ?', [$id_cliente])->fetchColumn();

        if (!password_verify($actual, $hash)) {
            aviso('error', 'La contraseña actual no es correcta.');
        } elseif (strlen($nueva) < 8) {
            aviso('error', 'La contraseña nueva debe tener al menos 8 caracteres.');
        } elseif ($nueva !== $nueva2) {
            aviso('error', 'Las contraseñas nuevas no coinciden.');
        } else {
            consulta('UPDATE clientes SET contrasena_hash = ? WHERE id_cliente = ?', [password_hash($nueva, PASSWORD_DEFAULT), $id_cliente]);
            session_regenerate_id(true);
            aviso('exito', 'Tu contraseña se cambió.');
        }
        redirigir('cuenta.php#contrasena');
    } else {
        redirigir('cuenta.php');
    }
}

$pedidos = consulta(
    'SELECT v.id_venta, v.creado_en, v.estado, v.total, SUM(d.cantidad) AS articulos
     FROM ventas v
     INNER JOIN venta_detalles d ON d.id_venta = v.id_venta
     WHERE v.id_cliente = ?
     GROUP BY v.id_venta, v.creado_en, v.estado, v.total
     ORDER BY v.creado_en DESC, v.id_venta DESC',
    [$id_cliente]
)->fetchAll();

function error_de(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? '<p class="error-campo">' . e($errores[$campo]) . '</p>' : '';
}


function campo_perfil(array $perfil, array $errores, string $nombre, string $etiqueta, string $tipo = 'text', int $largo = 100, string $extra = ''): string
{
    return '<div class="campo">'
        . '<label for="' . e($nombre) . '">' . e($etiqueta) . '</label>'
        . '<input type="' . e($tipo) . '" id="' . e($nombre) . '" name="' . e($nombre) . '" value="' . e($perfil[$nombre]) . '" maxlength="' . $largo . '"' . $extra . '>'
        . error_de($errores, $nombre)
        . '</div>';
}

$titulo = 'Mi cuenta';
$menu_activo = 'cuenta';
$css = ['encabezado-pagina', 'cuenta'];
require __DIR__ . '/includes/encabezado.php';
?>

  <main>
    <section class="encabezado-pagina">
      <div class="contenedor cuenta-titulo">
        <div>
          <p class="etiqueta">Mi cuenta</p>
          <h1>Hola, <?= e($cliente['nombre']) ?></h1>
          <p class="texto-gris"><?= e($cliente['correo']) ?> · cliente desde <?= e(date('d/m/Y', strtotime($cliente['creado_en']))) ?></p>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>">
          <?= csrf_campo() ?>
          <button type="submit" class="boton boton-borde boton-chico">Salir</button>
        </form>
      </div>
    </section>

    <section class="contenedor cuenta-seccion" id="pedidos">
      <h2>Mis pedidos</h2>
<?php if (!$pedidos): ?>
      <div class="tarjeta">
        <p class="texto-gris">Todavía no tienes pedidos.</p>
        <div class="botones"><a class="boton" href="<?= e(url('catalogo.php')) ?>">Ver el catálogo</a></div>
      </div>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla tabla-tarjetas">
          <thead>
            <tr>
              <th>Pedido</th>
              <th>Fecha</th>
              <th class="numero">Artículos</th>
              <th>Estado</th>
              <th class="numero">Total</th>
              <th><span class="oculto">Ver</span></th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($pedidos as $p): ?>
            <tr>
              <td data-etiqueta="Pedido"><a href="<?= e(url('venta.php?id=' . (int) $p['id_venta'])) ?>">#<?= (int) $p['id_venta'] ?></a></td>
              <td data-etiqueta="Fecha"><?= e(fecha($p['creado_en'])) ?></td>
              <td class="numero" data-etiqueta="Artículos"><?= (int) $p['articulos'] ?></td>
              <td data-etiqueta="Estado"><span class="estado estado-<?= e($p['estado']) ?>"><?= e($p['estado']) ?></span></td>
              <td class="numero" data-etiqueta="Total"><?= e(dinero($p['total'])) ?></td>
              <td><a class="enlace-acento" href="<?= e(url('venta.php?id=' . (int) $p['id_venta'])) ?>">Ver detalle</a></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>

    <section class="contenedor cuenta-seccion cuenta-formularios">
      <div class="tarjeta" id="datos">
        <h2>Mis datos</h2>
        <form method="post" action="<?= e(url('cuenta.php')) ?>" novalidate>
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="perfil">
          <?= campo_perfil($perfil, $errores, 'nombre', 'Nombre', 'text', 100, ' required autocomplete="given-name"') ?>
          <div class="campos-dos">
            <?= campo_perfil($perfil, $errores, 'apellido_paterno', 'Apellido paterno', 'text', 50, ' required') ?>
            <?= campo_perfil($perfil, $errores, 'apellido_materno', 'Apellido materno', 'text', 50) ?>
          </div>
          <div class="campo">
            <label for="correo">Correo</label>
            <input type="email" id="correo" value="<?= e($cliente['correo']) ?>" disabled>
            <p class="texto-gris texto-ayuda">El correo no se puede cambiar.</p>
          </div>
          <?= campo_perfil($perfil, $errores, 'telefono', 'Teléfono', 'tel', 15, ' required autocomplete="tel"') ?>
          <?= campo_perfil($perfil, $errores, 'direccion', 'Dirección (calle y número)', 'text', 255, ' autocomplete="street-address"') ?>
          <div class="campos-dos">
            <?= campo_perfil($perfil, $errores, 'ciudad', 'Ciudad') ?>
            <?= campo_perfil($perfil, $errores, 'estado', 'Estado') ?>
          </div>
          <?= campo_perfil($perfil, $errores, 'codigo_postal', 'Código postal', 'text', 10, ' inputmode="numeric" autocomplete="postal-code"') ?>
          <button type="submit" class="boton">Guardar mis datos</button>
        </form>
      </div>

      <div class="tarjeta" id="contrasena">
        <h2>Cambiar contraseña</h2>
        <form method="post" action="<?= e(url('cuenta.php')) ?>">
          <?= csrf_campo() ?>
          <input type="hidden" name="accion" value="contrasena">
          <div class="campo">
            <label for="actual">Contraseña actual</label>
            <input type="password" id="actual" name="actual" autocomplete="current-password" required>
          </div>
          <div class="campo">
            <label for="nueva">Contraseña nueva <span class="texto-gris">(mínimo 8 caracteres)</span></label>
            <input type="password" id="nueva" name="nueva" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="campo">
            <label for="nueva2">Repite la contraseña nueva</label>
            <input type="password" id="nueva2" name="nueva2" minlength="8" autocomplete="new-password" required>
          </div>
          <button type="submit" class="boton boton-borde">Cambiar contraseña</button>
        </form>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/includes/pie.php'; ?>

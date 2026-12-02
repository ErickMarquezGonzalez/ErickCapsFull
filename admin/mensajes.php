<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

if (es_post()) {
    csrf_verificar();
    $id = entero('id_mensaje', 'post');
    $accion = campo('accion');
    if ($accion === 'leido' || $accion === 'no_leido') {
        consulta('UPDATE mensajes SET leido = ? WHERE id_mensaje = ?', [$accion === 'leido' ? 1 : 0, $id]);
        aviso('exito', $accion === 'leido' ? 'Mensaje marcado como leído.' : 'Mensaje marcado como no leído.');
    } elseif ($accion === 'eliminar') {
        consulta('DELETE FROM mensajes WHERE id_mensaje = ?', [$id]);
        aviso('exito', 'Mensaje eliminado.');
    }
    redirigir('admin/mensajes.php');
}

$mensajes = consulta(
    'SELECT id_mensaje, nombre, correo, id_venta, mensaje, leido, creado_en
     FROM mensajes
     ORDER BY leido ASC, creado_en DESC, id_mensaje DESC'
)->fetchAll();
$sin_leer = count(array_filter($mensajes, fn($m) => !$m['leido']));

$titulo = 'Mensajes';
$seccion = 'mensajes';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion">
      <div class="tarjetas-datos">
        <div class="dato"><span class="texto-gris">Sin leer</span><strong><?= $sin_leer ?></strong></div>
        <div class="dato"><span class="texto-gris">Total</span><strong><?= count($mensajes) ?></strong></div>
      </div>
<?php if (!$mensajes): ?>
      <p class="texto-gris">No hay mensajes.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>De</th><th>Venta</th><th>Mensaje</th><th>Fecha</th><th>Acciones</th></tr></thead>
          <tbody>
<?php foreach ($mensajes as $m): ?>
            <tr class="<?= $m['leido'] ? 'mensaje-leido' : 'mensaje-nuevo' ?>">
              <td>
                <strong><?= e($m['nombre']) ?></strong><?= $m['leido'] ? '' : ' <span class="etiqueta-nuevo">Nuevo</span>' ?><br>
                <a href="mailto:<?= e($m['correo']) ?>" class="texto-chico"><?= e($m['correo']) ?></a>
              </td>
              <td>
<?php if ($m['id_venta']): ?>
                <a href="<?= e(url('admin/venta.php?id=' . $m['id_venta'])) ?>">V-<?= e(str_pad((string) $m['id_venta'], 5, '0', STR_PAD_LEFT)) ?></a>
<?php else: ?>
                <span class="texto-gris">—</span>
<?php endif; ?>
              </td>
              <td class="texto-mensaje"><?= nl2br(e($m['mensaje'])) ?></td>
              <td><?= e(fecha($m['creado_en'])) ?></td>
              <td>
                <div class="acciones-fila">
                  <form method="post">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_mensaje" value="<?= e($m['id_mensaje']) ?>">
                    <input type="hidden" name="accion" value="<?= $m['leido'] ? 'no_leido' : 'leido' ?>">
                    <button type="submit" class="boton boton-borde boton-chico"><?= $m['leido'] ? 'Marcar no leído' : 'Marcar leído' ?></button>
                  </form>
                  <form method="post" onsubmit="return confirm('¿Eliminar este mensaje?')">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="id_mensaje" value="<?= e($m['id_mensaje']) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <button type="submit" class="boton boton-chico boton-peligro">Eliminar</button>
                  </form>
                </div>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

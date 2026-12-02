<?php
require_once __DIR__ . '/../includes/funciones.php';
$empleado = requiere_empleado();

if (es_post()) {
    csrf_verificar();
    consulta('DELETE FROM suscriptores WHERE id_suscriptor = ?', [entero('id_suscriptor', 'post')]);
    aviso('exito', 'Suscriptor eliminado.');
    redirigir('admin/suscriptores.php');
}

$suscriptores = consulta('SELECT id_suscriptor, correo, creado_en FROM suscriptores ORDER BY creado_en DESC, id_suscriptor DESC')->fetchAll();

$titulo = 'Suscriptores';
$seccion = 'suscriptores';
$css = ['admin-operacion'];
require __DIR__ . '/../includes/admin-encabezado.php';
?>
    <section class="panel-seccion">
      <div class="tarjetas-datos">
        <div class="dato"><span class="texto-gris">Suscriptores</span><strong><?= count($suscriptores) ?></strong></div>
      </div>
<?php if (!$suscriptores): ?>
      <p class="texto-gris">Todavía no hay suscriptores.</p>
<?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla">
          <thead><tr><th>Correo</th><th>Desde</th><th></th></tr></thead>
          <tbody>
<?php foreach ($suscriptores as $s): ?>
            <tr>
              <td><?= e($s['correo']) ?></td>
              <td><?= e(fecha($s['creado_en'])) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('¿Eliminar este suscriptor?')">
                  <?= csrf_campo() ?>
                  <input type="hidden" name="id_suscriptor" value="<?= e($s['id_suscriptor']) ?>">
                  <button type="submit" class="boton boton-chico boton-peligro">Eliminar</button>
                </form>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
<?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin-pie.php';

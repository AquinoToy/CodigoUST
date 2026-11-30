<?php
/**
 * A6 · Mis postulaciones
 * Vacante, fecha y estatus de cada postulación, con filtro por estatus. Lleva a A4.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
$estatus = in_array(consulta('estatus'), ESTATUS_POSTULACION, true) ? consulta('estatus') : '';
$todas = postulaciones_de_alumno((int) $alumno['id_alumno']);
$lista = $estatus === '' ? $todas : postulaciones_de_alumno((int) $alumno['id_alumno'], $estatus);

abrir_pagina('Mis postulaciones', 'alumno', 'postulaciones');
?>
<div class="contenedor">
  <?php migas([['Panel', 'alumno/panel.php'], ['Mis postulaciones']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Mis postulaciones</h1>
      <p><?= e(plural(count($todas), 'postulación', 'postulaciones')) ?> en total.</p>
    </div>
    <a class="boton boton--primario" href="<?= e(url('alumno/vacantes.php')) ?>">Buscar más vacantes</a>
  </div>

  <?php if ($todas === []): ?>
    <?php estado_vacio(
        'Todavía no te has postulado',
        'Cuando te postules a una vacante, aquí verás cómo avanza tu proceso.',
        'alumno/vacantes.php',
        'Ver vacantes para mí'
    ); ?>
  <?php else: ?>
    <form method="get" action="" class="filtro-barra" novalidate>
      <?php f_select('estatus', 'Filtrar por estatus', array_combine(ESTATUS_POSTULACION, array_map('ucfirst', ESTATUS_POSTULACION)), ['estatus' => $estatus], [], [
          'obligatorio' => false, 'marca' => false, 'vacio' => 'Todos los estatus',
      ]); ?>
      <button type="submit" class="boton boton--primario">Filtrar</button>
      <?php if ($estatus !== ''): ?><a class="boton boton--secundario" href="<?= e(url('alumno/postulaciones.php')) ?>">Quitar filtro</a><?php endif; ?>
    </form>

    <?php if ($lista === []): ?>
      <?php estado_vacio('Ninguna postulación con ese estatus', 'Prueba con otro estatus o quita el filtro.', 'alumno/postulaciones.php', 'Ver todas'); ?>
    <?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla tabla--apilada">
          <caption class="sr-only">Mis postulaciones</caption>
          <thead><tr><th scope="col">Vacante</th><th scope="col">Empresa</th><th scope="col">Fecha de postulación</th><th scope="col">Estatus</th></tr></thead>
          <tbody>
          <?php foreach ($lista as $p): ?>
            <tr>
              <td data-etiqueta="Vacante">
                <a href="<?= e(url('alumno/vacante.php?id=' . (int) $p['id_vacante'])) ?>"><?= e($p['titulo']) ?></a>
                <?php if ($p['estatus_vacante'] === 'cerrada' || $p['fecha_cierre'] < date('Y-m-d')): ?><br><small>La vacante ya cerró</small><?php endif; ?>
              </td>
              <td data-etiqueta="Empresa"><?= e($p['nombre_comercial']) ?></td>
              <td data-etiqueta="Fecha"><?= e(fecha_larga($p['fecha_postulacion'])) ?></td>
              <td data-etiqueta="Estatus"><?= insignia(ucfirst($p['estatus']), clase_estatus($p['estatus'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <details class="ayuda-desplegable ayuda-desplegable--separada">
      <summary>¿Qué significa cada estatus?</summary>
      <p><strong>Enviada:</strong> la empresa aún no la abre. <strong>Vista:</strong> la empresa ya revisó tu perfil. <strong>En proceso:</strong> te contactarán o ya estás en entrevistas. <strong>Aceptada:</strong> la empresa quiere contratarte. <strong>Rechazada:</strong> no continúas en esta vacante.</p>
    </details>
  <?php endif; ?>
</div>
<?php
cerrar_pagina();

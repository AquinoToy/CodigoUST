<?php
/**
 * E1 · Panel de la empresa
 * Resumen de vacantes y postulantes. Lleva a E3 y E4.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id_empresa = (int) $empresa['id_empresa'];
$res = resumen_empresa($id_empresa);
$ultimas = ultimas_postulaciones_empresa($id_empresa, 5);

abrir_pagina('Panel de la empresa', 'empresa', 'panel');
banner_panel('Hola, ' . $empresa['nombre_comercial'], 'Publica vacantes y consulta quién se postula.', 'edificio', $empresa['ruta_logo']);
?>
<div class="contenedor">
  <?php if ($res['total'] === 0): ?>
    <?php estado_vacio(
        'Aún no publicas ninguna vacante',
        'Publica tu primera vacante: elige las habilidades que pides y los alumnos de Psicología que coincidan la verán.',
        'empresa/vacante_form.php',
        'Publicar mi primera vacante'
    ); ?>
  <?php else: ?>
    <div class="cifras">
      <div class="cifra"><strong><?= $res['abiertas'] ?></strong><span><?= $res['abiertas'] === 1 ? 'vacante abierta' : 'vacantes abiertas' ?></span></div>
      <div class="cifra"><strong><?= $res['cerradas'] + $res['vencidas'] ?></strong><span>cerradas o vencidas</span></div>
      <div class="cifra"><strong><?= $res['postulaciones'] ?></strong><span><?= $res['postulaciones'] === 1 ? 'postulación en total' : 'postulaciones en total' ?></span></div>
      <div class="cifra cifra--destacada"><strong><?= $res['nuevas'] ?></strong><span><?= $res['nuevas'] === 1 ? 'postulación nueva sin revisar' : 'postulaciones nuevas sin revisar' ?></span></div>
    </div>

    <div class="acciones">
      <a class="boton boton--primario" href="<?= e(url('empresa/vacante_form.php')) ?>"><?= icono('mas', 18) ?> Nueva vacante</a>
      <a class="boton boton--secundario" href="<?= e(url('empresa/vacantes.php')) ?>">Ver mis vacantes</a>
    </div>

    <div class="seccion-titulo"><h2>Postulaciones recientes</h2></div>
    <?php if ($ultimas === []): ?>
      <?php estado_vacio('Todavía nadie se postula', 'Cuando un alumno se postule a una de tus vacantes, aparecerá aquí.'); ?>
    <?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla tabla--apilada">
          <caption class="sr-only">Postulaciones más recientes</caption>
          <thead><tr><th scope="col">Alumno</th><th scope="col">Vacante</th><th scope="col">Fecha</th><th scope="col">Estatus</th></tr></thead>
          <tbody>
          <?php foreach ($ultimas as $p): ?>
            <tr>
              <td data-etiqueta="Alumno"><?= e($p['nombre'] . ' ' . $p['apellido_paterno']) ?></td>
              <td data-etiqueta="Vacante"><a href="<?= e(url('empresa/postulantes.php?id=' . (int) $p['id_vacante'])) ?>"><?= e($p['titulo']) ?></a></td>
              <td data-etiqueta="Fecha"><?= e(fecha_corta($p['fecha_postulacion'])) ?></td>
              <td data-etiqueta="Estatus"><?= insignia(ucfirst($p['estatus']), clase_estatus($p['estatus'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php
cerrar_pagina();

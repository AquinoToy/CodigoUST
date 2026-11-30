<?php
/**
 * A4 · Detalle de vacante
 * Datos completos, tabla de resumen, herramientas, dirección y foto del lugar.
 * Lleva a la lista (A3) y a la coincidencia (A5).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
$id = ctype_digit(consulta('id')) ? (int) consulta('id') : 0;
$v = $id > 0 ? vacante_para_alumno($id, $alumno) : null;

if ($v === null) {
    no_encontrado('Esa vacante no existe o no está dirigida a tu carrera.', 'alumno/vacantes.php', 'Ver vacantes disponibles');
}
if (!$v['visible']) {
    $motivo = $v['vigente']
        ? 'Esta vacante no pide ninguna de tus habilidades, por eso no aparece en tu lista.'
        : 'Esta vacante ya cerró y dejó de mostrarse.';
    no_encontrado($motivo, 'alumno/vacantes.php', 'Ver vacantes disponibles');
}

$habilidades = habilidades_de_vacante($id, (int) $alumno['id_alumno']);
$x = (int) $v['coincidencias'];
$y = (int) $v['total_habilidades'];
$lugar = $v['modalidad'] === 'Remoto'
    ? 'Remoto'
    : trim(($v['direccion'] ?: '') . ($v['alcaldia'] ? ', ' . $v['alcaldia'] : ''), ', ');

abrir_pagina($v['titulo'], 'alumno', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'alumno/panel.php'], ['Vacantes', 'alumno/vacantes.php'], [$v['titulo']]]); ?>

  <div class="detalle">
    <div class="detalle__principal">
      <header class="encabezado-vacante">
        <div class="logo-empresa">
          <?php if ($v['ruta_logo']): ?><img src="<?= e(url($v['ruta_logo'])) ?>" alt="Logo de <?= e($v['nombre_comercial']) ?>"><?php else: ?><?= icono('edificio', 36) ?><?php endif; ?>
        </div>
        <div>
          <h1><?= e($v['titulo']) ?></h1>
          <p><?= e($v['nombre_comercial']) ?> · <?= e($v['area']) ?></p>
        </div>
      </header>

      <?php if (!$v['vigente']): ?>
        <div class="aviso aviso--aviso" role="note"><?= icono('alerta', 20) ?><p>Esta vacante ya no recibe postulaciones. La ves porque te postulaste antes.</p></div>
      <?php endif; ?>
      <?php if ($v['postulado']): ?>
        <p><?= insignia('Ya te postulaste · ' . ucfirst((string) $v['estatus_postulacion']), clase_estatus((string) $v['estatus_postulacion'])) ?></p>
      <?php endif; ?>

      <section class="tarjeta" aria-labelledby="coinc">
        <h2 id="coinc">Tu coincidencia</h2>
        <?= barra_coincidencia($x, $y) ?>
        <p><a class="boton boton--primario" href="<?= e(url('alumno/coincidencia.php?id=' . $id)) ?>">
          <?= $v['postulado'] ? 'Ver mi coincidencia' : 'Ver mi coincidencia y postularme' ?></a></p>
      </section>

      <section class="contenido-texto">
        <h2>Descripción del puesto</h2>
        <?= parrafos($v['descripcion']) ?>
      </section>

      <?php if (trim((string) $v['requisitos']) !== ''): ?>
        <section class="contenido-texto">
          <h2>Requisitos</h2>
          <?= parrafos($v['requisitos']) ?>
          <p class="ayuda">Los requisitos como título, cédula o años de experiencia no cuentan para la coincidencia.</p>
        </section>
      <?php endif; ?>

      <?php if (trim((string) $v['condiciones']) !== ''): ?>
        <section class="contenido-texto">
          <h2>Prestaciones y condiciones</h2>
          <?= parrafos($v['condiciones']) ?>
        </section>
      <?php endif; ?>

      <?php if (trim((string) $v['herramientas']) !== ''): ?>
        <section class="contenido-texto">
          <h2>Herramientas que usarás</h2>
          <?= parrafos($v['herramientas']) ?>
          <p class="ayuda">Las herramientas las escribe la empresa y no cuentan para la coincidencia.</p>
        </section>
      <?php endif; ?>

      <section class="contenido-texto">
        <h2>Habilidades que pide</h2>
        <ul class="etiquetas">
          <?php foreach ($habilidades as $h): ?><li><?= e($h['nombre']) ?></li><?php endforeach; ?>
        </ul>
      </section>

      <section class="contenido-texto">
        <h2>Sobre la empresa</h2>
        <p><strong><?= e($v['nombre_comercial']) ?></strong> · <?= e($v['giro']) ?></p>
        <?= parrafos($v['empresa_descripcion']) ?>
        <?php if ($v['sitio_web']): ?><p><a href="<?= e($v['sitio_web']) ?>" target="_blank" rel="noopener noreferrer">Sitio web de la empresa (se abre en otra pestaña)</a></p><?php endif; ?>
      </section>
    </div>

    <aside class="detalle__lateral" aria-label="Resumen de la vacante">
      <div class="tabla-contenedor">
        <table class="tabla tabla--resumen">
          <caption>Resumen</caption>
          <tbody>
            <tr><th scope="row">Puesto</th><td><?= e($v['titulo']) ?></td></tr>
            <tr><th scope="row">Empresa</th><td><?= e($v['nombre_comercial']) ?></td></tr>
            <tr><th scope="row">Sueldo</th><td><?= e(rango_sueldo($v['sueldo_min'], $v['sueldo_max'])) ?></td></tr>
            <tr><th scope="row">Contrato</th><td><?= e($v['tipo_contrato']) ?><?= $v['duracion_meses'] ? ' · ' . e(plural((int) $v['duracion_meses'], 'mes', 'meses')) : ' · Indeterminado' ?></td></tr>
            <tr><th scope="row">Horario</th><td><?= e($v['horario'] ?: 'Por acordar') ?></td></tr>
            <tr><th scope="row">Modalidad</th><td><?= e($v['modalidad']) ?></td></tr>
            <tr><th scope="row">Lugar</th><td><?= e($lugar ?: 'Por acordar') ?></td></tr>
            <tr><th scope="row">Plazas</th><td><?= (int) $v['num_plazas'] ?></td></tr>
            <tr><th scope="row">Publicada</th><td><?= e(fecha_larga($v['fecha_publicacion'])) ?></td></tr>
            <tr><th scope="row">Cierra</th><td><?= e(fecha_larga($v['fecha_cierre'])) ?></td></tr>
          </tbody>
        </table>
      </div>

      <?php if ($v['ruta_foto']): ?>
        <figure class="foto-lugar">
          <img src="<?= e(url($v['ruta_foto'])) ?>" alt="Foto del lugar de trabajo de <?= e($v['nombre_comercial']) ?>" loading="lazy">
          <figcaption><?= icono('pin', 16) ?> <?= e($v['empresa_direccion'] . ', ' . $v['empresa_alcaldia']) ?></figcaption>
        </figure>
      <?php else: ?>
        <div class="tarjeta">
          <p><?= icono('pin', 16) ?> <strong>Dirección de la empresa</strong></p>
          <p><?= e($v['empresa_direccion'] . ', ' . $v['empresa_alcaldia']) ?></p>
        </div>
      <?php endif; ?>

      <p><a class="boton boton--secundario boton--ancho" href="<?= e(url('alumno/vacantes.php')) ?>"><?= icono('flecha', 18) ?> Volver a las vacantes</a></p>
    </aside>
  </div>
</div>
<?php
cerrar_pagina();

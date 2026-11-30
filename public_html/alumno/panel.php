<?php
/**
 * A1 · Panel del alumno
 * Vacantes recomendadas (B1) con su coincidencia, postulaciones recientes y aviso si
 * aún no marca habilidades. Lleva a A2, A3, A4 y A6.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
$habilidades = habilidades_del_alumno((int) $alumno['id_alumno']);
$recomendadas = $habilidades === [] ? [] : vacantes_recomendadas($alumno, 6);
$postulaciones = array_slice(postulaciones_de_alumno((int) $alumno['id_alumno']), 0, 3);

abrir_pagina('Panel del alumno', 'alumno', 'panel');
banner_panel('Hola, ' . $alumno['nombre'], 'Estas son tus oportunidades como estudiante o egresado de ' . $alumno['carrera'] . '.', 'usuario');
?>
<div class="contenedor">
  <form class="buscador" method="get" action="<?= e(url('alumno/vacantes.php')) ?>" role="search">
    <div class="buscador__campo">
      <label class="sr-only" for="buscar-panel">Buscar vacantes por puesto, empresa o palabra clave</label>
      <?= icono('lupa', 20) ?>
      <input type="search" id="buscar-panel" name="q" placeholder="Buscar vacantes: puesto, empresa o palabra clave" maxlength="100">
    </div>
    <button class="boton boton--primario" type="submit">Buscar vacantes</button>
  </form>

  <?php if ($habilidades === []): ?>
    <div class="aviso aviso--aviso" role="note">
      <?= icono('alerta', 20) ?>
      <p><strong>Aún no marcas habilidades.</strong> Sin ellas no podemos recomendarte vacantes.
        <a href="<?= e(url('alumno/perfil.php')) ?>">Marca las que ya tienes</a>; toma menos de un minuto.</p>
    </div>
  <?php endif; ?>

  <div class="seccion-titulo">
    <h2>Vacantes recomendadas para ti</h2>
    <a href="<?= e(url('alumno/vacantes.php')) ?>">Ver todas y filtrar</a>
  </div>

  <?php if ($recomendadas !== []): ?>
    <div class="rejilla-tarjetas">
      <?php foreach ($recomendadas as $v): echo tarjeta_vacante($v); endforeach; ?>
    </div>
  <?php elseif ($habilidades !== []): ?>
    <?php estado_vacio(
        'Por ahora no hay vacantes que coincidan',
        'Ninguna vacante abierta de tu carrera pide alguna de tus habilidades. Revisa tu lista: quizá tengas más habilidades que marcar.',
        'alumno/perfil.php',
        'Revisar mis habilidades'
    ); ?>
  <?php else: ?>
    <?php estado_vacio(
        'Tus recomendaciones aparecerán aquí',
        'Marca tus habilidades y te mostraremos las vacantes de tu carrera donde coincides.',
        'alumno/perfil.php',
        'Marcar mis habilidades'
    ); ?>
  <?php endif; ?>

  <div class="seccion-titulo">
    <h2>Tus postulaciones recientes</h2>
    <a href="<?= e(url('alumno/postulaciones.php')) ?>">Ver todas</a>
  </div>
  <?php if ($postulaciones !== []): ?>
    <div class="tabla-contenedor">
      <table class="tabla tabla--apilada">
        <thead><tr><th scope="col">Vacante</th><th scope="col">Empresa</th><th scope="col">Fecha</th><th scope="col">Estatus</th></tr></thead>
        <tbody>
        <?php foreach ($postulaciones as $p): ?>
          <tr>
            <td data-etiqueta="Vacante"><a href="<?= e(url('alumno/vacante.php?id=' . (int) $p['id_vacante'])) ?>"><?= e($p['titulo']) ?></a></td>
            <td data-etiqueta="Empresa"><?= e($p['nombre_comercial']) ?></td>
            <td data-etiqueta="Fecha"><?= e(fecha_corta($p['fecha_postulacion'])) ?></td>
            <td data-etiqueta="Estatus"><?= insignia(ucfirst($p['estatus']), clase_estatus($p['estatus'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <?php estado_vacio('Todavía no te has postulado', 'Cuando te postules a una vacante, aquí verás cómo avanza.'); ?>
  <?php endif; ?>
</div>
<?php
cerrar_pagina();

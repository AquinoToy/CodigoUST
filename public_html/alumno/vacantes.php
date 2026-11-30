<?php
/**
 * A3 · Vacantes
 * Búsqueda B2: vacantes de la carrera del alumno donde coincide en alguna habilidad,
 * con 7 filtros (palabra clave, área, habilidad, sueldo, modalidad, tipo de contrato y alcaldía)
 * y tabla de resumen con la coincidencia de cada una. Lleva a A4.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
$habilidades_alumno = habilidades_del_alumno((int) $alumno['id_alumno']);

$filtros = filtros_busqueda_alumno($_GET);
$errores = [];

// Avisos claros cuando un filtro numérico está mal escrito (en vez de ignorarlo en silencio).
foreach (['sueldo_min' => 'Sueldo mínimo', 'sueldo_max' => 'Sueldo máximo'] as $campo => $etiqueta) {
    $crudo = consulta($campo);
    if ($crudo !== '' && !preg_match('/^\d{1,8}$/', $crudo)) {
        $errores[$campo] = "«{$etiqueta}» debe ser un número entero en pesos, sin comas ni letras. Ejemplo: 10000. No se aplicó este filtro.";
    }
}
if ($filtros['sueldo_min'] > 0 && $filtros['sueldo_max'] > 0 && $filtros['sueldo_min'] > $filtros['sueldo_max']) {
    $errores['sueldo_min'] = 'El sueldo mínimo no puede ser mayor que el máximo. No se aplicaron los filtros de sueldo.';
    $filtros['sueldo_min'] = $filtros['sueldo_max'] = 0;
}

$pagina = ctype_digit(consulta('pagina', '1')) ? (int) consulta('pagina', '1') : 1;
$resultado = $habilidades_alumno === []
    ? ['filas' => [], 'total' => 0, 'pagina' => 1, 'paginas' => 1]
    : buscar_vacantes_alumno($alumno, $filtros, $pagina);

$areas = areas_trabajo();
$lista_habilidades = habilidades_todas();
$n_filtros = filtros_activos($filtros);

// Parámetros que se conservan al cambiar de página
$parametros = array_filter($filtros, static fn($v, $k) => $v !== '' && $v !== 0 && !($k === 'orden' && $v === 'coincidencia'), ARRAY_FILTER_USE_BOTH);

// Descripción de los filtros aplicados (visibilidad del estado)
$aplicados = [];
if ($filtros['q'] !== '') { $aplicados[] = 'Palabra clave: «' . $filtros['q'] . '»'; }
if ($filtros['area']) { $aplicados[] = 'Área: ' . ($areas[$filtros['area']] ?? '—'); }
if ($filtros['habilidad']) { $aplicados[] = 'Habilidad: ' . ($lista_habilidades[$filtros['habilidad']]['nombre'] ?? '—'); }
if ($filtros['sueldo_min']) { $aplicados[] = 'Sueldo desde ' . dinero($filtros['sueldo_min']); }
if ($filtros['sueldo_max']) { $aplicados[] = 'Sueldo hasta ' . dinero($filtros['sueldo_max']); }
if ($filtros['modalidad'] !== '') { $aplicados[] = 'Modalidad: ' . $filtros['modalidad']; }
if ($filtros['contrato'] !== '') { $aplicados[] = 'Contrato: ' . $filtros['contrato']; }
if ($filtros['alcaldia'] !== '') { $aplicados[] = 'Alcaldía: ' . $filtros['alcaldia']; }

abrir_pagina('Vacantes', 'alumno', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'alumno/panel.php'], ['Vacantes']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Vacantes para ti</h1>
      <p>Solo vacantes de <?= e($alumno['carrera']) ?> donde coincides en al menos una habilidad.</p>
    </div>
  </div>

  <?php if ($habilidades_alumno === []): ?>
    <?php estado_vacio(
        'Primero marca tus habilidades',
        'Mostramos las vacantes que piden alguna de tus habilidades. Todavía no has marcado ninguna.',
        'alumno/perfil.php',
        'Marcar mis habilidades'
    ); ?>
  <?php else: ?>
  <div class="listado">
    <details class="filtros" open>
      <summary>Filtros</summary>
      <form method="get" action="" novalidate>
        <?php f_resumen_errores($errores); ?>
        <?php f_campo('q', 'Palabra clave', $filtros, $errores, [
            'obligatorio' => false, 'marca' => false, 'tipo' => 'search',
            'ayuda' => 'Busca en el puesto, la descripción y la empresa.',
            'attr' => ['maxlength' => 100],
        ]); ?>
        <?php f_select('area', 'Área de trabajo', array_map('strval', $areas), $filtros, $errores, ['obligatorio' => false, 'marca' => false, 'vacio' => 'Todas las áreas']); ?>
        <div class="campo<?= isset($errores['habilidad']) ? ' campo--error' : '' ?>">
          <label for="campo-habilidad">Habilidad</label>
          <select id="campo-habilidad" name="habilidad">
            <option value="">Cualquiera</option>
            <?php foreach ($lista_habilidades as $id => $h): ?>
              <option value="<?= (int) $id ?>"<?= $filtros['habilidad'] === $id ? ' selected' : '' ?>><?= e($h['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <fieldset class="conjunto">
          <legend>Sueldo mensual (MXN)</legend>
          <div class="rango">
            <?php f_campo('sueldo_min', 'Desde', ['sueldo_min' => $filtros['sueldo_min'] ?: ''], $errores, [
                'tipo' => 'number', 'obligatorio' => false, 'marca' => false,
                'attr' => ['min' => 0, 'step' => 500, 'inputmode' => 'numeric', 'placeholder' => '8000'],
            ]); ?>
            <?php f_campo('sueldo_max', 'Hasta', ['sueldo_max' => $filtros['sueldo_max'] ?: ''], $errores, [
                'tipo' => 'number', 'obligatorio' => false, 'marca' => false,
                'attr' => ['min' => 0, 'step' => 500, 'inputmode' => 'numeric', 'placeholder' => '20000'],
            ]); ?>
          </div>
        </fieldset>
        <?php f_select('modalidad', 'Modalidad', opciones_simples(MODALIDADES), $filtros, $errores, ['obligatorio' => false, 'marca' => false, 'vacio' => 'Cualquiera']); ?>
        <?php f_select('contrato', 'Tipo de contrato', opciones_simples(TIPOS_CONTRATO), $filtros, $errores, ['obligatorio' => false, 'marca' => false, 'vacio' => 'Cualquiera']); ?>
        <?php f_select('alcaldia', 'Alcaldía', alcaldias_con_vacantes(), $filtros, $errores, ['obligatorio' => false, 'marca' => false, 'vacio' => 'Todas']); ?>
        <?php f_select('orden', 'Ordenar por', ['coincidencia' => 'Mayor coincidencia', 'reciente' => 'Más recientes', 'sueldo' => 'Sueldo más alto'], $filtros, $errores, ['obligatorio' => false, 'marca' => false, 'sin_vacio' => true]); ?>
        <div class="acciones">
          <button type="submit" class="boton boton--primario">Aplicar filtros</button>
          <?php if ($n_filtros > 0): ?>
            <a class="boton boton--secundario" href="<?= e(url('alumno/vacantes.php')) ?>">Limpiar</a>
          <?php endif; ?>
        </div>
      </form>
    </details>

    <section aria-labelledby="titulo-resultados">
      <div class="resultados__encabezado">
        <h2 id="titulo-resultados"><?= e(plural($resultado['total'], 'vacante encontrada', 'vacantes encontradas')) ?></h2>
        <?php if ($resultado['paginas'] > 1): ?>
          <p>Página <?= (int) $resultado['pagina'] ?> de <?= (int) $resultado['paginas'] ?></p>
        <?php endif; ?>
      </div>

      <?php if ($aplicados !== []): ?>
        <ul class="filtros-aplicados" aria-label="Filtros aplicados">
          <?php foreach ($aplicados as $a): ?><li><?= e($a) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($resultado['filas'] === []): ?>
        <?php if ($n_filtros > 0): ?>
          <?php estado_vacio(
              'Ninguna vacante cumple esos filtros',
              'Prueba con menos filtros o con un rango de sueldo más amplio.',
              'alumno/vacantes.php',
              'Quitar todos los filtros'
          ); ?>
        <?php else: ?>
          <?php estado_vacio(
              'Por ahora no hay vacantes que coincidan',
              'Ninguna vacante abierta de tu carrera pide alguna de tus habilidades. Revisa tu lista por si tienes más que marcar.',
              'alumno/perfil.php',
              'Revisar mis habilidades'
          ); ?>
        <?php endif; ?>
      <?php else: ?>
        <div class="tabla-contenedor">
          <table class="tabla tabla--apilada">
            <caption class="sr-only">Resumen de vacantes que coinciden con tus habilidades</caption>
            <thead>
              <tr>
                <th scope="col">Puesto</th>
                <th scope="col">Sueldo</th>
                <th scope="col">Modalidad</th>
                <th scope="col">Alcaldía</th>
                <th scope="col">Coincidencia</th>
                <th scope="col">Cierra</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($resultado['filas'] as $v): ?>
              <tr>
                <td class="celda-puesto" data-etiqueta="Puesto">
                  <strong><a href="<?= e(url('alumno/vacante.php?id=' . (int) $v['id_vacante'])) ?>"><?= e($v['titulo']) ?></a></strong>
                  <small><?= e($v['nombre_comercial']) ?> · <?= e($v['area']) ?></small>
                  <?php if ($v['ya_postulado']): ?><br><?= insignia('Ya te postulaste', 'insignia--exito') ?><?php endif; ?>
                </td>
                <td data-etiqueta="Sueldo"><?= e(rango_sueldo($v['sueldo_min'], $v['sueldo_max'])) ?></td>
                <td data-etiqueta="Modalidad"><?= e($v['modalidad']) ?><br><small><?= e($v['tipo_contrato']) ?></small></td>
                <td data-etiqueta="Alcaldía"><?= e($v['alcaldia'] ?: 'Remoto') ?></td>
                <td data-etiqueta="Coincidencia"><?= barra_coincidencia((int) $v['coincidencias'], (int) $v['total_habilidades']) ?></td>
                <td data-etiqueta="Cierra"><?= e(fecha_corta($v['fecha_cierre'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php paginacion($resultado['pagina'], $resultado['paginas'], 'alumno/vacantes.php', $parametros); ?>
      <?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</div>
<?php
cerrar_pagina();

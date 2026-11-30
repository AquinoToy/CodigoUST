<?php
/**
 * A5 · Coincidencia con la vacante ("match")
 * Habilidades que pide la vacante marcadas como «Tienes» o «Te falta», coincides en X de Y
 * (porcentaje) y botón Postularme. Lleva a A4 y, al postularse, a A6.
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
    no_encontrado(
        $v['vigente'] ? 'Esta vacante no pide ninguna de tus habilidades, por eso no aparece en tu lista.' : 'Esta vacante ya cerró y dejó de mostrarse.',
        'alumno/vacantes.php',
        'Ver vacantes disponibles'
    );
}

$errores = [];
$datos = ['mensaje' => ''];

// Postularse
if (es_post() && csrf_valido()) {
    $datos['mensaje'] = post('mensaje');
    $mensaje_alumno = v_parrafo($errores, 'mensaje', $datos['mensaje'], 'Mensaje para la empresa', 5, 500, false);

    if ($v['postulado']) {
        mensaje('info', 'Ya te habías postulado a esta vacante; no se envió otra postulación.');
        redirigir('alumno/postulaciones.php');
    }
    if (!$v['vigente']) {
        mensaje('error', 'Esta vacante ya no recibe postulaciones.');
        redirigir('alumno/vacantes.php');
    }
    if ($errores === []) {
        try {
            ejecutar(
                "INSERT INTO postulacion (id_vacante, id_alumno, fecha_postulacion, estatus, mensaje) VALUES (:v, :a, NOW(), 'enviada', :m)",
                ['v' => $id, 'a' => (int) $alumno['id_alumno'], 'm' => $mensaje_alumno !== '' ? $mensaje_alumno : null]
            );
            mensaje('exito', 'Listo: te postulaste a «' . $v['titulo'] . '». La empresa verá tu perfil, tus habilidades y tu currículum.');
            redirigir('alumno/postulaciones.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                mensaje('info', 'Ya te habías postulado a esta vacante.');
                redirigir('alumno/postulaciones.php');
            }
            error_log('CodigoUST postulación: ' . $ex->getMessage());
            mensaje('error', 'No pudimos enviar tu postulación por un problema del servidor. Inténtalo de nuevo.');
        }
    }
}

$habilidades = habilidades_de_vacante($id, (int) $alumno['id_alumno']);
$tienes = array_values(array_filter($habilidades, static fn($h) => (int) $h['tiene'] === 1));
$faltan = array_values(array_filter($habilidades, static fn($h) => (int) $h['tiene'] !== 1));
$x = count($tienes);
$y = count($habilidades);
$p = porcentaje($x, $y);

abrir_pagina('Coincidencia con ' . $v['titulo'], 'alumno', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'alumno/panel.php'], ['Vacantes', 'alumno/vacantes.php'], [$v['titulo'], 'alumno/vacante.php?id=' . $id], ['Coincidencia']]); ?>

  <section class="match" aria-labelledby="titulo-match">
    <div class="medidor" style="--pct: <?= $p ?>" role="img" aria-label="Coincides en <?= $p ?> por ciento">
      <div class="medidor__centro"><div><strong><?= $p ?>%</strong><br><small>de coincidencia</small></div></div>
    </div>
    <div>
      <h1 id="titulo-match">Coincides en <?= $x ?> de <?= $y ?> <?= $y === 1 ? 'habilidad' : 'habilidades' ?></h1>
      <p><strong><?= e($v['titulo']) ?></strong> · <?= e($v['nombre_comercial']) ?></p>
      <p>Comparamos las habilidades que pide la vacante con las que marcaste en tu perfil. Las herramientas y los requisitos no entran en este cálculo.</p>
    </div>
  </section>

  <div class="columnas-match">
    <section aria-labelledby="t-tienes">
      <h2 id="t-tienes"><?= icono('check', 22) ?> Tienes (<?= $x ?>)</h2>
      <?php if ($tienes === []): ?>
        <p>Ninguna todavía.</p>
      <?php else: ?>
        <ul class="lista-habilidades">
          <?php foreach ($tienes as $h): ?>
            <li class="habilidad habilidad--tiene"><?= icono('check', 18) ?><span><?= e($h['nombre']) ?><small><?= e($h['grupo']) ?> · <?= e($h['tipo']) ?></small></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
    <section aria-labelledby="t-faltan">
      <h2 id="t-faltan"><?= icono('equis', 22) ?> Te falta (<?= $y - $x ?>)</h2>
      <?php if ($faltan === []): ?>
        <p>¡Nada! Tienes todas las habilidades que pide la vacante.</p>
      <?php else: ?>
        <ul class="lista-habilidades">
          <?php foreach ($faltan as $h): ?>
            <li class="habilidad habilidad--falta"><?= icono('equis', 18) ?><span><?= e($h['nombre']) ?><small><?= e($h['grupo']) ?> · <?= e($h['tipo']) ?></small></span></li>
          <?php endforeach; ?>
        </ul>
        <p class="ayuda">¿Ya tienes alguna de estas? <a href="<?= e(url('alumno/perfil.php')) ?>">Márcala en tu perfil</a> y tu coincidencia subirá.</p>
      <?php endif; ?>
    </section>
  </div>

  <section class="tarjeta confirmacion" aria-labelledby="t-postular">
    <h2 id="t-postular">Postularme</h2>
    <?php if ($v['postulado']): ?>
      <p>Ya te postulaste a esta vacante. Estatus actual: <?= insignia(ucfirst((string) $v['estatus_postulacion']), clase_estatus((string) $v['estatus_postulacion'])) ?></p>
      <p><a class="boton boton--secundario" href="<?= e(url('alumno/postulaciones.php')) ?>">Ver mis postulaciones</a></p>
    <?php elseif (!$v['vigente']): ?>
      <p>Esta vacante ya no recibe postulaciones.</p>
    <?php else: ?>
      <p>La empresa recibirá tu perfil, tus habilidades, tu teléfono y tu currículum (si lo subiste).
        <?php if (!$alumno['ruta_cv']): ?>Todavía no subes tu currículum: <a href="<?= e(url('alumno/perfil.php')) ?>">puedes hacerlo en tu perfil</a>.<?php endif; ?></p>
      <form method="post" action="" class="formulario" novalidate>
        <?= csrf_campo() ?>
        <?php f_resumen_errores($errores); ?>
        <?php f_textarea('mensaje', 'Mensaje para la empresa', $datos, $errores, [
            'obligatorio' => false, 'filas' => 4,
            'ayuda' => 'Opcional. Preséntate o cuenta por qué te interesa (máximo 500 caracteres).',
            'attr' => ['maxlength' => 500],
        ]); ?>
        <?php f_acciones('Postularme a esta vacante', 'alumno/vacante.php?id=' . $id, 'Volver al detalle', 'boton--confirmar'); ?>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php
cerrar_pagina();

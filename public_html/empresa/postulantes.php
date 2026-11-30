<?php
/**
 * E5 · Postulantes de una vacante (búsqueda B3)
 * Alumnos postulados, coincidencia de habilidades y cambio de estatus. Vuelve a E4.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id_empresa = (int) $empresa['id_empresa'];
$id = ctype_digit(consulta('id')) ? (int) consulta('id') : 0;
if (es_post() && ctype_digit(post('id'))) {
    $id = (int) post('id');
}
$v = $id > 0 ? vacante_de_empresa($id, $id_empresa) : null;
if ($v === null) {
    no_encontrado('Esa vacante no existe o no pertenece a tu empresa.', 'empresa/vacantes.php', 'Ver mis vacantes');
}

// Cambiar el estatus de una postulación
if (es_post() && csrf_valido()) {
    $id_post = ctype_digit(post('id_postulacion')) ? (int) post('id_postulacion') : 0;
    $nuevo = post('estatus');
    $post = $id_post > 0 ? consultar_uno(
        'SELECT p.id_postulacion, al.nombre FROM postulacion p JOIN alumno al ON al.id_alumno = p.id_alumno
          WHERE p.id_postulacion = :p AND p.id_vacante = :v',
        ['p' => $id_post, 'v' => $id]
    ) : null;
    if ($post === null) {
        mensaje('error', 'No encontramos esa postulación en esta vacante.');
    } elseif (!in_array($nuevo, ESTATUS_POSTULACION, true)) {
        mensaje('error', 'El estatus elegido no es válido. Elige uno de la lista.');
    } else {
        ejecutar('UPDATE postulacion SET estatus = :e WHERE id_postulacion = :p', ['e' => $nuevo, 'p' => $id_post]);
        mensaje('exito', 'El estatus de ' . $post['nombre'] . ' cambió a «' . $nuevo . '». El alumno lo verá en sus postulaciones.');
    }
    $volver = 'empresa/postulantes.php?id=' . $id;
    foreach (['f_estatus' => 'estatus', 'orden' => 'orden'] as $origen => $destino) {
        if (post($origen) !== '') {
            $volver .= '&' . $destino . '=' . urlencode(post($origen));
        }
    }
    redirigir($volver);
}

$filtro = in_array(consulta('estatus'), ESTATUS_POSTULACION, true) ? consulta('estatus') : '';
$orden = consulta('orden') === 'coincidencia' ? 'coincidencia' : 'fecha';
$total_post = (int) consultar_valor('SELECT COUNT(*) FROM postulacion WHERE id_vacante = :v', ['v' => $id]);
$postulantes = postulantes_de_vacante($id, $filtro, $orden);
$coinciden = habilidades_coincidentes_por_alumno($id, array_column($postulantes, 'id_alumno'));
$y = (int) $v['total_habilidades'];

abrir_pagina('Postulantes de ' . $v['titulo'], 'empresa', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'empresa/panel.php'], ['Mis vacantes', 'empresa/vacantes.php'], ['Postulantes']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Postulantes</h1>
      <p><strong><?= e($v['titulo']) ?></strong> · <?= e(plural($total_post, 'postulación', 'postulaciones')) ?> ·
        <?= insignia(ucfirst($v['estado']), $v['estado'] === 'abierta' ? 'insignia--exito' : 'insignia--neutra') ?></p>
    </div>
    <a class="boton boton--secundario" href="<?= e(url('empresa/vacante_form.php?id=' . $id)) ?>">Editar vacante</a>
  </div>

  <?php if ($total_post === 0): ?>
    <?php estado_vacio('Todavía nadie se postula', 'Cuando un alumno se postule a esta vacante, lo verás aquí con su coincidencia de habilidades.', 'empresa/vacantes.php', 'Volver a mis vacantes'); ?>
  <?php else: ?>
    <form method="get" action="" class="filtro-barra" novalidate>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
      <?php f_select('estatus', 'Estatus de la postulación', array_combine(ESTATUS_POSTULACION, array_map('ucfirst', ESTATUS_POSTULACION)), ['estatus' => $filtro], [], [
          'obligatorio' => false, 'marca' => false, 'vacio' => 'Todos',
      ]); ?>
      <?php f_select('orden', 'Ordenar por', ['fecha' => 'Más recientes primero', 'coincidencia' => 'Mayor coincidencia primero'], ['orden' => $orden], [], [
          'obligatorio' => false, 'marca' => false, 'sin_vacio' => true,
      ]); ?>
      <button type="submit" class="boton boton--primario">Filtrar</button>
      <?php if ($filtro !== ''): ?><a class="boton boton--secundario" href="<?= e(url('empresa/postulantes.php?id=' . $id)) ?>">Quitar filtro</a><?php endif; ?>
    </form>

    <?php if ($postulantes === []): ?>
      <?php estado_vacio('Ninguna postulación con ese estatus', 'Prueba con otro estatus o quita el filtro.', 'empresa/postulantes.php?id=' . $id, 'Ver todas'); ?>
    <?php else: ?>
      <div class="postulantes">
      <?php foreach ($postulantes as $p): ?>
        <?php $nombre = trim($p['nombre'] . ' ' . $p['apellido_paterno'] . ' ' . ($p['apellido_materno'] ?? '')); ?>
        <article class="postulante" aria-label="Postulación de <?= e($nombre) ?>">
          <div>
            <h3><?= e($nombre) ?></h3>
            <p class="datos-linea">
              <span>Boleta <?= e($p['boleta']) ?></span>
              <span><?= e($p['situacion']) ?><?= $p['semestre_actual'] ? ' · ' . (int) $p['semestre_actual'] . '.º semestre' : '' ?></span>
              <span>Se postuló el <?= e(fecha_larga($p['fecha_postulacion'])) ?></span>
            </p>
            <?= barra_coincidencia((int) $p['coincidencias'], $y) ?>
            <?php if (!empty($coinciden[(int) $p['id_alumno']])): ?>
              <p class="ayuda">Habilidades que coinciden:</p>
              <ul class="etiquetas">
                <?php foreach ($coinciden[(int) $p['id_alumno']] as $h): ?><li><?= e($h) ?></li><?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <?php if (trim((string) $p['resumen_perfil']) !== ''): ?><p><strong>Resumen:</strong> <?= nl2br(e($p['resumen_perfil'])) ?></p><?php endif; ?>
            <?php if (trim((string) $p['mensaje']) !== ''): ?><p><strong>Mensaje del alumno:</strong> <?= nl2br(e($p['mensaje'])) ?></p><?php endif; ?>
            <ul class="datos-linea">
              <li><?= icono('sobre', 16) ?> <a href="mailto:<?= e($p['correo']) ?>"><?= e($p['correo']) ?></a></li>
              <?php if ($p['telefono']): ?><li>Tel. <?= e($p['telefono']) ?></li><?php endif; ?>
              <?php if ($p['ruta_cv']): ?><li><?= icono('archivo', 16) ?> <a href="<?= e(url('empresa/cv.php?p=' . (int) $p['id_postulacion'])) ?>" target="_blank" rel="noopener">Ver currículum (PDF)</a></li><?php endif; ?>
            </ul>
          </div>
          <div class="postulante__estatus">
            <p><strong>Estatus actual</strong><br><?= insignia(ucfirst($p['estatus']), clase_estatus($p['estatus'])) ?></p>
            <form method="post" action="">
              <?= csrf_campo() ?>
              <input type="hidden" name="id" value="<?= (int) $id ?>">
              <input type="hidden" name="id_postulacion" value="<?= (int) $p['id_postulacion'] ?>">
              <input type="hidden" name="f_estatus" value="<?= e($filtro) ?>">
              <input type="hidden" name="orden" value="<?= e($orden) ?>">
              <div class="campo">
                <label for="estatus-<?= (int) $p['id_postulacion'] ?>">Cambiar estatus</label>
                <select id="estatus-<?= (int) $p['id_postulacion'] ?>" name="estatus">
                  <?php foreach (ESTATUS_POSTULACION as $est): ?>
                    <option value="<?= e($est) ?>"<?= $est === $p['estatus'] ? ' selected' : '' ?>><?= e(ucfirst($est)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button type="submit" class="boton boton--confirmar boton--chico">Actualizar estatus</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php
cerrar_pagina();

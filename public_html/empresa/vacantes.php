<?php
/**
 * E4 · Mis vacantes (búsqueda B3)
 * Listado con estado (abierta, cerrada o vencida), fecha y número de postulantes.
 * Lleva a E3 (editar), E5 (postulantes) y a la confirmación para cerrar.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$estado = in_array(consulta('estado'), ['abierta', 'cerrada', 'vencida'], true) ? consulta('estado') : '';
$orden = consulta('orden') === 'antigua' ? 'antigua' : 'reciente';
$lista = vacantes_de_empresa((int) $empresa['id_empresa'], $estado, $orden);
$total_sin_filtro = $estado === '' ? count($lista) : count(vacantes_de_empresa((int) $empresa['id_empresa']));

abrir_pagina('Mis vacantes', 'empresa', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'empresa/panel.php'], ['Mis vacantes']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Mis vacantes</h1>
      <p><?= e(plural($total_sin_filtro, 'vacante publicada', 'vacantes publicadas')) ?>.</p>
    </div>
    <a class="boton boton--primario" href="<?= e(url('empresa/vacante_form.php')) ?>"><?= icono('mas', 18) ?> Nueva vacante</a>
  </div>

  <?php if ($total_sin_filtro === 0): ?>
    <?php estado_vacio('Aún no publicas vacantes', 'Publica la primera y los alumnos que coincidan la verán de inmediato.', 'empresa/vacante_form.php', 'Publicar una vacante'); ?>
  <?php else: ?>
    <form method="get" action="" class="filtro-barra" novalidate>
      <?php f_select('estado', 'Estado de la vacante', ['abierta' => 'Abiertas', 'cerrada' => 'Cerradas por mí', 'vencida' => 'Vencidas (pasó la fecha)'], ['estado' => $estado], [], [
          'obligatorio' => false, 'marca' => false, 'vacio' => 'Todas',
      ]); ?>
      <?php f_select('orden', 'Ordenar por fecha de publicación', ['reciente' => 'Más recientes primero', 'antigua' => 'Más antiguas primero'], ['orden' => $orden], [], [
          'obligatorio' => false, 'marca' => false, 'sin_vacio' => true,
      ]); ?>
      <button type="submit" class="boton boton--primario">Filtrar</button>
      <?php if ($estado !== ''): ?><a class="boton boton--secundario" href="<?= e(url('empresa/vacantes.php')) ?>">Quitar filtro</a><?php endif; ?>
    </form>

    <?php if ($lista === []): ?>
      <?php estado_vacio('Ninguna vacante con ese estado', 'Prueba con otro estado o quita el filtro.', 'empresa/vacantes.php', 'Ver todas'); ?>
    <?php else: ?>
      <div class="tabla-contenedor">
        <table class="tabla tabla--apilada">
          <caption class="sr-only">Mis vacantes</caption>
          <thead>
            <tr>
              <th scope="col">Puesto</th><th scope="col">Publicada</th><th scope="col">Cierra</th>
              <th scope="col">Estado</th><th scope="col">Postulantes</th><th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($lista as $v): ?>
            <?php
              $clase = match ($v['estado']) { 'abierta' => 'insignia--exito', 'cerrada' => 'insignia--neutra', default => 'insignia--pendiente' };
              $texto = match ($v['estado']) { 'abierta' => 'Abierta', 'cerrada' => 'Cerrada', default => 'Vencida' };
            ?>
            <tr>
              <td class="celda-puesto" data-etiqueta="Puesto">
                <strong><a href="<?= e(url('empresa/postulantes.php?id=' . (int) $v['id_vacante'])) ?>"><?= e($v['titulo']) ?></a></strong>
                <small><?= e($v['area']) ?> · <?= e(plural((int) $v['num_plazas'], 'plaza', 'plazas')) ?></small>
              </td>
              <td data-etiqueta="Publicada"><?= e(fecha_corta($v['fecha_publicacion'])) ?></td>
              <td data-etiqueta="Cierra"><?= e(fecha_corta($v['fecha_cierre'])) ?></td>
              <td data-etiqueta="Estado"><?= insignia($texto, $clase) ?></td>
              <td data-etiqueta="Postulantes">
                <?= (int) $v['postulantes'] ?>
                <?php if ((int) $v['nuevas'] > 0): ?><br><small><?= e(plural((int) $v['nuevas'], 'nueva', 'nuevas')) ?></small><?php endif; ?>
              </td>
              <td data-etiqueta="Acciones">
                <div class="acciones-fila">
                  <a class="boton boton--secundario boton--chico" href="<?= e(url('empresa/postulantes.php?id=' . (int) $v['id_vacante'])) ?>">Postulantes</a>
                  <a class="boton boton--secundario boton--chico" href="<?= e(url('empresa/vacante_form.php?id=' . (int) $v['id_vacante'])) ?>">Editar</a>
                  <?php if ($v['estado'] === 'abierta'): ?>
                    <a class="boton boton--secundario boton--chico" href="<?= e(url('empresa/cerrar_vacante.php?id=' . (int) $v['id_vacante'])) ?>">Cerrar</a>
                  <?php endif; ?>
                </div>
              </td>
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

<?php
/**
 * Confirmación para cerrar una vacante antes de su fecha (prevención de errores).
 * Lleva de vuelta a Mis vacantes (E4).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id = ctype_digit(consulta('id')) ? (int) consulta('id') : 0;
if (es_post() && ctype_digit(post('id'))) {
    $id = (int) post('id');
}
$v = $id > 0 ? vacante_de_empresa($id, (int) $empresa['id_empresa']) : null;
if ($v === null) {
    no_encontrado('Esa vacante no existe o no pertenece a tu empresa.', 'empresa/vacantes.php', 'Ver mis vacantes');
}

if (es_post() && csrf_valido()) {
    ejecutar("UPDATE vacante SET estatus = 'cerrada' WHERE id_vacante = :v AND id_empresa = :e", ['v' => $id, 'e' => (int) $empresa['id_empresa']]);
    mensaje('exito', 'Cerraste «' . $v['titulo'] . '». Ya no se muestra a los alumnos; tus postulantes se conservan. Puedes volver a abrirla editándola.');
    redirigir('empresa/vacantes.php');
}

abrir_pagina('Cerrar vacante', 'empresa', 'vacantes');
?>
<div class="contenedor">
  <?php migas([['Panel', 'empresa/panel.php'], ['Mis vacantes', 'empresa/vacantes.php'], ['Cerrar vacante']]); ?>
  <section class="tarjeta confirmacion">
    <h1>¿Cerrar esta vacante?</h1>
    <p><strong><?= e($v['titulo']) ?></strong> dejará de mostrarse a los alumnos y ya no recibirá postulaciones.</p>
    <ul>
      <li>Las postulaciones que ya recibiste se conservan.</li>
      <li>Puedes volver a abrirla después, editándola y eligiendo una nueva fecha de cierre.</li>
    </ul>
    <form method="post" action="">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= (int) $id ?>">
      <div class="acciones">
        <button type="submit" class="boton boton--peligro">Sí, cerrar la vacante</button>
        <a class="boton boton--secundario" href="<?= e(url('empresa/vacantes.php')) ?>">No, volver</a>
      </div>
    </form>
  </section>
</div>
<?php
cerrar_pagina();

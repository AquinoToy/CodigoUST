<?php
/**
 * A2 · Mi perfil y habilidades (formulario)
 * Datos personales, resumen, currículum en PDF y lista de habilidades de opción múltiple:
 * el alumno solo marca las que ya tiene. Al guardar vuelve al panel (A1).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
$id_alumno = (int) $alumno['id_alumno'];
$todas = habilidades_todas();

$datos = [
    'nombre' => $alumno['nombre'], 'apellido_paterno' => $alumno['apellido_paterno'],
    'apellido_materno' => (string) $alumno['apellido_materno'], 'telefono' => (string) $alumno['telefono'],
    'situacion' => $alumno['situacion'], 'semestre_actual' => (string) $alumno['semestre_actual'],
    'resumen_perfil' => (string) $alumno['resumen_perfil'],
];
$marcadas = habilidades_del_alumno($id_alumno);
$errores = [];

if (es_post() && csrf_valido()) {
    foreach (array_keys($datos) as $k) {
        $datos[$k] = post($k);
    }
    $marcadas = array_values(array_intersect(post_lista_enteros('habilidades'), array_keys($todas)));

    $nombre   = v_texto($errores, 'nombre', $datos['nombre'], 'Nombre(s)', 2, 60);
    $paterno  = v_texto($errores, 'apellido_paterno', $datos['apellido_paterno'], 'Apellido paterno', 2, 60);
    $materno  = v_texto($errores, 'apellido_materno', $datos['apellido_materno'], 'Apellido materno', 2, 60, false);
    $telefono = v_telefono($errores, 'telefono', $datos['telefono'], 'Teléfono', false);
    $situacion = v_opcion($errores, 'situacion', $datos['situacion'], SITUACIONES, 'Situación académica');
    $semestre = null;
    if ($situacion === 'Estudiante') {
        $semestre = v_entero($errores, 'semestre_actual', $datos['semestre_actual'], 'Semestre actual', 1, 12);
    }
    $resumen = v_parrafo($errores, 'resumen_perfil', $datos['resumen_perfil'], 'Resumen de tu perfil', 10, 1000, false);

    $nuevo_cv = subir_cv('cv', $errores);
    $quitar_cv = isset($_POST['quitar_cv']) && $nuevo_cv === null;

    if ($errores !== []) {
        borrar_cv($nuevo_cv);
    } else {
        $ruta_cv = $alumno['ruta_cv'];
        if ($nuevo_cv !== null) {
            $ruta_cv = $nuevo_cv;
        } elseif ($quitar_cv) {
            $ruta_cv = null;
        }
        try {
            $pdo = bd();
            $pdo->beginTransaction();
            ejecutar(
                'UPDATE alumno SET nombre = :n, apellido_paterno = :ap, apellido_materno = :am, telefono = :t,
                        situacion = :s, semestre_actual = :sem, resumen_perfil = :r, ruta_cv = :cv
                  WHERE id_alumno = :id',
                [
                    'n' => $nombre, 'ap' => $paterno, 'am' => $materno !== '' ? $materno : null,
                    't' => $telefono !== '' ? $telefono : null, 's' => $situacion, 'sem' => $semestre,
                    'r' => $resumen !== '' ? $resumen : null, 'cv' => $ruta_cv, 'id' => $id_alumno,
                ]
            );
            ejecutar('DELETE FROM alumno_habilidad WHERE id_alumno = :a', ['a' => $id_alumno]);
            foreach ($marcadas as $h) {
                ejecutar('INSERT INTO alumno_habilidad (id_alumno, id_habilidad) VALUES (:a, :h)', ['a' => $id_alumno, 'h' => $h]);
            }
            $pdo->commit();
            if ($ruta_cv !== $alumno['ruta_cv']) {
                borrar_cv($alumno['ruta_cv']);
            }
            $_SESSION['nombre'] = $nombre;
            $n = count($marcadas);
            mensaje('exito', $n === 0
                ? 'Guardamos tu perfil. Marca al menos una habilidad para recibir recomendaciones.'
                : 'Guardamos tu perfil y ' . plural($n, 'habilidad marcada', 'habilidades marcadas') . '. Estas son las vacantes que coinciden contigo.');
            redirigir('alumno/panel.php');
        } catch (PDOException $ex) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            borrar_cv($nuevo_cv);
            error_log('CodigoUST perfil alumno: ' . $ex->getMessage());
            mensaje('error', 'No pudimos guardar tus cambios por un problema del servidor. Inténtalo de nuevo.');
        }
    }
}

abrir_pagina('Mi perfil y habilidades', 'alumno', 'perfil');
?>
<div class="contenedor">
  <?php migas([['Panel', 'alumno/panel.php'], ['Mi perfil y habilidades']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Mi perfil y habilidades</h1>
      <p>Marca solo las habilidades que <strong>ya tienes</strong>: con ellas te mostraremos las vacantes de tu carrera donde coincides.</p>
    </div>
  </div>

  <form method="post" action="" enctype="multipart/form-data" class="pagina-formulario" novalidate>
    <?= csrf_campo() ?>
    <?php f_resumen_errores($errores); ?>
    <?php f_leyenda(); ?>

    <section class="tarjeta" aria-labelledby="t-datos">
      <h2 id="t-datos">Tus datos</h2>
      <p class="ayuda">Tu correo es <strong><?= e($alumno['correo']) ?></strong>, tu boleta <strong><?= e($alumno['boleta']) ?></strong> y tu carrera <strong><?= e($alumno['carrera']) ?></strong>. Estos tres datos no se cambian aquí.</p>
      <div class="rejilla-campos">
        <?php f_campo('nombre', 'Nombre(s)', $datos, $errores, ['attr' => ['maxlength' => 60, 'autocomplete' => 'given-name'], 'clase' => 'campo--ancho']); ?>
        <?php f_campo('apellido_paterno', 'Apellido paterno', $datos, $errores, ['attr' => ['maxlength' => 60]]); ?>
        <?php f_campo('apellido_materno', 'Apellido materno', $datos, $errores, ['obligatorio' => false, 'attr' => ['maxlength' => 60]]); ?>
        <?php f_campo('telefono', 'Teléfono', $datos, $errores, [
            'tipo' => 'tel', 'obligatorio' => false,
            'ayuda' => '10 dígitos. Se muestra a las empresas a las que te postulas.',
            'attr' => ['maxlength' => 15, 'inputmode' => 'tel'],
        ]); ?>
        <?php f_select('situacion', 'Situación académica', opciones_simples(SITUACIONES), $datos, $errores); ?>
        <?php f_campo('semestre_actual', 'Semestre actual', $datos, $errores, [
            'tipo' => 'number', 'obligatorio' => false,
            'ayuda' => 'Obligatorio solo si eres estudiante (1 a 12).',
            'attr' => ['min' => 1, 'max' => 12, 'inputmode' => 'numeric'],
        ]); ?>
        <?php f_textarea('resumen_perfil', 'Resumen de tu perfil', $datos, $errores, [
            'obligatorio' => false, 'clase' => 'campo--ancho', 'filas' => 5,
            'ayuda' => 'Cuenta en pocas líneas qué has hecho y qué buscas (máximo 1,000 caracteres). Lo leen las empresas a las que te postulas.',
            'attr' => ['maxlength' => 1000],
        ]); ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-cv">
      <h2 id="t-cv">Currículum</h2>
      <?php if ($alumno['ruta_cv']): ?>
        <p>Ya tienes un currículum guardado: <a href="<?= e(url('alumno/cv.php')) ?>" target="_blank" rel="noopener">verlo (PDF, se abre en otra pestaña)</a>.</p>
        <p class="ayuda">Si subes otro archivo, reemplaza al anterior.</p>
      <?php endif; ?>
      <?php f_campo('cv', $alumno['ruta_cv'] ? 'Reemplazar mi currículum' : 'Subir mi currículum', [], $errores, [
          'tipo' => 'file', 'obligatorio' => false, 'conservar' => false,
          'ayuda' => 'Solo PDF, hasta 3 MB. Solo lo ven las empresas a las que te postulas.',
          'attr' => ['accept' => 'application/pdf,.pdf'],
      ]); ?>
      <?php if ($alumno['ruta_cv']): ?>
        <label class="casilla"><input type="checkbox" name="quitar_cv" value="1"> <span>Quitar mi currículum guardado</span></label>
      <?php endif; ?>
    </section>

    <section class="tarjeta" aria-labelledby="t-hab">
      <h2 id="t-hab">Mis habilidades</h2>
      <details class="ayuda-desplegable">
        <summary>¿Cómo se usan mis habilidades?</summary>
        <p>Cada vacante pide una o más habilidades de esta misma lista. Te mostramos las vacantes de tu carrera que piden <strong>al menos una</strong> de las que marques, ordenadas de más a menos coincidencias. No necesitas tener todas.</p>
        <p>Marca solo lo que de verdad sabes hacer: las empresas verán tu lista cuando te postules.</p>
      </details>
      <?php f_casillas_agrupadas('habilidades', 'Elige las habilidades que ya tienes', habilidades_agrupadas(), $marcadas, $errores, [
          'ayuda' => 'Puedes marcar tantas como quieras. Las de idioma y las blandas están al final, en «General».',
      ]); ?>
    </section>

    <?php f_acciones('Guardar mi perfil', 'alumno/panel.php', 'Cancelar'); ?>
  </form>
</div>
<?php
cerrar_pagina();

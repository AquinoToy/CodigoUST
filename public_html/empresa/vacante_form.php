<?php
/**
 * E3 · Nueva o editar vacante (formulario)
 * Puesto, área, sueldo, tiempo del contrato, horario, modalidad, condiciones, requisitos,
 * habilidades (opción múltiple), herramientas (texto libre), carreras, dirección y alcaldía,
 * y fecha de cierre. Al guardar lleva a Mis vacantes (E4).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id_empresa = (int) $empresa['id_empresa'];
$hoy = date('Y-m-d');

$id = ctype_digit(consulta('id')) ? (int) consulta('id') : 0;
if (es_post() && ctype_digit(post('id'))) {
    $id = (int) post('id');
}
$editando = $id > 0;
$vacante = null;
if ($editando) {
    $vacante = vacante_de_empresa($id, $id_empresa);
    if ($vacante === null) {
        no_encontrado('Esa vacante no existe o no pertenece a tu empresa.', 'empresa/vacantes.php', 'Ver mis vacantes');
    }
}

$areas = areas_trabajo();
$carreras = carreras_activas();
$todas_habilidades = habilidades_todas();

$campos = ['titulo', 'id_area', 'descripcion', 'requisitos', 'herramientas', 'sueldo_min', 'sueldo_max', 'tipo_contrato',
           'duracion_meses', 'horario', 'modalidad', 'condiciones', 'num_plazas', 'direccion', 'alcaldia', 'fecha_cierre', 'estatus'];

if ($vacante !== null) {
    $datos = [];
    foreach ($campos as $c) {
        $datos[$c] = (string) ($vacante[$c] ?? '');
    }
    $datos['sueldo_min'] = $vacante['sueldo_min'] !== null ? (string) (int) $vacante['sueldo_min'] : '';
    $datos['sueldo_max'] = $vacante['sueldo_max'] !== null ? (string) (int) $vacante['sueldo_max'] : '';
    $carreras_marcadas = array_map('intval', array_column(consultar('SELECT id_carrera FROM vacante_carrera WHERE id_vacante = :v', ['v' => $id]), 'id_carrera'));
    $habilidades_marcadas = array_map('intval', array_column(consultar('SELECT id_habilidad FROM vacante_habilidad WHERE id_vacante = :v', ['v' => $id]), 'id_habilidad'));
} else {
    $datos = array_fill_keys($campos, '');
    $datos['num_plazas'] = '1';
    $datos['direccion'] = (string) $empresa['direccion'];
    $datos['alcaldia'] = (string) $empresa['alcaldia'];
    $datos['estatus'] = 'abierta';
    $carreras_marcadas = count($carreras) === 1 ? array_keys($carreras) : [];
    $habilidades_marcadas = [];
}
$errores = [];

if (es_post() && csrf_valido()) {
    foreach ($campos as $c) {
        $datos[$c] = post($c);
    }
    $carreras_marcadas = post_lista_enteros('carreras');
    $habilidades_marcadas = post_lista_enteros('habilidades');

    $titulo       = v_texto($errores, 'titulo', $datos['titulo'], 'Puesto', 5, 120);
    $area         = v_opcion($errores, 'id_area', $datos['id_area'], array_map('strval', array_keys($areas)), 'Área de trabajo');
    $descripcion  = v_parrafo($errores, 'descripcion', $datos['descripcion'], 'Descripción del puesto', 20, 3000);
    $requisitos   = v_parrafo($errores, 'requisitos', $datos['requisitos'], 'Requisitos', 5, 2000, false);
    $herramientas = v_parrafo($errores, 'herramientas', $datos['herramientas'], 'Herramientas', 3, 1000, false);
    $sueldo_min   = v_dinero($errores, 'sueldo_min', $datos['sueldo_min'], 'Sueldo mensual mínimo');
    $sueldo_max   = v_dinero($errores, 'sueldo_max', $datos['sueldo_max'], 'Sueldo mensual máximo', false);
    if ($sueldo_min !== null && $sueldo_min <= 0) {
        $errores['sueldo_min'] = '«Sueldo mensual mínimo» debe ser mayor que cero.';
    }
    if ($sueldo_min !== null && $sueldo_max !== null && !isset($errores['sueldo_min']) && $sueldo_max < $sueldo_min) {
        $errores['sueldo_max'] = '«Sueldo mensual máximo» no puede ser menor que el mínimo (' . dinero($sueldo_min) . '). Corrígelo o déjalo vacío.';
    }
    $contrato  = v_opcion($errores, 'tipo_contrato', $datos['tipo_contrato'], TIPOS_CONTRATO, 'Tipo de contrato');
    $meses     = v_entero($errores, 'duracion_meses', $datos['duracion_meses'], 'Duración del contrato (meses)', 1, 120, false);
    $horario   = v_texto($errores, 'horario', $datos['horario'], 'Horario', 3, 80, false);
    $modalidad = v_opcion($errores, 'modalidad', $datos['modalidad'], MODALIDADES, 'Modalidad');
    $condiciones = v_parrafo($errores, 'condiciones', $datos['condiciones'], 'Prestaciones y condiciones', 3, 1500, false);
    $plazas    = v_entero($errores, 'num_plazas', $datos['num_plazas'], 'Número de plazas', 1, 100);

    $remoto = $modalidad === 'Remoto';
    $direccion = v_texto($errores, 'direccion', $datos['direccion'], 'Dirección del puesto', 5, 200, !$remoto && $modalidad !== '');
    $alcaldia  = v_texto($errores, 'alcaldia', $datos['alcaldia'], 'Alcaldía o municipio del puesto', 3, 60, !$remoto && $modalidad !== '');

    $maximo = date('Y-m-d', strtotime('+1 year'));
    $cierre = v_fecha($errores, 'fecha_cierre', $datos['fecha_cierre'], 'Fecha de cierre', $hoy);
    if ($cierre !== null && !isset($errores['fecha_cierre']) && $cierre > $maximo) {
        $errores['fecha_cierre'] = '«Fecha de cierre» no puede ser más de un año adelante (máximo ' . fecha_larga($maximo) . ').';
    }
    $estatus = $editando ? v_opcion($errores, 'estatus', $datos['estatus'], ['abierta', 'cerrada'], 'Estatus') : 'abierta';

    $carreras_ok = v_seleccion($errores, 'carreras', $carreras_marcadas, array_keys($carreras), 'Elige al menos una carrera a la que va dirigida la vacante (obligatorio).');
    $habilidades_ok = v_seleccion($errores, 'habilidades', $habilidades_marcadas, array_keys($todas_habilidades), 'Elige al menos una habilidad que pide la vacante (obligatorio): con ellas se calcula la coincidencia.');

    if ($errores === []) {
        $pdo = bd();
        try {
            $pdo->beginTransaction();
            $params = [
                'a' => (int) $area, 't' => $titulo, 'd' => $descripcion,
                'r' => $requisitos !== '' ? $requisitos : null, 'h' => $herramientas !== '' ? $herramientas : null,
                'smin' => $sueldo_min, 'smax' => $sueldo_max, 'c' => $contrato, 'm' => $meses,
                'hor' => $horario !== '' ? $horario : null, 'mod' => $modalidad,
                'cond' => $condiciones !== '' ? $condiciones : null, 'p' => $plazas,
                'dir' => $remoto ? null : $direccion, 'alc' => $remoto ? null : $alcaldia, 'cierre' => $cierre,
            ];
            if ($editando) {
                ejecutar(
                    'UPDATE vacante SET id_area = :a, titulo = :t, descripcion = :d, requisitos = :r, herramientas = :h,
                            sueldo_min = :smin, sueldo_max = :smax, tipo_contrato = :c, duracion_meses = :m, horario = :hor,
                            modalidad = :mod, condiciones = :cond, num_plazas = :p, direccion = :dir, alcaldia = :alc,
                            fecha_cierre = :cierre, estatus = :e
                      WHERE id_vacante = :id AND id_empresa = :emp',
                    $params + ['e' => $estatus, 'id' => $id, 'emp' => $id_empresa]
                );
                $id_vacante = $id;
            } else {
                ejecutar(
                    "INSERT INTO vacante (id_empresa, id_area, titulo, descripcion, requisitos, herramientas, sueldo_min, sueldo_max,
                            tipo_contrato, duracion_meses, horario, modalidad, condiciones, num_plazas, direccion, alcaldia,
                            fecha_publicacion, fecha_cierre, estatus)
                     VALUES (:emp, :a, :t, :d, :r, :h, :smin, :smax, :c, :m, :hor, :mod, :cond, :p, :dir, :alc, :pub, :cierre, 'abierta')",
                    $params + ['emp' => $id_empresa, 'pub' => $hoy]
                );
                $id_vacante = (int) $pdo->lastInsertId();
            }
            ejecutar('DELETE FROM vacante_carrera WHERE id_vacante = :v', ['v' => $id_vacante]);
            foreach ($carreras_ok as $c) {
                ejecutar('INSERT INTO vacante_carrera (id_vacante, id_carrera) VALUES (:v, :c)', ['v' => $id_vacante, 'c' => $c]);
            }
            ejecutar('DELETE FROM vacante_habilidad WHERE id_vacante = :v', ['v' => $id_vacante]);
            foreach ($habilidades_ok as $h) {
                ejecutar('INSERT INTO vacante_habilidad (id_vacante, id_habilidad) VALUES (:v, :h)', ['v' => $id_vacante, 'h' => $h]);
            }
            $pdo->commit();
            mensaje('exito', $editando
                ? 'Guardamos los cambios de «' . $titulo . '».'
                : 'Tu vacante «' . $titulo . '» quedó publicada. Los alumnos de las carreras elegidas que coincidan en alguna habilidad ya pueden verla.');
            redirigir('empresa/vacantes.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('CodigoUST vacante: ' . $ex->getMessage());
            mensaje('error', 'No pudimos guardar la vacante por un problema del servidor. Inténtalo de nuevo; no se perdió lo que escribiste.');
        }
    }
}

abrir_pagina($editando ? 'Editar vacante' : 'Nueva vacante', 'empresa', 'nueva');
?>
<div class="contenedor">
  <?php migas([['Panel', 'empresa/panel.php'], ['Mis vacantes', 'empresa/vacantes.php'], [$editando ? 'Editar vacante' : 'Nueva vacante']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1><?= $editando ? 'Editar vacante' : 'Nueva vacante' ?></h1>
      <p>Los alumnos verán la vacante si es de su carrera y coinciden en al menos una habilidad de las que elijas.</p>
    </div>
  </div>

  <form method="post" action="" class="pagina-formulario" novalidate>
    <?= csrf_campo() ?>
    <?php if ($editando): ?><input type="hidden" name="id" value="<?= (int) $id ?>"><?php endif; ?>
    <?php f_resumen_errores($errores); ?>
    <?php f_leyenda(); ?>

    <section class="tarjeta" aria-labelledby="t-puesto">
      <h2 id="t-puesto">El puesto</h2>
      <div class="rejilla-campos">
        <?php f_campo('titulo', 'Puesto', $datos, $errores, [
            'clase' => 'campo--ancho', 'ayuda' => 'Ejemplo: Psicólogo/a clínico.', 'attr' => ['maxlength' => 120],
        ]); ?>
        <?php f_select('id_area', 'Área de trabajo', array_map('strval', $areas), $datos, $errores, [
            'ayuda' => 'Sirve para que los alumnos filtren por clínica, educativa u organizacional.',
        ]); ?>
        <?php f_campo('num_plazas', 'Número de plazas', $datos, $errores, [
            'tipo' => 'number', 'ayuda' => 'Cuántas personas buscas (1 a 100).', 'attr' => ['min' => 1, 'max' => 100, 'inputmode' => 'numeric'],
        ]); ?>
        <?php f_textarea('descripcion', 'Descripción del puesto', $datos, $errores, [
            'clase' => 'campo--ancho', 'filas' => 6,
            'ayuda' => 'Funciones y responsabilidades (de 20 a 3,000 caracteres).', 'attr' => ['maxlength' => 3000],
        ]); ?>
        <?php f_textarea('requisitos', 'Requisitos', $datos, $errores, [
            'obligatorio' => false, 'clase' => 'campo--ancho',
            'ayuda' => 'Título, cédula, años de experiencia u otros. No cuentan para la coincidencia.', 'attr' => ['maxlength' => 2000],
        ]); ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-cond">
      <h2 id="t-cond">Sueldo y condiciones</h2>
      <div class="rejilla-campos">
        <?php f_campo('sueldo_min', 'Sueldo mensual mínimo (MXN)', $datos, $errores, [
            'ayuda' => 'En pesos al mes, sin comas. Ejemplo: 12000.', 'attr' => ['inputmode' => 'numeric', 'maxlength' => 11],
        ]); ?>
        <?php f_campo('sueldo_max', 'Sueldo mensual máximo (MXN)', $datos, $errores, [
            'obligatorio' => false, 'ayuda' => 'Déjalo vacío si el sueldo es fijo.', 'attr' => ['inputmode' => 'numeric', 'maxlength' => 11],
        ]); ?>
        <?php f_select('tipo_contrato', 'Tipo de contrato', opciones_simples(TIPOS_CONTRATO), $datos, $errores); ?>
        <?php f_campo('duracion_meses', 'Duración del contrato (meses)', $datos, $errores, [
            'tipo' => 'number', 'obligatorio' => false, 'ayuda' => 'Déjalo vacío si el contrato es por tiempo indeterminado.',
            'attr' => ['min' => 1, 'max' => 120, 'inputmode' => 'numeric'],
        ]); ?>
        <?php f_campo('horario', 'Horario', $datos, $errores, [
            'obligatorio' => false, 'ayuda' => 'Ejemplo: lunes a viernes de 9:00 a 17:00.', 'attr' => ['maxlength' => 80],
        ]); ?>
        <?php f_select('modalidad', 'Modalidad', opciones_simples(MODALIDADES), $datos, $errores, [
            'ayuda' => 'Si es remoto, no hace falta la dirección.',
        ]); ?>
        <?php f_textarea('condiciones', 'Prestaciones y condiciones', $datos, $errores, [
            'obligatorio' => false, 'clase' => 'campo--ancho',
            'ayuda' => 'Prestaciones, bonos, capacitación, etc.', 'attr' => ['maxlength' => 1500],
        ]); ?>
        <?php f_campo('fecha_cierre', 'Fecha de cierre', $datos, $errores, [
            'tipo' => 'date', 'ayuda' => 'Después de este día la vacante deja de mostrarse a los alumnos (máximo un año).',
            'attr' => ['min' => $hoy, 'max' => date('Y-m-d', strtotime('+1 year'))],
        ]); ?>
        <?php if ($editando): ?>
          <?php f_select('estatus', 'Estatus', ['abierta' => 'Abierta (se muestra a los alumnos)', 'cerrada' => 'Cerrada (se oculta)'], $datos, $errores, [
              'sin_vacio' => true, 'ayuda' => 'Para volver a abrir una vacante cerrada o vencida, elige «Abierta» y una nueva fecha de cierre.',
          ]); ?>
        <?php endif; ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-lugar">
      <h2 id="t-lugar">Lugar de trabajo</h2>
      <p class="ayuda">Obligatorio si la modalidad es presencial o híbrida. Ya llenamos los datos de tu empresa; cámbialos si el puesto está en otro lugar.</p>
      <div class="rejilla-campos">
        <?php f_campo('direccion', 'Dirección del puesto', $datos, $errores, [
            'clase' => 'campo--ancho', 'obligatorio' => ($datos['modalidad'] !== 'Remoto'), 'attr' => ['maxlength' => 200],
        ]); ?>
        <?php f_campo('alcaldia', 'Alcaldía o municipio del puesto', $datos, $errores, [
            'obligatorio' => ($datos['modalidad'] !== 'Remoto'), 'ayuda' => 'Se usa para que los alumnos filtren por zona.',
            'attr' => ['maxlength' => 60, 'list' => 'lista-alcaldias', 'autocomplete' => 'off'],
        ]); ?>
        <?php datalist_alcaldias(); ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-habs">
      <h2 id="t-habs">Carreras y habilidades</h2>
      <?php f_casillas_agrupadas('carreras', 'Carreras a las que va dirigida', carreras_para_casillas(), $carreras_marcadas, $errores, [
          'obligatorio' => true, 'ayuda' => 'Solo los alumnos de estas carreras verán la vacante.',
      ]); ?>
      <?php f_casillas_agrupadas('habilidades', 'Habilidades que pide la vacante', habilidades_agrupadas(), $habilidades_marcadas, $errores, [
          'obligatorio' => true,
          'ayuda' => 'Elige las que de verdad necesitas. Un alumno ve la vacante si tiene al menos una; entre más tenga, más arriba aparece.',
      ]); ?>
      <?php f_textarea('herramientas', 'Herramientas o equipo que se usará', $datos, $errores, [
          'obligatorio' => false,
          'ayuda' => 'Texto libre. Por ejemplo: pruebas psicométricas, expediente electrónico. No cuenta para la coincidencia.',
          'attr' => ['maxlength' => 1000],
      ]); ?>
    </section>

    <?php f_acciones($editando ? 'Guardar cambios' : 'Publicar vacante', 'empresa/vacantes.php', 'Cancelar'); ?>
  </form>
</div>
<?php
cerrar_pagina();

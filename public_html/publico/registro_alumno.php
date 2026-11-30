<?php
/**
 * P3 · Registro de alumno
 * Crea la cuenta (usuario + alumno). Después lleva a iniciar sesión (P2).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

redirigir_si_hay_sesion();

$carreras = carreras_activas();
$datos = [
    'nombre' => '', 'apellido_paterno' => '', 'apellido_materno' => '', 'boleta' => '',
    'telefono' => '', 'id_carrera' => count($carreras) === 1 ? (string) array_key_first($carreras) : '',
    'situacion' => '', 'semestre_actual' => '', 'correo' => '', 'terminos' => '',
];
$errores = [];

if (es_post() && csrf_valido()) {
    foreach (array_keys($datos) as $k) {
        $datos[$k] = post($k);
    }

    $nombre   = v_texto($errores, 'nombre', $datos['nombre'], 'Nombre(s)', 2, 60);
    $paterno  = v_texto($errores, 'apellido_paterno', $datos['apellido_paterno'], 'Apellido paterno', 2, 60);
    $materno  = v_texto($errores, 'apellido_materno', $datos['apellido_materno'], 'Apellido materno', 2, 60, false);
    $boleta   = v_boleta($errores, 'boleta', $datos['boleta']);
    $telefono = v_telefono($errores, 'telefono', $datos['telefono'], 'Teléfono', false);
    $carrera  = v_opcion($errores, 'id_carrera', $datos['id_carrera'], array_map('strval', array_keys($carreras)), 'Carrera');
    $situacion = v_opcion($errores, 'situacion', $datos['situacion'], SITUACIONES, 'Situación académica');
    $semestre = null;
    if ($situacion === 'Estudiante') {
        $semestre = v_entero($errores, 'semestre_actual', $datos['semestre_actual'], 'Semestre actual', 1, 12);
    }
    $correo   = v_correo($errores, 'correo', $datos['correo']);
    $contrasena = (string) ($_POST['contrasena'] ?? '');
    $confirmar  = (string) ($_POST['confirmar'] ?? '');
    v_contrasena_nueva($errores, 'contrasena', $contrasena);
    if (!isset($errores['contrasena'])) {
        v_confirmacion($errores, 'confirmar', $confirmar, $contrasena);
    }
    v_casilla($errores, 'terminos', 'Para crear tu cuenta debes aceptar los términos y condiciones: marca la casilla.');

    // Datos que deben ser únicos
    if (!isset($errores['correo']) && consultar_valor('SELECT 1 FROM usuario WHERE correo = :c', ['c' => $correo])) {
        $errores['correo'] = 'Ya existe una cuenta con este correo. Inicia sesión o usa otro correo.';
    }
    if (!isset($errores['boleta']) && consultar_valor('SELECT 1 FROM alumno WHERE boleta = :b', ['b' => $boleta])) {
        $errores['boleta'] = 'Esta boleta ya está registrada. Si es la tuya, inicia sesión o recupera tu contraseña.';
    }

    if ($errores === []) {
        $pdo = bd();
        try {
            $pdo->beginTransaction();
            ejecutar(
                "INSERT INTO usuario (correo, contrasena_hash, rol, fecha_registro) VALUES (:c, :h, 'alumno', NOW())",
                ['c' => $correo, 'h' => password_hash($contrasena, PASSWORD_DEFAULT)]
            );
            $id_usuario = (int) $pdo->lastInsertId();
            ejecutar(
                'INSERT INTO alumno (id_usuario, boleta, nombre, apellido_paterno, apellido_materno, telefono, id_carrera, situacion, semestre_actual)
                 VALUES (:u, :b, :n, :ap, :am, :t, :c, :s, :sem)',
                [
                    'u' => $id_usuario, 'b' => $boleta, 'n' => $nombre, 'ap' => $paterno,
                    'am' => $materno !== '' ? $materno : null,
                    't' => $telefono !== '' ? $telefono : null,
                    'c' => (int) $carrera, 's' => $situacion, 'sem' => $semestre,
                ]
            );
            $pdo->commit();
            mensaje('exito', 'Tu cuenta quedó creada. Inicia sesión y marca tus habilidades para ver tus vacantes.');
            redirigir('publico/login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('CodigoUST registro alumno: ' . $ex->getMessage());
            if ($ex->getCode() === '23000') {
                $errores['correo'] = 'Ya existe una cuenta con este correo o esta boleta. Inicia sesión o revisa los datos.';
            } else {
                mensaje('error', 'No pudimos crear tu cuenta por un problema del servidor. Inténtalo de nuevo en unos minutos.');
            }
        }
    }
}

abrir_pagina('Registro de alumno', 'auth');
?>
<div class="contenedor auth">
  <div class="tarjeta-auth tarjeta-auth--ancha">
    <div class="tarjeta-auth__logo"><?= logo_marca() ?></div>
    <h1>Registro de alumno</h1>

    <form method="post" action="" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <?php f_resumen_errores($errores); ?>
      <?php f_leyenda(); ?>

      <div class="bloque-formulario">
        <h2>Tus datos</h2>
        <div class="rejilla-campos">
          <?php f_campo('nombre', 'Nombre(s)', $datos, $errores, ['attr' => ['maxlength' => 60, 'autocomplete' => 'given-name'], 'clase' => 'campo--ancho']); ?>
          <?php f_campo('apellido_paterno', 'Apellido paterno', $datos, $errores, ['attr' => ['maxlength' => 60, 'autocomplete' => 'family-name']]); ?>
          <?php f_campo('apellido_materno', 'Apellido materno', $datos, $errores, ['obligatorio' => false, 'attr' => ['maxlength' => 60]]); ?>
          <?php f_campo('boleta', 'Boleta', $datos, $errores, [
              'ayuda' => 'Son 10 dígitos, los de tu credencial del IPN. Ejemplo: 2022670101.',
              'attr' => ['maxlength' => 10, 'inputmode' => 'numeric', 'pattern' => '[0-9]{10}', 'title' => 'La boleta tiene exactamente 10 dígitos'],
          ]); ?>
          <?php f_campo('telefono', 'Teléfono', $datos, $errores, [
              'tipo' => 'tel', 'obligatorio' => false,
              'ayuda' => '10 dígitos. Se mostrará a las empresas a las que te postules.',
              'attr' => ['maxlength' => 15, 'autocomplete' => 'tel', 'inputmode' => 'tel'],
          ]); ?>
        </div>
      </div>

      <div class="bloque-formulario">
        <h2>Tu carrera</h2>
        <div class="rejilla-campos">
          <?php f_select('id_carrera', 'Carrera', array_map('strval', $carreras), $datos, $errores, [
              'ayuda' => 'Por ahora solo está disponible Psicología; se irán sumando más carreras.',
          ]); ?>
          <?php f_select('situacion', 'Situación académica', opciones_simples(SITUACIONES), $datos, $errores); ?>
          <?php f_campo('semestre_actual', 'Semestre actual', $datos, $errores, [
              'tipo' => 'number', 'obligatorio' => false,
              'ayuda' => 'Obligatorio solo si eres estudiante (1 a 12). Egresados y titulados lo dejan vacío.',
              'attr' => ['min' => 1, 'max' => 12, 'inputmode' => 'numeric'],
          ]); ?>
        </div>
      </div>

      <div class="bloque-formulario">
        <h2>Tu acceso</h2>
        <div class="rejilla-campos">
          <?php f_campo('correo', 'Correo electrónico', $datos, $errores, [
              'tipo' => 'email', 'clase' => 'campo--ancho',
              'ayuda' => 'Con este correo iniciarás sesión.',
              'attr' => ['maxlength' => 120, 'autocomplete' => 'email', 'inputmode' => 'email'],
          ]); ?>
          <?php f_campo('contrasena', 'Contraseña', $datos, $errores, [
              'tipo' => 'password', 'conservar' => false,
              'ayuda' => 'Mínimo 8 caracteres, con al menos una letra y un número.',
              'attr' => ['minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password'],
          ]); ?>
          <?php f_campo('confirmar', 'Confirmar contraseña', $datos, $errores, [
              'tipo' => 'password', 'conservar' => false,
              'ayuda' => 'Escríbela otra vez para evitar errores.',
              'attr' => ['maxlength' => 72, 'autocomplete' => 'new-password'],
          ]); ?>
        </div>
      </div>

      <?php f_casilla('terminos', 'Acepto los <a href="' . e(url('publico/terminos.php')) . '" target="_blank" rel="noopener">términos y condiciones</a> (se abren en otra pestaña)', $datos, $errores); ?>

      <?php f_acciones('Crear mi cuenta', 'publico/login.php', 'Ya tengo cuenta', 'boton--primario'); ?>
    </form>
  </div>
</div>
<?php
cerrar_pagina();

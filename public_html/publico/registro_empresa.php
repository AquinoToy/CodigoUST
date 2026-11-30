<?php
/**
 * P4 · Registro de empresa
 * Crea la cuenta (usuario + empresa) con logo y foto opcionales. Lleva a P2.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

redirigir_si_hay_sesion();

$datos = [
    'nombre_comercial' => '', 'razon_social' => '', 'rfc' => '', 'giro' => '', 'descripcion' => '', 'sitio_web' => '',
    'telefono' => '', 'correo_contacto' => '', 'direccion' => '', 'alcaldia' => '', 'correo' => '', 'terminos' => '',
];
$errores = [];

if (es_post() && csrf_valido()) {
    foreach (array_keys($datos) as $k) {
        $datos[$k] = post($k);
    }

    $nombre_comercial = v_texto($errores, 'nombre_comercial', $datos['nombre_comercial'], 'Nombre de la empresa', 2, 100);
    $razon_social     = v_texto($errores, 'razon_social', $datos['razon_social'], 'Razón social', 3, 150);
    $rfc              = v_rfc($errores, 'rfc', $datos['rfc']);
    $giro             = v_texto($errores, 'giro', $datos['giro'], 'Giro o tipo de organización', 3, 80);
    $descripcion      = v_parrafo($errores, 'descripcion', $datos['descripcion'], 'Descripción', 10, 1500, false);
    $sitio_web        = v_url($errores, 'sitio_web', $datos['sitio_web']);
    $telefono         = v_telefono($errores, 'telefono', $datos['telefono']);
    $correo_contacto  = v_correo($errores, 'correo_contacto', $datos['correo_contacto'], 'Correo de contacto');
    $direccion        = v_texto($errores, 'direccion', $datos['direccion'], 'Dirección', 5, 200);
    $alcaldia         = v_texto($errores, 'alcaldia', $datos['alcaldia'], 'Alcaldía o municipio', 3, 60);
    $correo           = v_correo($errores, 'correo', $datos['correo'], 'Correo para iniciar sesión');
    $contrasena       = (string) ($_POST['contrasena'] ?? '');
    $confirmar        = (string) ($_POST['confirmar'] ?? '');
    v_contrasena_nueva($errores, 'contrasena', $contrasena);
    if (!isset($errores['contrasena'])) {
        v_confirmacion($errores, 'confirmar', $confirmar, $contrasena);
    }
    v_casilla($errores, 'terminos', 'Para registrar tu empresa debes aceptar los términos y condiciones: marca la casilla.');

    if (!isset($errores['correo']) && consultar_valor('SELECT 1 FROM usuario WHERE correo = :c', ['c' => $correo])) {
        $errores['correo'] = 'Ya existe una cuenta con este correo. Inicia sesión o usa otro correo.';
    }
    if (!isset($errores['rfc']) && consultar_valor('SELECT 1 FROM empresa WHERE rfc = :r', ['r' => $rfc])) {
        $errores['rfc'] = 'Este RFC ya está registrado. Si es de tu empresa, inicia sesión o recupera tu contraseña.';
    }

    // Archivos: se guardan solo si lo demás está bien; si algo falla, se borran.
    $ruta_logo = $ruta_foto = null;
    if ($errores === []) {
        $ruta_logo = subir_imagen('logo', 'logos', $errores, 'Logo');
        $ruta_foto = subir_imagen('foto', 'fotos', $errores, 'Foto del lugar');
        if ($errores !== []) {
            borrar_subida_publica($ruta_logo);
            borrar_subida_publica($ruta_foto);
            mensaje('aviso', 'Los demás datos están bien, pero tendrás que elegir de nuevo las imágenes.');
        }
    }

    if ($errores === []) {
        $pdo = bd();
        try {
            $pdo->beginTransaction();
            ejecutar(
                "INSERT INTO usuario (correo, contrasena_hash, rol, fecha_registro) VALUES (:c, :h, 'empresa', NOW())",
                ['c' => $correo, 'h' => password_hash($contrasena, PASSWORD_DEFAULT)]
            );
            $id_usuario = (int) $pdo->lastInsertId();
            ejecutar(
                'INSERT INTO empresa (id_usuario, razon_social, nombre_comercial, rfc, giro, descripcion, sitio_web, telefono,
                                      correo_contacto, direccion, alcaldia, ruta_logo, ruta_foto)
                 VALUES (:u, :rs, :nc, :rfc, :g, :d, :sw, :t, :cc, :dir, :a, :l, :f)',
                [
                    'u' => $id_usuario, 'rs' => $razon_social, 'nc' => $nombre_comercial, 'rfc' => $rfc, 'g' => $giro,
                    'd' => $descripcion !== '' ? $descripcion : null, 'sw' => $sitio_web !== '' ? $sitio_web : null,
                    't' => $telefono, 'cc' => $correo_contacto, 'dir' => $direccion, 'a' => $alcaldia,
                    'l' => $ruta_logo, 'f' => $ruta_foto,
                ]
            );
            $pdo->commit();
            mensaje('exito', 'Tu empresa quedó registrada. Inicia sesión para publicar tu primera vacante.');
            redirigir('publico/login.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            borrar_subida_publica($ruta_logo);
            borrar_subida_publica($ruta_foto);
            error_log('CodigoUST registro empresa: ' . $ex->getMessage());
            if ($ex->getCode() === '23000') {
                $errores['correo'] = 'Ya existe una cuenta con este correo o este RFC. Inicia sesión o revisa los datos.';
            } else {
                mensaje('error', 'No pudimos registrar tu empresa por un problema del servidor. Inténtalo de nuevo en unos minutos.');
            }
        }
    }
}

abrir_pagina('Registro de empresa', 'auth');
?>
<div class="contenedor auth">
  <div class="tarjeta-auth tarjeta-auth--ancha">
    <div class="tarjeta-auth__logo"><?= logo_marca() ?></div>
    <h1>Registro de empresa</h1>

    <form method="post" action="" enctype="multipart/form-data" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <?php f_resumen_errores($errores); ?>
      <?php f_leyenda(); ?>

      <div class="bloque-formulario">
        <h2>Datos de la empresa</h2>
        <div class="rejilla-campos">
          <?php f_campo('nombre_comercial', 'Nombre de la empresa', $datos, $errores, [
              'ayuda' => 'El nombre con el que te verán los alumnos.',
              'attr' => ['maxlength' => 100, 'autocomplete' => 'organization'],
          ]); ?>
          <?php f_campo('razon_social', 'Razón social', $datos, $errores, [
              'ayuda' => 'Nombre legal completo, como aparece en tu constancia fiscal.',
              'attr' => ['maxlength' => 150],
          ]); ?>
          <?php f_campo('rfc', 'RFC', $datos, $errores, [
              'ayuda' => '12 o 13 caracteres. Ejemplo: ABC010101AB1.',
              'attr' => ['maxlength' => 13, 'style' => 'text-transform:uppercase', 'autocomplete' => 'off'],
          ]); ?>
          <?php f_campo('giro', 'Giro o tipo de organización', $datos, $errores, [
              'ayuda' => 'Por ejemplo: consultorio, hospital, escuela o consultora.',
              'attr' => ['maxlength' => 80],
          ]); ?>
          <?php f_textarea('descripcion', 'Descripción de la empresa', $datos, $errores, [
              'obligatorio' => false, 'clase' => 'campo--ancho',
              'ayuda' => 'Quiénes son y qué hacen. Los alumnos la leerán en cada vacante (máximo 1,500 caracteres).',
              'attr' => ['maxlength' => 1500],
          ]); ?>
          <?php f_campo('sitio_web', 'Sitio web', $datos, $errores, [
              'tipo' => 'url', 'obligatorio' => false, 'clase' => 'campo--ancho',
              'ayuda' => 'Con http:// o https://. Ejemplo: https://www.miempresa.mx.',
              'attr' => ['maxlength' => 200],
          ]); ?>
        </div>
      </div>

      <div class="bloque-formulario">
        <h2>Contacto y ubicación</h2>
        <div class="rejilla-campos">
          <?php f_campo('telefono', 'Teléfono', $datos, $errores, [
              'tipo' => 'tel', 'ayuda' => '10 dígitos, por ejemplo 5512345678.',
              'attr' => ['maxlength' => 15, 'autocomplete' => 'tel', 'inputmode' => 'tel'],
          ]); ?>
          <?php f_campo('correo_contacto', 'Correo de contacto', $datos, $errores, [
              'tipo' => 'email', 'ayuda' => 'Aquí te escribirán los postulantes.',
              'attr' => ['maxlength' => 120, 'inputmode' => 'email'],
          ]); ?>
          <?php f_campo('direccion', 'Dirección', $datos, $errores, [
              'clase' => 'campo--ancho', 'ayuda' => 'Calle, número y colonia.',
              'attr' => ['maxlength' => 200, 'autocomplete' => 'street-address'],
          ]); ?>
          <?php f_campo('alcaldia', 'Alcaldía o municipio', $datos, $errores, [
              'ayuda' => 'Elige una de la lista o escribe la tuya.',
              'attr' => ['maxlength' => 60, 'list' => 'lista-alcaldias', 'autocomplete' => 'off'],
          ]); ?>
          <?php datalist_alcaldias(); ?>
        </div>
      </div>

      <div class="bloque-formulario">
        <h2>Imágenes (opcional)</h2>
        <div class="rejilla-campos">
          <?php f_campo('logo', 'Logo de la empresa', $datos, $errores, [
              'tipo' => 'file', 'obligatorio' => false, 'conservar' => false,
              'ayuda' => 'JPG, PNG o WebP, hasta 2 MB.',
              'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
          ]); ?>
          <?php f_campo('foto', 'Foto del lugar', $datos, $errores, [
              'tipo' => 'file', 'obligatorio' => false, 'conservar' => false,
              'ayuda' => 'Ayuda a los alumnos a ubicar el lugar. JPG, PNG o WebP, hasta 2 MB.',
              'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
          ]); ?>
        </div>
      </div>

      <div class="bloque-formulario">
        <h2>Tu acceso</h2>
        <div class="rejilla-campos">
          <?php f_campo('correo', 'Correo para iniciar sesión', $datos, $errores, [
              'tipo' => 'email', 'clase' => 'campo--ancho',
              'ayuda' => 'Puede ser el mismo que el de contacto.',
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

      <?php f_acciones('Registrar mi empresa', 'publico/login.php', 'Ya tengo cuenta', 'boton--primario'); ?>
    </form>
  </div>
</div>
<?php
cerrar_pagina();

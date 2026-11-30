<?php
/**
 * E2 · Perfil de la empresa
 * Datos, logo y foto. Lleva de regreso al panel (E1).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id_empresa = (int) $empresa['id_empresa'];

$campos = ['nombre_comercial', 'razon_social', 'rfc', 'giro', 'descripcion', 'sitio_web', 'telefono', 'correo_contacto', 'direccion', 'alcaldia'];
$datos = [];
foreach ($campos as $c) {
    $datos[$c] = (string) $empresa[$c];
}
$errores = [];

if (es_post() && csrf_valido()) {
    foreach ($campos as $c) {
        $datos[$c] = post($c);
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

    if (!isset($errores['rfc']) && consultar_valor('SELECT 1 FROM empresa WHERE rfc = :r AND id_empresa <> :e', ['r' => $rfc, 'e' => $id_empresa])) {
        $errores['rfc'] = 'Este RFC ya está registrado en otra cuenta. Revísalo.';
    }

    $nuevo_logo = $nueva_foto = null;
    if ($errores === []) {
        $nuevo_logo = subir_imagen('logo', 'logos', $errores, 'Logo');
        $nueva_foto = subir_imagen('foto', 'fotos', $errores, 'Foto del lugar');
        if ($errores !== []) {
            borrar_subida_publica($nuevo_logo);
            borrar_subida_publica($nueva_foto);
        }
    }

    if ($errores === []) {
        $ruta_logo = $nuevo_logo ?? (isset($_POST['quitar_logo']) ? null : $empresa['ruta_logo']);
        $ruta_foto = $nueva_foto ?? (isset($_POST['quitar_foto']) ? null : $empresa['ruta_foto']);
        try {
            ejecutar(
                'UPDATE empresa SET razon_social = :rs, nombre_comercial = :nc, rfc = :rfc, giro = :g, descripcion = :d,
                        sitio_web = :sw, telefono = :t, correo_contacto = :cc, direccion = :dir, alcaldia = :a,
                        ruta_logo = :l, ruta_foto = :f
                  WHERE id_empresa = :id',
                [
                    'rs' => $razon_social, 'nc' => $nombre_comercial, 'rfc' => $rfc, 'g' => $giro,
                    'd' => $descripcion !== '' ? $descripcion : null, 'sw' => $sitio_web !== '' ? $sitio_web : null,
                    't' => $telefono, 'cc' => $correo_contacto, 'dir' => $direccion, 'a' => $alcaldia,
                    'l' => $ruta_logo, 'f' => $ruta_foto, 'id' => $id_empresa,
                ]
            );
            if ($ruta_logo !== $empresa['ruta_logo']) {
                borrar_subida_publica($empresa['ruta_logo']);
            }
            if ($ruta_foto !== $empresa['ruta_foto']) {
                borrar_subida_publica($empresa['ruta_foto']);
            }
            $_SESSION['nombre'] = $nombre_comercial;
            mensaje('exito', 'Guardamos los datos de tu empresa.');
            redirigir('empresa/panel.php');
        } catch (PDOException $ex) {
            borrar_subida_publica($nuevo_logo);
            borrar_subida_publica($nueva_foto);
            error_log('CodigoUST perfil empresa: ' . $ex->getMessage());
            mensaje('error', 'No pudimos guardar los cambios por un problema del servidor. Inténtalo de nuevo.');
        }
    }
}

abrir_pagina('Perfil de la empresa', 'empresa', 'perfil');
?>
<div class="contenedor">
  <?php migas([['Panel', 'empresa/panel.php'], ['Perfil de la empresa']]); ?>
  <div class="encabezado-pagina">
    <div>
      <h1>Perfil de la empresa</h1>
      <p>Estos datos los ven los alumnos en cada una de tus vacantes. Tu correo de acceso es <strong><?= e($empresa['correo']) ?></strong>.</p>
    </div>
  </div>

  <form method="post" action="" enctype="multipart/form-data" class="pagina-formulario" novalidate>
    <?= csrf_campo() ?>
    <?php f_resumen_errores($errores); ?>
    <?php f_leyenda(); ?>

    <section class="tarjeta" aria-labelledby="t-emp">
      <h2 id="t-emp">Datos de la empresa</h2>
      <div class="rejilla-campos">
        <?php f_campo('nombre_comercial', 'Nombre de la empresa', $datos, $errores, ['attr' => ['maxlength' => 100]]); ?>
        <?php f_campo('razon_social', 'Razón social', $datos, $errores, ['attr' => ['maxlength' => 150]]); ?>
        <?php f_campo('rfc', 'RFC', $datos, $errores, ['ayuda' => '12 o 13 caracteres. Ejemplo: ABC010101AB1.', 'attr' => ['maxlength' => 13, 'autocomplete' => 'off']]); ?>
        <?php f_campo('giro', 'Giro o tipo de organización', $datos, $errores, ['attr' => ['maxlength' => 80]]); ?>
        <?php f_textarea('descripcion', 'Descripción de la empresa', $datos, $errores, [
            'obligatorio' => false, 'clase' => 'campo--ancho', 'filas' => 5,
            'ayuda' => 'Quiénes son y qué hacen (máximo 1,500 caracteres).', 'attr' => ['maxlength' => 1500],
        ]); ?>
        <?php f_campo('sitio_web', 'Sitio web', $datos, $errores, [
            'tipo' => 'url', 'obligatorio' => false, 'clase' => 'campo--ancho',
            'ayuda' => 'Con http:// o https://. Ejemplo: https://www.miempresa.mx.', 'attr' => ['maxlength' => 200],
        ]); ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-con">
      <h2 id="t-con">Contacto y ubicación</h2>
      <div class="rejilla-campos">
        <?php f_campo('telefono', 'Teléfono', $datos, $errores, ['tipo' => 'tel', 'ayuda' => '10 dígitos.', 'attr' => ['maxlength' => 15, 'inputmode' => 'tel']]); ?>
        <?php f_campo('correo_contacto', 'Correo de contacto', $datos, $errores, ['tipo' => 'email', 'ayuda' => 'Aquí te escribirán los postulantes.', 'attr' => ['maxlength' => 120]]); ?>
        <?php f_campo('direccion', 'Dirección', $datos, $errores, ['clase' => 'campo--ancho', 'attr' => ['maxlength' => 200]]); ?>
        <?php f_campo('alcaldia', 'Alcaldía o municipio', $datos, $errores, ['attr' => ['maxlength' => 60, 'list' => 'lista-alcaldias', 'autocomplete' => 'off']]); ?>
        <?php datalist_alcaldias(); ?>
      </div>
    </section>

    <section class="tarjeta" aria-labelledby="t-img">
      <h2 id="t-img">Imágenes</h2>
      <div class="rejilla-campos">
        <div>
          <?php if ($empresa['ruta_logo']): ?>
            <div class="vista-previa"><img src="<?= e(url($empresa['ruta_logo'])) ?>" alt="Logo actual de la empresa"><span>Logo actual</span></div>
          <?php endif; ?>
          <?php f_campo('logo', $empresa['ruta_logo'] ? 'Reemplazar el logo' : 'Subir el logo', [], $errores, [
              'tipo' => 'file', 'obligatorio' => false, 'conservar' => false,
              'ayuda' => 'JPG, PNG o WebP, hasta 2 MB.', 'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
          ]); ?>
          <?php if ($empresa['ruta_logo']): ?><label class="casilla"><input type="checkbox" name="quitar_logo" value="1"> <span>Quitar el logo actual</span></label><?php endif; ?>
        </div>
        <div>
          <?php if ($empresa['ruta_foto']): ?>
            <div class="vista-previa"><img src="<?= e(url($empresa['ruta_foto'])) ?>" alt="Foto actual del lugar"><span>Foto actual</span></div>
          <?php endif; ?>
          <?php f_campo('foto', $empresa['ruta_foto'] ? 'Reemplazar la foto del lugar' : 'Subir una foto del lugar', [], $errores, [
              'tipo' => 'file', 'obligatorio' => false, 'conservar' => false,
              'ayuda' => 'Ayuda a ubicar el lugar. JPG, PNG o WebP, hasta 2 MB.', 'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
          ]); ?>
          <?php if ($empresa['ruta_foto']): ?><label class="casilla"><input type="checkbox" name="quitar_foto" value="1"> <span>Quitar la foto actual</span></label><?php endif; ?>
        </div>
      </div>
    </section>

    <?php f_acciones('Guardar cambios', 'empresa/panel.php', 'Cancelar'); ?>
  </form>
</div>
<?php
cerrar_pagina();

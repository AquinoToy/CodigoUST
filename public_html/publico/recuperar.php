<?php
/**
 * P5 · Recuperar contraseña
 * Pide el correo y genera un enlace temporal (60 minutos) para elegir una nueva contraseña.
 * Con 'enviar_correo' => true se manda por correo; si no, el enlace aparece en pantalla
 * (modo demostración, mientras el servidor no tenga correo configurado).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

redirigir_si_hay_sesion();

$datos = ['correo' => ''];
$errores = [];
$enlace_demo = null;
$enviado = false;

if (es_post() && csrf_valido()) {
    $datos['correo'] = post('correo');
    $correo = v_correo($errores, 'correo', $datos['correo'], 'Correo electrónico');

    if ($errores === []) {
        $usuario = consultar_uno('SELECT * FROM usuario WHERE correo = :c', ['c' => $correo]);
        if ($usuario !== null) {
            $enlace = (es_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                . url('publico/restablecer.php') . '?token=' . urlencode(token_recuperacion($usuario));
            if (config('enviar_correo', false)) {
                $cuerpo = "Hola,\n\nRecibimos una solicitud para cambiar la contraseña de tu cuenta en CodigoUST.\n"
                    . "Abre este enlace en los próximos 60 minutos:\n\n{$enlace}\n\n"
                    . "Si no fuiste tú, ignora este mensaje: tu contraseña no cambiará.\n";
                $cabeceras = 'From: ' . config('sitio.correo_remitente', 'no-responder@localhost') . "\r\nContent-Type: text/plain; charset=UTF-8";
                @mail($correo, '=?UTF-8?B?' . base64_encode('Recupera tu contraseña de CodigoUST') . '?=', $cuerpo, $cabeceras);
            } else {
                $enlace_demo = $enlace;
            }
        }
        $enviado = true; // Mismo mensaje exista o no el correo.
    }
}

abrir_pagina('Recuperar contraseña', 'auth');
?>
<div class="contenedor auth">
  <div class="tarjeta-auth">
    <div class="tarjeta-auth__logo"><?= logo_marca() ?></div>
    <h1>Recuperar contraseña</h1>

    <?php if ($enviado): ?>
      <div class="aviso aviso--exito" role="status">
        <?= icono('check', 20) ?>
        <p>Si el correo está registrado, te enviamos un enlace para elegir una nueva contraseña. Revisa también tu carpeta de spam. El enlace dura 60 minutos.</p>
      </div>
      <?php if ($enlace_demo !== null): ?>
        <div class="aviso aviso--aviso" role="note">
          <?= icono('info', 20) ?>
          <p><strong>Modo demostración:</strong> este servidor aún no envía correos, así que el enlace aparece aquí:
            <a href="<?= e($enlace_demo) ?>">elegir nueva contraseña</a>.</p>
        </div>
      <?php endif; ?>
      <p class="tarjeta-auth__pie"><a href="<?= e(url('publico/login.php')) ?>">Volver a iniciar sesión</a></p>
    <?php else: ?>
      <p>Escribe el correo de tu cuenta y te daremos un enlace para elegir una contraseña nueva.</p>
      <form method="post" action="" class="formulario" novalidate>
        <?= csrf_campo() ?>
        <?php f_resumen_errores($errores); ?>
        <?php f_leyenda(); ?>
        <?php f_campo('correo', 'Correo electrónico', $datos, $errores, [
            'tipo' => 'email',
            'attr' => ['autocomplete' => 'email', 'maxlength' => 120, 'inputmode' => 'email', 'autofocus' => $errores === []],
        ]); ?>
        <?php f_acciones('Enviar enlace', 'publico/login.php', 'Volver a iniciar sesión'); ?>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php
cerrar_pagina();

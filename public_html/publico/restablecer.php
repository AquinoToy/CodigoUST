<?php
/**
 * Paso final de P5: elegir una contraseña nueva con el enlace recibido.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

redirigir_si_hay_sesion();

$token = consulta('token');
if (es_post()) {
    $token = post('token');
}
$usuario = $token !== '' ? usuario_por_token($token) : null;
$errores = [];
$datos = [];

if ($usuario !== null && es_post() && csrf_valido()) {
    $contrasena = (string) ($_POST['contrasena'] ?? '');
    $confirmar  = (string) ($_POST['confirmar'] ?? '');
    v_contrasena_nueva($errores, 'contrasena', $contrasena, 'Contraseña nueva');
    if (!isset($errores['contrasena'])) {
        v_confirmacion($errores, 'confirmar', $confirmar, $contrasena);
    }
    if ($errores === []) {
        ejecutar('UPDATE usuario SET contrasena_hash = :h WHERE id_usuario = :i', [
            'h' => password_hash($contrasena, PASSWORD_DEFAULT),
            'i' => $usuario['id_usuario'],
        ]);
        mensaje('exito', 'Listo: tu contraseña se cambió. Ya puedes iniciar sesión con la nueva.');
        redirigir('publico/login.php');
    }
}

abrir_pagina('Elegir contraseña nueva', 'auth');
?>
<div class="contenedor auth">
  <div class="tarjeta-auth">
    <div class="tarjeta-auth__logo"><?= logo_marca() ?></div>
    <h1>Contraseña nueva</h1>

    <?php if ($usuario === null): ?>
      <div class="aviso aviso--error" role="alert">
        <?= icono('alerta', 20) ?>
        <p>Este enlace ya no sirve: venció o ya se usó. Pide uno nuevo y vuelve a intentarlo.</p>
      </div>
      <p class="acciones acciones--centro"><a class="boton boton--primario" href="<?= e(url('publico/recuperar.php')) ?>">Pedir un enlace nuevo</a></p>
    <?php else: ?>
      <form method="post" action="" class="formulario" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?php f_resumen_errores($errores); ?>
        <?php f_leyenda(); ?>
        <?php f_campo('contrasena', 'Contraseña nueva', $datos, $errores, [
            'tipo' => 'password', 'conservar' => false,
            'ayuda' => 'Mínimo 8 caracteres, con al menos una letra y un número.',
            'attr' => ['minlength' => 8, 'maxlength' => 72, 'autocomplete' => 'new-password', 'autofocus' => $errores === []],
        ]); ?>
        <?php f_campo('confirmar', 'Confirmar contraseña', $datos, $errores, [
            'tipo' => 'password', 'conservar' => false,
            'attr' => ['maxlength' => 72, 'autocomplete' => 'new-password'],
        ]); ?>
        <?php f_acciones('Guardar contraseña nueva', 'publico/login.php', 'Cancelar'); ?>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php
cerrar_pagina();

<?php
/**
 * P2 · Iniciar sesión
 * Correo y contraseña. Lleva al panel del alumno (A1) o de la empresa (E1),
 * o a recuperar la contraseña (P5).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

redirigir_si_hay_sesion();

$datos = ['correo' => ''];
$errores = [];

if (es_post() && csrf_valido()) {
    $datos['correo'] = post('correo');
    $correo = v_correo($errores, 'correo', $datos['correo'], 'Correo electrónico');
    $contrasena = (string) ($_POST['contrasena'] ?? '');
    if ($contrasena === '') {
        $errores['contrasena'] = 'El campo «Contraseña» es obligatorio. Escribe la contraseña de tu cuenta.';
    }

    if ($errores === []) {
        $usuario = autenticar($correo, $contrasena);
        if ($usuario === null) {
            // Mensaje único: no revela si el correo existe.
            $errores['contrasena'] = 'El correo o la contraseña no son correctos. Revísalos con calma o recupera tu contraseña.';
        } else {
            abrir_sesion_usuario($usuario);
            $destino = $usuario['rol'] . '/panel.php';
            $siguiente = (string) ($_SESSION['siguiente'] ?? '');
            unset($_SESSION['siguiente']);
            $prefijo = base_url() . '/' . $usuario['rol'] . '/';
            if ($siguiente !== '' && str_starts_with($siguiente, $prefijo) && !str_contains($siguiente, '//', 1) && !str_contains($siguiente, "\n")) {
                header('Location: ' . $siguiente);
                exit;
            }
            mensaje('exito', 'Bienvenida o bienvenido, ' . $_SESSION['nombre'] . '. Iniciaste sesión correctamente.');
            redirigir($destino);
        }
    }
}

abrir_pagina('Iniciar sesión', 'auth');
?>
<div class="contenedor auth">
  <div class="tarjeta-auth">
    <div class="tarjeta-auth__logo"><?= logo_marca() ?></div>
    <h1>Iniciar sesión</h1>

    <form method="post" action="" class="formulario" novalidate>
      <?= csrf_campo() ?>
      <?php f_resumen_errores($errores); ?>
      <?php f_leyenda(); ?>

      <?php f_campo('correo', 'Correo electrónico', $datos, $errores, [
          'tipo' => 'email',
          'ayuda' => 'El correo con el que te registraste.',
          'attr' => ['autocomplete' => 'email', 'maxlength' => 120, 'autofocus' => $errores === [], 'inputmode' => 'email'],
      ]); ?>

      <?php f_campo('contrasena', 'Contraseña', $datos, $errores, [
          'tipo' => 'password',
          'conservar' => false,
          'attr' => ['autocomplete' => 'current-password', 'maxlength' => 72],
      ]); ?>

      <button type="submit" class="boton boton--primario boton--ancho">Iniciar sesión</button>
    </form>

    <div class="fila-enlaces">
      <a href="<?= e(url('publico/recuperar.php')) ?>">¿Olvidaste tu contraseña?</a>
    </div>

    <div class="tarjeta-auth__pie">
      <p>¿Todavía no tienes cuenta?</p>
      <div class="acciones acciones--centro">
        <a class="boton boton--secundario boton--chico" href="<?= e(url('publico/registro_alumno.php')) ?>">Soy alumno</a>
        <a class="boton boton--secundario boton--chico" href="<?= e(url('publico/registro_empresa.php')) ?>">Soy empresa</a>
      </div>
    </div>
  </div>
</div>
<?php
cerrar_pagina();

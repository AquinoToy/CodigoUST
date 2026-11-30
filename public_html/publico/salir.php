<?php
/**
 * Cierra la sesión. Solo acepta POST con el token del formulario del encabezado.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

if (es_post() && csrf_valido()) {
    cerrar_sesion();
    mensaje('exito', 'Cerraste sesión. ¡Hasta pronto!');
    redirigir('index.php');
}
$u = usuario_actual();
redirigir($u !== null ? $u['rol'] . '/panel.php' : 'index.php');

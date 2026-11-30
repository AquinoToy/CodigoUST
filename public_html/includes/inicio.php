<?php
/**
 * Arranque común: todas las páginas empiezan con
 *     require __DIR__ . '/../includes/inicio.php';
 * Carga la configuración, abre la sesión y trae las demás funciones.
 */
declare(strict_types=1);

define('RAIZ_WEB', dirname(__DIR__));            // .../public_html
define('RAIZ_DATOS', dirname(__DIR__, 2) . '/datos'); // .../datos (fuera de la parte pública)

// ---------------------------------------------------------------------
// Configuración
// ---------------------------------------------------------------------
define('ARCHIVO_CONFIG', getenv('CODIGOUST_CONFIG') ?: RAIZ_DATOS . '/config.php');
if (!is_file(ARCHIVO_CONFIG)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="es"><meta charset="utf-8"><title>Falta la configuración</title>'
       . '<body style="font-family:sans-serif;max-width:40rem;margin:3rem auto;line-height:1.5">'
       . '<h1>Falta la configuración del sitio</h1>'
       . '<p>Copia <code>datos/config.example.php</code> como <code>datos/config.php</code> '
       . 'y llena los datos de la base de datos.</p></body></html>';
    exit;
}

/** Lee un valor de la configuración con notación de puntos: config('bd.host'). */
function config(string $ruta, mixed $por_defecto = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require ARCHIVO_CONFIG;
    }
    $valor = $cfg;
    foreach (explode('.', $ruta) as $parte) {
        if (!is_array($valor) || !array_key_exists($parte, $valor)) {
            return $por_defecto;
        }
        $valor = $valor[$parte];
    }
    return $valor;
}

date_default_timezone_set((string) config('zona_horaria', 'America/Mexico_City'));
mb_internal_encoding('UTF-8');

if (config('depuracion', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

// ---------------------------------------------------------------------
// Dependencias
// ---------------------------------------------------------------------
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/bd.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/validacion.php';
require_once __DIR__ . '/formularios.php';
require_once __DIR__ . '/archivos.php';
require_once __DIR__ . '/catalogos.php';
require_once __DIR__ . '/busquedas.php';
require_once __DIR__ . '/plantilla.php';

iniciar_sesion();

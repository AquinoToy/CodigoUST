<?php
/**
 * Subida de archivos.
 *  - Imágenes (logo y foto de la empresa): public_html/subidas/  (públicas)
 *  - CV del alumno (PDF): datos/privado/cv/  (fuera de la parte pública; se entrega
 *    solo por empresa/cv.php a quien tenga permiso)
 * No requiere la extensión fileinfo: los tipos se verifican con getimagesize() y
 * con la firma "%PDF-" del archivo.
 */
declare(strict_types=1);

const MAX_IMAGEN_BYTES = 2 * 1024 * 1024; // 2 MB
const MAX_CV_BYTES     = 3 * 1024 * 1024; // 3 MB

function mensaje_error_subida(int $codigo, string $etiqueta): string
{
    return match ($codigo) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "«{$etiqueta}» pesa demasiado para el servidor. Elige un archivo más ligero.",
        UPLOAD_ERR_PARTIAL                         => "«{$etiqueta}» se subió incompleto. Vuelve a elegir el archivo e inténtalo de nuevo.",
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION
                                                   => "El servidor no pudo recibir «{$etiqueta}». Avisa al equipo del sitio.",
        default                                    => "No se pudo subir «{$etiqueta}». Inténtalo de nuevo.",
    };
}

/** ¿El usuario eligió un archivo en este campo? */
function hay_archivo(string $campo): bool
{
    return isset($_FILES[$campo]) && is_array($_FILES[$campo])
        && ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
}

function preparar_carpeta(string $ruta): bool
{
    return (is_dir($ruta) || @mkdir($ruta, 0755, true)) && is_writable($ruta);
}

/**
 * Guarda una imagen (JPG, PNG o WebP de hasta 2 MB) en public_html/subidas/<carpeta>/.
 * Devuelve la ruta relativa ('subidas/logos/abc.png') o null si no hubo archivo o falló
 * (en ese caso agrega el mensaje a $errores).
 */
function subir_imagen(string $campo, string $carpeta, array &$errores, string $etiqueta): ?string
{
    if (!hay_archivo($campo)) {
        return null;
    }
    $f = $_FILES[$campo];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errores[$campo] = mensaje_error_subida((int) $f['error'], $etiqueta);
        return null;
    }
    if ($f['size'] > MAX_IMAGEN_BYTES) {
        $errores[$campo] = "«{$etiqueta}» pesa " . number_format($f['size'] / 1048576, 1) . ' MB y el máximo es 2 MB. Reduce la imagen o elige otra.';
        return null;
    }
    $info = @getimagesize($f['tmp_name']);
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($info === false || !isset($tipos[$info['mime']])) {
        $errores[$campo] = "«{$etiqueta}» debe ser una imagen JPG, PNG o WebP. El archivo elegido no lo es.";
        return null;
    }
    $dir = RAIZ_WEB . '/subidas/' . $carpeta;
    if (!preparar_carpeta($dir)) {
        error_log("CodigoUST: no se puede escribir en {$dir}");
        $errores[$campo] = "No pudimos guardar «{$etiqueta}» en el servidor (permisos de la carpeta). Avisa al equipo del sitio.";
        return null;
    }
    $nombre = bin2hex(random_bytes(16)) . '.' . $tipos[$info['mime']];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) {
        $errores[$campo] = "No pudimos guardar «{$etiqueta}». Inténtalo de nuevo.";
        return null;
    }
    return 'subidas/' . $carpeta . '/' . $nombre;
}

/** Guarda un CV en PDF (hasta 3 MB) en datos/privado/cv/. Devuelve 'cv/abc.pdf' o null. */
function subir_cv(string $campo, array &$errores, string $etiqueta = 'Currículum (PDF)'): ?string
{
    if (!hay_archivo($campo)) {
        return null;
    }
    $f = $_FILES[$campo];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $errores[$campo] = mensaje_error_subida((int) $f['error'], $etiqueta);
        return null;
    }
    if ($f['size'] > MAX_CV_BYTES) {
        $errores[$campo] = "«{$etiqueta}» pesa " . number_format($f['size'] / 1048576, 1) . ' MB y el máximo es 3 MB.';
        return null;
    }
    $inicio = (string) @file_get_contents($f['tmp_name'], false, null, 0, 5);
    if ($inicio !== '%PDF-') {
        $errores[$campo] = "«{$etiqueta}» debe ser un archivo PDF. El archivo elegido no lo es.";
        return null;
    }
    $dir = RAIZ_DATOS . '/privado/cv';
    if (!preparar_carpeta($dir)) {
        error_log("CodigoUST: no se puede escribir en {$dir}");
        $errores[$campo] = "No pudimos guardar tu currículum en el servidor (permisos de la carpeta). Avisa al equipo del sitio.";
        return null;
    }
    $nombre = bin2hex(random_bytes(16)) . '.pdf';
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre)) {
        $errores[$campo] = "No pudimos guardar tu currículum. Inténtalo de nuevo.";
        return null;
    }
    return 'cv/' . $nombre;
}

/** Borra una imagen subida antes (solo dentro de public_html/subidas/). */
function borrar_subida_publica(?string $ruta): void
{
    if ($ruta && preg_match('#^subidas/(logos|fotos)/[a-f0-9]{32}\.(jpg|png|webp)$#', $ruta)) {
        @unlink(RAIZ_WEB . '/' . $ruta);
    }
}

/** Borra un CV anterior (solo dentro de datos/privado/cv/). */
function borrar_cv(?string $ruta): void
{
    if ($ruta && preg_match('#^cv/[a-f0-9]{32}\.pdf$#', $ruta)) {
        @unlink(RAIZ_DATOS . '/privado/' . $ruta);
    }
}

/** Entrega un CV guardado en datos/privado/ (solo después de comprobar permisos). */
function enviar_cv(?string $ruta, string $nombre_descarga = 'curriculum.pdf'): never
{
    $archivo = ($ruta && preg_match('#^cv/[a-f0-9]{32}\.pdf$#', $ruta)) ? RAIZ_DATOS . '/privado/' . $ruta : '';
    if ($archivo === '' || !is_file($archivo)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'No hay currículum disponible.';
        exit;
    }
    $limpio = preg_replace('/[^A-Za-z0-9._-]+/', '_', $nombre_descarga) ?: 'curriculum.pdf';
    header('Content-Type: application/pdf');
    header('Content-Length: ' . filesize($archivo));
    header('Content-Disposition: inline; filename="' . $limpio . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0');
    readfile($archivo);
    exit;
}

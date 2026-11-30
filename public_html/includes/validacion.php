<?php
/**
 * Validación en el servidor. Cada función recibe el arreglo $errores por
 * referencia; si algo falla, agrega un mensaje que dice QUÉ campo falló y
 * CÓMO corregirlo (heurística 9: ayudar a reconocer y recuperarse de errores).
 * Devuelven el valor ya limpio.
 */
declare(strict_types=1);

/** Texto de una línea o párrafo con longitud mínima y máxima. */
function v_texto(array &$errores, string $campo, string $valor, string $etiqueta, int $min = 1, int $max = 255, bool $obligatorio = true): string
{
    $valor = trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
    return v_longitud($errores, $campo, $valor, $etiqueta, $min, $max, $obligatorio);
}

/** Igual que v_texto pero conserva los saltos de línea (campos largos). */
function v_parrafo(array &$errores, string $campo, string $valor, string $etiqueta, int $min = 1, int $max = 2000, bool $obligatorio = true): string
{
    $valor = trim(str_replace("\r\n", "\n", $valor));
    return v_longitud($errores, $campo, $valor, $etiqueta, $min, $max, $obligatorio);
}

function v_longitud(array &$errores, string $campo, string $valor, string $etiqueta, int $min, int $max, bool $obligatorio): string
{
    $largo = mb_strlen($valor);
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escríbelo para continuar.";
        }
        return '';
    }
    if ($largo < $min) {
        $errores[$campo] = "«{$etiqueta}» es muy corto: escribe al menos {$min} caracteres (escribiste {$largo}).";
    } elseif ($largo > $max) {
        $errores[$campo] = "«{$etiqueta}» es muy largo: el máximo es {$max} caracteres (escribiste {$largo}).";
    }
    return $valor;
}

function v_correo(array &$errores, string $campo, string $valor, string $etiqueta = 'Correo electrónico', bool $obligatorio = true): string
{
    $valor = mb_strtolower(trim($valor));
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escribe tu correo, por ejemplo nombre@dominio.com.";
        }
        return '';
    }
    if (mb_strlen($valor) > 120) {
        $errores[$campo] = "«{$etiqueta}» es muy largo: el máximo es 120 caracteres.";
    } elseif (!filter_var($valor, FILTER_VALIDATE_EMAIL)) {
        $errores[$campo] = "«{$etiqueta}» no parece un correo válido. Revisa que tenga la forma nombre@dominio.com.";
    }
    return $valor;
}

/** Contraseña nueva: mínimo 8 caracteres, con al menos una letra y un número. */
function v_contrasena_nueva(array &$errores, string $campo, string $valor, string $etiqueta = 'Contraseña'): string
{
    if ($valor === '') {
        $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Elige una contraseña de 8 caracteres o más.";
    } elseif (mb_strlen($valor) < 8) {
        $errores[$campo] = "«{$etiqueta}» es muy corta: usa al menos 8 caracteres (escribiste " . mb_strlen($valor) . ').';
    } elseif (mb_strlen($valor) > 72) {
        $errores[$campo] = "«{$etiqueta}» es muy larga: el máximo es 72 caracteres.";
    } elseif (!preg_match('/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/u', $valor) || !preg_match('/\d/', $valor)) {
        $errores[$campo] = "«{$etiqueta}» debe combinar al menos una letra y un número.";
    }
    return $valor;
}

function v_confirmacion(array &$errores, string $campo, string $valor, string $original, string $etiqueta = 'Confirmar contraseña'): void
{
    if ($valor === '') {
        $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escribe de nuevo la contraseña para comprobar que es correcta.";
    } elseif ($valor !== $original) {
        $errores[$campo] = "Las contraseñas no coinciden. Escribe la misma contraseña en «Contraseña» y en «{$etiqueta}».";
    }
}

/** Boleta del IPN: exactamente 10 dígitos. */
function v_boleta(array &$errores, string $campo, string $valor, string $etiqueta = 'Boleta'): string
{
    $valor = trim($valor);
    if ($valor === '') {
        $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Es el número de 10 dígitos de tu credencial.";
    } elseif (!preg_match('/^\d{10}$/', $valor)) {
        $errores[$campo] = "«{$etiqueta}» debe tener exactamente 10 dígitos, sin letras ni espacios (escribiste " . mb_strlen($valor) . ' caracteres).';
    }
    return $valor;
}

/** Teléfono a 10 dígitos (acepta espacios, guiones y paréntesis y los quita). */
function v_telefono(array &$errores, string $campo, string $valor, string $etiqueta = 'Teléfono', bool $obligatorio = true): string
{
    $limpio = preg_replace('/[\s().-]+/', '', $valor) ?? '';
    if ($limpio === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escribe 10 dígitos, por ejemplo 5512345678.";
        }
        return '';
    }
    if (!preg_match('/^\d{10}$/', $limpio)) {
        $errores[$campo] = "«{$etiqueta}» debe tener 10 dígitos (lada y número), por ejemplo 5512345678.";
    }
    return $limpio;
}

/** RFC de persona moral (12) o física (13). */
function v_rfc(array &$errores, string $campo, string $valor, string $etiqueta = 'RFC'): string
{
    $valor = mb_strtoupper(trim($valor));
    if ($valor === '') {
        $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Son 12 o 13 caracteres, por ejemplo ABC010101AB1.";
    } elseif (!preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}$/u', $valor)) {
        $errores[$campo] = "«{$etiqueta}» no tiene el formato correcto: 3 o 4 letras, 6 dígitos de fecha y 3 caracteres de homoclave (por ejemplo ABC010101AB1).";
    }
    return $valor;
}

/** Dirección web opcional; debe empezar con http:// o https://. */
function v_url(array &$errores, string $campo, string $valor, string $etiqueta = 'Sitio web', bool $obligatorio = false): string
{
    $valor = trim($valor);
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio.";
        }
        return '';
    }
    if (mb_strlen($valor) > 200) {
        $errores[$campo] = "«{$etiqueta}» es muy largo: el máximo es 200 caracteres.";
    } elseif (!preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $valor)) {
        $errores[$campo] = "«{$etiqueta}» debe ser una dirección completa que empiece con http:// o https://, por ejemplo https://www.miempresa.mx.";
    }
    return $valor;
}

/** El valor debe estar entre las opciones permitidas (listas desplegables). */
function v_opcion(array &$errores, string $campo, string $valor, array $permitidas, string $etiqueta, bool $obligatorio = true): string
{
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "Elige una opción en «{$etiqueta}».";
        }
        return '';
    }
    if (!in_array($valor, $permitidas, true)) {
        $errores[$campo] = "La opción elegida en «{$etiqueta}» no es válida. Elige una de la lista.";
    }
    return $valor;
}

/** Entero dentro de un rango; devuelve null si está vacío y es opcional. */
function v_entero(array &$errores, string $campo, string $valor, string $etiqueta, int $min, int $max, bool $obligatorio = true): ?int
{
    $valor = trim($valor);
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escribe un número entero entre {$min} y {$max}.";
        }
        return null;
    }
    if (!preg_match('/^\d+$/', $valor)) {
        $errores[$campo] = "«{$etiqueta}» debe ser un número entero, sin letras, puntos ni signos.";
        return null;
    }
    $n = (int) $valor;
    if ($n < $min || $n > $max) {
        $errores[$campo] = "«{$etiqueta}» debe estar entre {$min} y {$max}.";
    }
    return $n;
}

/** Cantidad en pesos con hasta 2 decimales (acepta comas de millar). */
function v_dinero(array &$errores, string $campo, string $valor, string $etiqueta, bool $obligatorio = true): ?float
{
    $valor = str_replace([',', '$', ' '], '', trim($valor));
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Escribe la cantidad en pesos, por ejemplo 12000.";
        }
        return null;
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $valor)) {
        $errores[$campo] = "«{$etiqueta}» debe ser una cantidad en pesos, por ejemplo 12000 o 12000.50.";
        return null;
    }
    return (float) $valor;
}

/** Fecha AAAA-MM-DD válida; opcionalmente no anterior a $minima. */
function v_fecha(array &$errores, string $campo, string $valor, string $etiqueta, ?string $minima = null, bool $obligatorio = true): ?string
{
    $valor = trim($valor);
    if ($valor === '') {
        if ($obligatorio) {
            $errores[$campo] = "El campo «{$etiqueta}» es obligatorio. Elige una fecha.";
        }
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d', $valor);
    if ($d === false || $d->format('Y-m-d') !== $valor) {
        $errores[$campo] = "«{$etiqueta}» no es una fecha válida. Usa el selector de fecha o el formato año-mes-día.";
        return null;
    }
    if ($minima !== null && $valor < $minima) {
        $errores[$campo] = "«{$etiqueta}» no puede ser anterior al " . fecha_larga($minima) . '.';
    }
    return $valor;
}

/** Casilla obligatoria (por ejemplo, aceptar términos). */
function v_casilla(array &$errores, string $campo, string $mensaje): bool
{
    $marcada = isset($_POST[$campo]) && $_POST[$campo] !== '';
    if (!$marcada) {
        $errores[$campo] = $mensaje;
    }
    return $marcada;
}

/** Al menos una opción marcada, y todas dentro de las permitidas. */
function v_seleccion(array &$errores, string $campo, array $ids, array $permitidos, string $mensaje_vacio): array
{
    $ids = array_values(array_intersect($ids, $permitidos));
    if ($ids === []) {
        $errores[$campo] = $mensaje_vacio;
    }
    return $ids;
}

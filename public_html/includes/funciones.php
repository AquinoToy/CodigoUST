<?php
/**
 * Funciones generales: escape de HTML, URLs, redirecciones, formatos,
 * mensajes de estado y protección CSRF.
 */
declare(strict_types=1);

// ---------------------------------------------------------------------
// HTML y URLs
// ---------------------------------------------------------------------

/** Escapa texto para mostrarlo en HTML (siempre que se imprima algo del usuario). */
function e(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ruta del sitio dentro del servidor ('' si está en la raíz, '/carpeta' si no). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configurada = config('sitio.url_base');
    if (is_string($configurada) && $configurada !== '') {
        return $base = rtrim($configurada, '/');
    }
    $doc = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $raiz = realpath(RAIZ_WEB);
    if ($doc !== false && $raiz !== false && str_starts_with($raiz, $doc)) {
        $base = str_replace('\\', '/', substr($raiz, strlen($doc)));
    } else {
        $base = '';
    }
    return $base = rtrim($base, '/');
}

/** Construye un enlace del sitio:  url('alumno/panel.php')  →  /alumno/panel.php */
function url(string $ruta = ''): string
{
    return base_url() . '/' . ltrim($ruta, '/');
}

function es_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function redirigir(string $ruta): never
{
    header('Location: ' . url($ruta));
    exit;
}

function es_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// ---------------------------------------------------------------------
// Datos enviados por formularios
// ---------------------------------------------------------------------

/** Texto enviado por POST, sin espacios sobrantes. */
function post(string $campo, string $por_defecto = ''): string
{
    $valor = $_POST[$campo] ?? $por_defecto;
    return is_string($valor) ? trim($valor) : $por_defecto;
}

/** Texto enviado por GET, sin espacios sobrantes. */
function consulta(string $campo, string $por_defecto = ''): string
{
    $valor = $_GET[$campo] ?? $por_defecto;
    return is_string($valor) ? trim($valor) : $por_defecto;
}

/** Lista de enteros positivos enviados por POST (casillas múltiples). */
function post_lista_enteros(string $campo): array
{
    $valor = $_POST[$campo] ?? [];
    if (!is_array($valor)) {
        return [];
    }
    $ids = [];
    foreach ($valor as $v) {
        if (is_string($v) && ctype_digit($v) && (int) $v > 0) {
            $ids[(int) $v] = (int) $v;
        }
    }
    return array_values($ids);
}

// ---------------------------------------------------------------------
// Formatos (siempre en español de México)
// ---------------------------------------------------------------------

const MESES = [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
    7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
];

/** 2026-11-29 → "29 de noviembre de 2026" */
function fecha_larga(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }
    $t = strtotime($fecha);
    if ($t === false) {
        return '—';
    }
    return (int) date('j', $t) . ' de ' . MESES[(int) date('n', $t)] . ' de ' . date('Y', $t);
}

/** 2026-11-29 → "29/11/2026" */
function fecha_corta(?string $fecha): string
{
    if (!$fecha) {
        return '—';
    }
    $t = strtotime($fecha);
    return $t === false ? '—' : date('d/m/Y', $t);
}

/** 12000 → "$12,000" */
function dinero(float|int|string|null $cantidad): string
{
    if ($cantidad === null || $cantidad === '') {
        return '—';
    }
    $n = (float) $cantidad;
    return '$' . number_format($n, floor($n) === $n ? 0 : 2, '.', ',');
}

/** Texto del sueldo de una vacante: "$10,000 a $14,000 al mes" o "$3,000 al mes". */
function rango_sueldo(float|int|string $min, float|int|string|null $max): string
{
    if ($max === null || $max === '' || (float) $max === (float) $min) {
        return dinero($min) . ' al mes';
    }
    return dinero($min) . ' a ' . dinero($max) . ' al mes';
}

/** plural(1, 'vacante', 'vacantes') → "1 vacante" */
function plural(int $n, string $singular, string $plural): string
{
    return $n . ' ' . ($n === 1 ? $singular : $plural);
}

/** Porcentaje entero de coincidencia: 2 de 4 → 50. */
function porcentaje(int $parte, int $total): int
{
    return $total > 0 ? (int) round($parte * 100 / $total) : 0;
}

/** Recorta un texto largo para tarjetas y tablas. */
function resumen_texto(?string $texto, int $largo = 160): string
{
    $texto = trim((string) $texto);
    if (mb_strlen($texto) <= $largo) {
        return $texto;
    }
    return rtrim(mb_substr($texto, 0, $largo - 1)) . '…';
}

/** Texto con saltos de línea listo para mostrar como párrafos. */
function parrafos(?string $texto): string
{
    $texto = trim((string) $texto);
    if ($texto === '') {
        return '';
    }
    $html = '';
    foreach (preg_split('/\R{2,}/u', $texto) as $bloque) {
        $html .= '<p>' . nl2br(e(trim($bloque))) . '</p>';
    }
    return $html;
}

// ---------------------------------------------------------------------
// Mensajes de estado (heurística 1: visibilidad del estado del sistema)
// ---------------------------------------------------------------------

/** Guarda un mensaje para mostrarlo en la siguiente página. $tipo: exito, error, info, aviso. */
function mensaje(string $tipo, string $texto): void
{
    $_SESSION['mensajes'][] = ['tipo' => $tipo, 'texto' => $texto];
}

/** Devuelve y vacía los mensajes pendientes. */
function mensajes_pendientes(): array
{
    $lista = $_SESSION['mensajes'] ?? [];
    unset($_SESSION['mensajes']);
    return $lista;
}

// ---------------------------------------------------------------------
// Protección CSRF: todo formulario POST lleva un campo oculto con el token
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Verifica el token del formulario recibido. Si falla, avisa y devuelve false. */
function csrf_valido(): bool
{
    $enviado = $_POST['csrf'] ?? '';
    $ok = is_string($enviado) && hash_equals(csrf_token(), $enviado);
    if (!$ok) {
        mensaje('error', 'El formulario caducó o no es válido. Vuelve a intentarlo; tus datos no se guardaron.');
    }
    return $ok;
}

/** Página 404 amable: dice qué pasó y adónde ir (heurística 9). */
function no_encontrado(string $texto, string $volver_url, string $volver_texto): never
{
    http_response_code(404);
    abrir_pagina('No disponible', $_SESSION['rol'] ?? 'publico');
    echo '<div class="contenedor contenedor--angosto"><div class="tarjeta tarjeta--centrada">';
    echo '<h1>No encontramos lo que buscas</h1><p>' . e($texto) . '</p>';
    echo '<p><a class="boton boton--primario" href="' . e(url($volver_url)) . '">' . e($volver_texto) . '</a></p>';
    echo '</div></div>';
    cerrar_pagina();
    exit;
}

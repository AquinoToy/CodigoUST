<?php
/**
 * Estructura común de las páginas: encabezado, menú, avisos, pie y piezas
 * visuales repetidas (iconos, barra de coincidencia, paginación, insignias).
 *
 * Uso típico de una página:
 *     abrir_pagina('Vacantes', 'alumno', 'vacantes');
 *     ... contenido ...
 *     cerrar_pagina();
 */
declare(strict_types=1);

// ---------------------------------------------------------------------
// Iconos (SVG en línea, heredan el color del texto)
// ---------------------------------------------------------------------

function icono(string $nombre, int $tam = 24): string
{
    static $trazos = [
        'casa'      => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'ojo'       => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'diana'     => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'sobre'     => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'usuario'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'maletin'   => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'lupa'      => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'edificio'  => '<rect x="4" y="2" width="16" height="20" rx="1"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
        'birrete'   => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'check'     => '<polyline points="20 6 9 17 4 12"/>',
        'equis'     => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'alerta'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'info'      => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'mas'       => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'lista'     => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'pin'       => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'dinero'    => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'reloj'     => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'archivo'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'salir'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'flecha'    => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
    ];
    $dibujo = $trazos[$nombre] ?? $trazos['info'];
    return '<svg class="icono" xmlns="http://www.w3.org/2000/svg" width="' . $tam . '" height="' . $tam
        . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . $dibujo . '</svg>';
}

/** Marca: logo + nombre. */
function logo_marca(string $destino = 'index.php'): string
{
    return '<a class="marca" href="' . e(url($destino)) . '" aria-label="CodigoUST, bolsa de trabajo. Ir al inicio">'
        . '<img src="' . e(url('imagenes/logo-icono.svg')) . '" alt="" width="44" height="44">'
        . '<span class="marca__texto"><strong>Codigo<span>UST</span></strong><small>Bolsa de trabajo</small></span></a>';
}

// ---------------------------------------------------------------------
// Estructura de la página
// ---------------------------------------------------------------------

/** Elementos del menú de cada zona: clave => [texto, enlace, icono]. */
function elementos_menu(string $zona): array
{
    return match ($zona) {
        'alumno' => [
            'panel'         => ['Panel', 'alumno/panel.php', 'casa'],
            'perfil'        => ['Mi perfil y habilidades', 'alumno/perfil.php', 'usuario'],
            'vacantes'      => ['Vacantes', 'alumno/vacantes.php', 'maletin'],
            'postulaciones' => ['Mis postulaciones', 'alumno/postulaciones.php', 'lista'],
        ],
        'empresa' => [
            'panel'    => ['Panel', 'empresa/panel.php', 'casa'],
            'vacantes' => ['Mis vacantes', 'empresa/vacantes.php', 'maletin'],
            'nueva'    => ['Nueva vacante', 'empresa/vacante_form.php', 'mas'],
            'perfil'   => ['Perfil', 'empresa/perfil.php', 'edificio'],
        ],
        default => [
            'inicio'   => ['Inicio', 'index.php', 'casa'],
            'vision'   => ['Visión', 'index.php#vision', 'ojo'],
            'mision'   => ['Misión', 'index.php#mision', 'diana'],
            'contacto' => ['Contacto', 'index.php#contacto', 'sobre'],
        ],
    };
}

/**
 * Abre el documento HTML y la zona principal.
 * $zona: 'publico' | 'auth' (formularios de entrada) | 'alumno' | 'empresa'
 * $activo: clave del elemento del menú que se resalta.
 */
function abrir_pagina(string $titulo, string $zona = 'publico', string $activo = '', array $op = []): void
{
    $u = usuario_actual();
    $version = static fn(string $archivo): string => url('estilos/' . $archivo) . '?v=' . (@filemtime(RAIZ_WEB . '/estilos/' . $archivo) ?: 1);
    $descripcion = $op['descripcion'] ?? 'Bolsa de trabajo para alumnos de Psicología del CICS-UST (IPN): encuentra vacantes que coinciden con tus habilidades.';

    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: SAMEORIGIN');

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($titulo) . ' · CodigoUST</title>';
    echo '<meta name="description" content="' . e($descripcion) . '">';
    echo '<meta name="theme-color" content="#315567">';
    echo '<link rel="icon" type="image/svg+xml" href="' . e(url('imagenes/logo-icono.svg')) . '">';
    foreach (['variables.css', 'base.css', 'componentes.css', 'paginas.css'] as $css) {
        echo '<link rel="stylesheet" href="' . e($version($css)) . '">';
    }
    echo '</head><body class="zona-' . e($zona) . ' ' . e($op['clase'] ?? '') . '">';
    echo '<a class="saltar" href="#contenido">Saltar al contenido</a>';

    if ($zona === 'auth') {
        echo '<header class="encabezado encabezado--auth"><div class="contenedor">';
        echo '<a class="enlace-volver" href="' . e(url('index.php')) . '">' . icono('flecha', 18) . ' Volver al inicio</a>';
        echo '</div></header>';
    } else {
        $en_panel = in_array($zona, ['alumno', 'empresa'], true) && $u !== null;
        echo '<header class="encabezado"><div class="contenedor encabezado__fila">';
        echo logo_marca($en_panel ? $zona . '/panel.php' : 'index.php');
        echo '<nav class="menu" aria-label="Menú principal"><ul>';
        foreach (elementos_menu($en_panel ? $zona : 'publico') as $clave => [$texto, $enlace, $ico]) {
            $actual = ($clave === $activo) ? ' aria-current="page"' : '';
            echo '<li><a class="menu__enlace" href="' . e(url($enlace)) . '"' . $actual . '>'
                . '<span class="menu__icono">' . icono($ico, 22) . '</span><span class="menu__texto">' . e($texto) . '</span></a></li>';
        }
        echo '</ul></nav>';
        echo '<div class="encabezado__usuario">';
        if ($en_panel) {
            echo '<span class="encabezado__nombre">' . icono($zona === 'alumno' ? 'birrete' : 'edificio', 18) . ' ' . e($u['nombre']) . '</span>';
            echo '<form method="post" action="' . e(url('publico/salir.php')) . '">' . csrf_campo()
                . '<button class="boton boton--secundario boton--chico" type="submit">' . icono('salir', 16) . ' Cerrar sesión</button></form>';
        } elseif ($u === null) {
            echo '<a class="boton boton--primario boton--chico" href="' . e(url('publico/login.php')) . '">Iniciar sesión</a>';
        } else {
            echo '<a class="boton boton--primario boton--chico" href="' . e(url($u['rol'] . '/panel.php')) . '">Ir a mi panel</a>';
        }
        echo '</div></div></header>';
    }

    echo '<main id="contenido" tabindex="-1">';

    // Avisos de estado (se muestran una sola vez)
    $avisos = mensajes_pendientes();
    if ($avisos !== []) {
        echo '<div class="contenedor avisos">';
        foreach ($avisos as $a) {
            $rol = $a['tipo'] === 'error' ? 'alert' : 'status';
            $ico = match ($a['tipo']) { 'exito' => 'check', 'error' => 'alerta', 'aviso' => 'alerta', default => 'info' };
            echo '<div class="aviso aviso--' . e($a['tipo']) . '" role="' . $rol . '">' . icono($ico, 20) . '<p>' . e($a['texto']) . '</p></div>';
        }
        echo '</div>';
    }
}

function cerrar_pagina(): void
{
    echo '</main>';
    echo '<footer class="pie"><div class="contenedor pie__fila">';
    echo '<p><strong>CodigoUST</strong> · Bolsa de trabajo del CICS-UST, Instituto Politécnico Nacional.</p>';
    echo '<p class="pie__secundario">Proyecto escolar de Tecnologías para desarrollo de aplicaciones web, ESCOM-IPN, grupo 4CV3. '
        . '<a href="' . e(url('publico/terminos.php')) . '">Términos y privacidad</a></p>';
    echo '</div></footer></body></html>';
}

/** Franja de bienvenida de los paneles (A1 y E1). */
function banner_panel(string $titulo, string $texto, string $icono = 'usuario', ?string $imagen = null): void
{
    echo '<section class="banner"><div class="contenedor banner__fila">';
    echo '<div class="rombo" aria-hidden="true">';
    if ($imagen) {
        echo '<img src="' . e(url($imagen)) . '" alt="">';
    } else {
        echo icono($icono, 56);
    }
    echo '</div><div><h1>' . e($titulo) . '</h1><p>' . e($texto) . '</p></div>';
    echo '</div></section>';
}

/** Ruta de migas: [['Panel', 'alumno/panel.php'], ['Vacantes', 'alumno/vacantes.php'], ['Detalle']] */
function migas(array $tramos): void
{
    echo '<nav class="migas" aria-label="Ruta de navegación"><ol>';
    $ultimo = count($tramos) - 1;
    foreach ($tramos as $i => $t) {
        if ($i === $ultimo || empty($t[1])) {
            echo '<li aria-current="page">' . e($t[0]) . '</li>';
        } else {
            echo '<li><a href="' . e(url($t[1])) . '">' . e($t[0]) . '</a></li>';
        }
    }
    echo '</ol></nav>';
}

// ---------------------------------------------------------------------
// Piezas visuales
// ---------------------------------------------------------------------

function insignia(string $texto, string $clase = 'insignia--neutra'): string
{
    return '<span class="insignia ' . e($clase) . '">' . e($texto) . '</span>';
}

/** Barra "Coincides en X de Y habilidades (P%)". */
function barra_coincidencia(int $x, int $y): string
{
    $p = porcentaje($x, $y);
    $texto = "Coincides en {$x} de {$y} " . ($y === 1 ? 'habilidad' : 'habilidades') . " ({$p}%)";
    return '<div class="coincidencia">'
        . '<progress class="coincidencia__barra" max="' . max($y, 1) . '" value="' . $x . '" aria-label="' . e($texto) . '">' . $p . '%</progress>'
        . '<p class="coincidencia__texto">Coincides en <strong>' . $x . ' de ' . $y . '</strong> ' . ($y === 1 ? 'habilidad' : 'habilidades') . ' <span class="coincidencia__pct">(' . $p . '%)</span></p>'
        . '</div>';
}

/** Tarjeta de vacante para el panel del alumno. */
function tarjeta_vacante(array $v): string
{
    $html = '<article class="tarjeta tarjeta--vacante">';
    $html .= '<h3><a href="' . e(url('alumno/vacante.php?id=' . (int) $v['id_vacante'])) . '">' . e($v['titulo']) . '</a></h3>';
    $html .= '<p class="tarjeta__empresa">' . icono('edificio', 16) . ' ' . e($v['nombre_comercial']) . '</p>';
    $html .= '<ul class="datos-linea">';
    $html .= '<li>' . icono('dinero', 16) . ' ' . e(rango_sueldo($v['sueldo_min'], $v['sueldo_max'])) . '</li>';
    $html .= '<li>' . icono('pin', 16) . ' ' . e($v['modalidad'] . ($v['alcaldia'] ? ' · ' . $v['alcaldia'] : '')) . '</li>';
    $html .= '</ul>';
    $html .= barra_coincidencia((int) $v['coincidencias'], (int) $v['total_habilidades']);
    if (!empty($v['ya_postulado'])) {
        $html .= '<p>' . insignia('Ya te postulaste', 'insignia--exito') . '</p>';
    }
    $html .= '</article>';
    return $html;
}

/** Paginación con enlaces que conservan los filtros. */
function paginacion(int $pagina, int $paginas, string $ruta, array $parametros): void
{
    if ($paginas <= 1) {
        return;
    }
    $enlace = static function (int $p) use ($ruta, $parametros): string {
        $parametros['pagina'] = $p;
        return url($ruta) . '?' . http_build_query($parametros);
    };
    echo '<nav class="paginacion" aria-label="Páginas de resultados"><ul>';
    if ($pagina > 1) {
        echo '<li><a href="' . e($enlace($pagina - 1)) . '" rel="prev">Anterior</a></li>';
    }
    for ($p = 1; $p <= $paginas; $p++) {
        if ($p === $pagina) {
            echo '<li><span aria-current="page">' . $p . '</span></li>';
        } else {
            echo '<li><a href="' . e($enlace($p)) . '" aria-label="Página ' . $p . '">' . $p . '</a></li>';
        }
    }
    if ($pagina < $paginas) {
        echo '<li><a href="' . e($enlace($pagina + 1)) . '" rel="next">Siguiente</a></li>';
    }
    echo '</ul></nav>';
}

/** Estado vacío con una acción sugerida (heurística 10: ayuda). */
function estado_vacio(string $titulo, string $texto, ?string $enlace = null, ?string $boton = null): void
{
    echo '<div class="vacio">' . icono('info', 32) . '<h3>' . e($titulo) . '</h3><p>' . e($texto) . '</p>';
    if ($enlace !== null && $boton !== null) {
        echo '<p><a class="boton boton--primario" href="' . e(url($enlace)) . '">' . e($boton) . '</a></p>';
    }
    echo '</div>';
}

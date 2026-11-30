<?php
/**
 * Piezas reutilizables de formularios. Todas siguen las mismas reglas de usabilidad:
 *  - etiqueta siempre visible, con * si es obligatorio y "(opcional)" si no;
 *  - texto de ayuda con un ejemplo o el formato esperado;
 *  - al fallar, el mensaje aparece junto al campo y en un resumen arriba;
 *  - se conserva lo que el usuario escribió (menos contraseñas).
 *
 * Convención: cada formulario trabaja con dos arreglos,
 *   $datos    valores actuales  (nombre_campo => valor)
 *   $errores  mensajes de error (nombre_campo => texto)
 */
declare(strict_types=1);

function f_id(string $nombre): string
{
    return 'campo-' . str_replace(['[', ']'], ['-', ''], $nombre);
}

/** Convierte ['maxlength' => 60, 'required' => true] en  maxlength="60" required */
function f_atributos(array $atributos): string
{
    $html = '';
    foreach ($atributos as $k => $v) {
        if ($v === false || $v === null) {
            continue;
        }
        $html .= $v === true ? ' ' . $k : ' ' . $k . '="' . e($v) . '"';
    }
    return $html;
}

function f_etiqueta(string $id, string $texto, bool $obligatorio, bool $con_marca = true): string
{
    if (!$con_marca) {
        return '<label for="' . e($id) . '">' . e($texto) . '</label>';
    }
    $marca = $obligatorio
        ? ' <span class="marca-oblig" aria-hidden="true">*</span><span class="sr-only"> (obligatorio)</span>'
        : ' <span class="marca-opc">(opcional)</span>';
    return '<label for="' . e($id) . '">' . e($texto) . $marca . '</label>';
}

/** Leyenda que se pone una vez al inicio de cada formulario. */
function f_leyenda(): void
{
    echo '<p class="leyenda-oblig"><span class="marca-oblig" aria-hidden="true">*</span> Los campos marcados con asterisco son obligatorios.</p>';
}

/** Resumen de errores al inicio del formulario, con enlaces a cada campo. */
function f_resumen_errores(array $errores): void
{
    if ($errores === []) {
        return;
    }
    $n = count($errores);
    echo '<div class="resumen-errores" id="resumen-errores" role="alert" tabindex="-1" autofocus>';
    echo '<h2>' . ($n === 1 ? 'Hay 1 dato por corregir' : "Hay {$n} datos por corregir") . '</h2>';
    echo '<p>No se guardó nada todavía. Corrige lo siguiente y vuelve a enviar:</p><ul>';
    foreach ($errores as $campo => $texto) {
        echo '<li><a href="#' . e(f_id((string) $campo)) . '">' . e($texto) . '</a></li>';
    }
    echo '</ul></div>';
}

/** Mensajes de ayuda y de error de un campo; devuelve [html, aria-describedby]. */
function f_apoyos(string $id, ?string $ayuda, ?string $error): array
{
    $html = '';
    $ids = [];
    if ($ayuda !== null && $ayuda !== '') {
        $html .= '<p class="ayuda" id="' . e($id) . '-ayuda">' . e($ayuda) . '</p>';
        $ids[] = $id . '-ayuda';
    }
    if ($error !== null) {
        $html .= '<p class="mensaje-error" id="' . e($id) . '-error"><span class="mensaje-error__icono" aria-hidden="true">!</span> ' . e($error) . '</p>';
        $ids[] = $id . '-error';
    }
    return [$html, implode(' ', $ids)];
}

/**
 * Campo de una línea.
 * Opciones: tipo, obligatorio (true), ayuda, attr (array), clase, conservar (true; false en contraseñas).
 */
function f_campo(string $nombre, string $etiqueta, array $datos, array $errores, array $op = []): void
{
    $id = f_id($nombre);
    $obligatorio = $op['obligatorio'] ?? true;
    $tipo = $op['tipo'] ?? 'text';
    $error = $errores[$nombre] ?? null;
    $valor = ($op['conservar'] ?? true) ? (string) ($datos[$nombre] ?? '') : '';
    [$apoyos, $describe] = f_apoyos($id, $op['ayuda'] ?? null, $error);

    $attr = array_merge([
        'type'             => $tipo,
        'id'               => $id,
        'name'             => $nombre,
        'value'            => in_array($tipo, ['password', 'file'], true) ? null : $valor,
        'required'         => $obligatorio,
        'aria-invalid'     => $error !== null ? 'true' : null,
        'aria-describedby' => $describe !== '' ? $describe : null,
    ], $op['attr'] ?? []);

    echo '<div class="campo ' . e($op['clase'] ?? '') . ($error !== null ? ' campo--error' : '') . '">';
    echo f_etiqueta($id, $etiqueta, $obligatorio, ($op['marca'] ?? true) !== false);
    echo '<input' . f_atributos($attr) . '>';
    echo $apoyos . '</div>';
}

function f_textarea(string $nombre, string $etiqueta, array $datos, array $errores, array $op = []): void
{
    $id = f_id($nombre);
    $obligatorio = $op['obligatorio'] ?? true;
    $error = $errores[$nombre] ?? null;
    [$apoyos, $describe] = f_apoyos($id, $op['ayuda'] ?? null, $error);

    $attr = array_merge([
        'id'               => $id,
        'name'             => $nombre,
        'rows'             => $op['filas'] ?? 4,
        'required'         => $obligatorio,
        'aria-invalid'     => $error !== null ? 'true' : null,
        'aria-describedby' => $describe !== '' ? $describe : null,
    ], $op['attr'] ?? []);

    echo '<div class="campo ' . e($op['clase'] ?? '') . ($error !== null ? ' campo--error' : '') . '">';
    echo f_etiqueta($id, $etiqueta, $obligatorio, ($op['marca'] ?? true) !== false);
    echo '<textarea' . f_atributos($attr) . '>' . e((string) ($datos[$nombre] ?? '')) . '</textarea>';
    echo $apoyos . '</div>';
}

/** Lista desplegable. $opciones: valor => texto. */
function f_select(string $nombre, string $etiqueta, array $opciones, array $datos, array $errores, array $op = []): void
{
    $id = f_id($nombre);
    $obligatorio = $op['obligatorio'] ?? true;
    $error = $errores[$nombre] ?? null;
    $actual = (string) ($datos[$nombre] ?? '');
    [$apoyos, $describe] = f_apoyos($id, $op['ayuda'] ?? null, $error);

    $attr = array_merge([
        'id'               => $id,
        'name'             => $nombre,
        'required'         => $obligatorio,
        'aria-invalid'     => $error !== null ? 'true' : null,
        'aria-describedby' => $describe !== '' ? $describe : null,
    ], $op['attr'] ?? []);

    echo '<div class="campo ' . e($op['clase'] ?? '') . ($error !== null ? ' campo--error' : '') . '">';
    echo f_etiqueta($id, $etiqueta, $obligatorio, ($op['marca'] ?? true) !== false);
    echo '<select' . f_atributos($attr) . '>';
    if (empty($op['sin_vacio'])) {
        $vacio = $op['vacio'] ?? ($obligatorio ? 'Selecciona una opción' : 'Sin preferencia');
        echo '<option value="">' . e($vacio) . '</option>';
    }
    foreach ($opciones as $valor => $texto) {
        $sel = ((string) $valor === $actual) ? ' selected' : '';
        echo '<option value="' . e($valor) . '"' . $sel . '>' . e($texto) . '</option>';
    }
    echo '</select>' . $apoyos . '</div>';
}

/** Una casilla suelta (por ejemplo, aceptar términos). $etiqueta_html ya viene escapado. */
function f_casilla(string $nombre, string $etiqueta_html, array $datos, array $errores, bool $obligatorio = true): void
{
    $id = f_id($nombre);
    $error = $errores[$nombre] ?? null;
    [$apoyos, $describe] = f_apoyos($id, null, $error);
    $attr = [
        'type'             => 'checkbox',
        'id'               => $id,
        'name'             => $nombre,
        'value'            => '1',
        'checked'          => !empty($datos[$nombre]),
        'required'         => $obligatorio,
        'aria-invalid'     => $error !== null ? 'true' : null,
        'aria-describedby' => $describe !== '' ? $describe : null,
    ];
    echo '<div class="campo campo--casilla' . ($error !== null ? ' campo--error' : '') . '">';
    echo '<label class="casilla" for="' . e($id) . '"><input' . f_atributos($attr) . '> <span>' . $etiqueta_html;
    echo $obligatorio ? ' <span class="marca-oblig" aria-hidden="true">*</span><span class="sr-only"> (obligatorio)</span>' : '';
    echo '</span></label>' . $apoyos . '</div>';
}

/**
 * Conjunto de casillas de opción múltiple agrupadas (habilidades, carreras).
 * $grupos: nombre_del_grupo => [ id => ['nombre' => ..., 'nota' => ...] ]
 * $marcados: ids seleccionados.
 */
function f_casillas_agrupadas(string $nombre, string $leyenda, array $grupos, array $marcados, array $errores, array $op = []): void
{
    $id = f_id($nombre);
    $obligatorio = $op['obligatorio'] ?? false;
    $error = $errores[$nombre] ?? null;
    [$apoyos, $describe] = f_apoyos($id, $op['ayuda'] ?? null, $error);
    $marcados = array_map('intval', $marcados);

    echo '<fieldset class="conjunto' . ($error !== null ? ' conjunto--error' : '') . '" id="' . e($id) . '"'
        . ($describe !== '' ? ' aria-describedby="' . e($describe) . '"' : '') . '>';
    echo '<legend>' . e($leyenda)
        . ($obligatorio
            ? ' <span class="marca-oblig" aria-hidden="true">*</span><span class="sr-only"> (obligatorio, elige al menos una)</span>'
            : ' <span class="marca-opc">(opcional)</span>')
        . '</legend>';
    echo $apoyos;

    foreach ($grupos as $grupo => $items) {
        echo '<div class="conjunto__grupo">';
        if ($grupo !== '') {
            echo '<h3 class="conjunto__titulo">' . e($grupo) . '</h3>';
        }
        echo '<div class="conjunto__lista">';
        foreach ($items as $idItem => $item) {
            $marca = in_array((int) $idItem, $marcados, true) ? ' checked' : '';
            echo '<label class="casilla casilla--tarjeta"><input type="checkbox" name="' . e($nombre) . '[]" value="' . (int) $idItem . '"' . $marca . '> ';
            echo '<span>' . e($item['nombre']);
            if (!empty($item['nota'])) {
                echo ' <small>' . e($item['nota']) . '</small>';
            }
            echo '</span></label>';
        }
        echo '</div></div>';
    }
    echo '</fieldset>';
}

/** Botones de envío y cancelación al pie de un formulario. */
function f_acciones(string $texto_enviar, ?string $cancelar_url = null, string $cancelar_texto = 'Cancelar', string $clase = 'boton--primario'): void
{
    echo '<div class="acciones">';
    echo '<button type="submit" class="boton ' . e($clase) . '">' . e($texto_enviar) . '</button>';
    if ($cancelar_url !== null) {
        echo '<a class="boton boton--secundario" href="' . e(url($cancelar_url)) . '">' . e($cancelar_texto) . '</a>';
    }
    echo '</div>';
}

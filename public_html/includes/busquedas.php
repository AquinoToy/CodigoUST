<?php
/**
 * Modelos de búsqueda y algoritmo de coincidencia.
 *
 *  B1  Vacantes recomendadas (alumno): automática, por habilidades.
 *  B2  Buscar vacantes (alumno): B1 + filtros (palabra clave, área, sueldo,
 *      modalidad, alcaldía, tipo de contrato y habilidad).
 *  B3  Mis vacantes y postulantes (empresa): por estatus y fecha.
 *
 * Algoritmo de coincidencia (alumno ↔ vacante):
 *  1. Se toman las vacantes abiertas, con fecha de cierre vigente y dirigidas a la
 *     carrera del alumno (R1, R3, R5).
 *  2. Se quedan las que piden al menos una habilidad que el alumno marcó (R2);
 *     la unión INNER JOIN con alumno_habilidad lo garantiza.
 *  3. Se ordenan por número de habilidades coincidentes y, si empatan, por fecha de
 *     publicación más reciente.
 *  4. Cada resultado trae «coincidencias» (X) y «total_habilidades» (Y): el sitio
 *     muestra "coincides en X de Y" y el porcentaje X/Y.
 *  5. Las herramientas (texto libre) no entran en el cálculo (R4).
 */
declare(strict_types=1);

const VACANTES_POR_PAGINA = 8;

/** Ids de las habilidades que marcó el alumno. */
function habilidades_del_alumno(int $id_alumno): array
{
    $ids = [];
    foreach (consultar('SELECT id_habilidad FROM alumno_habilidad WHERE id_alumno = :a', ['a' => $id_alumno]) as $f) {
        $ids[] = (int) $f['id_habilidad'];
    }
    return $ids;
}

/** Reemplaza las habilidades del alumno por las marcadas (en una transacción). */
function guardar_habilidades_alumno(int $id_alumno, array $ids): void
{
    $pdo = bd();
    $pdo->beginTransaction();
    try {
        ejecutar('DELETE FROM alumno_habilidad WHERE id_alumno = :a', ['a' => $id_alumno]);
        foreach ($ids as $id) {
            ejecutar('INSERT INTO alumno_habilidad (id_alumno, id_habilidad) VALUES (:a, :h)', ['a' => $id_alumno, 'h' => $id]);
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// ---------------------------------------------------------------------
// B1 y B2: vacantes para el alumno
// ---------------------------------------------------------------------

/**
 * Filtros reconocidos (todos opcionales):
 *  q, area, sueldo_min, sueldo_max, modalidad, alcaldia, contrato, habilidad, orden
 */
function filtros_busqueda_alumno(array $origen): array
{
    $f = [];
    $f['q']          = mb_substr(trim((string) ($origen['q'] ?? '')), 0, 100);
    $f['area']       = ctype_digit((string) ($origen['area'] ?? '')) ? (int) $origen['area'] : 0;
    $f['habilidad']  = ctype_digit((string) ($origen['habilidad'] ?? '')) ? (int) $origen['habilidad'] : 0;
    $f['sueldo_min'] = preg_match('/^\d{1,8}$/', (string) ($origen['sueldo_min'] ?? '')) ? (int) $origen['sueldo_min'] : 0;
    $f['sueldo_max'] = preg_match('/^\d{1,8}$/', (string) ($origen['sueldo_max'] ?? '')) ? (int) $origen['sueldo_max'] : 0;
    $f['modalidad']  = in_array($origen['modalidad'] ?? '', MODALIDADES, true) ? $origen['modalidad'] : '';
    $f['contrato']   = in_array($origen['contrato'] ?? '', TIPOS_CONTRATO, true) ? $origen['contrato'] : '';
    $f['alcaldia']   = mb_substr(trim((string) ($origen['alcaldia'] ?? '')), 0, 60);
    $f['orden']      = in_array($origen['orden'] ?? '', ['coincidencia', 'reciente', 'sueldo'], true) ? $origen['orden'] : 'coincidencia';
    return $f;
}

/** Cuántos filtros (sin contar el orden) tiene aplicados el alumno. */
function filtros_activos(array $f): int
{
    $n = 0;
    foreach (['q', 'area', 'habilidad', 'sueldo_min', 'sueldo_max', 'modalidad', 'contrato', 'alcaldia'] as $k) {
        if (!empty($f[$k])) {
            $n++;
        }
    }
    return $n;
}

/**
 * Vacantes que coinciden con el alumno, con filtros y paginación.
 * Devuelve ['filas' => [...], 'total' => N, 'pagina' => P, 'paginas' => M].
 */
function buscar_vacantes_alumno(array $alumno, array $f = [], int $pagina = 1, int $por_pagina = VACANTES_POR_PAGINA): array
{
    $params = [
        'alumno'  => (int) $alumno['id_alumno'],
        'carrera' => (int) $alumno['id_carrera'],
        'hoy'     => date('Y-m-d'),
    ];
    $donde = ["v.estatus = 'abierta'", 'v.fecha_cierre >= :hoy'];

    if (!empty($f['q'])) {
        $like = like_seguro($f['q']);
        $donde[] = '(v.titulo LIKE :q1 OR v.descripcion LIKE :q2 OR e.nombre_comercial LIKE :q3)';
        $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
    }
    if (!empty($f['area'])) {
        $donde[] = 'v.id_area = :area';
        $params['area'] = (int) $f['area'];
    }
    if (!empty($f['habilidad'])) {
        $donde[] = 'EXISTS (SELECT 1 FROM vacante_habilidad x WHERE x.id_vacante = v.id_vacante AND x.id_habilidad = :habilidad)';
        $params['habilidad'] = (int) $f['habilidad'];
    }
    if (!empty($f['sueldo_min'])) {
        // La vacante sirve si su sueldo más alto llega al mínimo que busca el alumno.
        $donde[] = 'COALESCE(v.sueldo_max, v.sueldo_min) >= :smin';
        $params['smin'] = (int) $f['sueldo_min'];
    }
    if (!empty($f['sueldo_max'])) {
        $donde[] = 'v.sueldo_min <= :smax';
        $params['smax'] = (int) $f['sueldo_max'];
    }
    if (!empty($f['modalidad'])) {
        $donde[] = 'v.modalidad = :modalidad';
        $params['modalidad'] = $f['modalidad'];
    }
    if (!empty($f['contrato'])) {
        $donde[] = 'v.tipo_contrato = :contrato';
        $params['contrato'] = $f['contrato'];
    }
    if (!empty($f['alcaldia'])) {
        $donde[] = 'v.alcaldia = :alcaldia';
        $params['alcaldia'] = $f['alcaldia'];
    }

    $desde = '
        FROM vacante v
        JOIN empresa e ON e.id_empresa = v.id_empresa
        JOIN area_trabajo a ON a.id_area = v.id_area
        JOIN vacante_carrera vc ON vc.id_vacante = v.id_vacante AND vc.id_carrera = :carrera
        JOIN vacante_habilidad vh ON vh.id_vacante = v.id_vacante
        JOIN alumno_habilidad ah ON ah.id_habilidad = vh.id_habilidad AND ah.id_alumno = :alumno
        WHERE ' . implode(' AND ', $donde);

    $total = (int) consultar_valor(
        'SELECT COUNT(*) FROM (SELECT v.id_vacante ' . $desde . ' GROUP BY v.id_vacante) AS t',
        $params
    );

    $orden = match ($f['orden'] ?? 'coincidencia') {
        'reciente' => 'v.fecha_publicacion DESC, coincidencias DESC, v.id_vacante DESC',
        'sueldo'   => 'v.sueldo_min DESC, coincidencias DESC, v.id_vacante DESC',
        default    => 'coincidencias DESC, v.fecha_publicacion DESC, v.id_vacante DESC',
    };

    $paginas = max(1, (int) ceil($total / $por_pagina));
    $pagina = min(max(1, $pagina), $paginas);
    $limite = (int) $por_pagina;
    $salto = ($pagina - 1) * $limite;

    $params_filas = $params + ['alumno2' => (int) $alumno['id_alumno']];
    $filas = consultar(
        'SELECT v.id_vacante, v.titulo, v.sueldo_min, v.sueldo_max, v.tipo_contrato, v.modalidad,
                v.alcaldia, v.fecha_publicacion, v.fecha_cierre, v.num_plazas,
                e.nombre_comercial, e.ruta_logo, a.nombre AS area,
                (SELECT COUNT(*) FROM vacante_habilidad t WHERE t.id_vacante = v.id_vacante) AS total_habilidades,
                COUNT(ah.id_habilidad) AS coincidencias,
                (SELECT COUNT(*) FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.id_alumno = :alumno2) AS ya_postulado '
        . $desde
        . ' GROUP BY v.id_vacante, e.nombre_comercial, e.ruta_logo, a.nombre
            ORDER BY ' . $orden . "
            LIMIT {$limite} OFFSET {$salto}",
        $params_filas
    );

    return ['filas' => $filas, 'total' => $total, 'pagina' => $pagina, 'paginas' => $paginas];
}

/** B1: las mejores coincidencias para el panel del alumno. */
function vacantes_recomendadas(array $alumno, int $limite = 6): array
{
    return buscar_vacantes_alumno($alumno, [], 1, $limite)['filas'];
}

/**
 * Una vacante para el alumno (detalle A4 / coincidencia A5), con sus cifras de coincidencia.
 * Devuelve null si no existe o si no está dirigida a la carrera del alumno (R1).
 * 'visible' indica si cumple las reglas para mostrarse (R2, R5) o si el alumno ya se postuló.
 */
function vacante_para_alumno(int $id_vacante, array $alumno): ?array
{
    $v = consultar_uno(
        'SELECT v.*, a.nombre AS area,
                e.nombre_comercial, e.giro, e.descripcion AS empresa_descripcion, e.sitio_web,
                e.correo_contacto, e.direccion AS empresa_direccion, e.alcaldia AS empresa_alcaldia,
                e.ruta_logo, e.ruta_foto,
                (SELECT COUNT(*) FROM vacante_habilidad t WHERE t.id_vacante = v.id_vacante) AS total_habilidades,
                (SELECT COUNT(*) FROM vacante_habilidad t
                   JOIN alumno_habilidad ah ON ah.id_habilidad = t.id_habilidad AND ah.id_alumno = :alumno
                  WHERE t.id_vacante = v.id_vacante) AS coincidencias,
                (SELECT p.id_postulacion FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.id_alumno = :alumno2) AS id_postulacion,
                (SELECT p.estatus FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.id_alumno = :alumno3) AS estatus_postulacion
           FROM vacante v
           JOIN empresa e ON e.id_empresa = v.id_empresa
           JOIN area_trabajo a ON a.id_area = v.id_area
          WHERE v.id_vacante = :id
            AND EXISTS (SELECT 1 FROM vacante_carrera vc WHERE vc.id_vacante = v.id_vacante AND vc.id_carrera = :carrera)',
        [
            'alumno' => (int) $alumno['id_alumno'], 'alumno2' => (int) $alumno['id_alumno'], 'alumno3' => (int) $alumno['id_alumno'],
            'id' => $id_vacante, 'carrera' => (int) $alumno['id_carrera'],
        ]
    );
    if ($v === null) {
        return null;
    }
    $v['vigente']  = $v['estatus'] === 'abierta' && $v['fecha_cierre'] >= date('Y-m-d');
    $v['postulado'] = $v['id_postulacion'] !== null;
    $v['visible']  = ($v['vigente'] && (int) $v['coincidencias'] >= 1) || $v['postulado'];
    return $v;
}

/** Habilidades que pide una vacante, marcando cuáles tiene el alumno. */
function habilidades_de_vacante(int $id_vacante, ?int $id_alumno = null): array
{
    return consultar(
        'SELECT h.id_habilidad, h.nombre, h.tipo, COALESCE(h.grupo, \'General\') AS grupo,
                (ah.id_alumno IS NOT NULL) AS tiene
           FROM vacante_habilidad vh
           JOIN habilidad h ON h.id_habilidad = vh.id_habilidad
           LEFT JOIN alumno_habilidad ah ON ah.id_habilidad = h.id_habilidad AND ah.id_alumno = :alumno
          WHERE vh.id_vacante = :v
          ORDER BY tiene DESC, h.nombre',
        ['alumno' => $id_alumno ?? 0, 'v' => $id_vacante]
    );
}

/** Postulaciones del alumno (A6), con filtro opcional por estatus. */
function postulaciones_de_alumno(int $id_alumno, string $estatus = ''): array
{
    $params = ['a' => $id_alumno];
    $donde = '';
    if ($estatus !== '' && in_array($estatus, ESTATUS_POSTULACION, true)) {
        $donde = ' AND p.estatus = :estatus';
        $params['estatus'] = $estatus;
    }
    return consultar(
        'SELECT p.id_postulacion, p.fecha_postulacion, p.estatus, v.id_vacante, v.titulo, v.estatus AS estatus_vacante,
                v.fecha_cierre, e.nombre_comercial
           FROM postulacion p
           JOIN vacante v ON v.id_vacante = p.id_vacante
           JOIN empresa e ON e.id_empresa = v.id_empresa
          WHERE p.id_alumno = :a' . $donde . '
          ORDER BY p.fecha_postulacion DESC',
        $params
    );
}

// ---------------------------------------------------------------------
// B3: empresa
// ---------------------------------------------------------------------

/** Estado calculado de una vacante: abierta, cerrada (por la empresa) o vencida (pasó la fecha). */
const SQL_ESTADO_VACANTE = "CASE WHEN v.estatus = 'cerrada' THEN 'cerrada' WHEN v.fecha_cierre < :hoy_estado THEN 'vencida' ELSE 'abierta' END";

/** Vacantes de la empresa con número de postulantes. Filtros: estado, orden. */
function vacantes_de_empresa(int $id_empresa, string $estado = '', string $orden = 'reciente'): array
{
    $params = ['e' => $id_empresa, 'hoy_estado' => date('Y-m-d')];
    $donde = '';
    if (in_array($estado, ['abierta', 'cerrada', 'vencida'], true)) {
        $donde = ' AND ' . str_replace(':hoy_estado', ':hoy_filtro', SQL_ESTADO_VACANTE) . ' = :estado';
        $params['hoy_filtro'] = date('Y-m-d');
        $params['estado'] = $estado;
    }
    $orden_sql = $orden === 'antigua' ? 'v.fecha_publicacion ASC, v.id_vacante ASC' : 'v.fecha_publicacion DESC, v.id_vacante DESC';
    return consultar(
        'SELECT v.id_vacante, v.titulo, v.fecha_publicacion, v.fecha_cierre, v.estatus, v.num_plazas, a.nombre AS area,
                ' . SQL_ESTADO_VACANTE . ' AS estado,
                (SELECT COUNT(*) FROM postulacion p WHERE p.id_vacante = v.id_vacante) AS postulantes,
                (SELECT COUNT(*) FROM postulacion p WHERE p.id_vacante = v.id_vacante AND p.estatus = \'enviada\') AS nuevas
           FROM vacante v
           JOIN area_trabajo a ON a.id_area = v.id_area
          WHERE v.id_empresa = :e' . $donde . '
          ORDER BY ' . $orden_sql,
        $params
    );
}

/** Una vacante, solo si pertenece a la empresa. */
function vacante_de_empresa(int $id_vacante, int $id_empresa): ?array
{
    return consultar_uno(
        'SELECT v.*, a.nombre AS area, ' . SQL_ESTADO_VACANTE . ' AS estado,
                (SELECT COUNT(*) FROM vacante_habilidad t WHERE t.id_vacante = v.id_vacante) AS total_habilidades
           FROM vacante v
           JOIN area_trabajo a ON a.id_area = v.id_area
          WHERE v.id_vacante = :v AND v.id_empresa = :e',
        ['v' => $id_vacante, 'e' => $id_empresa, 'hoy_estado' => date('Y-m-d')]
    );
}

/** Postulantes de una vacante con su coincidencia. Filtros: estatus; orden: fecha | coincidencia. */
function postulantes_de_vacante(int $id_vacante, string $estatus = '', string $orden = 'fecha'): array
{
    $params = ['v' => $id_vacante, 'v2' => $id_vacante];
    $donde = '';
    if ($estatus !== '' && in_array($estatus, ESTATUS_POSTULACION, true)) {
        $donde = ' AND p.estatus = :estatus';
        $params['estatus'] = $estatus;
    }
    $orden_sql = $orden === 'coincidencia'
        ? 'coincidencias DESC, p.fecha_postulacion DESC'
        : 'p.fecha_postulacion DESC';
    return consultar(
        'SELECT p.id_postulacion, p.fecha_postulacion, p.estatus, p.mensaje,
                al.id_alumno, al.boleta, al.nombre, al.apellido_paterno, al.apellido_materno, al.telefono,
                al.situacion, al.semestre_actual, al.resumen_perfil, al.ruta_cv, u.correo,
                (SELECT COUNT(*) FROM vacante_habilidad vh
                   JOIN alumno_habilidad ah ON ah.id_habilidad = vh.id_habilidad AND ah.id_alumno = al.id_alumno
                  WHERE vh.id_vacante = :v2) AS coincidencias
           FROM postulacion p
           JOIN alumno al ON al.id_alumno = p.id_alumno
           JOIN usuario u ON u.id_usuario = al.id_usuario
          WHERE p.id_vacante = :v' . $donde . '
          ORDER BY ' . $orden_sql,
        $params
    );
}

/** Nombres de las habilidades de la vacante que tiene cada alumno: id_alumno => [nombres]. */
function habilidades_coincidentes_por_alumno(int $id_vacante, array $ids_alumnos): array
{
    if ($ids_alumnos === []) {
        return [];
    }
    $marcas = [];
    $params = ['v' => $id_vacante];
    foreach (array_values($ids_alumnos) as $i => $id) {
        $marcas[] = ':a' . $i;
        $params['a' . $i] = (int) $id;
    }
    $filas = consultar(
        'SELECT ah.id_alumno, h.nombre
           FROM alumno_habilidad ah
           JOIN vacante_habilidad vh ON vh.id_habilidad = ah.id_habilidad AND vh.id_vacante = :v
           JOIN habilidad h ON h.id_habilidad = ah.id_habilidad
          WHERE ah.id_alumno IN (' . implode(',', $marcas) . ')
          ORDER BY h.nombre',
        $params
    );
    $mapa = [];
    foreach ($filas as $f) {
        $mapa[(int) $f['id_alumno']][] = $f['nombre'];
    }
    return $mapa;
}

/** Cifras del panel de la empresa. */
function resumen_empresa(int $id_empresa): array
{
    $hoy = date('Y-m-d');
    $fila = consultar_uno(
        "SELECT
            COALESCE(SUM(v.estatus = 'abierta' AND v.fecha_cierre >= :hoy1), 0) AS abiertas,
            COALESCE(SUM(v.estatus = 'cerrada'), 0) AS cerradas,
            COALESCE(SUM(v.estatus = 'abierta' AND v.fecha_cierre < :hoy2), 0) AS vencidas,
            COUNT(*) AS total
           FROM vacante v WHERE v.id_empresa = :e",
        ['hoy1' => $hoy, 'hoy2' => $hoy, 'e' => $id_empresa]
    ) ?? [];
    $fila['postulaciones'] = (int) consultar_valor(
        'SELECT COUNT(*) FROM postulacion p JOIN vacante v ON v.id_vacante = p.id_vacante WHERE v.id_empresa = :e',
        ['e' => $id_empresa]
    );
    $fila['nuevas'] = (int) consultar_valor(
        "SELECT COUNT(*) FROM postulacion p JOIN vacante v ON v.id_vacante = p.id_vacante WHERE v.id_empresa = :e AND p.estatus = 'enviada'",
        ['e' => $id_empresa]
    );
    return array_map('intval', $fila);
}

/** Postulaciones más recientes de la empresa (panel). */
function ultimas_postulaciones_empresa(int $id_empresa, int $limite = 5): array
{
    $limite = (int) $limite;
    return consultar(
        "SELECT p.id_postulacion, p.fecha_postulacion, p.estatus, v.id_vacante, v.titulo,
                al.nombre, al.apellido_paterno
           FROM postulacion p
           JOIN vacante v ON v.id_vacante = p.id_vacante
           JOIN alumno al ON al.id_alumno = p.id_alumno
          WHERE v.id_empresa = :e
          ORDER BY p.fecha_postulacion DESC
          LIMIT {$limite}",
        ['e' => $id_empresa]
    );
}

<?php
/**
 * Listas que se usan en varias pantallas: carreras, áreas, habilidades y
 * las opciones cerradas (ENUM) de la base de datos.
 */
declare(strict_types=1);

const SITUACIONES          = ['Estudiante', 'Egresado', 'Titulado'];
const TIPOS_CONTRATO       = ['Tiempo completo', 'Medio tiempo', 'Por proyecto', 'Honorarios', 'Prácticas profesionales'];
const MODALIDADES          = ['Presencial', 'Híbrido', 'Remoto'];
const ESTATUS_POSTULACION  = ['enviada', 'vista', 'en proceso', 'aceptada', 'rechazada'];

const ALCALDIAS_CDMX = [
    'Álvaro Obregón', 'Azcapotzalco', 'Benito Juárez', 'Coyoacán', 'Cuajimalpa de Morelos',
    'Cuauhtémoc', 'Gustavo A. Madero', 'Iztacalco', 'Iztapalapa', 'La Magdalena Contreras',
    'Miguel Hidalgo', 'Milpa Alta', 'Tláhuac', 'Tlalpan', 'Venustiano Carranza', 'Xochimilco',
];

/** Convierte una lista simple en  valor => valor  para los <select>. */
function opciones_simples(array $lista): array
{
    return array_combine($lista, $lista);
}

/** Carreras disponibles para registro y vacantes: id => nombre. */
function carreras_activas(): array
{
    $mapa = [];
    foreach (consultar('SELECT id_carrera, nombre FROM carrera WHERE activa = 1 ORDER BY nombre') as $f) {
        $mapa[(int) $f['id_carrera']] = $f['nombre'];
    }
    return $mapa;
}

/** Áreas de trabajo: id => nombre. */
function areas_trabajo(): array
{
    $mapa = [];
    foreach (consultar('SELECT id_area, nombre FROM area_trabajo ORDER BY nombre') as $f) {
        $mapa[(int) $f['id_area']] = $f['nombre'];
    }
    return $mapa;
}

/** Todas las habilidades: id => ['nombre', 'tipo', 'grupo']. */
function habilidades_todas(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $filas = consultar(
            "SELECT id_habilidad, nombre, tipo, COALESCE(grupo, 'General') AS grupo
               FROM habilidad
              ORDER BY FIELD(COALESCE(grupo, 'General'), 'Clínica', 'Educativa', 'Organizacional', 'General'), nombre"
        );
        foreach ($filas as $f) {
            $cache[(int) $f['id_habilidad']] = ['nombre' => $f['nombre'], 'tipo' => $f['tipo'], 'grupo' => $f['grupo']];
        }
    }
    return $cache;
}

/** Habilidades agrupadas para casillas: grupo => [ id => ['nombre', 'nota'] ]. */
function habilidades_agrupadas(): array
{
    $grupos = [];
    foreach (habilidades_todas() as $id => $h) {
        $grupos[$h['grupo']][$id] = ['nombre' => $h['nombre'], 'nota' => $h['tipo'] === 'Técnica' ? '' : $h['tipo']];
    }
    return $grupos;
}

/** Carreras agrupadas para casillas (un solo grupo sin título). */
function carreras_para_casillas(): array
{
    $items = [];
    foreach (carreras_activas() as $id => $nombre) {
        $items[$id] = ['nombre' => $nombre, 'nota' => ''];
    }
    return ['' => $items];
}

/** Alcaldías o municipios que ya aparecen en vacantes abiertas (para el filtro). */
function alcaldias_con_vacantes(): array
{
    $lista = [];
    foreach (consultar("SELECT DISTINCT alcaldia FROM vacante WHERE alcaldia IS NOT NULL AND alcaldia <> '' ORDER BY alcaldia") as $f) {
        $lista[$f['alcaldia']] = $f['alcaldia'];
    }
    return $lista;
}

/** <datalist> con las alcaldías de la CDMX como sugerencias (no limita lo que se escribe). */
function datalist_alcaldias(string $id = 'lista-alcaldias'): void
{
    echo '<datalist id="' . e($id) . '">';
    foreach (ALCALDIAS_CDMX as $a) {
        echo '<option value="' . e($a) . '"></option>';
    }
    echo '</datalist>';
}

/** La escuela (hoy solo CICS-UST). */
function escuela_principal(): ?array
{
    return consultar_uno('SELECT * FROM escuela ORDER BY id_escuela LIMIT 1');
}

/** Clase de color para la insignia de un estatus de postulación. */
function clase_estatus(string $estatus): string
{
    return match ($estatus) {
        'aceptada'   => 'insignia--exito',
        'rechazada'  => 'insignia--error',
        'en proceso' => 'insignia--info',
        'vista'      => 'insignia--neutra',
        default      => 'insignia--pendiente',
    };
}

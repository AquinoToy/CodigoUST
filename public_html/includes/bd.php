<?php
/**
 * Conexión a MariaDB con PDO y atajos para consultar.
 * Todas las consultas usan parámetros (nunca se concatena lo que escribe el usuario).
 */
declare(strict_types=1);

/** Conexión única (se abre la primera vez que se necesita). */
function bd(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        (string) config('bd.host', 'localhost'),
        (int) config('bd.puerto', 3306),
        (string) config('bd.nombre', '')
    );

    try {
        $pdo = new PDO($dsn, (string) config('bd.usuario', ''), (string) config('bd.contrasena', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $ex) {
        error_log('CodigoUST: no se pudo conectar a la base de datos: ' . $ex->getMessage());
        error_pagina(
            'No pudimos conectar con la base de datos',
            'El sitio no puede mostrar información en este momento. Intenta de nuevo en unos minutos.',
            config('depuracion', false) ? $ex->getMessage() : null
        );
    }
    return $pdo;
}

/** Ejecuta una consulta y devuelve todas las filas. */
function consultar(string $sql, array $parametros = []): array
{
    $sentencia = bd()->prepare($sql);
    $sentencia->execute($parametros);
    return $sentencia->fetchAll();
}

/** Ejecuta una consulta y devuelve la primera fila (o null). */
function consultar_uno(string $sql, array $parametros = []): ?array
{
    $sentencia = bd()->prepare($sql);
    $sentencia->execute($parametros);
    $fila = $sentencia->fetch();
    return $fila === false ? null : $fila;
}

/** Ejecuta una consulta y devuelve un solo valor (por ejemplo, un COUNT). */
function consultar_valor(string $sql, array $parametros = []): mixed
{
    $sentencia = bd()->prepare($sql);
    $sentencia->execute($parametros);
    $valor = $sentencia->fetchColumn();
    return $valor === false ? null : $valor;
}

/** INSERT / UPDATE / DELETE; devuelve las filas afectadas. */
function ejecutar(string $sql, array $parametros = []): int
{
    $sentencia = bd()->prepare($sql);
    $sentencia->execute($parametros);
    return $sentencia->rowCount();
}

/** Escapa % y _ para usar texto del usuario dentro de un LIKE. */
function like_seguro(string $texto): string
{
    return '%' . addcslashes($texto, '%_\\') . '%';
}

/** Página de error general (sin detalles técnicos salvo en modo depuración). */
function error_pagina(string $titulo, string $texto, ?string $detalle = null): never
{
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . e($titulo) . '</title></head>'
       . '<body style="font-family:system-ui,sans-serif;max-width:40rem;margin:3rem auto;padding:0 1rem;line-height:1.5;color:#315567;background:#f7f7f7">'
       . '<h1>' . e($titulo) . '</h1><p>' . e($texto) . '</p>';
    if ($detalle !== null) {
        echo '<pre style="background:#e6e6e6;padding:1rem;white-space:pre-wrap">' . e($detalle) . '</pre>';
    }
    echo '</body></html>';
    exit;
}

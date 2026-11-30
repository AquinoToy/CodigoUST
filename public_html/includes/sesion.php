<?php
/**
 * Sesión, inicio de sesión, roles (alumno / empresa) y recuperación de contraseña.
 */
declare(strict_types=1);

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('codigoust');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_url() === '' ? '/' : base_url() . '/',
        'secure'   => es_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Datos mínimos del usuario con sesión, o null si es visitante. */
function usuario_actual(): ?array
{
    if (empty($_SESSION['id_usuario'])) {
        return null;
    }
    return [
        'id_usuario' => (int) $_SESSION['id_usuario'],
        'rol'        => (string) $_SESSION['rol'],
        'nombre'     => (string) ($_SESSION['nombre'] ?? ''),
    ];
}

/** Perfil del alumno con sesión (una consulta por petición). */
function alumno_actual(): ?array
{
    static $alumno = false;
    $u = usuario_actual();
    if ($u === null || $u['rol'] !== 'alumno') {
        return null;
    }
    if ($alumno === false) {
        $alumno = consultar_uno(
            'SELECT a.*, c.nombre AS carrera, u.correo
               FROM alumno a
               JOIN carrera c ON c.id_carrera = a.id_carrera
               JOIN usuario u ON u.id_usuario = a.id_usuario
              WHERE a.id_usuario = :u',
            ['u' => $u['id_usuario']]
        );
    }
    return $alumno;
}

/** Perfil de la empresa con sesión (una consulta por petición). */
function empresa_actual(): ?array
{
    static $empresa = false;
    $u = usuario_actual();
    if ($u === null || $u['rol'] !== 'empresa') {
        return null;
    }
    if ($empresa === false) {
        $empresa = consultar_uno(
            'SELECT e.*, u.correo
               FROM empresa e
               JOIN usuario u ON u.id_usuario = e.id_usuario
              WHERE e.id_usuario = :u',
            ['u' => $u['id_usuario']]
        );
    }
    return $empresa;
}

/**
 * Protege una página: exige sesión y el rol indicado.
 * Visitante → inicio de sesión (y regresa a la página que pidió).
 * Otro rol  → su propio panel, con un aviso.
 */
function requerir_rol(string $rol): array
{
    $u = usuario_actual();
    if ($u === null) {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['siguiente'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        mensaje('info', 'Inicia sesión para continuar.');
        redirigir('publico/login.php');
    }
    if ($u['rol'] !== $rol) {
        mensaje('aviso', $rol === 'alumno'
            ? 'Esa sección es solo para alumnos. Aquí tienes tu panel de empresa.'
            : 'Esa sección es solo para empresas. Aquí tienes tu panel de alumno.');
        redirigir($u['rol'] . '/panel.php');
    }
    // Si el perfil no existe (cuenta incompleta), se cierra la sesión.
    $perfil = $rol === 'alumno' ? alumno_actual() : empresa_actual();
    if ($perfil === null) {
        cerrar_sesion();
        iniciar_sesion();
        mensaje('error', 'No encontramos el perfil de tu cuenta. Vuelve a iniciar sesión o regístrate.');
        redirigir('publico/login.php');
    }
    return $perfil;
}

/** Si ya hay sesión, manda al panel (para login y registros). */
function redirigir_si_hay_sesion(): void
{
    $u = usuario_actual();
    if ($u !== null) {
        redirigir($u['rol'] . '/panel.php');
    }
}

/** Valida correo y contraseña. Devuelve el usuario o null. */
function autenticar(string $correo, string $contrasena): ?array
{
    $usuario = consultar_uno('SELECT * FROM usuario WHERE correo = :c', ['c' => $correo]);
    if ($usuario === null) {
        // Se compara contra un hash falso para no revelar por el tiempo si el correo existe.
        password_verify($contrasena, '$2y$10$.8susB2MZaJ0sIOkbmDkUu8HlWo0iBtqUpA4uhl8nEoTScenZj8su');
        return null;
    }
    if (!password_verify($contrasena, $usuario['contrasena_hash'])) {
        return null;
    }
    if (password_needs_rehash($usuario['contrasena_hash'], PASSWORD_DEFAULT)) {
        ejecutar('UPDATE usuario SET contrasena_hash = :h WHERE id_usuario = :i', [
            'h' => password_hash($contrasena, PASSWORD_DEFAULT),
            'i' => $usuario['id_usuario'],
        ]);
    }
    return $usuario;
}

/** Abre la sesión del usuario ya autenticado. */
function abrir_sesion_usuario(array $usuario): void
{
    session_regenerate_id(true);
    if ($usuario['rol'] === 'alumno') {
        $nombre = (string) consultar_valor('SELECT nombre FROM alumno WHERE id_usuario = :i', ['i' => $usuario['id_usuario']]);
    } else {
        $nombre = (string) consultar_valor('SELECT nombre_comercial FROM empresa WHERE id_usuario = :i', ['i' => $usuario['id_usuario']]);
    }
    $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
    $_SESSION['rol']        = $usuario['rol'];
    $_SESSION['nombre']     = $nombre;
    ejecutar('UPDATE usuario SET ultimo_acceso = NOW() WHERE id_usuario = :i', ['i' => $usuario['id_usuario']]);
}

function cerrar_sesion(): void
{
    // Se vacía la sesión y se cambia su identificador: así queda una sesión limpia
    // (de visitante) donde se puede mostrar el aviso «Cerraste sesión».
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

// ---------------------------------------------------------------------
// Recuperación de contraseña sin tabla extra: el enlace lleva un token
// firmado (HMAC) con el usuario, la hora de vencimiento y el hash actual
// de la contraseña. Al cambiar la contraseña, el enlace deja de servir.
// ---------------------------------------------------------------------

function token_recuperacion(array $usuario, int $minutos = 60): string
{
    $vence = time() + $minutos * 60;
    $carga = $usuario['id_usuario'] . '.' . $vence;
    $firma = hash_hmac('sha256', $carga . '.' . $usuario['contrasena_hash'], (string) config('clave_secreta', ''));
    return $carga . '.' . $firma;
}

/** Devuelve el usuario si el token es válido y no ha vencido; si no, null. */
function usuario_por_token(string $token): ?array
{
    $partes = explode('.', $token);
    if (count($partes) !== 3 || !ctype_digit($partes[0]) || !ctype_digit($partes[1])) {
        return null;
    }
    if ((int) $partes[1] < time()) {
        return null;
    }
    $usuario = consultar_uno('SELECT * FROM usuario WHERE id_usuario = :i', ['i' => (int) $partes[0]]);
    if ($usuario === null) {
        return null;
    }
    $esperada = hash_hmac(
        'sha256',
        $partes[0] . '.' . $partes[1] . '.' . $usuario['contrasena_hash'],
        (string) config('clave_secreta', '')
    );
    return hash_equals($esperada, $partes[2]) ? $usuario : null;
}

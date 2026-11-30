<?php
/**
 * CodigoUST · Configuración de ejemplo.
 *
 * 1. Copia este archivo como  datos/config.php
 * 2. Llena los datos de tu base de datos y cambia la clave secreta.
 *
 * datos/config.php está en el .gitignore: NUNCA lo subas a GitHub.
 * En el servidor la carpeta datos/ queda junto a public_html/, fuera de la
 * parte pública del sitio.
 */
return [
    // Conexión a MariaDB
    'bd' => [
        'host'       => 'localhost',
        'puerto'     => 3306,
        'nombre'     => 'codigoust',
        'usuario'    => 'USUARIO_DE_LA_BASE',
        'contrasena' => 'CONTRASENA_DE_LA_BASE',
    ],

    'sitio' => [
        'nombre'            => 'CodigoUST',
        // Déjalo en null para que el sitio detecte solo su carpeta.
        // Si el sitio vive en una subcarpeta y los enlaces fallan, escribe
        // la ruta, por ejemplo '/~equipo4cv3' (sin diagonal al final).
        'url_base'          => null,
        'correo_contacto'   => 'contacto@ejemplo.mx',
        'correo_remitente'  => 'no-responder@ejemplo.mx',
    ],

    // Cadena larga y aleatoria; firma los enlaces de recuperación de
    // contraseña. Genera una con:  php -r "echo bin2hex(random_bytes(32));"
    'clave_secreta' => 'CAMBIA-ESTA-CLAVE-POR-UNA-CADENA-LARGA-Y-ALEATORIA',

    // true  = envía el correo de recuperación con mail() del servidor.
    // false = modo demostración: el enlace de recuperación aparece en la
    //         pantalla (útil mientras el servidor no tenga correo).
    'enviar_correo' => false,

    // true muestra detalles técnicos de los errores. En producción: false.
    'depuracion' => false,

    'zona_horaria' => 'America/Mexico_City',
];

# CodigoUST · Bolsa de trabajo del CICS-UST

Sitio web que conecta a alumnos de **Psicología** del CICS-UST (IPN) con vacantes de empresas e
instituciones. El alumno marca las habilidades que ya tiene; el sitio le muestra solo las vacantes de su
carrera donde coincide en al menos una, ordenadas de más a menos coincidencias.

Proyecto de la materia **Tecnologías para desarrollo de aplicaciones web** · ESCOM-IPN · grupo 4CV3
Profesor: Soto Ramos Manuel Alejandro

**Equipo:** Angeles Rodriguez Cesar David · Molina Vasquez Rosa Isela · Pérez Vicente Melanie Ashley · Salinas Aquino Omar Ivan

## Estado de la entrega

Segunda entrega: *funcionalidad básica completa*.

| Requisito | Dónde está |
|---|---|
| Interfaz de usuario codificada (HTML y CSS) | `public_html/` (16 pantallas) y `public_html/estilos/` |
| Modelo de datos y esquemas | `datos/schema.sql` (13 tablas) y `datos/seed.sql` |
| Modelos de búsqueda definidos | `public_html/includes/busquedas.php` (B1, B2, B3) |
| Conexión con la base de datos | `public_html/includes/bd.php` (PDO) |

## Tecnologías

HTML5 · CSS3 (grid, flexbox, variables CSS) · PHP 8 (PDO) · MariaDB. Sin frameworks y **sin JavaScript** (todavía
no se ve en clase). Las validaciones se hacen en el servidor.

## Estructura de carpetas

```
codigoust/
├── README.md
├── .gitignore
├── datos/                      ← FUERA de la parte pública
│   ├── config.example.php      ← plantilla; se copia a config.php
│   ├── config.php              ← (no se sube a GitHub) credenciales reales
│   ├── schema.sql              ← crea las 13 tablas
│   ├── seed.sql                ← escuela, carrera, áreas y habilidades
│   ├── seed_demo.sql           ← cuentas, empresas y vacantes de ejemplo
│   ├── reiniciar.sql           ← borra las tablas (solo desarrollo)
│   └── privado/cv/             ← currículums PDF (solo se entregan vía PHP)
└── public_html/                ← lo que ve el navegador
    ├── index.php               ← P1 inicio
    ├── publico/                ← login, registros, recuperar contraseña, términos
    ├── alumno/                 ← panel, perfil y habilidades, vacantes, detalle, coincidencia, postulaciones
    ├── empresa/                ← panel, perfil, vacantes, formulario de vacante, postulantes
    ├── includes/               ← funciones PHP reutilizables (bd, sesión, validación, formularios…)
    ├── estilos/                ← variables, base, componentes y páginas (CSS)
    ├── imagenes/
    └── subidas/                ← logos y fotos que suben las empresas
```

## Instalación

Requisitos: Apache, PHP 8.x con las extensiones `pdo_mysql` y `mbstring`, y MariaDB.

1. **Copiar** el contenido de `public_html/` a tu `public_html` del servidor y `datos/` junto a él
   (en tu carpeta personal, **no** dentro de `public_html`).
2. **Configurar** la conexión:
   ```bash
   cd ~/datos
   cp config.example.php config.php
   nano config.php        # nombre de la base, usuario, contraseña, clave_secreta
   ```
   La contraseña de la base solo vive en `config.php`, que `.gitignore` excluye.
3. **Crear las tablas y datos** (el script no crea la base; se usa la que te asignen):
   ```bash
   mariadb -u USUARIO -p NOMBRE_BD < ~/datos/schema.sql
   mariadb -u USUARIO -p NOMBRE_BD < ~/datos/seed.sql
   mariadb -u USUARIO -p NOMBRE_BD < ~/datos/seed_demo.sql   # opcional: datos de ejemplo
   ```
4. **Permisos** de escritura para las carpetas de subida:
   ```bash
   chmod 775 ~/public_html/subidas/logos ~/public_html/subidas/fotos ~/datos/privado/cv
   ```
   Si el servidor lo requiere, ajusta el grupo (por ejemplo `chgrp www-data …`).
5. Abre el sitio en el navegador. Si ves un error 500, borra `public_html/.htaccess` (algunos
   servidores no permiten esas opciones).

Para probar en tu computadora: `CODIGOUST_CONFIG=/ruta/config.php php -S 127.0.0.1:8080 -t public_html`.

### Configuración (`datos/config.php`)

- `bd`: host, puerto, nombre, usuario y contraseña.
- `sitio.url_base`: déjalo en `null`; se detecta solo (también funciona en `~usuario/`).
- `enviar_correo`: en `false` el sitio muestra el enlace de recuperación en pantalla (modo demostración).
  Ponlo en `true` solo si el servidor puede enviar correo.
- `depuracion`: `true` muestra detalles de errores; déjalo en `false` en producción.

## Cuentas de ejemplo (`seed_demo.sql`)

Contraseña de todas: **Demo1234**

- Alumnos: `alumno1@ejemplo.mx` … `alumno6@ejemplo.mx` (el 6 aún no marca habilidades)
- Empresas: `empresa1@ejemplo.mx` … `empresa9@ejemplo.mx`

Las empresas y vacantes de ejemplo son ficticias. **No cargues `seed_demo.sql` en la versión final publicada.**

## Pantallas

| Clave | Pantalla | Archivo |
|---|---|---|
| P1 | Inicio | `index.php` |
| P2 | Iniciar sesión | `publico/login.php` |
| P3 | Registro de alumno | `publico/registro_alumno.php` |
| P4 | Registro de empresa | `publico/registro_empresa.php` |
| P5 | Recuperar contraseña | `publico/recuperar.php` (+ `restablecer.php`) |
| A1 | Panel del alumno | `alumno/panel.php` |
| A2 | Perfil y habilidades | `alumno/perfil.php` |
| A3 | Vacantes (filtros) | `alumno/vacantes.php` |
| A4 | Detalle de vacante | `alumno/vacante.php` |
| A5 | Coincidencia y postularme | `alumno/coincidencia.php` |
| A6 | Mis postulaciones | `alumno/postulaciones.php` |
| E1 | Panel de la empresa | `empresa/panel.php` |
| E2 | Perfil de la empresa | `empresa/perfil.php` |
| E3 | Nueva / editar vacante | `empresa/vacante_form.php` |
| E4 | Mis vacantes | `empresa/vacantes.php` |
| E5 | Postulantes | `empresa/postulantes.php` |

Pantallas de apoyo no incluidas en los bocetos: restablecer contraseña, cerrar vacante (confirmación),
términos y privacidad, y la descarga protegida de currículums.

## Reglas de negocio

- **R1** El alumno solo ve vacantes dirigidas a su carrera.
- **R2** Una vacante se muestra solo si coincide en al menos una habilidad.
- **R3** Una vacante puede dirigirse a varias carreras.
- **R4** Las habilidades salen de una lista cerrada de opción múltiple; las herramientas son texto libre y no entran en el cálculo.
- **R5** Las vacantes tienen fecha de publicación y cierre; las cerradas o vencidas dejan de mostrarse a los alumnos.

## Modelos de búsqueda

- **B1 · Recomendadas** (automática): `vacante` ∩ carrera del alumno ∩ vigentes, con `INNER JOIN` a las
  habilidades del alumno. `COUNT(*)` da las coincidencias; orden: más coincidencias, luego más reciente.
  Porcentaje = coincidencias / habilidades que pide la vacante.
- **B2 · Filtros del alumno:** palabra clave, área, habilidad, sueldo mínimo y máximo, modalidad, tipo de
  contrato, alcaldía y orden. Se combinan sobre B1 y se paginan (8 por página).
- **B3 · Empresa:** sus vacantes por estado (abierta, cerrada, vencida) y orden; sus postulantes por estatus y orden
  (fecha o coincidencia).

Todas las consultas usan sentencias preparadas.

## Usabilidad (heurísticas de Nielsen)

- **Visibilidad del estado:** avisos tras cada acción, conteo de resultados, filtros aplicados, estatus con color y texto.
- **Lenguaje del usuario:** textos en español sencillo, sin términos técnicos.
- **Control y libertad:** botones «Cancelar», migas de pan, confirmación antes de cerrar una vacante.
- **Consistencia:** un solo sistema de diseño (colores, botones, formularios) en todas las pantallas.
- **Prevención de errores:** listas cerradas, ejemplos y ayuda bajo cada campo, token CSRF.
- **Reconocer antes que recordar:** menú con ícono y texto, campos con etiqueta visible.
- **Ayuda ante errores (petición del profesor):** los formularios indican qué campos son obligatorios
  (`*` y «(obligatorio)» / «(opcional)») y, al fallar, muestran un **resumen con enlaces a cada campo** y el
  **mensaje junto al campo** diciendo qué falló y cómo corregirlo. Los datos escritos se conservan (excepto contraseñas).
- **Ayuda y documentación:** bloques «¿Cómo funciona?» desplegables.
- **Accesibilidad:** enlace «Saltar al contenido», foco visible, `aria` en alertas, diseño responsivo.

Los formularios usan `novalidate` a propósito: así el navegador no reemplaza los mensajes en español del
servidor. Los atributos HTML5 (`type`, `required`, `maxlength`) se conservan para teclados móviles y lectores de pantalla.

## Seguridad

Contraseñas con `password_hash`, sesiones con cookie `HttpOnly` y `SameSite`, CSRF en todos los POST, salida escapada,
consultas preparadas, subidas validadas por contenido (imágenes con `getimagesize`, PDF por firma), currículums fuera de
la parte pública, `.htaccess` que impide ejecutar PHP en `subidas/` y abrir `includes/`.

## Pendiente para la tercera entrega

Algoritmo de coincidencia afinado, aplicación de búsqueda con al menos tres criterios, documentación final y
publicación (plataforma de la escuela y dominio propio). Posible importación opcional desde XML.

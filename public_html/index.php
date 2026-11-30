<?php
/**
 * P1 · Inicio
 * Presenta el sitio y lleva a iniciar sesión (P2) o a registrarse (P3, P4).
 */
declare(strict_types=1);
require __DIR__ . '/includes/inicio.php';

abrir_pagina('Inicio', 'publico', 'inicio');
?>
<section class="hero">
  <div class="contenedor">
    <div class="hero__intro">
      <h1>Encuentra tu primera oportunidad, o al psicólogo que tu equipo necesita</h1>
      <p>Bienvenida y bienvenido a CodigoUST, la bolsa de trabajo del CICS-UST. Conectamos a las y los alumnos de Psicología con vacantes reales, según las habilidades que ya tienen.</p>
    </div>

    <div class="roles">
      <article class="tarjeta rol">
        <div class="rombo rombo--grande"><?= icono('birrete', 64) ?></div>
        <h2>Alumno</h2>
        <p>Marca tus habilidades y revisa qué tanto coincides con cada vacante de tu carrera.</p>
        <div class="acciones">
          <a class="boton boton--primario" href="<?= e(url('publico/registro_alumno.php')) ?>">Crear mi cuenta</a>
          <a class="boton boton--secundario" href="<?= e(url('publico/login.php')) ?>">Ya tengo cuenta</a>
        </div>
      </article>

      <article class="tarjeta rol">
        <div class="rombo rombo--grande"><?= icono('edificio', 64) ?></div>
        <h2>Empresa</h2>
        <p>Publica vacantes con sueldo, condiciones y habilidades, y consulta quién se postula.</p>
        <div class="acciones">
          <a class="boton boton--primario" href="<?= e(url('publico/registro_empresa.php')) ?>">Registrar mi empresa</a>
          <a class="boton boton--secundario" href="<?= e(url('publico/login.php')) ?>">Ya tengo cuenta</a>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="seccion" aria-labelledby="como-funciona">
  <div class="contenedor">
    <h2 id="como-funciona">¿Cómo funciona?</h2>
    <ol class="pasos">
      <li><strong>Te registras</strong> como alumno o como empresa; es gratis y toma unos minutos.</li>
      <li><strong>Las empresas publican</strong> vacantes y eligen las habilidades que piden de una lista cerrada.</li>
      <li><strong>Los alumnos marcan</strong> solo las habilidades que ya tienen.</li>
      <li><strong>El sitio compara</strong> ambas listas y muestra las vacantes de tu carrera donde coincides, de la mejor a la menor coincidencia.</li>
    </ol>
  </div>
</section>

<section class="seccion seccion--alt" id="mision" aria-labelledby="titulo-mision">
  <div class="contenedor seccion__rejilla">
    <div>
      <h2 id="titulo-mision">Misión</h2>
      <p>Crear soluciones de software que conecten a las personas con la información y las oportunidades que necesitan, con especial atención a los sectores educativo y de salud, mediante un desarrollo ordenado, transparente y de calidad.</p>
    </div>
    <div id="vision">
      <h2>Visión</h2>
      <p>Ser una empresa desarrolladora de software reconocida en México por la calidad, la claridad y la confiabilidad de sus sistemas, y por construir relaciones de largo plazo con sus clientes.</p>
    </div>
  </div>
</section>

<section class="seccion" id="contacto" aria-labelledby="titulo-contacto">
  <div class="contenedor seccion__rejilla">
    <div>
      <h2 id="titulo-contacto">Contacto</h2>
      <ul class="contacto-lista">
        <li><?= icono('sobre', 22) ?> <span>Correo del proyecto:
          <a href="mailto:<?= e((string) config('sitio.correo_contacto', '')) ?>"><?= e((string) config('sitio.correo_contacto', '')) ?></a></span></li>
        <li><?= icono('pin', 22) ?> <span>Centro Interdisciplinario de Ciencias de la Salud, Unidad Santo Tomás (IPN)<br>
          Av. de los Maestros s/n, Col. Santo Tomás, Miguel Hidalgo, Ciudad de México</span></li>
      </ul>
    </div>
    <div>
      <h2>¿Primera vez aquí?</h2>
      <p>Por ahora el sitio funciona para la carrera de <strong>Psicología</strong>. El sistema está preparado para sumar otras carreras de la unidad.</p>
    </div>
  </div>
</section>
<?php
cerrar_pagina();

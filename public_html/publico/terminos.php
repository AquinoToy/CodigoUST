<?php
/**
 * Términos y condiciones y aviso de privacidad (versión del proyecto escolar).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

abrir_pagina('Términos y privacidad', 'publico');
?>
<div class="contenedor texto-largo">
  <h1>Términos y condiciones, y privacidad</h1>
  <p><strong>Importante:</strong> CodigoUST es un proyecto escolar de la materia Tecnologías para desarrollo de aplicaciones web (ESCOM-IPN). Estos textos describen cómo funciona el sitio durante el curso; no sustituyen un aviso de privacidad oficial.</p>

  <h2>Qué es el sitio</h2>
  <p>Una bolsa de trabajo que muestra a las y los alumnos de Psicología del CICS-UST las vacantes publicadas por empresas, ordenadas según las habilidades que cada alumno marca.</p>

  <h2>Qué datos guardamos</h2>
  <ul>
    <li><strong>Alumnos:</strong> nombre, boleta, carrera, situación académica, correo, teléfono (opcional), resumen, habilidades y, si lo subes, tu currículum en PDF.</li>
    <li><strong>Empresas:</strong> razón social, RFC, datos de contacto, dirección, logo y foto (opcionales) y las vacantes que publican.</li>
    <li>Las contraseñas se guardan cifradas; nadie, incluido el equipo, puede leerlas.</li>
  </ul>

  <h2>Quién ve tus datos</h2>
  <p>Las empresas solo ven tus datos de contacto, tu perfil, tus habilidades y tu currículum cuando te postulas a una de sus vacantes. Los alumnos ven los datos públicos de la empresa y de sus vacantes.</p>

  <h2>Tus responsabilidades</h2>
  <ul>
    <li>Dar información verdadera.</li>
    <li>Las empresas se comprometen a publicar solo ofertas reales y a tratar los datos de los postulantes únicamente para el proceso de contratación.</li>
    <li>El sitio no garantiza que una postulación se convierta en una contratación.</li>
  </ul>

  <p><a class="boton boton--secundario" href="<?= e(url('index.php')) ?>">Volver al inicio</a></p>
</div>
<?php
cerrar_pagina();

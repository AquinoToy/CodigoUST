<?php
/**
 * Entrega al alumno su propio currículum (PDF guardado fuera de la parte pública).
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$alumno = requerir_rol('alumno');
enviar_cv($alumno['ruta_cv'], 'mi-curriculum.pdf');

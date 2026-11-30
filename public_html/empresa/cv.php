<?php
/**
 * Entrega a la empresa el currículum de un alumno, solo si ese alumno se postuló
 * a una vacante de esta empresa.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/inicio.php';

$empresa = requerir_rol('empresa');
$id_post = ctype_digit(consulta('p')) ? (int) consulta('p') : 0;
$fila = $id_post > 0 ? consultar_uno(
    'SELECT al.ruta_cv, al.boleta
       FROM postulacion p
       JOIN vacante v ON v.id_vacante = p.id_vacante
       JOIN alumno al ON al.id_alumno = p.id_alumno
      WHERE p.id_postulacion = :p AND v.id_empresa = :e',
    ['p' => $id_post, 'e' => (int) $empresa['id_empresa']]
) : null;

if ($fila === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'No tienes acceso a ese currículum.';
    exit;
}
enviar_cv($fila['ruta_cv'], 'cv-' . $fila['boleta'] . '.pdf');

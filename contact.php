<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
    exit;
}

$nombre  = trim($_POST['nombre']  ?? '');
$contacto = trim($_POST['contacto'] ?? ''); // email o teléfono
$mensaje = trim($_POST['mensaje'] ?? '');

if (!$nombre || !$contacto || !$mensaje) {
    echo json_encode(['ok' => false, 'msg' => 'Por favor, rellena todos los campos.']);
    exit;
}

// Sanitización básica
$nombre   = htmlspecialchars($nombre,   ENT_QUOTES, 'UTF-8');
$contacto = htmlspecialchars($contacto, ENT_QUOTES, 'UTF-8');
$mensaje  = htmlspecialchars($mensaje,  ENT_QUOTES, 'UTF-8');

$destino = 'cuidandote.serviciosintegrales@gmail.com';
$asunto  = "Nuevo mensaje web de {$nombre}";
$cuerpo  = "Has recibido un mensaje desde la web de CUIDANDO-T:\n\n";
$cuerpo .= "Nombre: {$nombre}\n";
$cuerpo .= "Contacto (email/teléfono): {$contacto}\n\n";
$cuerpo .= "Mensaje:\n{$mensaje}\n";
$cabeceras = "From: noreply@cuidandote.es\r\nContent-Type: text/plain; charset=UTF-8";

if (mail($destino, $asunto, $cuerpo, $cabeceras)) {
    echo json_encode(['ok' => true, 'msg' => '¡Mensaje enviado! Te contactaremos pronto.']);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al enviar. Por favor, escríbenos directamente al email o teléfono.']);
}

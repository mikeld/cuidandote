<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

function formLog(array $entry): void {
    $dir = __DIR__ . '/admin/form-logs/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return;
    }
    $entry['date'] = date('c');
    $entry['ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
    $entry['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    @file_put_contents(
        $dir . 'formularios-' . date('Y-m') . '.jsonl',
        json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Método no permitido.']);
    exit;
}

$tipo     = trim($_POST['tipo'] ?? 'contacto');
$nombre   = trim($_POST['nombre']  ?? '');
$contacto = trim($_POST['contacto'] ?? ''); // email o teléfono
$interes  = trim($_POST['interes'] ?? '');
$mensaje  = trim($_POST['mensaje'] ?? '');
$web      = trim($_POST['web'] ?? '');
$privacidad = trim($_POST['privacidad'] ?? '');

if ($web !== '') {
    echo json_encode(['ok' => true, 'msg' => 'Solicitud recibida. Gracias.']);
    exit;
}

if (!$nombre || !$contacto || ($tipo !== 'colaborador' && !$mensaje) || ($tipo === 'colaborador' && !$interes)) {
    echo json_encode(['ok' => false, 'msg' => 'Por favor, rellena todos los campos.']);
    exit;
}
if ($tipo === 'colaborador' && $privacidad !== '1') {
    echo json_encode(['ok' => false, 'msg' => 'Por favor, acepta el uso de datos para poder responderte.']);
    exit;
}

// Sanitización básica
$nombre   = htmlspecialchars($nombre,   ENT_QUOTES, 'UTF-8');
$contacto = htmlspecialchars($contacto, ENT_QUOTES, 'UTF-8');
$interes  = htmlspecialchars($interes,  ENT_QUOTES, 'UTF-8');
$mensaje  = htmlspecialchars($mensaje,  ENT_QUOTES, 'UTF-8');

try {
    require_once __DIR__ . '/admin/storage.php';
    $content = readContent();
} catch (Throwable $e) {
    $contentFile = __DIR__ . '/content.json';
    $content = is_file($contentFile) ? json_decode(file_get_contents($contentFile), true) : [];
}
$destino = filter_var($content['contacto']['email_formularios'] ?? '', FILTER_VALIDATE_EMAIL)
    ?: filter_var($content['contacto']['email'] ?? '', FILTER_VALIDATE_EMAIL)
    ?: 'cuidandote.serviciosintegrales@gmail.com';
$esColaborador = $tipo === 'colaborador';
$asunto  = $esColaborador
    ? "Nueva solicitud de colaboración de {$nombre}"
    : "Nuevo mensaje web de {$nombre}";
$cuerpo  = $esColaborador
    ? "Has recibido una solicitud para colaborar con CUIDANDO-T:\n\n"
    : "Has recibido un mensaje desde la web de CUIDANDO-T:\n\n";
$cuerpo .= "Nombre: {$nombre}\n";
$cuerpo .= "Contacto (email/teléfono): {$contacto}\n\n";
$cuerpo .= $esColaborador ? "Interés: {$interes}\n\n" : '';
$cuerpo .= "Mensaje:\n{$mensaje}\n";
$cabeceras = "From: noreply@cuidandote.es\r\nContent-Type: text/plain; charset=UTF-8";
if (filter_var($contacto, FILTER_VALIDATE_EMAIL)) {
    $cabeceras .= "\r\nReply-To: {$contacto}";
}

if (mail($destino, $asunto, $cuerpo, $cabeceras)) {
    formLog([
        'status' => 'mail_ok',
        'tipo' => $tipo,
        'destino' => $destino,
        'asunto' => $asunto,
        'nombre' => $nombre,
        'contacto' => $contacto,
        'interes' => $interes,
        'mensaje' => $mensaje,
        'php_error' => error_get_last(),
    ]);
    echo json_encode(['ok' => true, 'msg' => $esColaborador ? 'Solicitud enviada. Te contactaremos pronto.' : '¡Mensaje enviado! Te contactaremos pronto.']);
} else {
    formLog([
        'status' => 'mail_error',
        'tipo' => $tipo,
        'destino' => $destino,
        'asunto' => $asunto,
        'nombre' => $nombre,
        'contacto' => $contacto,
        'interes' => $interes,
        'mensaje' => $mensaje,
        'php_error' => error_get_last(),
    ]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al enviar. Por favor, escríbenos directamente al email o teléfono.']);
}

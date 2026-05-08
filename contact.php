<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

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

function sendMessage(string $destino, string $asunto, string $cuerpo, string $replyTo = ''): array {
    $smtpConfigFile = __DIR__ . '/admin/smtp-config.php';
    $autoloadFile = __DIR__ . '/vendor/autoload.php';

    if (is_file($smtpConfigFile) && is_file($autoloadFile)) {
        $config = require $smtpConfigFile;
        if (!empty($config['enabled'])) {
            require_once $autoloadFile;

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = (string)($config['host'] ?? 'smtp.gmail.com');
                $mail->SMTPAuth = true;
                $mail->Username = (string)($config['username'] ?? '');
                $mail->Password = (string)($config['password'] ?? '');
                $mail->SMTPSecure = (string)($config['secure'] ?? PHPMailer::ENCRYPTION_STARTTLS);
                $mail->Port = (int)($config['port'] ?? 587);
                $mail->CharSet = 'UTF-8';

                $fromEmail = (string)($config['from_email'] ?? $mail->Username);
                $fromName = (string)($config['from_name'] ?? 'CUIDANDO-T');
                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($destino);
                if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $mail->addReplyTo($replyTo);
                }
                $mail->Subject = $asunto;
                $mail->Body = $cuerpo;
                $mail->AltBody = $cuerpo;

                $mail->send();
                return ['ok' => true, 'transport' => 'smtp', 'error' => null];
            } catch (MailException $e) {
                return ['ok' => false, 'transport' => 'smtp', 'error' => $mail->ErrorInfo ?: $e->getMessage()];
            }
        }
    }

    $cabeceras = "From: noreply@cuidandote.es\r\nContent-Type: text/plain; charset=UTF-8";
    if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $cabeceras .= "\r\nReply-To: {$replyTo}";
    }

    return [
        'ok' => mail($destino, $asunto, $cuerpo, $cabeceras),
        'transport' => 'mail',
        'error' => error_get_last(),
    ];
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
$sendResult = sendMessage($destino, $asunto, $cuerpo, $contacto);

if ($sendResult['ok']) {
    formLog([
        'status' => $sendResult['transport'] . '_ok',
        'tipo' => $tipo,
        'destino' => $destino,
        'asunto' => $asunto,
        'nombre' => $nombre,
        'contacto' => $contacto,
        'interes' => $interes,
        'mensaje' => $mensaje,
        'transport' => $sendResult['transport'],
        'transport_error' => $sendResult['error'],
        'php_error' => error_get_last(),
    ]);
    echo json_encode(['ok' => true, 'msg' => $esColaborador ? 'Solicitud enviada. Te contactaremos pronto.' : '¡Mensaje enviado! Te contactaremos pronto.']);
} else {
    formLog([
        'status' => $sendResult['transport'] . '_error',
        'tipo' => $tipo,
        'destino' => $destino,
        'asunto' => $asunto,
        'nombre' => $nombre,
        'contacto' => $contacto,
        'interes' => $interes,
        'mensaje' => $mensaje,
        'transport' => $sendResult['transport'],
        'transport_error' => $sendResult['error'],
        'php_error' => error_get_last(),
    ]);
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Error al enviar. Por favor, escríbenos directamente al email o teléfono.']);
}

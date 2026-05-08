<?php
// ── Configuración del panel de administración ─────────────────────
// Cambia esta contraseña antes de subir a producción
define('ADMIN_PASSWORD', 'cuidandote2025');

function cuidandote_storage_dir(): string {
    $envDir = getenv('CUIDANDOTE_DATA_DIR');
    if (is_string($envDir) && trim($envDir) !== '') {
        return rtrim($envDir, '/\\') . DIRECTORY_SEPARATOR;
    }

    $outsideWebroot = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cuidandote-data' . DIRECTORY_SEPARATOR;
    if (is_dir($outsideWebroot) || @mkdir($outsideWebroot, 0755, true)) {
        if (is_writable($outsideWebroot)) {
            return $outsideWebroot;
        }
    }

    return __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
}

// Rutas de contenido y almacenamiento
define('CONTENT_FILE', __DIR__ . '/../content.json');
define('LEGACY_DATA_DIR', __DIR__ . '/data/');
define('LEGACY_BACKUP_DIR', __DIR__ . '/backups/');
define('LEGACY_FORM_LOG_DIR', __DIR__ . '/form-logs/');
define('DATA_DIR',      cuidandote_storage_dir());
define('DB_FILE',       DATA_DIR . 'content.sqlite');
define('BACKUP_DIR',    DATA_DIR . 'backups/');
define('FORM_LOG_DIR',  DATA_DIR . 'form-logs/');
define('GALERIA_DIR',  __DIR__ . '/../assets/galeria/');
define('GALERIA_URL',  '../assets/galeria/');

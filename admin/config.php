<?php
// ── Configuración del panel de administración ─────────────────────
// Cambia esta contraseña antes de subir a producción
define('ADMIN_PASSWORD', 'cuidandote2025');

// Rutas relativas al directorio admin/
define('CONTENT_FILE', __DIR__ . '/../content.json');
define('DATA_DIR',      __DIR__ . '/data/');
define('DB_FILE',       DATA_DIR . 'content.sqlite');
define('BACKUP_DIR',    __DIR__ . '/backups/');
define('FORM_LOG_DIR',  __DIR__ . '/form-logs/');
define('GALERIA_DIR',  __DIR__ . '/../assets/galeria/');
define('GALERIA_URL',  '../assets/galeria/');

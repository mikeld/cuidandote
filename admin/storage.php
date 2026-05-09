<?php
require_once __DIR__ . '/config.php';

function defaultContent(): array {
    return [
        'inicio' => [
            'tema_menu' => 'claro',
            'video_id' => '',
            'mision_texto' => '',
            'premio_titulo' => '',
            'premio_texto' => '',
        ],
        'quienes_somos' => [
            'galeria' => [],
            'video_ids' => ['', ''],
            'video_titulos' => ['Vídeo 1', 'Vídeo 2'],
        ],
        'servicios' => ['lista' => []],
        'contacto' => [
            'email' => '',
            'email_formularios' => '',
            'telefono' => '',
            'zonas' => '',
            'testimonios' => [],
            'instagram' => '',
            'facebook' => '',
            'whatsapp' => '',
        ],
        'colaboradores' => [
            'titulo' => '¿Quieres colaborar con nosotras?',
            'texto' => 'Si compartes nuestros valores y quieres sumarte al proyecto, cuéntanos cómo te gustaría participar.',
            'opciones' => ['Hacerme socio/a', 'Voluntariado', 'Aportar una colaboración', 'Recibir información'],
        ],
    ];
}

function readContent(): array {
    $pdo = contentDb();
    $json = $pdo->query("SELECT value FROM settings WHERE key = 'content'")->fetchColumn();

    if (!is_string($json) || $json === '') {
        $content = seedContentFromJson();
        saveContent($content, false);
        return $content;
    }

    $data = json_decode($json, true);
    if (!is_array($data)) {
        return defaultContent();
    }

    return mergeContent(defaultContent(), $data);
}

function saveContent(array $data, bool $keepRevision = true): void {
    ensureStorageReady();
    $data = mergeContent(defaultContent(), $data);
    $json = encodeContent($data);
    $pdo = contentDb();

    $pdo->beginTransaction();
    try {
        if ($keepRevision) {
            $previous = $pdo->query("SELECT value FROM settings WHERE key = 'content'")->fetchColumn();
            if (is_string($previous) && $previous !== '') {
                $stmt = $pdo->prepare('INSERT INTO revisions (content, created_at) VALUES (:content, :created_at)');
                $stmt->execute([':content' => $previous, ':created_at' => date('c')]);
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO settings (key, value, updated_at)
             VALUES ('content', :value, :updated_at)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at"
        );
        $stmt->execute([':value' => $json, ':updated_at' => date('c')]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    exportContentJson($data);
}

function listContentRevisions(int $limit = 20): array {
    $pdo = contentDb();
    $stmt = $pdo->prepare('SELECT id, content, created_at FROM revisions ORDER BY id DESC LIMIT :limit');
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    $revisions = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $content = json_decode((string) $row['content'], true);
        $revisions[] = [
            'id' => (int) $row['id'],
            'created_at' => (string) $row['created_at'],
            'galeria_count' => is_array($content) ? count($content['quienes_somos']['galeria'] ?? []) : 0,
            'testimonios_count' => is_array($content) ? count($content['contacto']['testimonios'] ?? []) : 0,
            'servicios_count' => is_array($content) ? count($content['servicios']['lista'] ?? []) : 0,
        ];
    }
    return $revisions;
}

function restoreContentRevision(int $id): void {
    $pdo = contentDb();
    $stmt = $pdo->prepare('SELECT content FROM revisions WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $json = $stmt->fetchColumn();

    if (!is_string($json) || $json === '') {
        throw new RuntimeException('No se encontró la copia seleccionada.');
    }

    $content = json_decode($json, true);
    if (!is_array($content)) {
        throw new RuntimeException('La copia seleccionada no es válida.');
    }

    saveContent($content, true);
}

function contentDb(): PDO {
    ensureStorageReady();

    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('La extensión pdo_sqlite no está activa en PHP.');
    }

    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS revisions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            content TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );

    return $pdo;
}

function ensureStorageReady(): void {
    foreach ([DATA_DIR, BACKUP_DIR, FORM_LOG_DIR] as $dir) {
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('No se pudo crear la carpeta ' . basename($dir) . '.');
        }
        if (!is_writable($dir)) {
            throw new RuntimeException('La carpeta ' . basename($dir) . ' no tiene permisos de escritura.');
        }
    }

    migrateLegacyStorage();
}

function migrateLegacyStorage(): void {
    if (DATA_DIR === LEGACY_DATA_DIR) {
        return;
    }

    $legacyDb = LEGACY_DATA_DIR . 'content.sqlite';
    if (!is_file(DB_FILE) && is_file($legacyDb)) {
        @copy($legacyDb, DB_FILE);
    }

    foreach (glob(LEGACY_BACKUP_DIR . 'content-*.json') ?: [] as $backup) {
        $target = BACKUP_DIR . basename($backup);
        if (!is_file($target)) {
            @copy($backup, $target);
        }
    }

    foreach (glob(LEGACY_FORM_LOG_DIR . '*.jsonl') ?: [] as $log) {
        $target = FORM_LOG_DIR . basename($log);
        if (!is_file($target)) {
            @copy($log, $target);
        }
    }
}

function exportContentJson(array $data): void {
    $json = encodeContent($data);

    if (is_file(CONTENT_FILE)) {
        $backup = BACKUP_DIR . 'content-' . date('Ymd-His') . '.json';
        @copy(CONTENT_FILE, $backup);
    }

    $tmp = CONTENT_FILE . '.tmp';
    if (file_put_contents($tmp, $json . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo escribir el export público content.json.');
    }
    if (!rename($tmp, CONTENT_FILE)) {
        @unlink($tmp);
        throw new RuntimeException('No se pudo actualizar el export público content.json.');
    }
}

function seedContentFromJson(): array {
    if (!is_file(CONTENT_FILE)) {
        return defaultContent();
    }
    $data = json_decode((string) file_get_contents(CONTENT_FILE), true);
    if (!is_array($data)) {
        return defaultContent();
    }
    return mergeContent(defaultContent(), $data);
}

function encodeContent(array $data): string {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('No se pudo codificar el contenido.');
    }
    return $json;
}

function mergeContent(array $defaults, array $data): array {
    foreach ($data as $key => $value) {
        if (
            isset($defaults[$key]) &&
            is_array($defaults[$key]) &&
            is_array($value) &&
            isAssoc($defaults[$key]) &&
            isAssoc($value)
        ) {
            $defaults[$key] = mergeContent($defaults[$key], $value);
        } else {
            $defaults[$key] = $value;
        }
    }
    return $defaults;
}

function isAssoc(array $array): bool {
    if ($array === []) {
        return false;
    }
    return array_keys($array) !== range(0, count($array) - 1);
}

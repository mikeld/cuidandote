<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    require_once __DIR__ . '/admin/storage.php';
    echo encodeContent(readContent());
} catch (Throwable $e) {
    $fallback = __DIR__ . '/content.json';
    if (is_file($fallback)) {
        readfile($fallback);
    } else {
        echo '{}';
    }
}

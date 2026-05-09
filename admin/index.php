<?php
require_once 'config.php';
require_once 'storage.php';
session_start();

// ── Autenticación ─────────────────────────────────────────────────
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === ADMIN_PASSWORD) {
        $_SESSION['admin'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Contraseña incorrecta.';
}
if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}
$loggedIn = !empty($_SESSION['admin']);

// ── Helpers ───────────────────────────────────────────────────────
function youtubeId(string $value): string {
    $value = trim($value);
    if (preg_match('/^[a-zA-Z0-9_-]{6,}$/', $value)) {
        return $value;
    }
    $parts = parse_url($value);
    if (!$parts) {
        return '';
    }
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
        if (!empty($query['v']) && preg_match('/^[a-zA-Z0-9_-]{6,}$/', $query['v'])) {
            return $query['v'];
        }
    }
    if (!empty($parts['path'])) {
        $segments = array_values(array_filter(explode('/', $parts['path'])));
        $last = end($segments);
        if ($last && preg_match('/^[a-zA-Z0-9_-]{6,}$/', $last)) {
            return $last;
        }
    }
    return '';
}
function readFormLogs(int $limit = 50): array {
    $files = glob(FORM_LOG_DIR . 'formularios-*.jsonl') ?: [];
    rsort($files);
    $entries = [];
    foreach ($files as $file) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $entry = json_decode($lines[$i], true);
            if (is_array($entry)) {
                $entries[] = $entry;
            }
            if (count($entries) >= $limit) {
                return $entries;
            }
        }
    }
    return $entries;
}
function flash(string $msg, string $type = 'success'): string {
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
              {$msg}
              <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}
function rememberFlash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function redirectTab(string $tab): void {
    header('Location: index.php?tab=' . rawurlencode($tab));
    exit;
}
function previewUrl(string $tab): string {
    $urls = [
        'galeria' => '../quienes-somos.html',
        'videos' => '../quienes-somos.html',
        'colaboradores' => '../quienes-somos.html',
        'servicios' => '../servicios.html',
        'contacto' => '../contacto.html',
        'testimonios' => '../contacto.html',
        'textos' => '../index.html',
    ];
    return $urls[$tab] ?? '../index.html';
}

$mensaje = '';
if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
    $mensaje = flash(
        htmlspecialchars((string) ($_SESSION['flash']['msg'] ?? '')),
        (string) ($_SESSION['flash']['type'] ?? 'success')
    );
    unset($_SESSION['flash']);
}

// ── Acciones POST (solo si logueado) ─────────────────────────────
if ($loggedIn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $content = readContent();
    $accion  = $_POST['accion'] ?? '';

    try {
    // Guardar datos de contacto
    if ($accion === 'guardar_contacto') {
        $content['contacto']['email']     = trim($_POST['email'] ?? '');
        $content['contacto']['email_formularios'] = trim($_POST['email_formularios'] ?? '');
        $content['contacto']['telefono']  = trim($_POST['telefono'] ?? '');
        $content['contacto']['zonas']     = trim($_POST['zonas'] ?? '');
        $content['contacto']['instagram'] = trim($_POST['instagram'] ?? '');
        $content['contacto']['facebook']  = trim($_POST['facebook'] ?? '');
        $content['contacto']['whatsapp']  = trim($_POST['whatsapp'] ?? '');
        saveContent($content);
        rememberFlash('Datos de contacto guardados.');
        redirectTab('contacto');
    }

    // Guardar textos de inicio
    if ($accion === 'guardar_inicio') {
        $temaMenu = $_POST['tema_menu'] ?? 'azul';
        $content['inicio']['tema_menu']     = in_array($temaMenu, ['azul', 'turquesa', 'rosa'], true) ? $temaMenu : 'azul';
        $content['inicio']['mision_texto']  = trim($_POST['mision_texto'] ?? '');
        $content['inicio']['premio_titulo'] = trim($_POST['premio_titulo'] ?? '');
        $content['inicio']['premio_texto']  = trim($_POST['premio_texto'] ?? '');
        $content['inicio']['video_id']      = trim($_POST['video_id'] ?? '');
        saveContent($content);
        rememberFlash('Textos de inicio guardados.');
        redirectTab('textos');
    }

    // Guardar vídeos (quiénes somos)
    if ($accion === 'guardar_videos') {
        $ids = array_map(fn($id) => youtubeId((string)$id), $_POST['video_ids'] ?? []);
        $titulos = array_map('trim', $_POST['video_titulos'] ?? []);
        $videos = [];
        foreach ($ids as $i => $id) {
            if (!$id && !($titulos[$i] ?? '')) continue;
            $videos[] = [
                'id' => $id,
                'titulo' => $titulos[$i] ?: 'Vídeo ' . (count($videos) + 1),
            ];
        }
        $content['quienes_somos']['video_ids'] = array_column($videos, 'id');
        $content['quienes_somos']['video_titulos'] = array_column($videos, 'titulo');
        saveContent($content);
        rememberFlash('Vídeos guardados.');
        redirectTab('videos');
    }

    // Guardar sección colaboradores
    if ($accion === 'guardar_colaboradores') {
        $raw = trim($_POST['opciones'] ?? '');
        $opciones = array_values(array_filter(array_map('trim', explode("\n", $raw))));
        $content['colaboradores']['titulo'] = trim($_POST['titulo'] ?? '');
        $content['colaboradores']['texto'] = trim($_POST['texto'] ?? '');
        $content['colaboradores']['opciones'] = $opciones;
        saveContent($content);
        rememberFlash('Contenido de colaboradores guardado.');
        redirectTab('colaboradores');
    }

    // Guardar lista de servicios
    if ($accion === 'guardar_servicios') {
        $raw   = trim($_POST['lista'] ?? '');
        $lista = array_filter(array_map('trim', explode("\n", $raw)));
        $content['servicios']['lista'] = array_values($lista);
        saveContent($content);
        rememberFlash('Lista de servicios guardada.');
        redirectTab('servicios');
    }

    // Añadir testimonio
    if ($accion === 'add_testimonio') {
        $texto = trim($_POST['texto'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        if ($texto && $autor) {
            $content['contacto']['testimonios'][] = compact('texto', 'autor');
            saveContent($content);
            rememberFlash('Testimonio añadido.');
        }
        redirectTab('testimonios');
    }

    // Editar testimonio
    if ($accion === 'edit_testimonio') {
        $i     = (int)($_POST['idx'] ?? 0);
        $texto = trim($_POST['texto'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        if (isset($content['contacto']['testimonios'][$i]) && $texto && $autor) {
            $content['contacto']['testimonios'][$i] = compact('texto', 'autor');
            saveContent($content);
            rememberFlash('Testimonio actualizado.');
        }
        redirectTab('testimonios');
    }

    // Borrar testimonio
    if ($accion === 'del_testimonio') {
        $i = (int)($_POST['idx'] ?? -1);
        if (isset($content['contacto']['testimonios'][$i])) {
            array_splice($content['contacto']['testimonios'], $i, 1);
            saveContent($content);
            rememberFlash('Testimonio eliminado.');
        }
        redirectTab('testimonios');
    }

    // Subir foto a galería
    if ($accion === 'upload_galeria' && !empty($_FILES['fotos']['name'][0])) {
        $subidas = 0;
        $permitidos = ['image/jpeg','image/png','image/webp'];
        foreach ($_FILES['fotos']['tmp_name'] as $k => $tmp) {
            if ($_FILES['fotos']['error'][$k] !== UPLOAD_ERR_OK) continue;
            $mime = mime_content_type($tmp);
            if (!in_array($mime, $permitidos)) continue;
            if ($_FILES['fotos']['size'][$k] > 8 * 1024 * 1024) continue;
            $ext  = pathinfo($_FILES['fotos']['name'][$k], PATHINFO_EXTENSION);
            $name = time() . '_' . $k . '.' . strtolower($ext);
            if (move_uploaded_file($tmp, GALERIA_DIR . $name)) {
                $content['quienes_somos']['galeria'][] = $name;
                $subidas++;
            }
        }
        saveContent($content);
        rememberFlash("{$subidas} foto(s) subida(s) correctamente.");
        redirectTab('galeria');
    }

    // Borrar foto de galería
    if ($accion === 'del_galeria') {
        $foto = basename($_POST['foto'] ?? '');
        if ($foto) {
            $idx = array_search($foto, $content['quienes_somos']['galeria'] ?? []);
            if ($idx !== false) {
                array_splice($content['quienes_somos']['galeria'], $idx, 1);
                saveContent($content);
                @unlink(GALERIA_DIR . $foto);
                rememberFlash('Foto eliminada.');
            }
        }
        redirectTab('galeria');
    }

    // Reordenar galería (drag & drop → array de nombres)
    if ($accion === 'reorder_galeria') {
        $orden = json_decode($_POST['orden'] ?? '[]', true);
        if (is_array($orden)) {
            $actuales = $content['quienes_somos']['galeria'] ?? [];
            $ordenLimpio = array_values(array_intersect(array_map('basename', $orden), $actuales));
            $pendientes = array_values(array_diff($actuales, $ordenLimpio));
            $content['quienes_somos']['galeria'] = array_merge($ordenLimpio, $pendientes);
            saveContent($content);
            echo json_encode(['ok' => true]); exit;
        }
    }

    if ($accion === 'limpiar_logs') {
        foreach (glob(FORM_LOG_DIR . 'formularios-*.jsonl') ?: [] as $file) {
            @unlink($file);
        }
        rememberFlash('Logs de formularios eliminados.');
        redirectTab('logs');
    }

    if ($accion === 'restore_revision') {
        restoreContentRevision((int) ($_POST['revision_id'] ?? 0));
        rememberFlash('Copia de seguridad restaurada. La web pública ya usa ese contenido.');
        redirectTab('backups');
    }
    } catch (Throwable $e) {
        $mensaje = flash('No se pudo guardar: ' . htmlspecialchars($e->getMessage()), 'danger');
    }
}

// Recargar contenido para mostrar
$content = $loggedIn ? readContent() : [];
$tab = $_GET['tab'] ?? 'galeria';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin · CUIDANDO-T</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    :root {
      --teal: #35889b;
      --teal-light: #66c3ce;
      --pink: #c56faa;
    }
    body { background: #f4f6f8; font-family: 'Segoe UI', sans-serif; }
    .sidebar {
      width: 220px; min-height: 100vh;
      background: #fff;
      border-right: 1px solid #e0e0e0;
      padding: 1.5rem 0;
      flex-shrink: 0;
    }
    .sidebar-brand {
      padding: 0 1.25rem 1.5rem;
      border-bottom: 1px solid #f0f0f0;
      margin-bottom: 1rem;
    }
    .sidebar-brand img { height: 44px; }
    .sidebar-brand small { display: block; color: #888; font-size: 0.7rem; margin-top: 0.25rem; }
    .nav-tab {
      display: block; padding: 0.65rem 1.25rem;
      color: #555; font-weight: 600; font-size: 0.9rem;
      border-left: 3px solid transparent;
      text-decoration: none; transition: all 0.15s;
    }
    .nav-tab:hover { background: #f8f9fa; color: var(--teal); }
    .nav-tab.active { background: #eef7f9; color: var(--teal); border-left-color: var(--teal); }
    .main-content { flex: 1; padding: 2rem; max-width: 800px; }
    .card { border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .card-header { background: var(--teal); color: #fff; border-radius: 12px 12px 0 0 !important; font-weight: 700; }
    .btn-teal { background: var(--teal); color: #fff; border: none; }
    .btn-teal:hover { background: #2d7284; color: #fff; }
    .foto-thumb {
      width: 100px; height: 75px; object-fit: cover;
      border-radius: 6px; border: 2px solid #e0e0e0;
    }
    .foto-item {
      display: inline-flex; flex-direction: column; align-items: center; gap: 4px; margin: 4px;
      cursor: grab; padding: 0.35rem; border-radius: 8px; transition: background 0.15s, opacity 0.15s;
    }
    .foto-item.dragging { opacity: 0.45; background: #eef7f9; }
    .foto-item form { margin: 0; }
    .toolbar-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; justify-content: space-between; }
    .order-status { min-height: 1.5rem; }
    .login-wrap { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #f4f6f8; }
    .login-card { width: 360px; border-radius: 16px; overflow: hidden; box-shadow: 0 8px 32px rgba(0,0,0,0.1); }
    .login-header { background: var(--teal); color: white; padding: 2rem; text-align: center; }
    .login-header img { height: 60px; margin-bottom: 0.75rem; }
    .login-body { background: white; padding: 2rem; }
    textarea { resize: vertical; }
    .badge-count { background: var(--teal-light); color: white; font-size: 0.7rem; padding: 2px 7px; border-radius: 10px; margin-left: 4px; }
  </style>
</head>
<body>

<?php if (!$loggedIn): ?>
<!-- ── LOGIN ─────────────────────────────────────────────────── -->
<div class="login-wrap">
  <div class="login-card">
    <div class="login-header">
      <img src="../assets/logo.png" alt="CUIDANDO-T" />
      <p class="mb-0 fw-bold">Panel de Administración</p>
    </div>
    <div class="login-body">
      <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3">
          <label class="form-label fw-semibold">Contraseña</label>
          <input type="password" name="password" class="form-control" autofocus required />
        </div>
        <button class="btn btn-teal w-100 fw-bold">Entrar</button>
      </form>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ── PANEL PRINCIPAL ───────────────────────────────────────── -->
<div class="d-flex">

  <!-- Sidebar -->
  <nav class="sidebar">
    <div class="sidebar-brand">
      <img src="../assets/logo.png" alt="CUIDANDO-T" />
      <small>Panel de administración</small>
    </div>
    <?php
    $tabs = [
      'galeria'    => ['🖼️', 'Galería',    count($content['quienes_somos']['galeria'] ?? [])],
      'videos'     => ['▶️', 'Vídeos',     null],
      'testimonios'=> ['💬', 'Testimonios', count($content['contacto']['testimonios'] ?? [])],
      'servicios'  => ['📋', 'Servicios',   null],
      'colaboradores' => ['🤝', 'Colaboradores', null],
      'contacto'   => ['📞', 'Contacto',    null],
      'textos'     => ['✏️', 'Textos inicio',null],
      'logs'       => ['🧾', 'Logs formularios', null],
      'backups'    => ['↩️', 'Copias',      null],
    ];
    foreach ($tabs as $key => [$icon, $label, $count]): ?>
      <a href="?tab=<?= $key ?>" class="nav-tab <?= $tab === $key ? 'active' : '' ?>">
        <?= $icon ?> <?= $label ?>
        <?php if ($count !== null): ?><span class="badge-count"><?= $count ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div class="mt-4 px-3">
      <a href="../index.html" class="btn btn-teal btn-sm w-100 mb-2">← Ver web</a>
      <a href="<?= htmlspecialchars(previewUrl($tab)) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm w-100 mb-2">Previsualizar sección</a>
      <form method="post"><button name="logout" class="btn btn-outline-secondary btn-sm w-100">Cerrar sesión</button></form>
    </div>
  </nav>

  <!-- Contenido -->
  <div class="main-content">
    <?= $mensaje ?>

    <?php if ($tab === 'galeria'): ?>
    <!-- ── GALERÍA ──────────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">🖼️ Galería de fotos</div>
      <div class="card-body">
        <div class="toolbar-actions mb-3">
          <p class="text-muted small mb-0">Fotos actuales — arrastra para ordenar o haz clic en ✕ para eliminar.</p>
          <button type="button" id="save-gallery-order" class="btn btn-outline-secondary btn-sm">Guardar orden</button>
        </div>
        <div id="gallery-order-status" class="order-status small text-muted"></div>
        <div id="galeria-actual">
          <?php foreach ($content['quienes_somos']['galeria'] ?? [] as $foto): ?>
            <div class="foto-item" draggable="true" data-foto="<?= htmlspecialchars($foto) ?>">
              <img class="foto-thumb" src="<?= GALERIA_URL . htmlspecialchars($foto) ?>" alt="<?= htmlspecialchars($foto) ?>" />
              <form method="post" onsubmit="return confirm('¿Eliminar esta foto?')">
                <input type="hidden" name="accion" value="del_galeria" />
                <input type="hidden" name="foto"   value="<?= htmlspecialchars($foto) ?>" />
                <button class="btn btn-sm btn-outline-danger px-2 py-0">✕</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
        <hr />
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="accion" value="upload_galeria" />
          <label class="form-label fw-semibold">Subir nuevas fotos</label>
          <input type="file" name="fotos[]" class="form-control mb-2" accept="image/*" multiple required />
          <small class="text-muted">JPG, PNG o WebP · Máx. 8 MB por foto · Puedes seleccionar varias a la vez.</small><br/>
          <button class="btn btn-teal mt-2">Subir fotos</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'videos'): ?>
    <!-- ── VÍDEOS ───────────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">▶️ Vídeos (Quiénes Somos)</div>
      <div class="card-body">
        <p class="text-muted small">Pega el <strong>ID de YouTube</strong> de cada vídeo. Lo encuentras en la URL: youtube.com/watch?v=<strong>ESTE_ES_EL_ID</strong></p>
        <form method="post">
          <input type="hidden" name="accion" value="guardar_videos" />
          <?php
            $videoIds = $content['quienes_somos']['video_ids'] ?? ['', ''];
            $videoTitulos = $content['quienes_somos']['video_titulos'] ?? [];
            if (!count($videoIds)) $videoIds = [''];
          ?>
          <div id="videos-admin-list">
          <?php foreach ($videoIds as $i => $vid): ?>
            <div class="border rounded p-3 mb-3 video-admin-item">
              <label class="form-label fw-semibold">Título visible</label>
              <input type="text" name="video_titulos[]" class="form-control mb-2"
                     value="<?= htmlspecialchars($videoTitulos[$i] ?? ('Vídeo ' . ($i + 1))) ?>"
                     placeholder="p.ej. Charla y presentación" />
              <label class="form-label fw-semibold">ID de YouTube</label>
              <input type="text" name="video_ids[]" class="form-control font-monospace"
                     value="<?= htmlspecialchars($vid) ?>"
                     placeholder="p.ej. dQw4w9WgXcQ" />
              <?php if ($vid): ?>
                <div class="mt-2 ratio ratio-16x9" style="max-width:400px">
                  <iframe src="https://www.youtube.com/embed/<?= htmlspecialchars($vid) ?>"
                          frameborder="0" allowfullscreen></iframe>
                </div>
              <?php endif; ?>
              <button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-video">Eliminar este vídeo</button>
            </div>
          <?php endforeach; ?>
          </div>
          <button type="button" id="add-video" class="btn btn-outline-secondary me-2">Añadir vídeo</button>
          <button class="btn btn-teal">Guardar vídeos</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'testimonios'): ?>
    <!-- ── TESTIMONIOS ──────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">💬 Testimonios</div>
      <div class="card-body">
        <?php foreach ($content['contacto']['testimonios'] ?? [] as $i => $t): ?>
          <div class="border rounded p-3 mb-3">
            <form method="post" class="d-flex flex-column gap-2">
              <input type="hidden" name="accion" value="edit_testimonio" />
              <input type="hidden" name="idx"    value="<?= $i ?>" />
              <textarea name="texto" class="form-control" rows="2" required><?= htmlspecialchars($t['texto']) ?></textarea>
              <div class="d-flex gap-2">
                <input type="text" name="autor" class="form-control" value="<?= htmlspecialchars($t['autor']) ?>" placeholder="Nombre" required />
                <button class="btn btn-teal btn-sm px-3">Guardar</button>
              </div>
            </form>
            <form method="post" class="mt-2" onsubmit="return confirm('¿Eliminar este testimonio?')">
              <input type="hidden" name="accion" value="del_testimonio" />
              <input type="hidden" name="idx"    value="<?= $i ?>" />
              <button class="btn btn-outline-danger btn-sm">Eliminar</button>
            </form>
          </div>
        <?php endforeach; ?>
        <hr />
        <p class="fw-semibold">Añadir nuevo testimonio</p>
        <form method="post" class="d-flex flex-column gap-2">
          <input type="hidden" name="accion" value="add_testimonio" />
          <textarea name="texto" class="form-control" rows="2" placeholder="Texto del testimonio" required></textarea>
          <div class="d-flex gap-2">
            <input type="text" name="autor" class="form-control" placeholder="Nombre y apellido" required />
            <button class="btn btn-teal btn-sm px-3">Añadir</button>
          </div>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'servicios'): ?>
    <!-- ── SERVICIOS ────────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">📋 Lista de servicios</div>
      <div class="card-body">
        <p class="text-muted small">Un servicio por línea.</p>
        <form method="post">
          <input type="hidden" name="accion" value="guardar_servicios" />
          <textarea name="lista" class="form-control font-monospace mb-3" rows="14"><?= htmlspecialchars(implode("\n", $content['servicios']['lista'] ?? [])) ?></textarea>
          <button class="btn btn-teal">Guardar servicios</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'colaboradores'): ?>
    <!-- ── COLABORADORES ───────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">🤝 Colaboradores</div>
      <div class="card-body">
        <p class="text-muted small">Texto y opciones que aparecen en el formulario de “Quiénes Somos”. Las solicitudes llegan por email.</p>
        <form method="post">
          <input type="hidden" name="accion" value="guardar_colaboradores" />
          <?php $col = $content['colaboradores']; ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Título</label>
            <input type="text" name="titulo" class="form-control" value="<?= htmlspecialchars($col['titulo'] ?? '') ?>" required />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Texto introductorio</label>
            <textarea name="texto" class="form-control" rows="4" required><?= htmlspecialchars($col['texto'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Opciones del formulario</label>
            <textarea name="opciones" class="form-control font-monospace" rows="6"><?= htmlspecialchars(implode("\n", $col['opciones'] ?? [])) ?></textarea>
            <small class="text-muted">Una opción por línea.</small>
          </div>
          <button class="btn btn-teal">Guardar colaboradores</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'contacto'): ?>
    <!-- ── CONTACTO ─────────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">📞 Datos de contacto</div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="accion" value="guardar_contacto" />
          <?php $c = $content['contacto']; ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Email visible en la web</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($c['email']) ?>" required />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Email receptor de formularios</label>
            <input type="email" name="email_formularios" class="form-control" value="<?= htmlspecialchars($c['email_formularios'] ?? '') ?>" placeholder="Dejar vacío para usar el email visible" />
            <small class="text-muted">Úsalo para pruebas, por ejemplo mikeldiaz0@gmail.com. No se muestra en la web.</small>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Teléfono (visible)</label>
            <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($c['telefono']) ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">WhatsApp (solo números, con prefijo país)</label>
            <input type="text" name="whatsapp" class="form-control font-monospace" value="<?= htmlspecialchars($c['whatsapp']) ?>" placeholder="34611934582" />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Zonas de actuación</label>
            <textarea name="zonas" class="form-control" rows="2"><?= htmlspecialchars($c['zonas']) ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Instagram (URL completa)</label>
            <input type="url" name="instagram" class="form-control" value="<?= htmlspecialchars($c['instagram']) ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Facebook (URL completa)</label>
            <input type="url" name="facebook" class="form-control" value="<?= htmlspecialchars($c['facebook']) ?>" />
          </div>
          <button class="btn btn-teal">Guardar cambios</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'textos'): ?>
    <!-- ── TEXTOS INICIO ────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">✏️ Textos — Página de Inicio</div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="accion" value="guardar_inicio" />
          <?php $ini = $content['inicio']; ?>
          <?php $temaActual = in_array(($ini['tema_menu'] ?? 'azul'), ['azul', 'turquesa', 'rosa'], true) ? $ini['tema_menu'] : 'azul'; ?>
          <div class="mb-4">
            <label class="form-label fw-semibold">Tema del menú</label>
            <div class="d-flex flex-column gap-2">
              <label class="border rounded p-3">
                <input type="radio" name="tema_menu" value="azul" class="form-check-input me-2"
                  <?= $temaActual === 'azul' ? 'checked' : '' ?> />
                <strong>Azul</strong>
                <span class="text-muted small d-block ms-4">#35889b · PANTONE P120-13C · logo adaptado para contraste.</span>
              </label>
              <label class="border rounded p-3">
                <input type="radio" name="tema_menu" value="turquesa" class="form-check-input me-2"
                  <?= $temaActual === 'turquesa' ? 'checked' : '' ?> />
                <strong>Turquesa</strong>
                <span class="text-muted small d-block ms-4">#66c3ce · PANTONE P124-5C · variante luminosa.</span>
              </label>
              <label class="border rounded p-3">
                <input type="radio" name="tema_menu" value="rosa" class="form-check-input me-2"
                  <?= $temaActual === 'rosa' ? 'checked' : '' ?> />
                <strong>Rosa</strong>
                <span class="text-muted small d-block ms-4">#c56faa · PANTONE P81-3C · acento turquesa #66c3ce.</span>
              </label>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">ID vídeo de inicio (YouTube)</label>
            <input type="text" name="video_id" class="form-control font-monospace"
                   value="<?= htmlspecialchars($ini['video_id'] ?? '') ?>"
                   placeholder="Dejar vacío para ocultar" />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Texto sección misión</label>
            <textarea name="mision_texto" class="form-control" rows="4"><?= htmlspecialchars($ini['mision_texto'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Título del reconocimiento</label>
            <input type="text" name="premio_titulo" class="form-control" value="<?= htmlspecialchars($ini['premio_titulo'] ?? '') ?>" />
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Texto del reconocimiento</label>
            <textarea name="premio_texto" class="form-control" rows="4"><?= htmlspecialchars($ini['premio_texto'] ?? '') ?></textarea>
          </div>
          <button class="btn btn-teal">Guardar textos</button>
        </form>
      </div>
    </div>

    <?php elseif ($tab === 'logs'): ?>
    <!-- ── LOGS FORMULARIOS ─────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">🧾 Logs de formularios</div>
      <div class="card-body">
        <p class="text-muted small">Últimos intentos de envío. <strong>smtp_ok</strong> indica envío autenticado por SMTP; <strong>mail_ok</strong> indica envío por PHP mail del hosting.</p>
        <form method="post" class="mb-3" onsubmit="return confirm('¿Eliminar los logs de formularios?')">
          <input type="hidden" name="accion" value="limpiar_logs" />
          <button class="btn btn-outline-danger btn-sm">Limpiar logs</button>
        </form>
        <?php $logs = readFormLogs(); ?>
        <?php if (!$logs): ?>
          <p class="text-muted mb-0">Todavía no hay registros.</p>
        <?php else: ?>
          <div class="d-flex flex-column gap-3">
            <?php foreach ($logs as $log): ?>
              <div class="border rounded p-3">
                <div class="d-flex justify-content-between gap-2 flex-wrap">
                  <?php $okStatus = in_array($log['status'] ?? '', ['mail_ok', 'smtp_ok'], true); ?>
                  <strong class="<?= $okStatus ? 'text-success' : 'text-danger' ?>">
                    <?= htmlspecialchars($log['status'] ?? 'sin_estado') ?>
                  </strong>
                  <span class="text-muted small"><?= htmlspecialchars($log['date'] ?? '') ?></span>
                </div>
                <dl class="row small mb-0 mt-2">
                  <dt class="col-sm-3">Destino</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars($log['destino'] ?? '') ?></dd>
                  <dt class="col-sm-3">Tipo</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars($log['tipo'] ?? '') ?></dd>
                  <?php if (!empty($log['transport'])): ?>
                    <dt class="col-sm-3">Transporte</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($log['transport']) ?></dd>
                  <?php endif; ?>
                  <dt class="col-sm-3">Nombre</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars($log['nombre'] ?? '') ?></dd>
                  <dt class="col-sm-3">Contacto</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars($log['contacto'] ?? '') ?></dd>
                  <?php if (!empty($log['interes'])): ?>
                    <dt class="col-sm-3">Interés</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($log['interes']) ?></dd>
                  <?php endif; ?>
                  <dt class="col-sm-3">Mensaje</dt>
                  <dd class="col-sm-9"><?= nl2br(htmlspecialchars($log['mensaje'] ?? '')) ?></dd>
                  <?php if (!empty($log['php_error'])): ?>
                    <dt class="col-sm-3">PHP</dt>
                    <dd class="col-sm-9"><code><?= htmlspecialchars(json_encode($log['php_error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></code></dd>
                  <?php endif; ?>
                  <?php if (!empty($log['transport_error'])): ?>
                    <dt class="col-sm-3">Error envío</dt>
                    <dd class="col-sm-9"><code><?= htmlspecialchars(is_string($log['transport_error']) ? $log['transport_error'] : json_encode($log['transport_error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></code></dd>
                  <?php endif; ?>
                </dl>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php elseif ($tab === 'backups'): ?>
    <!-- ── COPIAS DE SEGURIDAD ──────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">↩️ Copias de seguridad</div>
      <div class="card-body">
        <p class="text-muted small">Cada guardado conserva una versión anterior. Restaura una copia solo si quieres volver a ese contenido.</p>
        <?php $revisions = listContentRevisions(25); ?>
        <?php if (!$revisions): ?>
          <p class="text-muted mb-0">Todavía no hay copias guardadas.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Contenido</th>
                  <th class="text-end">Acción</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($revisions as $revision): ?>
                  <tr>
                    <td class="text-nowrap"><?= htmlspecialchars($revision['created_at']) ?></td>
                    <td class="small text-muted">
                      <?= (int) $revision['galeria_count'] ?> fotos ·
                      <?= (int) $revision['servicios_count'] ?> servicios ·
                      <?= (int) $revision['testimonios_count'] ?> testimonios
                    </td>
                    <td class="text-end">
                      <form method="post" onsubmit="return confirm('¿Restaurar esta copia? Se guardará una copia del contenido actual antes de cambiarlo.')">
                        <input type="hidden" name="accion" value="restore_revision" />
                        <input type="hidden" name="revision_id" value="<?= (int) $revision['id'] ?>" />
                        <button class="btn btn-outline-danger btn-sm">Restaurar</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <?php endif; ?>
  </div><!-- /main-content -->
</div><!-- /d-flex -->
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('add-video')?.addEventListener('click', () => {
  const list = document.getElementById('videos-admin-list');
  const item = document.createElement('div');
  item.className = 'border rounded p-3 mb-3 video-admin-item';
  item.innerHTML = `
    <label class="form-label fw-semibold">Título visible</label>
    <input type="text" name="video_titulos[]" class="form-control mb-2" placeholder="p.ej. Charla y presentación" />
    <label class="form-label fw-semibold">ID o URL de YouTube</label>
    <input type="text" name="video_ids[]" class="form-control font-monospace" placeholder="https://www.youtube.com/watch?v=..." />
    <button type="button" class="btn btn-outline-danger btn-sm mt-2 remove-video">Eliminar este vídeo</button>`;
  list.appendChild(item);
});
document.addEventListener('click', event => {
  if (!event.target.classList.contains('remove-video')) return;
  const items = document.querySelectorAll('.video-admin-item');
  if (items.length <= 1) {
    event.target.closest('.video-admin-item').querySelectorAll('input').forEach(input => input.value = '');
    return;
  }
  event.target.closest('.video-admin-item').remove();
});

const gallery = document.getElementById('galeria-actual');
const orderStatus = document.getElementById('gallery-order-status');
let draggedPhoto = null;

function galleryItems() {
  return [...document.querySelectorAll('.foto-item[data-foto]')];
}

if (gallery) {
  gallery.addEventListener('dragstart', event => {
    const item = event.target.closest('.foto-item[data-foto]');
    if (!item) return;
    draggedPhoto = item;
    item.classList.add('dragging');
    event.dataTransfer.effectAllowed = 'move';
  });

  gallery.addEventListener('dragend', () => {
    draggedPhoto?.classList.remove('dragging');
    draggedPhoto = null;
  });

  gallery.addEventListener('dragover', event => {
    event.preventDefault();
    const target = event.target.closest('.foto-item[data-foto]');
    if (!draggedPhoto || !target || target === draggedPhoto) return;
    const rect = target.getBoundingClientRect();
    const afterTarget = event.clientX > rect.left + rect.width / 2;
    gallery.insertBefore(draggedPhoto, afterTarget ? target.nextSibling : target);
    if (orderStatus) {
      orderStatus.textContent = 'Orden pendiente de guardar.';
      orderStatus.className = 'order-status small text-warning';
    }
  });
}

document.getElementById('save-gallery-order')?.addEventListener('click', async () => {
  const order = galleryItems().map(item => item.dataset.foto);
  const body = new FormData();
  body.append('accion', 'reorder_galeria');
  body.append('orden', JSON.stringify(order));

  if (orderStatus) {
    orderStatus.textContent = 'Guardando orden...';
    orderStatus.className = 'order-status small text-muted';
  }

  try {
    const response = await fetch('index.php?tab=galeria', { method: 'POST', body });
    const result = await response.json();
    if (!result.ok) throw new Error('Respuesta inesperada');
    if (orderStatus) {
      orderStatus.textContent = 'Orden guardado.';
      orderStatus.className = 'order-status small text-success';
    }
  } catch (error) {
    if (orderStatus) {
      orderStatus.textContent = 'No se pudo guardar el orden. Recarga y prueba de nuevo.';
      orderStatus.className = 'order-status small text-danger';
    }
  }
});
</script>
</body>
</html>

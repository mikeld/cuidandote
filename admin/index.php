<?php
require_once 'config.php';
session_start();

// ── Autenticación ─────────────────────────────────────────────────
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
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
function readContent(): array {
    $json = file_get_contents(CONTENT_FILE);
    return json_decode($json, true) ?? [];
}
function saveContent(array $data): void {
    file_put_contents(CONTENT_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
function flash(string $msg, string $type = 'success'): string {
    return "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
              {$msg}
              <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            </div>";
}

$mensaje = '';

// ── Acciones POST (solo si logueado) ─────────────────────────────
if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = readContent();
    $accion  = $_POST['accion'] ?? '';

    // Guardar datos de contacto
    if ($accion === 'guardar_contacto') {
        $content['contacto']['email']     = trim($_POST['email'] ?? '');
        $content['contacto']['telefono']  = trim($_POST['telefono'] ?? '');
        $content['contacto']['zonas']     = trim($_POST['zonas'] ?? '');
        $content['contacto']['instagram'] = trim($_POST['instagram'] ?? '');
        $content['contacto']['facebook']  = trim($_POST['facebook'] ?? '');
        $content['contacto']['whatsapp']  = trim($_POST['whatsapp'] ?? '');
        saveContent($content);
        $mensaje = flash('Datos de contacto guardados.');
    }

    // Guardar textos de inicio
    if ($accion === 'guardar_inicio') {
        $temaMenu = $_POST['tema_menu'] ?? 'claro';
        $content['inicio']['tema_menu']     = in_array($temaMenu, ['claro', 'azul'], true) ? $temaMenu : 'claro';
        $content['inicio']['mision_texto']  = trim($_POST['mision_texto'] ?? '');
        $content['inicio']['premio_titulo'] = trim($_POST['premio_titulo'] ?? '');
        $content['inicio']['premio_texto']  = trim($_POST['premio_texto'] ?? '');
        $content['inicio']['video_id']      = trim($_POST['video_id'] ?? '');
        saveContent($content);
        $mensaje = flash('Textos de inicio guardados.');
    }

    // Guardar vídeos (quiénes somos)
    if ($accion === 'guardar_videos') {
        $ids = array_map('trim', $_POST['video_ids'] ?? []);
        $titulos = array_map('trim', $_POST['video_titulos'] ?? []);
        $content['quienes_somos']['video_ids'] = array_values($ids);
        $content['quienes_somos']['video_titulos'] = array_values($titulos);
        saveContent($content);
        $mensaje = flash('Vídeos guardados.');
    }

    // Guardar lista de servicios
    if ($accion === 'guardar_servicios') {
        $raw   = trim($_POST['lista'] ?? '');
        $lista = array_filter(array_map('trim', explode("\n", $raw)));
        $content['servicios']['lista'] = array_values($lista);
        saveContent($content);
        $mensaje = flash('Lista de servicios guardada.');
    }

    // Añadir testimonio
    if ($accion === 'add_testimonio') {
        $texto = trim($_POST['texto'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        if ($texto && $autor) {
            $content['contacto']['testimonios'][] = compact('texto', 'autor');
            saveContent($content);
            $mensaje = flash('Testimonio añadido.');
        }
    }

    // Editar testimonio
    if ($accion === 'edit_testimonio') {
        $i     = (int)($_POST['idx'] ?? 0);
        $texto = trim($_POST['texto'] ?? '');
        $autor = trim($_POST['autor'] ?? '');
        if (isset($content['contacto']['testimonios'][$i]) && $texto && $autor) {
            $content['contacto']['testimonios'][$i] = compact('texto', 'autor');
            saveContent($content);
            $mensaje = flash('Testimonio actualizado.');
        }
    }

    // Borrar testimonio
    if ($accion === 'del_testimonio') {
        $i = (int)($_POST['idx'] ?? -1);
        if (isset($content['contacto']['testimonios'][$i])) {
            array_splice($content['contacto']['testimonios'], $i, 1);
            saveContent($content);
            $mensaje = flash('Testimonio eliminado.');
        }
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
        $mensaje = flash("{$subidas} foto(s) subida(s) correctamente.");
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
                $mensaje = flash('Foto eliminada.');
            }
        }
    }

    // Reordenar galería (drag & drop → array de nombres)
    if ($accion === 'reorder_galeria') {
        $orden = json_decode($_POST['orden'] ?? '[]', true);
        if (is_array($orden)) {
            $content['quienes_somos']['galeria'] = array_map('basename', $orden);
            saveContent($content);
            echo json_encode(['ok' => true]); exit;
        }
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
    .foto-item { display: inline-flex; flex-direction: column; align-items: center; gap: 4px; margin: 4px; }
    .foto-item form { margin: 0; }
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
      'contacto'   => ['📞', 'Contacto',    null],
      'textos'     => ['✏️', 'Textos inicio',null],
    ];
    foreach ($tabs as $key => [$icon, $label, $count]): ?>
      <a href="?tab=<?= $key ?>" class="nav-tab <?= $tab === $key ? 'active' : '' ?>">
        <?= $icon ?> <?= $label ?>
        <?php if ($count !== null): ?><span class="badge-count"><?= $count ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
    <div class="mt-4 px-3">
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
        <p class="text-muted small mb-3">Fotos actuales — haz clic en ✕ para eliminar.</p>
        <div id="galeria-actual">
          <?php foreach ($content['quienes_somos']['galeria'] ?? [] as $foto): ?>
            <div class="foto-item">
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
          ?>
          <?php foreach ($videoIds as $i => $vid): ?>
            <div class="border rounded p-3 mb-3">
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
            </div>
          <?php endforeach; ?>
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

    <?php elseif ($tab === 'contacto'): ?>
    <!-- ── CONTACTO ─────────────────────────────────────────── -->
    <div class="card mb-4">
      <div class="card-header py-3">📞 Datos de contacto</div>
      <div class="card-body">
        <form method="post">
          <input type="hidden" name="accion" value="guardar_contacto" />
          <?php $c = $content['contacto']; ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($c['email']) ?>" required />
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
          <div class="mb-4">
            <label class="form-label fw-semibold">Tema del menú</label>
            <div class="d-flex flex-column gap-2">
              <label class="border rounded p-3">
                <input type="radio" name="tema_menu" value="claro" class="form-check-input me-2"
                  <?= (($ini['tema_menu'] ?? 'claro') !== 'azul') ? 'checked' : '' ?> />
                <strong>Claro</strong>
                <span class="text-muted small d-block ms-4">Menú superior blanco con el logo en azul.</span>
              </label>
              <label class="border rounded p-3">
                <input type="radio" name="tema_menu" value="azul" class="form-check-input me-2"
                  <?= (($ini['tema_menu'] ?? 'claro') === 'azul') ? 'checked' : '' ?> />
                <strong>Azul</strong>
                <span class="text-muted small d-block ms-4">Menú azul con marca central en blanco y enlaces claros.</span>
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

    <?php endif; ?>
  </div><!-- /main-content -->
</div><!-- /d-flex -->
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

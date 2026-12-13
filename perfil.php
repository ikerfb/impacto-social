<?php
require_once 'config/db.php';
if (!isLoggedIn()) { header('Location: login.php'); exit; }
$user = getCurrentUser();
$db = getDB();
$rol = $user['rol'];

// Fetch full user record (including foto if column exists)
try {
    $stmtU = $db->prepare("SELECT nombre, iniciales, color, foto FROM usuarios WHERE id=?");
    $stmtU->execute([$user['id']]);
    $userData = $stmtU->fetch();
} catch (PDOException $e) {
    $stmtU = $db->prepare("SELECT nombre, iniciales, color FROM usuarios WHERE id=?");
    $stmtU->execute([$user['id']]);
    $userData = $stmtU->fetch();
    $userData['foto'] = null;
}

$lider = null;
if ($rol === 'admin') {
    $stmt = $db->prepare("SELECT * FROM lideres WHERE usuario_id=?");
    $stmt->execute([$user['id']]);
    $lider = $stmt->fetch();
    if (!$lider) {
        $db->prepare("INSERT INTO lideres (nombre, iniciales, color, usuario_id) VALUES (?,?,?,?)")
           ->execute([$userData['nombre'], $userData['iniciales'], $userData['color'], $user['id']]);
        $stmt->execute([$user['id']]);
        $lider = $stmt->fetch();
    }
}

$fotoActual = $userData['foto'] ?? null;
$iniciales  = $userData['iniciales'] ?? $user['initials'] ?? '?';
$color      = $userData['color'] ?? $user['color'] ?? '#2563eb';
$nombre     = $userData['nombre'] ?? $user['nombre'] ?? '';

$pageTitle = 'Mi Perfil — Impacto Social';
require_once 'includes/header.php';
?>
<style>
.perfil-page{min-height:100vh;background:var(--hero-bg);display:flex;align-items:center;justify-content:center;padding:5rem 1rem 2rem;position:relative}
.perfil-page::before{content:'';position:absolute;top:-20%;right:-5%;width:500px;height:500px;background:rgba(255,255,255,.05);border-radius:50%;pointer-events:none}
.perfil-card{background:#fff;border-radius:1.25rem;padding:2.25rem;width:100%;max-width:580px;box-shadow:0 20px 50px rgba(0,0,0,.25);position:relative;z-index:1}
.perfil-avatar-wrap{position:relative;width:80px;height:80px;margin:0 auto 1rem;cursor:pointer}
.perfil-avatar{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:800;color:#fff;overflow:hidden;border:3px solid rgba(255,255,255,.3);box-shadow:0 4px 16px rgba(0,0,0,.15)}
.perfil-avatar img{width:100%;height:100%;object-fit:cover}
.perfil-avatar-overlay{position:absolute;inset:0;border-radius:50%;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;opacity:0;transition:.2s}
.perfil-avatar-wrap:hover .perfil-avatar-overlay{opacity:1}
.perfil-title{text-align:center;font-size:1.3rem;font-weight:800;color:var(--gray-900);margin-bottom:.2rem}
.perfil-sub{text-align:center;font-size:.83rem;color:var(--gray-500);margin-bottom:1.75rem}
.perfil-section{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:var(--gray-400);margin:1.25rem 0 .75rem;padding-bottom:.4rem;border-bottom:1px solid var(--gray-100)}
.upload-progress{height:3px;background:var(--primary);border-radius:2px;width:0;transition:width .3s;margin-top:.4rem}
</style>

<div class="perfil-page">
  <a href="index.php" class="auth-back-btn">
    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="15,18 9,12 15,6"/></svg>
    Inicio
  </a>

  <div class="perfil-card">

    <!-- AVATAR + FOTO UPLOAD -->
    <div class="perfil-avatar-wrap" onclick="document.getElementById('foto-input').click()" title="Cambiar foto">
      <div class="perfil-avatar" id="avatar-display" style="background:<?= htmlspecialchars($color) ?>">
        <?php if ($fotoActual): ?>
        <img id="avatar-img" src="<?= htmlspecialchars($fotoActual) ?>" alt="Foto de perfil">
        <?php else: ?>
        <span id="avatar-initials"><?= htmlspecialchars($iniciales) ?></span>
        <?php endif; ?>
      </div>
      <div class="perfil-avatar-overlay">
        <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#fff" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
      </div>
    </div>
    <input type="file" id="foto-input" accept="image/*" style="display:none" onchange="subirFoto(this)">
    <div class="upload-progress" id="upload-bar"></div>

    <h1 class="perfil-title">Mi Perfil</h1>
    <p class="perfil-sub">
      <?php if ($rol === 'admin'): ?>Esta información aparece en la sección de Líderes de la página de inicio.
      <?php elseif ($rol === 'superadmin'): ?>Configura cómo apareces en el sistema.
      <?php else: ?>Personaliza tu perfil de usuario.<?php endif; ?>
    </p>

    <div id="perfil-error" class="form-error" style="display:none"></div>
    <div id="perfil-success" class="form-success" style="display:none"></div>

    <form onsubmit="guardarPerfil(event)">
      <p class="perfil-section">Información general</p>

      <div class="form-group">
        <label>Nombre a mostrar</label>
        <input type="text" id="p-nombre" value="<?= htmlspecialchars($nombre) ?>" placeholder="Tu nombre completo" required>
      </div>

      <?php if ($rol === 'admin'): ?>
      <div class="form-group">
        <label>Especialidad / Cargo</label>
        <input type="text" id="p-especialidad" value="<?= htmlspecialchars($lider['especialidad']??'') ?>" placeholder="Ej. Coordinadora de Bienestar Social">
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
        <div class="form-group">
          <label>Zona / Comunidad</label>
          <input type="text" id="p-zona" value="<?= htmlspecialchars($lider['zona']??'') ?>" placeholder="Ej. Rural">
        </div>
        <div class="form-group">
          <label>Activo desde</label>
          <input type="date" id="p-desde" value="<?= htmlspecialchars($lider['desde_fecha']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Biografía</label>
        <textarea id="p-bio" rows="3" placeholder="Breve descripción de tu trayectoria y motivación..."><?= htmlspecialchars($lider['bio']??'') ?></textarea>
      </div>
      <?php endif; ?>

      <p class="perfil-section">Apariencia del avatar</p>
      <div class="form-group">
        <label>Iniciales (se muestran si no hay foto)</label>
        <input type="text" id="p-iniciales" value="<?= htmlspecialchars($iniciales) ?>" maxlength="2" placeholder="Ej. JS">
      </div>
      <div class="form-group">
        <label>Color del avatar</label>
        <div style="display:flex;align-items:center;gap:.75rem">
          <input type="color" id="p-color" value="<?= htmlspecialchars($color) ?>" style="width:44px;height:36px;padding:2px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);cursor:pointer">
          <span style="font-size:.83rem;color:var(--gray-500)">Vista previa:</span>
          <div id="avatar-preview-mini" style="width:36px;height:36px;border-radius:50%;background:<?= htmlspecialchars($color) ?>;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:800;color:#fff;overflow:hidden">
            <?php if ($fotoActual): ?>
            <img src="<?= htmlspecialchars($fotoActual) ?>" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
            <span id="mini-initials"><?= htmlspecialchars($iniciales) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-auth" id="saveBtn" style="margin-top:.5rem">
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13 7,21"/><polyline points="7,3 7,8 15,8"/></svg>
        Guardar Cambios
      </button>
    </form>
  </div>
</div>

<script src="js/main.js"></script>
<script>
// Avatar live preview
document.getElementById('p-color').addEventListener('input', function() {
  const v = this.value;
  document.getElementById('avatar-display').style.background = v;
  document.getElementById('avatar-preview-mini').style.background = v;
});
document.getElementById('p-iniciales').addEventListener('input', function() {
  const v = this.value.toUpperCase();
  const si = document.getElementById('avatar-initials');
  const mi = document.getElementById('mini-initials');
  if (si) si.textContent = v;
  if (mi) mi.textContent = v;
});

// Photo upload
async function subirFoto(input) {
  if (!input.files.length) return;
  const bar = document.getElementById('upload-bar');
  bar.style.width = '40%';
  const fd = new FormData();
  fd.append('action', 'upload_photo');
  fd.append('foto', input.files[0]);
  const res = await api('api/users.php', fd);
  bar.style.width = '100%';
  setTimeout(() => { bar.style.width = '0'; }, 600);
  if (res.success) {
    const src = `${BASE}${res.foto}?t=${Date.now()}`;
    const imgTag = `<img style="width:100%;height:100%;object-fit:cover;display:block" src="${src}">`;
    // Update large avatar on this page
    document.getElementById('avatar-display').innerHTML = imgTag;
    document.getElementById('avatar-preview-mini').innerHTML = imgTag;
    // Update navbar avatar (top-right)
    const navAvatar = document.querySelector('.user-avatar');
    if (navAvatar) {
      navAvatar.style.padding = '0';
      navAvatar.innerHTML = `<img src="${src}" style="width:100%;height:100%;object-fit:cover;display:block;border-radius:50%">`;
    }
    toast('Foto de perfil actualizada.');
  } else {
    toast(res.error || 'Error al subir la foto.', 'error');
  }
  input.value = '';
}

// Save profile
async function guardarPerfil(e) {
  e.preventDefault();
  const btn = document.getElementById('saveBtn');
  btn.disabled = true; btn.textContent = 'Guardando...';
  hideError('perfil-error');
  document.getElementById('perfil-success').style.display = 'none';

  const data = {
    action: 'update_profile',
    nombre:    document.getElementById('p-nombre').value,
    iniciales: document.getElementById('p-iniciales').value.toUpperCase(),
    color:     document.getElementById('p-color').value,
  };
  <?php if ($rol === 'admin'): ?>
  data.especialidad = document.getElementById('p-especialidad').value;
  data.zona         = document.getElementById('p-zona').value;
  data.desde_fecha  = document.getElementById('p-desde').value;
  data.bio          = document.getElementById('p-bio').value;
  <?php endif; ?>

  const res = await api('api/users.php', data);
  btn.disabled = false;
  btn.innerHTML = '<svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13 7,21"/><polyline points="7,3 7,8 15,8"/></svg> Guardar Cambios';

  if (res.success) {
    const ok = document.getElementById('perfil-success');
    ok.textContent = 'Perfil actualizado exitosamente.';
    ok.style.display = 'block';
  } else {
    showError('perfil-error', res.error || 'Error al guardar.');
  }
}
</script>
</body>
</html>

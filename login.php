<?php
require_once 'config/db.php';
if (isLoggedIn()) { header('Location: panel.php'); exit; }
$pageTitle = 'Iniciar Sesión — Impacto Social';
$mode = $_GET['mode'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?></title>
<link rel="stylesheet" href="css/style.css?v=<?= filemtime('css/style.css') ?>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div id="toast-container" class="toast-container"></div>

<div class="auth-page">
  <a href="index.php" class="auth-back-btn">
    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
      <polyline points="15,18 9,12 15,6"/>
    </svg>
    Inicio
  </a>

  <!-- LOGIN CARD -->
  <div class="auth-card" id="loginCard" style="<?= $mode==='register'?'display:none':'' ?>">
    <div class="auth-icon">
      <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
        <polyline points="10,17 15,12 10,7"/>
        <line x1="15" y1="12" x2="3" y2="12"/>
      </svg>
    </div>
    <h1 class="auth-title">Iniciar Sesión</h1>
    <p class="auth-sub">Ingresa tus credenciales para acceder al sistema</p>

    <div id="login-error" class="form-error" style="display:none"></div>

    <form class="auth-form" id="loginForm" onsubmit="doLogin(event)">
      <div class="form-group">
        <label>Correo electrónico</label>
        <input type="email" id="login-email" placeholder="ejemplo@correo.com" required autocomplete="email">
      </div>
      <div class="form-group">
        <label>Contraseña</label>
        <div class="input-icon-wrap">
          <input type="password" id="login-password" placeholder="Ingresa tu contraseña" required autocomplete="current-password">
          <button type="button" class="input-icon-btn" onclick="togglePass('login-password',this)">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-auth" id="loginBtn">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        Iniciar Sesión
      </button>
    </form>
    <p class="auth-footer">¿No tienes una cuenta? <a href="#" onclick="showRegister()">Regístrate aquí</a></p>
  </div>

  <!-- REGISTER CARD -->
  <div class="auth-card" id="registerCard" style="<?= $mode==='register'?'':'display:none' ?>">
    <div class="auth-icon" style="background:linear-gradient(135deg,#059669,#10b981)">
      <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2">
        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
        <circle cx="9" cy="7" r="4"/>
        <line x1="19" y1="8" x2="19" y2="14"/>
        <line x1="22" y1="11" x2="16" y2="11"/>
      </svg>
    </div>
    <h1 class="auth-title">Crear Cuenta</h1>
    <p class="auth-sub">Regístrate para participar en proyectos de impacto social</p>

    <div id="register-error" class="form-error" style="display:none"></div>
    <div id="register-success" class="form-success" style="display:none"></div>

    <form class="auth-form" id="registerForm" onsubmit="doRegister(event)">
      <div class="form-group">
        <label>Nombre completo</label>
        <input type="text" id="reg-nombre" placeholder="Tu nombre completo" required>
      </div>
      <div class="form-group">
        <label>Correo electrónico</label>
        <input type="email" id="reg-email" placeholder="ejemplo@correo.com" required>
      </div>
      <div class="form-group">
        <label>Contraseña</label>
        <div class="input-icon-wrap">
          <input type="password" id="reg-password" placeholder="Mínimo 6 caracteres" required>
          <button type="button" class="input-icon-btn" onclick="togglePass('reg-password',this)">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>
      <div class="form-group">
        <label>Confirmar contraseña</label>
        <input type="password" id="reg-confirm" placeholder="Repite tu contraseña" required>
      </div>
      <button type="submit" class="btn btn-secondary btn-auth" id="registerBtn">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Crear Cuenta
      </button>
    </form>
    <p class="auth-footer">¿Ya tienes una cuenta? <a href="#" onclick="showLogin()">Inicia sesión</a></p>
  </div>
</div>

<script src="js/main.js"></script>
<script>
function showRegister() {
  document.getElementById('loginCard').style.display = 'none';
  document.getElementById('registerCard').style.display = 'block';
}
function showLogin() {
  document.getElementById('registerCard').style.display = 'none';
  document.getElementById('loginCard').style.display = 'block';
}
function togglePass(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
}

async function doLogin(e) {
  e.preventDefault();
  const btn = document.getElementById('loginBtn');
  btn.disabled = true; btn.textContent = 'Iniciando sesión...';
  hideError('login-error');
  const email = document.getElementById('login-email').value;
  const password = document.getElementById('login-password').value;
  const res = await api('api/auth.php', { action: 'login', email, password });
  if (res.success) {
    window.location.href = 'panel.php';
  } else {
    showError('login-error', res.error || 'Error al iniciar sesión.');
    btn.disabled = false;
    btn.innerHTML = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg> Iniciar Sesión';
  }
}

async function doRegister(e) {
  e.preventDefault();
  const btn = document.getElementById('registerBtn');
  btn.disabled = true; btn.textContent = 'Creando cuenta...';
  hideError('register-error');
  const nombre = document.getElementById('reg-nombre').value;
  const email = document.getElementById('reg-email').value;
  const password = document.getElementById('reg-password').value;
  const confirm_password = document.getElementById('reg-confirm').value;
  if (password !== confirm_password) {
    showError('register-error', 'Las contraseñas no coinciden.');
    btn.disabled = false; btn.textContent = 'Crear Cuenta'; return;
  }
  const res = await api('api/auth.php', { action: 'register', nombre, email, password, confirm_password });
  if (res.success) {
    window.location.href = 'panel.php';
  } else {
    showError('register-error', res.error || 'Error al crear cuenta.');
    btn.disabled = false; btn.textContent = 'Crear Cuenta';
  }
}
</script>
</body>
</html>

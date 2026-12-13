<?php
require_once __DIR__.'/../config/db.php';
$user = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $pageTitle ?? 'Impacto Social' ?></title>
<link rel="stylesheet" href="css/style.css?v=<?= filemtime(__DIR__.'/../css/style.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div id="toast-container" class="toast-container"></div>

<nav class="navbar">
  <div class="nav-inner">
    <a href="index.php" class="nav-logo">
      <img src="<?= str_repeat('../', substr_count($_SERVER['PHP_SELF'],'/')-2) ?>images/servicio_social.png" alt="Servicio Social" style="height:32px;width:32px;border-radius:50%;object-fit:cover;">
      Impacto Social
    </a>
    <div class="nav-links">
      <a href="index.php" class="nav-link <?= $currentPage==='index'?'active':'' ?>">Inicio</a>
      <a href="panel.php" class="nav-link <?= $currentPage==='panel'?'active':'' ?>">Panel de Gestión</a>
      <a href="resultados.php" class="nav-link <?= $currentPage==='resultados'?'active':'' ?>">Resultados</a>
    </div>
    <div class="nav-right">
      <?php if($user): ?>
        <div class="user-menu" id="userMenu">
          <div class="user-avatar" style="background:<?= htmlspecialchars($user['color']) ?><?= !empty($user['foto']) ? ';padding:0' : '' ?>">
            <?php if (!empty($user['foto'])): ?>
            <img src="<?= htmlspecialchars($user['foto']) ?>" style="width:100%;height:100%;object-fit:cover;display:block" alt="">
            <?php else: ?>
            <?= htmlspecialchars($user['initials']) ?>
            <?php endif; ?>
          </div>
          <span class="user-name"><?= htmlspecialchars(explode(' ',$user['nombre'])[0]) ?></span>
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
          <div class="user-dropdown" id="userDropdown">
            <a href="panel.php">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;margin-right:6px"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
              Panel de Gestión
            </a>
            <a href="perfil.php">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;margin-right:6px"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              Perfil
            </a>
            <div class="divider"></div>
            <button onclick="logout()">
              <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:inline;margin-right:6px"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16,17 21,12 16,7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
              Cerrar Sesión
            </button>
          </div>
        </div>
      <?php else: ?>
        <button class="btn-login" onclick="window.location='login.php'">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          Iniciar Sesión
        </button>
      <?php endif; ?>
    </div>
  </div>
</nav>

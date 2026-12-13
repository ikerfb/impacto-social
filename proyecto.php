<?php
require_once 'config/db.php';
$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$db = getDB();
$stmt = $db->prepare("SELECT p.*, o.nombre as ods_nombre, o.color as ods_color, l.nombre as lider_nombre
                      FROM proyectos p
                      LEFT JOIN ods o ON p.ods_id = o.id
                      LEFT JOIN lideres l ON p.lider_id = l.id
                      WHERE p.id = ? AND p.estado != 'Descartado'");
$stmt->execute([$id]);
$proyecto = $stmt->fetch();
if (!$proyecto) { header('Location: index.php'); exit; }

$enrolled = false;
$enrollRole = '';
$pendiente = false;
$user = getCurrentUser();
if ($user) {
    $s = $db->prepare("SELECT rol_proyecto, estado FROM inscripciones WHERE usuario_id=? AND proyecto_id=?");
    $s->execute([$user['id'], $id]);
    $insc = $s->fetch();
    if ($insc && $insc['estado'] === 'Aprobado') { $enrolled = true; $enrollRole = $insc['rol_proyecto']; }
    elseif ($insc && $insc['estado'] === 'Pendiente') { $pendiente = true; }
    // Admin is considered enrolled if they are the leader of this project
    if (!$enrolled && $user['rol'] === 'admin') {
        $s2 = $db->prepare("SELECT l.id FROM lideres l JOIN proyectos p ON p.lider_id=l.id WHERE l.usuario_id=? AND p.id=?");
        $s2->execute([$user['id'], $id]);
        if ($s2->fetch()) { $enrolled = true; $enrollRole = 'Líder'; }
    }
    // Super Admin ve toda la información del proyecto como si estuviera inscrito, pero en modo de solo lectura (no puede editar)
    if (!$enrolled && $user['rol'] === 'superadmin') {
        $enrolled = true;
        $enrollRole = 'Super Admin';
    }
}

// Count pending enrollment requests (for project leader)
$pendienteCount = 0;
if ($user && $user['rol'] === 'admin' && $enrolled && $enrollRole === 'Líder') {
    $stmtPendCnt = $db->prepare("SELECT COUNT(*) FROM inscripciones WHERE proyecto_id=? AND estado='Pendiente'");
    $stmtPendCnt->execute([$id]);
    $pendienteCount = intval($stmtPendCnt->fetchColumn());
}

// Timeline
$stmtTl = $db->prepare("SELECT * FROM timeline WHERE proyecto_id=? ORDER BY fecha ASC");
$stmtTl->execute([$id]);
$timeline = $stmtTl->fetchAll();

// Activities
$stmtAct = $db->prepare("SELECT * FROM actividades WHERE proyecto_id=? AND estado='Publicado' ORDER BY fecha ASC");
$stmtAct->execute([$id]);
$actividades = $stmtAct->fetchAll();
$actComp = count(array_filter($actividades, fn($a) => true)); // all published
$actPend = max(0, $proyecto['actividades_total'] - $proyecto['actividades_completadas']);

// Metrics
$stmtM = $db->prepare("SELECT * FROM metricas WHERE proyecto_id=?");
$stmtM->execute([$id]);
$metrics = $stmtM->fetch();

// Horas de servicio aprobadas
$stmtHorasSrv = $db->prepare("SELECT COALESCE(SUM(horas),0) FROM horas_servicio WHERE proyecto_id=? AND estado='Aprobado'");
$stmtHorasSrv->execute([$id]);
$horasServicioAprobadas = intval($stmtHorasSrv->fetchColumn());

// Multimedia / Galería
$stmtMedia = $db->prepare("SELECT * FROM multimedia WHERE proyecto_id=? ORDER BY created_at DESC");
$stmtMedia->execute([$id]);
$multimedia = $stmtMedia->fetchAll();

// Evolución del progreso (histórico, alimentado desde Métricas)
try { $db->exec("CREATE TABLE IF NOT EXISTS progreso_historial (id INT AUTO_INCREMENT PRIMARY KEY, proyecto_id INT NOT NULL, progreso INT DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB"); } catch (PDOException $e) {}
$stmtHist = $db->prepare("SELECT progreso, created_at FROM progreso_historial WHERE proyecto_id=? ORDER BY created_at ASC, id ASC");
$stmtHist->execute([$id]);
$progresoHistorial = $stmtHist->fetchAll();
$evolLabels = ['Inicio'];
$evolData   = [0];
foreach ($progresoHistorial as $h) {
    $evolLabels[] = date('d/m/y', strtotime($h['created_at']));
    $evolData[]   = intval($h['progreso']);
}

$pageTitle = htmlspecialchars($proyecto['nombre']) . ' — Impacto Social';
require_once 'includes/header.php';
?>

<div style="--primary:<?= htmlspecialchars($proyecto['color_primario'] ?: '#2563eb') ?>;--secondary:<?= htmlspecialchars($proyecto['color_secundario'] ?: '#14b8a6') ?>">
<div style="background:#fff;border-bottom:1px solid var(--gray-200)">
  <div class="project-detail-inner" style="padding:1.25rem 1.5rem">
    <button class="back-link" onclick="history.back()">
      <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><polyline points="15,18 9,12 15,6"/></svg>
      Volver al Panel
    </button>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
      <div>
        <div class="project-detail-title">
          <?= htmlspecialchars($proyecto['nombre']) ?>
          <span class="status-badge status-<?= str_replace(' ','',$proyecto['estado']) ?>"><?= $proyecto['estado'] ?></span>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.85rem;margin-top:.5rem;font-size:.85rem;color:var(--gray-500)">
          <span><?= $proyecto['codigo'] ?></span>
          <span style="background:<?= htmlspecialchars($proyecto['ods_color']??'#2563eb') ?>;color:#fff;padding:.2rem .6rem;border-radius:2rem;font-size:.75rem;font-weight:700">ODS <?= $proyecto['ods_id'] ?></span>
          <?php if($proyecto['ubicacion']): ?>
          <span style="display:flex;align-items:center;gap:.3rem">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
            <?= htmlspecialchars($proyecto['ubicacion']) ?>
          </span>
          <?php endif; ?>
        </div>
        <?php if($proyecto['descripcion']): ?>
        <p style="color:var(--gray-500);font-size:.88rem;margin-top:.5rem;max-width:600px"><?= htmlspecialchars($proyecto['descripcion']) ?></p>
        <?php endif; ?>
      </div>
      <div style="text-align:right;flex-shrink:0">
        <?php if ($user && $user['rol']==='admin' && $enrolled && $enrollRole==='Líder'): ?>
        <button class="btn btn-outline btn-sm" style="margin-bottom:.75rem<?= $proyecto['estado']==='En revisión'?';opacity:.5;cursor:not-allowed':'' ?>" <?= $proyecto['estado']==='En revisión' ? 'disabled title="Disponible cuando el Super Admin apruebe tu proyecto"' : 'onclick="abrirEditarApariencia()"' ?>>
          ✏️ Editar Proyecto
        </button>
        <?php endif; ?>
        <div style="font-size:.8rem;color:var(--gray-400);margin-bottom:.2rem">Avance General</div>
        <div style="font-size:2.2rem;font-weight:800;color:var(--primary);line-height:1"><?= $proyecto['progreso'] ?>%</div>
        <div style="width:120px;height:6px;background:var(--gray-200);border-radius:3px;margin-top:.4rem;margin-left:auto">
          <div style="height:100%;width:<?= $proyecto['progreso'] ?>%;background:var(--primary);border-radius:3px"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div style="max-width:1200px;margin:0 auto;padding:1.5rem">

  <?php if (!empty($proyecto['banner_mensaje'])): ?>
  <div style="background:linear-gradient(135deg,var(--primary),var(--secondary));color:#fff;padding:1rem 1.5rem;border-radius:var(--radius);margin-bottom:1.25rem;font-weight:600;text-align:center;box-shadow:var(--shadow)">
    <?= htmlspecialchars($proyecto['banner_mensaje']) ?>
  </div>
  <?php endif; ?>

  <!-- KPI ROW -->
  <div class="project-kpi-grid">
    <div class="project-kpi">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
        <div style="width:38px;height:38px;border-radius:var(--radius-sm);background:#dbeafe;display:flex;align-items:center;justify-content:center">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#2563eb"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div style="font-size:.8rem;color:var(--gray-400)">Usuarios alcanzados</div>
      </div>
      <div class="project-kpi-val"><?= $proyecto['usuarios_actuales'] ?> <span style="font-size:.9rem;font-weight:400;color:var(--gray-400)">/ <?= $proyecto['usuarios_objetivo'] ?></span></div>
      <div style="height:4px;background:var(--gray-200);border-radius:2px;margin-top:.5rem"><div style="height:100%;width:<?= $proyecto['usuarios_objetivo']>0?min(100,round($proyecto['usuarios_actuales']/$proyecto['usuarios_objetivo']*100)):0 ?>%;background:#2563eb;border-radius:2px"></div></div>
    </div>
    <div class="project-kpi">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
        <div style="width:38px;height:38px;border-radius:var(--radius-sm);background:#d1fae5;display:flex;align-items:center;justify-content:center">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#059669"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>
        </div>
        <div style="font-size:.8rem;color:var(--gray-400)">Actividades completadas</div>
      </div>
      <div class="project-kpi-val"><?= $proyecto['actividades_completadas'] ?> <span style="font-size:.9rem;font-weight:400;color:var(--gray-400)">/ <?= $proyecto['actividades_total'] ?></span></div>
      <div style="height:4px;background:var(--gray-200);border-radius:2px;margin-top:.5rem"><div style="height:100%;width:<?= $proyecto['actividades_total']>0?min(100,round($proyecto['actividades_completadas']/$proyecto['actividades_total']*100)):0 ?>%;background:#059669;border-radius:2px"></div></div>
    </div>
    <div class="project-kpi">
      <div style="display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem">
        <div style="width:38px;height:38px;border-radius:var(--radius-sm);background:#f3e8ff;display:flex;align-items:center;justify-content:center">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="#7c3aed"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
        </div>
        <div style="font-size:.8rem;color:var(--gray-400)">Horas de servicio realizadas</div>
      </div>
      <div class="project-kpi-val"><?= $horasServicioAprobadas ?><span style="font-size:.9rem;font-weight:400;color:var(--gray-400)"> h aprobadas</span></div>
    </div>
  </div>

  <?php if (!$enrolled && !$user): ?>
  <!-- BANNER LOGIN -->
  <div class="login-banner">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
    <span>Inicia sesión e inscríbete en este proyecto para ver el timeline completo, actividades y más detalles.
    <a href="login.php">Iniciar Sesión</a></span>
  </div>
  <?php elseif (!$enrolled && $user && $user['rol'] === 'usuario'): ?>
  <?php if ($pendiente): ?>
  <div class="login-banner" style="background:#fffbeb;border-color:#fcd34d;color:#92400e">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
    <span>Tu solicitud de inscripción está <strong>pendiente de aprobación</strong> por el administrador del proyecto. Te notificaremos cuando sea aceptada.</span>
  </div>
  <?php else: ?>
  <div class="login-banner" style="background:#f0fdf4;border-color:#86efac;color:#166534">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <span>No estás inscrito en este proyecto. <button onclick="inscribirse()" style="background:none;border:none;color:var(--primary);font-weight:600;cursor:pointer;font-size:inherit">¡Inscribirme ahora!</button></span>
  </div>
  <?php endif; ?>
  <?php endif; ?>

  <?php if (!$enrolled): ?>
  <!-- TABS SIN INSCRIPCIÓN -->
  <div class="project-tabs">
    <button class="project-tab active" data-tab="galeria">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg>
      Galería Multimedia
    </button>
    <button class="project-tab" data-tab="info">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      Información
    </button>
  </div>
  <div id="ptab-galeria" class="project-tab-content active">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;margin-bottom:1rem">Galería del Proyecto</h3>
      <?php if (empty($multimedia)): ?>
      <div class="empty-state"><svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg><p>El líder aún no ha agregado imágenes ni videos.</p></div>
      <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem">
        <?php foreach ($multimedia as $m): ?>
        <div style="aspect-ratio:4/3;border-radius:var(--radius-sm);overflow:hidden;background:var(--gray-100)">
          <?php if ($m['tipo']==='video'): ?>
          <video src="<?= htmlspecialchars($m['archivo']) ?>" controls style="width:100%;height:100%;object-fit:cover;display:block"></video>
          <?php else: ?>
          <img src="<?= htmlspecialchars($m['archivo']) ?>" alt="<?= htmlspecialchars($m['nombre']) ?>" style="width:100%;height:100%;object-fit:cover;display:block">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div id="ptab-info" class="project-tab-content" style="display:none">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;margin-bottom:1.25rem">Información del Proyecto</h3>
      <div style="display:flex;flex-direction:column;gap:0">
        <?php
        $infoRows = [
          ['Líder del Proyecto', $proyecto['lider_nombre'] ?? '—'],
          ['Fecha de Inicio', $proyecto['fecha_inicio'] ?? '—'],
          ['Usuarios Totales', $proyecto['usuarios_actuales']],
          ['Ubicación', $proyecto['ubicacion'] ?? '—'],
          ['ODS Asociado', 'ODS '.$proyecto['ods_id']],
          ['Temporada', $proyecto['temporada'] ?? '—'],
        ];
        foreach ($infoRows as $row): ?>
        <div style="display:flex;justify-content:space-between;padding:.85rem 0;border-bottom:1px solid var(--gray-100)">
          <span style="color:var(--gray-500);font-size:.88rem"><?= $row[0] ?></span>
          <span style="font-weight:600;font-size:.88rem;color:var(--gray-900)"><?= htmlspecialchars((string)$row[1]) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php else: ?>
  <!-- TABS CON INSCRIPCIÓN -->
  <div class="project-tabs">
    <button class="project-tab active" data-tab="timeline-p">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>
      Timeline
    </button>
    <button class="project-tab" data-tab="actividades-p">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      Actividades
    </button>
    <button class="project-tab" data-tab="dashboard-p">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="18" y="3" width="4" height="18"/><rect x="10" y="8" width="4" height="13"/><rect x="2" y="13" width="4" height="8"/></svg>
      Dashboard
    </button>
    <button class="project-tab" data-tab="galeria-p">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg>
      Galería
    </button>
    <button class="project-tab" data-tab="info-p">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      Información
    </button>
    <?php if ($user && $user['rol']==='admin' && $enrolled && $enrollRole==='Líder'): ?>
    <button class="project-tab" data-tab="solicitudes-p" onclick="loadSolicitudes()">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Aceptar<?php if($pendienteCount>0): ?> <span style="background:#ef4444;color:#fff;border-radius:2rem;padding:.1rem .45rem;font-size:.72rem;font-weight:700;margin-left:.3rem"><?= $pendienteCount ?></span><?php endif; ?>
    </button>
    <?php endif; ?>
  </div>

  <!-- TIMELINE TAB -->
  <div id="ptab-timeline-p" class="project-tab-content active">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;color:var(--gray-900);margin-bottom:1.25rem">Timeline del Proyecto</h3>
      <?php if (empty($timeline)): ?>
      <div class="empty-state"><svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg><p>No hay eventos en el timeline aún.</p></div>
      <?php else: ?>
      <div class="timeline-list">
        <?php foreach ($timeline as $t): $dotClass = strtolower($t['tipo']??'actividad'); ?>
        <div class="timeline-item">
          <div class="timeline-dot <?= $dotClass ?>"></div>
          <div class="timeline-content">
            <div class="timeline-date-type">
              <span><?= htmlspecialchars($t['fecha']??'') ?></span>
              <span class="timeline-type-tag tag-<?= $dotClass ?>"><?= htmlspecialchars($t['tipo']??'') ?></span>
              <?php if($t['evidencia']): ?><span class="timeline-type-tag tag-evidencia">📎 Evidencia</span><?php endif; ?>
            </div>
            <div class="timeline-title"><?= htmlspecialchars($t['titulo']) ?></div>
            <div class="timeline-desc"><?= htmlspecialchars($t['descripcion']??'') ?></div>
            <?php if($t['evidencia']): ?>
            <div style="display:flex;gap:.5rem;margin-top:.5rem">
              <div style="width:52px;height:52px;background:var(--gray-100);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="var(--gray-400)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg>
              </div>
              <div style="width:52px;height:52px;background:var(--gray-100);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="var(--gray-400)"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ACTIVIDADES TAB -->
  <div id="ptab-actividades-p" class="project-tab-content" style="display:none">
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.25rem">
      <div class="act-stat">
        <div class="act-stat-val" style="color:var(--green)">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg>
          <?= $proyecto['actividades_completadas'] ?>
        </div>
        <div class="act-stat-lbl">Completadas</div>
      </div>
      <div class="act-stat">
        <div class="act-stat-val" style="color:var(--orange)">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
          <?= $actPend ?>
        </div>
        <div class="act-stat-lbl">Pendientes</div>
      </div>
      <div class="act-stat">
        <div class="act-stat-val" style="color:var(--primary)">
          <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>
          <?= $proyecto['actividades_total'] ?>
        </div>
        <div class="act-stat-lbl">Total</div>
      </div>
    </div>
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.25rem;box-shadow:var(--shadow);margin-bottom:1rem">
      <div style="font-size:.88rem;color:var(--gray-600);display:flex;justify-content:space-between;margin-bottom:.5rem">
        <span>Progreso de Actividades</span>
        <span style="font-weight:600"><?= $proyecto['actividades_total']>0?round($proyecto['actividades_completadas']/$proyecto['actividades_total']*100):0 ?>%</span>
      </div>
      <div style="height:8px;background:var(--gray-200);border-radius:4px"><div style="height:100%;background:var(--primary);border-radius:4px;width:<?= $proyecto['actividades_total']>0?round($proyecto['actividades_completadas']/$proyecto['actividades_total']*100):0 ?>%"></div></div>
    </div>
    <div class="scheduled-activities">
      <h3>Actividades Programadas <span style="font-size:.78rem;font-weight:400;color:var(--gray-400)"><?= count($actividades) ?> actividades</span></h3>
      <?php if (empty($actividades)): ?>
      <div class="empty-state"><p>No hay actividades publicadas.</p></div>
      <?php else: ?>
      <?php foreach($actividades as $act): ?>
      <div class="act-row">
        <div>
          <div class="act-name"><?= htmlspecialchars($act['titulo']) ?></div>
          <div class="act-date"><?= htmlspecialchars($act['fecha']??'') ?> · <?= htmlspecialchars($act['tipo']) ?></div>
        </div>
        <span class="status-badge <?= $act['estado']==='Publicado'?'status-Activo':'status-revision' ?>"><?= $act['estado'] ?></span>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- DASHBOARD TAB -->
  <div id="ptab-dashboard-p" class="project-tab-content" style="display:none">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
      <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.25rem;box-shadow:var(--shadow)">
        <h3 style="font-size:.9rem;font-weight:700;color:var(--gray-700);margin-bottom:1rem">Resumen de Métricas</h3>
        <?php
        $dashMetrics = [
          ['Usuarios alcanzados',    $proyecto['usuarios_actuales'],    $proyecto['usuarios_objetivo'],    '#2563eb'],
          ['Actividades completadas',$proyecto['actividades_completadas'],$proyecto['actividades_total'],  '#059669'],
        ];
        foreach($dashMetrics as $dm):
          $pct = $dm[2]>0?min(100,round($dm[1]/$dm[2]*100)):0;
        ?>
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.85rem">
          <div style="width:28px;height:28px;border-radius:var(--radius-sm);background:<?= $dm[3] ?>22;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <div style="width:8px;height:8px;border-radius:50%;background:<?= $dm[3] ?>"></div>
          </div>
          <div style="flex:1">
            <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:.2rem">
              <span style="color:var(--gray-500)"><?= $dm[0] ?></span>
              <span style="font-weight:600"><?= $dm[1] ?> / <?= $dm[2] ?> (<?= $pct ?>%)</span>
            </div>
            <div style="height:5px;background:var(--gray-100);border-radius:3px"><div style="height:100%;width:<?= $pct ?>%;background:<?= $dm[3] ?>;border-radius:3px"></div></div>
          </div>
        </div>
        <?php endforeach; ?>
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.85rem">
          <div style="width:28px;height:28px;border-radius:var(--radius-sm);background:#f3e8ff;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <div style="width:8px;height:8px;border-radius:50%;background:#7c3aed"></div>
          </div>
          <div style="flex:1">
            <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:.2rem">
              <span style="color:var(--gray-500)">Horas de servicio realizadas</span>
              <span style="font-weight:600"><?= $horasServicioAprobadas ?> h aprobadas</span>
            </div>
            <div style="height:5px;background:var(--gray-100);border-radius:3px"></div>
          </div>
        </div>
      </div>
      <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.25rem;box-shadow:var(--shadow)">
        <h3 style="font-size:.9rem;font-weight:700;color:var(--gray-700);margin-bottom:1rem">Información del Proyecto</h3>
        <?php
        $infoRows2 = [
          ['Líder del Proyecto', $proyecto['lider_nombre']??'—'],
          ['Fecha de Inicio', $proyecto['fecha_inicio']??'—'],
          ['Usuarios Totales', $proyecto['usuarios_actuales']],
          ['Ubicación', $proyecto['ubicacion']??'—'],
        ];
        foreach($infoRows2 as $row): ?>
        <div style="display:flex;justify-content:space-between;padding:.65rem 0;border-bottom:1px solid var(--gray-100);font-size:.85rem">
          <span style="color:var(--gray-500)"><?= $row[0] ?></span>
          <span style="font-weight:600;color:var(--gray-900)"><?= htmlspecialchars((string)$row[1]) ?></span>
        </div>
        <?php endforeach; ?>
        <?php if($metrics): ?>
        <div style="margin-top:1rem;padding-top:.75rem;border-top:1px solid var(--gray-100)">
          <div style="font-size:.82rem;color:var(--gray-500);margin-bottom:.5rem;font-weight:600">Métricas de Impacto</div>
          <div style="display:flex;gap:1rem">
            <div style="text-align:center">
              <div style="font-size:1.2rem;font-weight:800;color:var(--primary)"><?= $metrics['satisfaccion'] ?>%</div>
              <div style="font-size:.72rem;color:var(--gray-400)">Satisfacción</div>
            </div>
            <div style="text-align:center">
              <div style="font-size:1.2rem;font-weight:800;color:var(--green)"><?= $metrics['sesiones_realizadas'] ?></div>
              <div style="font-size:.72rem;color:var(--gray-400)">Sesiones</div>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.25rem;box-shadow:var(--shadow);margin-top:1.25rem">
      <h3 style="font-size:.9rem;font-weight:700;color:var(--gray-700);margin-bottom:1rem">Evolución del Proyecto</h3>
      <div style="height:200px;position:relative"><canvas id="chartEvolucion"></canvas></div>
    </div>
  </div>
  <!-- GALERÍA TAB (inscritos) -->
  <div id="ptab-galeria-p" class="project-tab-content" style="display:none">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;margin-bottom:1rem">Galería del Proyecto</h3>
      <?php if (empty($multimedia)): ?>
      <div class="empty-state"><svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg><p>El líder aún no ha agregado imágenes ni videos.</p></div>
      <?php else: ?>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem">
        <?php foreach ($multimedia as $m): ?>
        <div style="aspect-ratio:4/3;border-radius:var(--radius-sm);overflow:hidden;background:var(--gray-100)">
          <?php if ($m['tipo']==='video'): ?>
          <video src="<?= htmlspecialchars($m['archivo']) ?>" controls style="width:100%;height:100%;object-fit:cover;display:block"></video>
          <?php else: ?>
          <img src="<?= htmlspecialchars($m['archivo']) ?>" alt="<?= htmlspecialchars($m['nombre']) ?>" style="width:100%;height:100%;object-fit:cover;display:block">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- INFORMACIÓN TAB (inscritos) -->
  <div id="ptab-info-p" class="project-tab-content" style="display:none">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;margin-bottom:1.25rem">Información del Proyecto</h3>
      <div style="display:flex;flex-direction:column;gap:0">
        <?php
        $infoRowsEnrolled = [
          ['Líder del Proyecto', $proyecto['lider_nombre'] ?? '—'],
          ['Fecha de Inicio', $proyecto['fecha_inicio'] ?? '—'],
          ['Fecha de Fin', $proyecto['fecha_fin'] ?? '—'],
          ['Usuarios Totales', $proyecto['usuarios_actuales']],
          ['Usuarios Objetivo', $proyecto['usuarios_objetivo']],
          ['Ubicación', $proyecto['ubicacion'] ?? '—'],
          ['ODS Asociado', 'ODS '.$proyecto['ods_id'].' — '.($proyecto['ods_nombre']??'')],
          ['Temporada', $proyecto['temporada'] ?? '—'],
        ];
        foreach ($infoRowsEnrolled as $row): ?>
        <div style="display:flex;justify-content:space-between;padding:.85rem 0;border-bottom:1px solid var(--gray-100)">
          <span style="color:var(--gray-500);font-size:.88rem"><?= $row[0] ?></span>
          <span style="font-weight:600;font-size:.88rem;color:var(--gray-900)"><?= htmlspecialchars((string)$row[1]) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <?php if ($user && $user['rol']==='admin' && $enrolled && $enrollRole==='Líder'): ?>
  <!-- SOLICITUDES TAB (solo líder) -->
  <div id="ptab-solicitudes-p" class="project-tab-content" style="display:none">
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <h3 style="font-size:.95rem;font-weight:700;margin-bottom:.4rem">Solicitudes de Inscripción</h3>
      <p style="font-size:.83rem;color:var(--gray-400);margin-bottom:1.25rem">Usuarios que quieren unirse al proyecto. Acéptalos para que puedan ver el contenido.</p>
      <div id="solicitudes-list">
        <div class="empty-state"><svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><p>Cargando solicitudes...</p></div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php endif; ?>
</div>
</div>

<?php if ($user && $user['rol']==='admin' && $enrolled && $enrollRole==='Líder'): ?>
<!-- MODAL: EDITAR APARIENCIA DEL PROYECTO (LÍDER) -->
<div class="modal-overlay" id="modalPersonalizar">
  <div class="modal" style="max-width:680px">
    <div class="modal-header">
      <span class="modal-title">🎨 Editar Proyecto — Apariencia Pública</span>
      <button class="modal-close" onclick="closeModal('modalPersonalizar')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="pers-proyecto-id" value="<?= $id ?>">
      <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:1rem">Así es como verán tu proyecto las personas que aún no están inscritas.</p>
      <div class="personalize-grid">
        <div class="form-card">
          <h3>🎨 Colores del Proyecto</h3>
          <div class="form-group">
            <label>Color Primario</label>
            <div style="display:flex;align-items:center;gap:.75rem">
              <div class="color-preview-outer">
                <div id="preview-cp" style="width:100%;height:100%;background:#2563eb;border-radius:4px"></div>
                <input type="color" id="color-primary-input" value="#2563eb" data-preview="preview-cp" class="color-picker-input" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer">
              </div>
              <input type="text" id="cp-hex" value="#2563eb" style="flex:1" oninput="document.getElementById('color-primary-input').value=this.value;document.getElementById('preview-cp').style.background=this.value;updateColorPreview()">
            </div>
          </div>
          <div class="form-group">
            <label>Color Secundario</label>
            <div style="display:flex;align-items:center;gap:.75rem">
              <div class="color-preview-outer">
                <div id="preview-cs" style="width:100%;height:100%;background:#14b8a6;border-radius:4px"></div>
                <input type="color" id="color-secondary-input" value="#14b8a6" data-preview="preview-cs" class="color-picker-input" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer">
              </div>
              <input type="text" id="cs-hex" value="#14b8a6" style="flex:1" oninput="document.getElementById('color-secondary-input').value=this.value;document.getElementById('preview-cs').style.background=this.value;updateColorPreview()">
            </div>
          </div>
          <div style="margin-top:.75rem">
            <label style="font-size:.82rem;color:var(--gray-500);margin-bottom:.5rem;display:block">Vista previa:</label>
            <div style="display:flex;gap:.75rem">
              <button id="preview-btn-primary" class="btn" style="background:#2563eb;color:#fff;flex:1" type="button">Primario</button>
              <button id="preview-btn-secondary" class="btn" style="background:#14b8a6;color:#fff;flex:1" type="button">Secundario</button>
            </div>
          </div>
        </div>
        <div class="form-card">
          <h3>📝 Contenido Personalizado</h3>
          <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:1rem">Mensaje destacado que verán los visitantes.</p>
          <div class="form-group"><label>Mensaje de Banner</label>
            <input type="text" id="pers-banner" placeholder="Ej. ¡Únete a nuestra causa!">
          </div>
        </div>
      </div>
      <div class="form-card">
        <h3>🖼️ Galería Multimedia</h3>
        <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:.75rem">Imágenes y videos que se mostrarán en la página pública del proyecto.</p>
        <div style="display:flex;gap:.5rem;margin-bottom:.75rem">
          <button class="btn btn-outline btn-sm" type="button" onclick="document.getElementById('galeria-img').click()">🖼️ Imagen</button>
          <button class="btn btn-outline btn-sm" type="button" onclick="document.getElementById('galeria-vid').click()">📹 Video</button>
          <input type="file" id="galeria-img" style="display:none" accept="image/*" multiple onchange="subirGaleria(this)">
          <input type="file" id="galeria-vid" style="display:none" accept="video/*" multiple onchange="subirGaleria(this)">
        </div>
        <div class="media-grid" id="galeriaGrid"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalPersonalizar')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarApariencia()">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13 7,21"/><polyline points="7,3 7,8 15,8"/></svg>
        Guardar Cambios
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
<script>
const PROJ_ID = <?= $id ?>;
const ENROLLED = <?= $enrolled ? 'true' : 'false' ?>;

// Tabs
document.querySelectorAll('.project-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.project-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.project-tab-content').forEach(c => { c.style.display='none'; c.classList.remove('active'); });
    tab.classList.add('active');
    const target = document.getElementById('ptab-' + tab.dataset.tab);
    if (target) { target.style.display = 'block'; target.classList.add('active'); }
    if (tab.dataset.tab === 'dashboard-p') initDashChart();
  });
});

// Inscribirse
async function inscribirse() {
  const res = await api('api/projects.php', { action: 'enroll', proyecto_id: PROJ_ID });
  if (res.success) { toast('Solicitud enviada. El administrador revisará tu inscripción.'); setTimeout(() => location.reload(), 1800); }
  else toast(res.error || 'Error al inscribirse.', 'error');
}

// Cargar solicitudes de inscripción (líder)
let solicitudesLoaded = false;
async function loadSolicitudes() {
  if (solicitudesLoaded) return;
  solicitudesLoaded = true;
  const res = await api(`api/projects.php?action=pending_enrollments&proyecto_id=${PROJ_ID}`);
  const list = document.getElementById('solicitudes-list');
  if (!list) return;
  if (!res.success) { list.innerHTML = `<div class="empty-state"><p>Error al cargar solicitudes.</p></div>`; return; }
  if (!res.data || res.data.length === 0) {
    list.innerHTML = `<div class="empty-state"><svg width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><p>No hay solicitudes pendientes en este momento.</p></div>`;
    return;
  }
  list.innerHTML = res.data.map(u => `
    <div id="sol-${u.id}" style="display:flex;align-items:center;gap:1rem;padding:.9rem 0;border-bottom:1px solid var(--gray-100)">
      <div style="width:40px;height:40px;border-radius:50%;background:${u.color||'#2563eb'};display:flex;align-items:center;justify-content:center;font-size:.85rem;font-weight:800;color:#fff;flex-shrink:0;overflow:hidden">${u.foto?`<img src="${BASE}${u.foto}" style="width:100%;height:100%;object-fit:cover;display:block">`:(u.iniciales||'?')}</div>
      <div style="flex:1;min-width:0">
        <div style="font-weight:600;font-size:.9rem;color:var(--gray-900)">${u.nombre}</div>
        <div style="font-size:.78rem;color:var(--gray-400)">${u.email} · Solicitado ${new Date(u.fecha_inscripcion).toLocaleDateString('es-MX',{day:'2-digit',month:'short',year:'numeric'})}</div>
      </div>
      <div style="display:flex;gap:.5rem;flex-shrink:0">
        <button onclick="aprobarSolicitud(${u.id})" class="btn btn-primary btn-sm" style="padding:.35rem .85rem;font-size:.8rem">Aceptar</button>
        <button onclick="rechazarSolicitud(${u.id})" class="btn btn-outline btn-sm" style="padding:.35rem .85rem;font-size:.8rem;color:#ef4444;border-color:#fca5a5">Rechazar</button>
      </div>
    </div>
  `).join('');
}

async function aprobarSolicitud(inscId) {
  const res = await api('api/projects.php', { action: 'approve_enroll', inscripcion_id: inscId });
  if (res.success) {
    const el = document.getElementById('sol-' + inscId);
    if (el) el.remove();
    toast('Usuario aprobado. Ya puede ver la información del proyecto.');
    const list = document.getElementById('solicitudes-list');
    if (list && !list.querySelector('[id^="sol-"]')) {
      list.innerHTML = `<div class="empty-state"><svg width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><p>No hay solicitudes pendientes en este momento.</p></div>`;
    }
  } else toast(res.error || 'Error al aprobar.', 'error');
}

async function rechazarSolicitud(inscId) {
  const res = await api('api/projects.php', { action: 'reject_enroll', inscripcion_id: inscId });
  if (res.success) {
    const el = document.getElementById('sol-' + inscId);
    if (el) el.remove();
    toast('Solicitud rechazada.');
    const list = document.getElementById('solicitudes-list');
    if (list && !list.querySelector('[id^="sol-"]')) {
      list.innerHTML = `<div class="empty-state"><svg width="36" height="36" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><p>No hay solicitudes pendientes en este momento.</p></div>`;
    }
  } else toast(res.error || 'Error al rechazar.', 'error');
}

// Editar Proyecto (apariencia pública) — solo líder
function agregarMediaThumb(grid, media) {
  const thumb = document.createElement('div');
  thumb.className = 'media-thumb';
  if (media.tipo === 'video') {
    thumb.innerHTML = `<video src="${BASE}${media.archivo}" muted style="width:100%;height:100%;object-fit:cover"></video>`;
  } else {
    thumb.innerHTML = `<img src="${BASE}${media.archivo}" style="width:100%;height:100%;object-fit:cover">`;
  }
  const del = document.createElement('button');
  del.type = 'button';
  del.title = 'Eliminar';
  del.style.cssText = 'position:absolute;top:4px;right:4px;width:22px;height:22px;border:none;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;cursor:pointer;font-size:.85rem;line-height:1;display:flex;align-items:center;justify-content:center';
  del.textContent = '×';
  del.onclick = async () => {
    const res = await api('api/projects.php', { action: 'delete_media', id: media.id });
    if (res.success) { thumb.remove(); toast('Archivo eliminado.'); }
    else toast(res.error || 'Error al eliminar.', 'error');
  };
  thumb.appendChild(del);
  grid.appendChild(thumb);
}

async function subirGaleria(input) {
  const grid = document.getElementById('galeriaGrid');
  const files = Array.from(input.files);
  for (const file of files) {
    const fd = new FormData();
    fd.append('action', 'upload_media');
    fd.append('proyecto_id', PROJ_ID);
    fd.append('archivo', file);
    const res = await api('api/projects.php', fd);
    if (res.success) agregarMediaThumb(grid, { id: res.id, tipo: res.tipo, archivo: res.archivo });
    else toast(res.error || 'Error al subir archivo.', 'error');
  }
  if (files.length) toast('Archivos subidos.');
  input.value = '';
}

async function abrirEditarApariencia() {
  const res = await api(`api/projects.php?action=get&id=${PROJ_ID}`);
  if (!res.success) { toast('No se pudo cargar el proyecto.', 'error'); return; }
  const p = res.data;
  const cp = p.color_primario || '#2563eb';
  const cs = p.color_secundario || '#14b8a6';
  document.getElementById('color-primary-input').value = cp;
  document.getElementById('color-secondary-input').value = cs;
  document.getElementById('cp-hex').value = cp;
  document.getElementById('cs-hex').value = cs;
  document.getElementById('preview-cp').style.background = cp;
  document.getElementById('preview-cs').style.background = cs;
  document.getElementById('pers-banner').value = p.banner_mensaje || '';
  const grid = document.getElementById('galeriaGrid');
  grid.innerHTML = '';
  (p.multimedia || []).forEach(m => agregarMediaThumb(grid, m));
  updateColorPreview();
  openModal('modalPersonalizar');
}

async function guardarApariencia() {
  const res = await api('api/projects.php', {
    action: 'save_colors',
    proyecto_id: PROJ_ID,
    color_primario: document.getElementById('color-primary-input').value,
    color_secundario: document.getElementById('color-secondary-input').value,
    banner_mensaje: document.getElementById('pers-banner').value
  });
  if (res.success) {
    toast('Cambios guardados exitosamente.');
    closeModal('modalPersonalizar');
    setTimeout(() => location.reload(), 1000);
  } else {
    toast(res.error || 'Error al guardar.', 'error');
  }
}

// Dashboard chart
let dashChart = null;
function initDashChart() {
  if (dashChart) return;
  const labels = <?= json_encode($evolLabels, JSON_UNESCAPED_UNICODE) ?>;
  const data = <?= json_encode($evolData) ?>;
  dashChart = makeLineChart('chartEvolucion', labels, [{
    label: 'Progreso %',
    data: data,
    borderColor: '<?= $proyecto['color_primario']??'#2563eb' ?>',
    backgroundColor: '<?= $proyecto['color_primario']??'#2563eb' ?>22',
    fill: true,
    pointBackgroundColor: '<?= $proyecto['color_primario']??'#2563eb' ?>'
  }], {
    scales: {
      x: { grid: { display: false } },
      y: { grid: { color: '#f1f5f9' }, min: 0, max: 100, ticks: { stepSize: 20, callback: v => v + '%' } }
    }
  });
}
</script>

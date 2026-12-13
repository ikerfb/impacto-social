<?php
$pageTitle = 'Impacto Social — Plataforma de Impacto Social';
require_once 'includes/header.php';

// Estadísticas reales del hero (se recalculan con cada carga según el estado actual de la BD)
$db = getDB();
$statProyectosActivos = intval($db->query("SELECT COUNT(*) FROM proyectos WHERE estado='Activo'")->fetchColumn());
$statLideres          = intval($db->query("SELECT COUNT(*) FROM lideres")->fetchColumn());
$statBeneficiarios    = intval($db->query("SELECT SUM(usuarios_actuales) FROM proyectos WHERE estado != 'Descartado'")->fetchColumn());
$statOdsAtendidos     = intval($db->query("SELECT COUNT(DISTINCT ods_id) FROM proyectos WHERE estado != 'Descartado' AND ods_id IS NOT NULL")->fetchColumn());

// Listas para los filtros de "Proyectos Activos": todos los ODS y las temporadas reales registradas
$odsList = $db->query("SELECT id, nombre FROM ods ORDER BY id")->fetchAll();
$temporadasList = $db->query("SELECT DISTINCT temporada FROM proyectos WHERE estado != 'Descartado' AND temporada IS NOT NULL AND temporada <> '' ORDER BY temporada DESC")->fetchAll(PDO::FETCH_COLUMN);
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <span class="hero-badge">PLATAFORMA DE IMPACTO SOCIAL</span>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem">
      <div>
        <h1>Transformando<br>comunidades a través<br>del desarrollo sostenible</h1>
        <p>Visualiza proyectos sociales, conoce a los líderes que impulsan el cambio y descubre el impacto real en las comunidades. Transparencia y datos al servicio del bien común.</p>
        <div class="hero-btns">
          <button class="btn-hero-white" onclick="document.getElementById('proyectos-section').scrollIntoView({behavior:'smooth'})">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Ver Proyectos
          </button>
          <button class="btn-hero-outline" onclick="document.getElementById('lideres-section').scrollIntoView({behavior:'smooth'})">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Conocer Líderes
          </button>
          <button class="btn-hero-outline" onclick="document.getElementById('testimonios-section').scrollIntoView({behavior:'smooth'})">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            Testimonios
          </button>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:.6rem;background:rgba(255,255,255,.15);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,.25);border-radius:var(--radius);padding:.85rem 1.1rem;color:#fff;font-size:.9rem;flex-shrink:0">
        <img src="images/servicio_social.png" alt="Servicio Social" style="height:48px;width:48px;border-radius:50%;object-fit:cover;">
        <span><strong>Servicio Social</strong></span>
      </div>
    </div>
    <div class="hero-stats">
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(249,115,22,.3)">
          <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22,4 12,14.01 9,11.01"/></svg>
        </div>
        <div><div class="stat-number"><?= number_format($statProyectosActivos) ?></div><div class="stat-label">Proyectos Activos</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(16,185,129,.3)">
          <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div><div class="stat-number"><?= number_format($statLideres) ?></div><div class="stat-label">Líderes Sociales</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(236,72,153,.3)">
          <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </div>
        <div><div class="stat-number"><?= number_format($statBeneficiarios) ?>+</div><div class="stat-label">Personas Impactadas</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:rgba(124,58,237,.3)">
          <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2"><polygon points="12,2 2,7 12,12 22,7"/><polyline points="2,17 12,22 22,17"/><polyline points="2,12 12,17 22,12"/></svg>
        </div>
        <div><div class="stat-number"><?= number_format($statOdsAtendidos) ?></div><div class="stat-label">ODS Atendidos</div></div>
      </div>
    </div>
  </div>
</section>

<!-- MÉTRICAS GLOBALES -->
<section class="section bg-light">
  <div class="section-inner">
    <div class="section-header">
      <span class="section-badge">📊 Métricas Globales</span>
      <h2 class="section-title">Métricas Globales</h2>
      <p class="section-sub">Panorama general del impacto de los proyectos activos en la plataforma.</p>
    </div>
    <div class="metrics-charts">
      <div class="chart-card">
        <h3>
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="18" y="3" width="4" height="18"/><rect x="10" y="8" width="4" height="13"/><rect x="2" y="13" width="4" height="8"/></svg>
          Proyectos por Mes
        </h3>
        <div class="chart-container"><canvas id="chartMes"></canvas></div>
      </div>
      <div class="chart-card">
        <h3>
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/></svg>
          Distribución por Área
        </h3>
        <div class="chart-container"><canvas id="chartArea"></canvas></div>
      </div>
      <div class="chart-card">
        <h3>
          <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg>
          Beneficiarios Acumulados
        </h3>
        <div class="chart-container"><canvas id="chartBenef"></canvas></div>
      </div>
    </div>
  </div>
</section>

<!-- PROYECTOS ACTIVOS -->
<section class="section bg-alt" id="proyectos-section">
  <div class="section-inner">
    <div class="section-header">
      <span class="section-badge" style="background:linear-gradient(135deg,#f97316,#fb923c)">🚀 Proyectos Increíbles</span>
      <h2 class="section-title">Proyectos Activos</h2>
      <p class="section-sub">Explora los proyectos sociales que están transformando comunidades.</p>
    </div>
    <div style="display:flex;justify-content:center;align-items:center;gap:1rem;margin-bottom:1.25rem;flex-wrap:wrap">
      <label class="filter-toggle">
        <input type="checkbox" id="toggle-active">
        Solo proyectos activos
      </label>
      <select id="filter-temporada" class="btn btn-sm" style="cursor:pointer;background:#fff;color:#000;border:1.5px solid rgba(255,255,255,.6)">
        <option value="">📅 Todas las temporadas</option>
        <?php foreach ($temporadasList as $temp): ?>
        <option value="<?= htmlspecialchars($temp) ?>"><?= htmlspecialchars($temp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-tabs" style="justify-content:center;margin-bottom:1.5rem">
      <button class="filter-tab active" data-ods="">Todos</button>
      <?php foreach ($odsList as $o): ?>
      <button class="filter-tab" data-ods="<?= $o['id'] ?>">ODS <?= $o['id'] ?>: <?= htmlspecialchars($o['nombre']) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="projects-grid" id="projectsGrid">
      <div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--gray-400)">
        <p>Cargando proyectos...</p>
      </div>
    </div>
    <p id="projectsEmptyMsg" style="display:none;text-align:center;color:var(--gray-400);padding:2rem 0 0">No hay proyectos en esta categoría todavía.</p>
  </div>
</section>

<!-- TESTIMONIOS -->
<section class="section bg-light" id="testimonios-section">
  <div class="section-inner">
    <div class="section-header">
      <span class="section-badge" style="background:var(--gray-700)">💬 Voces de la Comunidad</span>
      <h2 class="section-title">Testimonios de Usuarios</h2>
      <p class="section-sub">Historias reales de personas cuyas vidas han sido transformadas por nuestros proyectos.</p>
    </div>
    <div class="testimonials-track" id="testimonialsList">
      <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</div>
    </div>
  </div>
</section>

<!-- LÍDERES -->
<section class="section bg-gradient" id="lideres-section">
  <div class="section-inner">
    <div class="section-header">
      <span class="section-badge" style="background:linear-gradient(135deg,#f59e0b,#d97706)">🦸 Héroes de la Comunidad</span>
      <h2 class="section-title">Líderes Sociales</h2>
      <p class="section-sub">Conoce a las personas que lideran el cambio en sus comunidades.</p>
    </div>
    <div class="leaders-grid" id="leadersList">
      <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</div>
    </div>
  </div>
</section>

<!-- MODAL PERFIL LÍDER -->
<div class="modal-overlay" id="leaderModal">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title">Perfil del Líder</span>
      <button class="modal-close" onclick="closeModal('leaderModal')">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body" id="leaderModalBody">...</div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
// Cargar proyectos
async function loadProjects() {
  const res = await api('api/projects.php?action=list');
  if (!res.success) return;
  const grid = document.getElementById('projectsGrid');
  if (!res.data.length) { grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:var(--gray-400)">No hay proyectos disponibles.</p>'; return; }
  grid.innerHTML = res.data.map(p => `
    <div class="project-card" data-ods="${p.ods_id}" data-estado="${p.estado}" data-temporada="${p.temporada||''}" onclick="window.location='proyecto.php?id=${p.id}'">
      <div class="project-card-header">
        <div>
          <div class="project-card-title">${p.nombre}</div>
          <span class="ods-badge" style="background:${p.ods_color||'#2563eb'}">ODS ${p.ods_id}</span>
        </div>
        <span class="status-badge status-${p.estado.replace(' ','')}">${p.estado}</span>
      </div>
      <p class="project-card-desc">${p.descripcion||''}</p>
      <div class="project-meta">
        <div class="project-meta-item">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          ${p.temporada||''}
        </div>
        <div class="project-meta-item">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17.657 16.657L13.414 20.9a1.998 1.998 0 0 1-2.827 0l-4.244-4.243a8 8 0 1 1 11.314 0z"/><circle cx="12" cy="11" r="3"/></svg>
          ${p.ubicacion||''}
        </div>
        <div class="project-meta-item">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
          ${p.usuarios_actuales||0} usuarios
        </div>
        ${p.fecha_inicio?`<div class="project-meta-item">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
          Inicio: ${p.fecha_inicio}
        </div>`:''}
      </div>
      <div class="progress-bar-wrap">
        <div class="progress-label"><span>Progreso</span><span>${p.progreso}%</span></div>
        <div class="progress-bar"><div class="progress-fill" style="width:${p.progreso}%;background:${p.ods_color||'#2563eb'}"></div></div>
      </div>
      <div class="project-card-footer">
        <span class="project-leader">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          Líder: ${p.lider_nombre||'Sin asignar'}
        </span>
        <button class="btn-ver" onclick="event.stopPropagation();window.location='proyecto.php?id=${p.id}'">
          Ver proyecto
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15,3 21,3 21,9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
        </button>
      </div>
    </div>
  `).join('');
}

// Cargar testimonios
async function loadTestimonials() {
  const res = await api('api/testimonials.php?action=list_public');
  if (!res.success) return;
  const list = document.getElementById('testimonialsList');
  if (!res.data.length) { list.innerHTML = '<p style="text-align:center;color:var(--gray-400)">No hay testimonios disponibles.</p>'; return; }
  list.innerHTML = res.data.map(t => `
    <div class="testimonial-card">
      <div class="stars">${'★'.repeat(t.calificacion)}${'☆'.repeat(5-t.calificacion)}</div>
      <p class="testimonial-text">${t.contenido}</p>
      <div class="testimonial-author">
        <div class="author-avatar" style="background:${t.color||'#2563eb'}">${t.iniciales||'U'}</div>
        <div>
          <div class="author-name">${t.usuario_nombre}</div>
          <div class="author-info">
            <span>${t.proyecto_nombre}</span>
            <span>📅 ${new Date(t.created_at).toLocaleDateString('es-MX',{month:'long',year:'numeric'})}</span>
          </div>
        </div>
      </div>
    </div>
  `).join('');
}

// Cargar líderes
async function loadLeaders() {
  const res = await api('api/users.php?action=leaders');
  if (!res.success) return;
  const list = document.getElementById('leadersList');
  list.innerHTML = res.data.map(l => `
    <div class="leader-card">
      <div class="leader-avatar" style="background:${l.color};${l.foto?'padding:0;overflow:hidden':''}">
        ${l.foto?`<img src="${BASE}${l.foto}" style="width:100%;height:100%;object-fit:cover;display:block;border-radius:50%" alt="">`:`${l.iniciales}`}
      </div>
      <div style="flex:1">
        <div class="leader-name">${l.nombre}</div>
        <div class="leader-role">${l.especialidad}</div>
        <div class="leader-meta">
          <span>⭐ ${l.num_proyectos} ${l.num_proyectos == 1 ? 'proyecto' : 'proyectos'}</span>
          <button class="leader-link" onclick="showLeaderProfile(${l.id})">
            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15,3 21,3 21,9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Perfil
          </button>
        </div>
      </div>
    </div>
  `).join('');
}

async function showLeaderProfile(id) {
  const res = await api(`api/users.php?action=leader_profile&id=${id}`);
  if (!res.success) return;
  const l = res.data;
  const body = document.getElementById('leaderModalBody');
  body.innerHTML = `
    <div style="display:flex;align-items:flex-start;gap:1rem;margin-bottom:1.25rem">
      <div class="leader-modal-avatar" style="background:${l.color};${l.foto?'padding:0;overflow:hidden':''}">
        ${l.foto?`<img src="${BASE}${l.foto}" style="width:100%;height:100%;object-fit:cover;display:block;border-radius:50%" alt="">`:`${l.iniciales}`}
      </div>
      <div>
        <div class="leader-modal-name">${l.nombre}</div>
        <div class="leader-modal-role">${l.especialidad}</div>
        <div class="leader-modal-meta">
          <span>📍 ${l.zona}</span>
          <span>📅 Desde ${l.desde_fecha?new Date(l.desde_fecha).getFullYear():''}</span>
        </div>
      </div>
    </div>
    <div class="leader-modal-bio">${l.bio||'Sin biografía disponible.'}</div>
    <div class="leader-kpis">
      <div class="leader-kpi"><div class="leader-kpi-val" style="color:var(--primary)">${res.stats.proyectos}</div><div class="leader-kpi-lbl">Proyectos</div></div>
      <div class="leader-kpi"><div class="leader-kpi-val" style="color:var(--green)">${res.stats.beneficiarios}</div><div class="leader-kpi-lbl">Beneficiarios</div></div>
      <div class="leader-kpi"><div class="leader-kpi-val" style="color:var(--gray-700)">${res.stats.completados}</div><div class="leader-kpi-lbl">Completados</div></div>
    </div>
    ${res.projects.length ? `
    <strong style="font-size:.88rem;color:var(--gray-700)">Proyectos que Lidera</strong>
    <div style="margin-top:.75rem;display:flex;flex-direction:column;gap:.5rem">
      ${res.projects.map(p=>`
        <div style="display:flex;justify-content:space-between;align-items:center;padding:.75rem;background:var(--gray-50);border-radius:var(--radius-sm)">
          <div>
            <div style="font-weight:600;font-size:.88rem">${p.nombre}</div>
            <div style="font-size:.78rem;color:var(--gray-400)">${p.usuarios_actuales} beneficiarios · ${p.progreso}% avance</div>
            <div class="progress-bar" style="margin-top:.35rem;height:4px"><div class="progress-fill" style="width:${p.progreso}%"></div></div>
          </div>
          <span class="status-badge status-${p.estado.replace(' ','')}" style="margin-left:.75rem">${p.estado}</span>
        </div>
      `).join('')}
    </div>` : ''}
  `;
  openModal('leaderModal');
}

// Cargar métricas globales
async function loadGlobalMetrics() {
  const res = await api('api/metrics.php?action=global');
  if (!res.success) return;
  const months = res.monthly.map(m => m.mes);
  const proyData = res.monthly.map(m => m.proyectos);
  const benefData = res.monthly.map(m => m.beneficiarios);

  makeBarChart('chartMes', months, [{
    data: proyData,
    backgroundColor: ['#3b82f6','#6366f1','#8b5cf6','#a855f7','#ec4899','#f97316'],
    borderRadius: 4
  }]);

  const areas = res.areas;
  makeDoughnutChart('chartArea', areas.map(a=>a.area), areas.map(a=>a.valor), areas.map(a=>a.color));

  makeLineChart('chartBenef', months, [{
    label: 'Beneficiarios',
    data: benefData,
    borderColor: '#7c3aed',
    backgroundColor: 'rgba(124,58,237,.1)',
    fill: true,
    pointBackgroundColor: '#7c3aed'
  }]);
}

// Init
loadProjects();
loadTestimonials();
loadLeaders();
loadGlobalMetrics();
</script>

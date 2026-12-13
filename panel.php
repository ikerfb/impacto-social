<?php
require_once 'config/db.php';
$pageTitle = 'Panel de Gestión — Impacto Social';
$user = getCurrentUser();
$rol  = $user['rol'] ?? '';
require_once 'includes/header.php';
?>

<div class="panel-page">
<div class="panel-inner">

<?php if (!isLoggedIn()): ?>
<!-- ACCESO RESTRINGIDO -->
<div style="text-align:center;padding:5rem 1rem">
  <div style="font-size:3rem;margin-bottom:1.25rem">🔒</div>
  <h2 style="font-size:1.4rem;font-weight:700;color:var(--gray-900);margin-bottom:.5rem">Acceso Restringido</h2>
  <p style="color:var(--gray-500);margin-bottom:1.5rem">Debes iniciar sesión para acceder al Panel de Gestión.<br>Ingresa con tus credenciales para continuar.</p>
  <a href="login.php" class="btn btn-primary" style="display:inline-flex">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10,17 15,12 10,7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
    Iniciar Sesión
  </a>
</div>

<?php else: ?>

<!-- HEADER PANEL -->
<div class="panel-header">
  <div>
    <h1 class="panel-title">Panel de Gestión</h1>
    <p class="panel-sub">Administra proyectos, publica actividades y gestiona la información de impacto.</p>
  </div>
  <span class="role-badge role-<?= $rol ?>">
    • Rol: <?= ucfirst($rol === 'superadmin' ? 'Super Admin' : ucfirst($rol)) ?>
  </span>
</div>

<div class="welcome-bar">
  <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
  <span>
    <strong>Bienvenido, <?= htmlspecialchars($user['nombre']) ?>.</strong>
    <?php if ($rol === 'usuario'): ?>
      Tienes acceso de solo lectura para proyectos inscritos. Puedes ver la información de tus proyectos.
    <?php elseif ($rol === 'admin'): ?>
      Tienes acceso para ver y editar proyectos, pero no puedes eliminar ni acceder a configuración del sistema.
    <?php else: ?>
      Tienes acceso completo: puedes crear, editar, eliminar y configurar el sistema.
    <?php endif; ?>
  </span>
</div>

<!-- TABS SEGÚN ROL -->
<div class="panel-tabs">
  <button class="panel-tab active" data-tab="proyectos">Proyectos</button>
  <?php if ($rol !== 'usuario'): ?>
  <button class="panel-tab" data-tab="actividades">Actividades</button>
  <button class="panel-tab" data-tab="metricas">Métricas</button>
  <?php endif; ?>
  <button class="panel-tab" data-tab="timeline">Timeline</button>
  <button class="panel-tab" data-tab="mis-proyectos">Mis Proyectos</button>
  <button class="panel-tab" data-tab="calendario">Calendario</button>
  <?php if ($rol === 'admin' || $rol === 'superadmin'): ?>
  <button class="panel-tab" data-tab="horas">Horas de Servicio</button>
  <button class="panel-tab" data-tab="testimonios-panel">Testimonios</button>
  <?php endif; ?>
  <?php if ($rol === 'superadmin'): ?>
  <button class="panel-tab" data-tab="revision">En Revisión</button>
  <button class="panel-tab" data-tab="usuarios">Usuarios</button>
  <button class="panel-tab" data-tab="descartados">Descartados</button>
  <?php endif; ?>
</div>

<!-- TAB: DATOS DEL PROYECTO -->
<div id="tab-proyectos" class="tab-content active">
  <div class="panel-section-title">
    Proyectos
    <?php if ($rol === 'admin' || $rol === 'superadmin'): ?>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalNuevoProyecto')">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      + Nuevo Proyecto
    </button>
    <?php endif; ?>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr>
        <th>ID</th><th>Proyecto</th><th>ODS</th><th>Estado</th><th>Líder</th><th>Usuarios</th><th>Inicio</th><th>Acciones</th>
      </tr></thead>
      <tbody id="tbodyProyectos"><tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- TAB: ACTIVIDADES -->
<div id="tab-actividades" class="tab-content">
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem">
    <div>
      <div class="form-card">
        <h3>📢 Publicar Nueva Actividad</h3>
        <div id="act-error" class="form-error" style="display:none"></div>
        <form id="formActividad" onsubmit="submitActividad(event)">
          <input type="hidden" id="act-proyecto-id" value="">
          <div class="form-group"><label>Proyecto</label>
            <select id="act-proyecto-sel" onchange="document.getElementById('act-proyecto-id').value=this.value;onActProyectoChange(this.value)" required>
              <option value="">Selecciona un proyecto</option>
            </select>
          </div>
          <div class="form-group"><label>Título de la Actividad</label>
            <input type="text" id="act-titulo" placeholder="Ej. Taller de capacitación" required>
          </div>
          <div class="form-group"><label>Descripción</label>
            <textarea id="act-desc" placeholder="Describe la actividad realizada..."></textarea>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
            <div class="form-group"><label>Fecha</label>
              <input type="date" id="act-fecha">
            </div>
            <div class="form-group"><label>Tipo</label>
              <select id="act-tipo">
                <option>Actividad</option><option>Clase</option>
              </select>
            </div>
          </div>
          <div class="form-group"><label>Resultados Alcanzados</label>
            <input type="text" id="act-resultados" placeholder="Indicadores y resultados de la actividad...">
          </div>
          <div class="form-group"><label>Estado</label>
            <select id="act-estado">
              <option value="Publicado">Publicado</option>
              <option value="Borrador">Borrador</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary" style="width:100%">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M22 2L11 13"/><path d="M22 2L15 22 11 13 2 9z"/></svg>
            Publicar Actividad
          </button>
        </form>
      </div>
    </div>
    <div>
      <div class="form-card">
        <h3>✅ Actividades Publicadas</h3>
        <div class="activities-published" id="actividadesList">
          <p style="text-align:center;color:var(--gray-400);font-size:.85rem">Cargando...</p>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- TAB: MÉTRICAS -->
<div id="tab-metricas" class="tab-content">
  <div id="metrics-error" class="form-error" style="display:none"></div>
  <div class="form-group" style="max-width:300px;margin-bottom:1.25rem">
    <label>Proyecto</label>
    <select id="metrics-proyecto-sel" onchange="loadMetrics(this.value)">
      <option value="">Selecciona un proyecto</option>
    </select>
  </div>
  <form id="formMetricas" onsubmit="saveMetrics(event)">
    <input type="hidden" id="metrics-proyecto-id">
    <div class="metrics-cols">
      <div class="form-card">
        <h3>📊 Métricas de Inicio</h3>
        <p style="font-size:.78rem;color:var(--gray-400);margin-bottom:1rem">Datos basales al iniciar el proyecto</p>
        <div class="metric-field"><label>Población Objetivo</label><input type="number" id="m-pob-obj" placeholder="0" min="0"></div>
        <div class="metric-field"><label>Línea Base (%)</label><input type="number" id="m-linea-base" placeholder="0" step="0.01"></div>
        <div class="metric-field"><label>Alcance Inicial</label><input type="number" id="m-alcance-inicial" placeholder="0"></div>
        <div class="metric-field"><label>Recursos Asignados</label><input type="text" id="m-recursos" placeholder="Ej. $50,000 MXN"></div>
      </div>
      <div class="form-card">
        <h3>📈 Métricas de Seguimiento</h3>
        <p style="font-size:.78rem;color:var(--gray-400);margin-bottom:1rem">Progreso durante la ejecución.</p>
        <div class="metric-field"><label>Progreso General (%)</label><input type="number" id="m-progreso" placeholder="0" min="0" max="100"></div>
        <div class="metric-field"><label>Beneficiarios Actuales</label><input type="number" id="m-beneficiarios" placeholder="0"></div>
        <div class="metric-field"><label>Sesiones Realizadas</label><input type="number" id="m-sesiones" placeholder="0"></div>
        <div class="metric-field"><label>Satisfacción (%)</label><input type="number" id="m-satisfaccion" placeholder="0" min="0" max="100"></div>
      </div>
      <div class="form-card">
        <h3>🏁 Métricas de Cierre</h3>
        <p style="font-size:.78rem;color:var(--gray-400);margin-bottom:1rem">Resultados finales del proyecto.</p>
        <div class="metric-field"><label>Alcance Total</label><input type="number" id="m-alcance-total" placeholder="0"></div>
        <div class="metric-field"><label>Índice de Impacto</label><input type="number" id="m-indice" placeholder="0" step="0.01"></div>
        <div class="metric-field"><label>Sostenibilidad (%)</label><input type="number" id="m-sostenibilidad" placeholder="0"></div>
        <div class="metric-field"><label>Lecciones Aprendidas</label><textarea id="m-lecciones" placeholder="Resumen de lecciones"></textarea></div>
      </div>
    </div>
    <div style="margin-top:1.5rem">
      <button type="submit" class="btn btn-primary">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17,21 17,13 7,13 7,21"/><polyline points="7,3 7,8 15,8"/></svg>
        Guardar Métricas
      </button>
    </div>
  </form>
</div>

<!-- TAB: TIMELINE -->
<div id="tab-timeline" class="tab-content">
  <?php if ($rol === 'usuario'): ?>
  <div class="timeline-list" id="timelineList">
    <p style="text-align:center;color:var(--gray-400);padding:2rem">Cargando tu timeline...</p>
  </div>
  <?php else: ?>
  <div class="form-group" style="max-width:300px;margin-bottom:1.25rem">
    <label>Proyecto</label>
    <select id="timeline-proyecto-sel" onchange="loadTimeline(this.value)">
      <option value="">Selecciona un proyecto</option>
    </select>
  </div>
  <div class="timeline-list" id="timelineList">
    <p style="text-align:center;color:var(--gray-400);padding:2rem">Selecciona un proyecto para ver su timeline.</p>
  </div>
  <?php endif; ?>
</div>

<!-- TAB: MIS PROYECTOS -->
<div id="tab-mis-proyectos" class="tab-content">
  <div class="my-projects-grid" id="myProjectsGrid">
    <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</div>
  </div>
</div>

<!-- TAB: CALENDARIO -->
<div id="tab-calendario" class="tab-content">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem">
    <h3 style="font-size:.95rem;font-weight:700">Gestionar Actividades</h3>
    <?php if($rol==='admin'||$rol==='superadmin'): ?>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalNuevaActividad')">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      + Nueva Actividad
    </button>
    <?php endif; ?>
  </div>
  <div class="calendar-layout">
    <div class="calendar-wrap">
      <div id="calendarWidget"></div>
    </div>
    <div class="upcoming-panel">
      <div class="upcoming-header">
        <strong style="font-size:.9rem">Próximas Actividades</strong>
        <span class="pending-badge">0 pendientes</span>
      </div>
      <div class="empty-state">
        <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <p>No hay actividades próximas programadas.</p>
      </div>
    </div>
  </div>
</div>

<!-- TAB: HORAS DE SERVICIO -->
<div id="tab-horas" class="tab-content">
  <div class="stats-row" id="horasStats">
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#dbeafe"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#2563eb"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg></div>
      <div><div class="stat-box-val" id="stat-horas-total">20h</div><div class="stat-box-lbl">Horas Totales</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#fef9c3"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#d97706"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg></div>
      <div><div class="stat-box-val" id="stat-horas-pend">2</div><div class="stat-box-lbl">Registros Pendientes</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#d1fae5"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#059669"><polyline points="20,6 9,17 4,12"/></svg></div>
      <div><div class="stat-box-val" id="stat-horas-aprobadas">9h</div><div class="stat-box-lbl">Horas Aprobadas</div></div>
    </div>
  </div>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;flex-wrap:wrap;gap:.5rem">
    <div>
      <p style="font-size:.88rem;color:var(--gray-500)">Registro de Horas de Servicio<br><small>Administra las horas de servicio de los usuarios inscritos en proyectos.</small></p>
    </div>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalRegistrarHoras')">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      + Registrar Horas
    </button>
  </div>
  <div class="search-bar" style="max-width:400px">
    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" id="horasSearch" placeholder="Buscar por usuario, proyecto o descripción..." oninput="loadHoras()">
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Usuario</th><th>Proyecto</th><th>Fecha</th><th>Horas</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody id="tbodyHoras"><tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- TAB: TESTIMONIOS PANEL -->
<div id="tab-testimonios-panel" class="tab-content">
  <div class="stats-row" id="testimoniosStats">
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#f3e8ff"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#7c3aed"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
      <div><div class="stat-box-val" id="stat-test-total">3</div><div class="stat-box-lbl">Testimonios Totales</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#d1fae5"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#059669"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
      <div><div class="stat-box-val" id="stat-test-visibles">2</div><div class="stat-box-lbl">Visibles en Público</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#fef9c3"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#d97706"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26"/></svg></div>
      <div><div class="stat-box-val" id="stat-test-avg">4.7</div><div class="stat-box-lbl">Calificación Promedio</div></div>
    </div>
  </div>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem">
    <h3 style="font-size:.95rem;font-weight:700">Gestión de Testimonios</h3>
    <button class="btn btn-primary btn-sm" onclick="openModal('modalNuevoTestimonio')">
      <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
      + Nuevo Testimonio
    </button>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Usuario</th><th>Proyecto</th><th>Testimonio</th><th>Calificación</th><th>Visibilidad</th><th>Acciones</th></tr></thead>
      <tbody id="tbodyTestimonios"><tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<?php if($rol==='superadmin'): ?>
<!-- TAB: EN REVISIÓN -->
<div id="tab-revision" class="tab-content">
  <div class="descartados-warning" style="background:#fffbeb;border-color:#fbbf24;color:#92400e">
    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12,6 12,12 16,14"/></svg>
    <div><strong>Proyectos pendientes de aprobación.</strong> Cada proyecto creado por un Administrador entra aquí en estado "En revisión". Acéptalo para publicarlo como Activo, o recházalo para enviarlo a Descartados.</div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Proyecto</th><th>ODS</th><th>Líder</th><th>Temporada</th><th>Creado</th><th>Acciones</th></tr></thead>
      <tbody id="tbodyRevision"><tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- TAB: USUARIOS -->
<div id="tab-usuarios" class="tab-content">
  <p style="font-size:.85rem;color:var(--gray-500);margin-bottom:1.25rem">Los usuarios se registran por su cuenta en la página de registro. Aquí puedes asignarles roles y permisos.</p>
  <div class="stats-row" id="userStats">
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#dbeafe"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#2563eb"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
      <div><div class="stat-box-val" id="stat-u-total">3</div><div class="stat-box-lbl">Usuarios Registrados</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#fde68a"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#d97706"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
      <div><div class="stat-box-val" id="stat-u-admins">2</div><div class="stat-box-lbl">Administradores</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#d1fae5"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#059669"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
      <div><div class="stat-box-val" id="stat-u-users">1</div><div class="stat-box-lbl">Usuarios</div></div>
    </div>
  </div>
  <h3 style="font-size:.9rem;font-weight:700;color:var(--gray-700);margin:1.25rem 0 .75rem">Matriz de Permisos por Rol</h3>
  <p style="font-size:.82rem;color:var(--gray-400);margin-bottom.75rem;margin-bottom:.75rem">Visualiza los permisos asignados a cada tipo de rol en el sistema.</p>
  <div class="table-wrap" style="margin-bottom:1.5rem">
    <table class="permissions-table">
      <thead><tr><th>Rol</th><th>Crear Proyectos</th><th>Editar Proyectos</th><th>Eliminar Proyectos</th><th>Configurar Sistema</th></tr></thead>
      <tbody>
        <tr>
          <td><span class="role-badge role-superadmin">⭐ Super Admin</span></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
        </tr>
        <tr>
          <td><span class="role-badge role-admin">🛡️ Administrador</span></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
          <td><svg class="perm-check" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
        </tr>
        <tr>
          <td><span class="role-badge role-usuario">👤 Usuario</span></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
          <td><svg class="perm-x" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></td>
        </tr>
      </tbody>
    </table>
  </div>
  <h3 style="font-size:.9rem;font-weight:700;color:var(--gray-700);margin-bottom:.75rem">Asignación de Roles</h3>
  <p style="font-size:.82rem;color:var(--gray-400);margin-bottom:.75rem">Asigna roles a los usuarios registrados para otorgarles permisos especiales.</p>
  <div style="display:flex;gap:.75rem;margin-bottom:.75rem;flex-wrap:wrap">
    <div class="search-bar" style="flex:1;max-width:350px">
      <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" id="usersSearch" placeholder="Buscar por nombre o email..." oninput="loadUsers()">
    </div>
    <select id="usersRolFilter" onchange="loadUsers()" style="width:auto;min-width:150px">
      <option value="">Todos los roles</option>
      <option value="usuario">Usuario</option>
      <option value="admin">Administrador</option>
      <option value="superadmin">Super Admin</option>
    </select>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Usuario</th><th>Rol Actual</th><th>Acciones</th></tr></thead>
      <tbody id="tbodyUsers"><tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>

<!-- TAB: DESCARTADOS -->
<div id="tab-descartados" class="tab-content">
  <div class="descartados-warning">
    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    <div><strong>Área de proyectos descartados.</strong> Los proyectos en esta sección fueron eliminados o descartados. Puedes restaurarlos o eliminarlos permanentemente. Esta acción solo está disponible para Super Administradores.</div>
  </div>
  <div class="stats-row" id="descartadosStats">
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#fee2e2"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#ef4444"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg></div>
      <div><div class="stat-box-val" id="stat-d-total">—</div><div class="stat-box-lbl">Proyectos Descartados</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#fef9c3"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#d97706"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div>
      <div><div class="stat-box-val" id="stat-d-afectados">—</div><div class="stat-box-lbl">Usuarios Afectados</div></div>
    </div>
    <div class="stat-box">
      <div class="stat-box-icon" style="background:#d1fae5"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#059669"><polyline points="1,4 1,10 7,10"/><path d="M3.51 15a9 9 0 1 0 .49-3.51"/></svg></div>
      <div><div class="stat-box-val" id="stat-d-recup">—</div><div class="stat-box-lbl">Recuperables</div></div>
    </div>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>ID</th><th>Proyecto</th><th>ODS</th><th>Líder</th><th>Temporada</th><th>Usuarios</th><th>Fecha Descarte</th><th>Motivo</th><th>Acciones</th></tr></thead>
      <tbody id="tbodyDescartados"><tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--gray-400)">Cargando...</td></tr></tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php endif; // isLoggedIn ?>
</div>
</div>

<!-- MODAL: NUEVO PROYECTO -->
<div class="modal-overlay" id="modalNuevoProyecto">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">➕ Nuevo Proyecto</span>
      <button class="modal-close" onclick="closeModal('modalNuevoProyecto')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <div id="np-error" class="form-error" style="display:none"></div>
      <div class="form-grid">
        <div class="form-full form-group"><label>Nombre del Proyecto *</label><input type="text" id="np-nombre" placeholder="Nombre del proyecto" required></div>
        <div class="form-full form-group"><label>Descripción</label><textarea id="np-desc" placeholder="Describe el proyecto..."></textarea></div>
        <div class="form-group"><label>ODS</label><select id="np-ods"><option value="">Sin ODS</option></select></div>
        <?php if ($rol !== 'admin'): ?>
        <div class="form-group"><label>Estado</label>
          <select id="np-estado"><option>Activo</option><option>En revisión</option><option>Completado</option></select>
        </div>
        <div class="form-group"><label>Líder</label><select id="np-lider"><option value="">Sin líder</option></select></div>
        <?php else: ?>
        <input type="hidden" id="np-estado" value="En revisión">
        <input type="hidden" id="np-lider" value="">
        <?php endif; ?>
        <div class="form-group"><label>Temporada</label><input type="text" id="np-temporada" placeholder="Ej. Primavera 2025"></div>
        <div class="form-full form-group"><label>Ubicación</label><input type="text" id="np-ubicacion" placeholder="Ciudad, Estado"></div>
        <div class="form-group"><label>Usuarios Objetivo</label><input type="number" id="np-uo" placeholder="0" min="0"></div>
        <div class="form-group"><label>Total de Actividades</label><input type="number" id="np-actot" placeholder="0" min="0"></div>
        <div class="form-group"><label>Fecha de Inicio</label><input type="date" id="np-finicio"></div>
        <div class="form-group"><label>Fecha de Fin</label><input type="date" id="np-ffin"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalNuevoProyecto')">Cancelar</button>
      <button class="btn btn-primary" onclick="crearProyecto()">Crear Proyecto</button>
    </div>
  </div>
</div>

<!-- MODAL: EDITAR PROYECTO -->
<div class="modal-overlay" id="modalEditarProyecto">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">✏️ Editar Proyecto</span>
      <button class="modal-close" onclick="closeModal('modalEditarProyecto')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="ep-id">
      <div id="ep-error" class="form-error" style="display:none"></div>
      <div class="form-grid">
        <div class="form-full form-group"><label>Nombre *</label><input type="text" id="ep-nombre"></div>
        <div class="form-full form-group"><label>Descripción</label><textarea id="ep-desc"></textarea></div>
        <div class="form-group"><label>ODS</label><select id="ep-ods"></select></div>
        <div class="form-group" id="ep-estado-wrap">
          <label>Estado</label>
          <select id="ep-estado"><option>Activo</option><option>En revisión</option><option>Completado</option></select>
          <p style="font-size:.75rem;color:var(--gray-400);margin-top:.35rem">Solo el Super Admin puede activar un proyecto.</p>
        </div>
        <div class="form-group"><label>Temporada</label><input type="text" id="ep-temporada"></div>
        <div class="form-full form-group"><label>Ubicación</label><input type="text" id="ep-ubicacion"></div>
        <div class="form-group"><label>Usuarios Objetivo</label><input type="number" id="ep-uo"></div>
        <div class="form-group"><label>Progreso (%)</label><input type="number" id="ep-progreso" min="0" max="100"></div>
        <div class="form-group"><label>Fecha Inicio</label><input type="date" id="ep-finicio"></div>
        <div class="form-group"><label>Fecha Fin</label><input type="date" id="ep-ffin"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalEditarProyecto')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarEdicion()">Guardar Cambios</button>
    </div>
  </div>
</div>

<!-- MODAL: REGISTRAR HORAS -->
<div class="modal-overlay" id="modalRegistrarHoras">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title">⏱️ Registrar Horas de Servicio</span>
      <button class="modal-close" onclick="closeModal('modalRegistrarHoras')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <div id="horas-error" class="form-error" style="display:none"></div>
      <div class="form-group"><label>Proyecto</label><select id="h-proyecto"><option value="">Selecciona proyecto</option></select></div>
      <div class="form-grid">
        <div class="form-group"><label>Fecha</label><input type="date" id="h-fecha"></div>
        <div class="form-group"><label>Horas</label><input type="number" id="h-horas" min="1" max="24" placeholder="0"></div>
      </div>
      <div class="form-group"><label>Descripción de la actividad</label><textarea id="h-desc" placeholder="¿Qué actividad realizaste?"></textarea></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalRegistrarHoras')">Cancelar</button>
      <button class="btn btn-primary" onclick="registrarHoras()">Registrar</button>
    </div>
  </div>
</div>

<!-- MODAL: NUEVO TESTIMONIO -->
<div class="modal-overlay" id="modalNuevoTestimonio">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title">💬 Nuevo Testimonio</span>
      <button class="modal-close" onclick="closeModal('modalNuevoTestimonio')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <div id="test-error" class="form-error" style="display:none"></div>
      <div class="form-group"><label>Proyecto</label><select id="t-proyecto"><option value="">Selecciona proyecto</option></select></div>
      <?php if ($rol === 'admin'): ?>
      <div class="form-group"><label>Nombre de la persona</label><input type="text" id="t-persona" placeholder="¿Quién da el testimonio?"></div>
      <?php endif; ?>
      <div class="form-group"><label>Testimonio</label><textarea id="t-contenido" placeholder="Escribe el testimonio..."></textarea></div>
      <div class="form-grid">
        <div class="form-group"><label>Calificación</label>
          <select id="t-cal"><option value="5">⭐⭐⭐⭐⭐ (5)</option><option value="4">⭐⭐⭐⭐ (4)</option><option value="3">⭐⭐⭐ (3)</option><option value="2">⭐⭐ (2)</option><option value="1">⭐ (1)</option></select>
        </div>
        <div class="form-group"><label>Visibilidad</label>
          <select id="t-vis"><option value="Visible">Visible</option><option value="Oculto">Oculto</option></select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalNuevoTestimonio')">Cancelar</button>
      <button class="btn btn-primary" onclick="guardarTestimonio()">Guardar Testimonio</button>
    </div>
  </div>
</div>

<!-- MODAL: NUEVA ACTIVIDAD (calendario) -->
<div class="modal-overlay" id="modalNuevaActividad">
  <div class="modal" style="max-width:440px">
    <div class="modal-header">
      <span class="modal-title">📅 Nueva Actividad</span>
      <button class="modal-close" onclick="closeModal('modalNuevaActividad')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <div class="form-group"><label>Proyecto</label><select id="na-proyecto"><option value="">Selecciona proyecto</option></select></div>
      <div class="form-group"><label>Título</label><input type="text" id="na-titulo" placeholder="Nombre de la actividad"></div>
      <div class="form-group"><label>Descripción</label><textarea id="na-desc" placeholder="Detalle de la actividad..."></textarea></div>
      <div class="form-grid">
        <div class="form-group"><label>Fecha</label><input type="date" id="na-fecha"></div>
        <div class="form-group"><label>Tipo</label>
          <select id="na-tipo"><option>Actividad</option><option>Clase</option></select>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalNuevaActividad')">Cancelar</button>
      <button class="btn btn-primary" onclick="crearActividadCal()">Crear Actividad</button>
    </div>
  </div>
</div>

<!-- MODAL: CAMBIAR ROL -->
<div class="modal-overlay" id="modalCambiarRol">
  <div class="modal" style="max-width:380px">
    <div class="modal-header">
      <span class="modal-title">🔄 Cambiar Rol</span>
      <button class="modal-close" onclick="closeModal('modalCambiarRol')"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="cr-uid">
      <p id="cr-nombre" style="font-weight:600;margin-bottom:1rem"></p>
      <div class="form-group"><label>Nuevo Rol</label>
        <select id="cr-rol">
          <option value="usuario">Usuario</option>
          <option value="admin">Administrador</option>
          <option value="superadmin">Super Admin</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('modalCambiarRol')">Cancelar</button>
      <button class="btn btn-primary" onclick="cambiarRol()">Confirmar</button>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
const USER_ROL = <?= json_encode($rol) ?>;
let adminProjects = [];

// ── Cargar proyectos en tabla ──────────────────
async function loadTabProyectos() {
  // Usuario y Admin solo ven proyectos Activos en este listado general (los suyos propios, sin importar el estado, están en "Mis Proyectos")
  const url = (USER_ROL === 'usuario' || USER_ROL === 'admin') ? 'api/projects.php?action=list&estado=Activo' : 'api/projects.php?action=list';
  const res = await api(url);
  if (!res.success) return;
  let myLedIds = null;
  if (USER_ROL === 'admin') {
    const ledRes = await api('api/projects.php?action=my_led_projects');
    myLedIds = new Set(ledRes.success ? ledRes.data.map(p=>p.id) : []);
  }
  const tbody = document.getElementById('tbodyProyectos');
  if (!res.data.length) { tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay proyectos.</td></tr>'; return; }
  tbody.innerHTML = res.data.map(p => `
    <tr>
      <td style="font-size:.78rem;color:var(--gray-400)">${p.codigo}</td>
      <td><a href="proyecto.php?id=${p.id}">${p.nombre}</a></td>
      <td><span class="ods-badge" style="background:${p.ods_color||'#2563eb'};font-size:.72rem">ODS ${p.ods_id}</span></td>
      <td><span class="status-badge status-${(p.estado||'').replace(' ','')}">${p.estado}</span></td>
      <td>${p.lider_nombre||'—'}</td>
      <td>${p.usuarios_actuales}</td>
      <td>${p.fecha_inicio||'—'}</td>
      <td class="actions-cell">
        <a href="proyecto.php?id=${p.id}" class="btn-icon" title="Ver">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </a>
        ${(USER_ROL==='admin' && myLedIds && myLedIds.has(p.id))?`
        <button class="btn-icon" title="Editar" onclick="editarProyecto(${p.id})" ${p.estado==='En revisión'?'disabled style="opacity:.35;cursor:not-allowed" title="Proyecto en revisión"':''}>
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
        </button>`:''}
        ${USER_ROL==='superadmin'?`
        <button class="btn-icon" title="Descartar" onclick="descartarProyecto(${p.id},'${p.nombre}')" style="color:var(--red)">
          <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>`:''}
      </td>
    </tr>
  `).join('');
}

// ── Cargar selectores de proyecto ─────────────
async function loadProjectSelects() {
  const url = USER_ROL === 'admin'
    ? 'api/projects.php?action=my_led_projects'
    : 'api/projects.php?action=list';
  const res = await api(url);
  if (!res.success) return;
  if (USER_ROL === 'admin') adminProjects = res.data;
  const opts = res.data.map(p=>`<option value="${p.id}">${p.nombre}</option>`).join('');
  if (USER_ROL === 'admin') {
    const activeOpts = res.data.filter(p=>p.estado!=='En revisión').map(p=>`<option value="${p.id}">${p.nombre}</option>`).join('');
    ['act-proyecto-sel','metrics-proyecto-sel','na-proyecto'].forEach(id=>{
      const el = document.getElementById(id);
      if(el) el.innerHTML = '<option value="">Selecciona un proyecto</option>' + activeOpts;
    });
    ['timeline-proyecto-sel','h-proyecto','t-proyecto'].forEach(id=>{
      const el = document.getElementById(id);
      if(el) el.innerHTML = '<option value="">Selecciona un proyecto</option>' + activeOpts;
    });
  } else {
    const activeOpts = res.data.filter(p=>p.estado==='Activo'||p.estado==='Completado').map(p=>`<option value="${p.id}">${p.nombre}</option>`).join('');
    ['act-proyecto-sel','metrics-proyecto-sel','timeline-proyecto-sel','h-proyecto','t-proyecto','na-proyecto'].forEach(id=>{
      const el = document.getElementById(id);
      if(el) el.innerHTML = '<option value="">Selecciona un proyecto</option>' + activeOpts;
    });
  }
  // Modal selectors
  const npOdsEl = document.getElementById('np-ods');
  const epOdsEl = document.getElementById('ep-ods');
  const odsRes = await api('api/projects.php?action=get_ods');
  if (odsRes.success) {
    const odsOpts = '<option value="">Sin ODS</option>' + odsRes.data.map(o=>`<option value="${o.id}">ODS ${o.id}: ${o.nombre}</option>`).join('');
    if(npOdsEl) npOdsEl.innerHTML = odsOpts;
    if(epOdsEl) epOdsEl.innerHTML = odsOpts;
  }
  // Leaders dropdown only for superadmin (admin auto-becomes leader)
  if (USER_ROL !== 'admin') {
    const liderRes = await api('api/projects.php?action=get_leaders');
    if (liderRes.success) {
      const liderOpts = '<option value="">Sin líder</option>' + liderRes.data.map(l=>`<option value="${l.id}">${l.nombre}</option>`).join('');
      const npLider = document.getElementById('np-lider');
      if(npLider && npLider.tagName === 'SELECT') npLider.innerHTML = liderOpts;
    }
  }
}

// ── Crear Proyecto ─────────────────────────────
async function crearProyecto() {
  hideError('np-error');
  const nombre = document.getElementById('np-nombre').value;
  if(!nombre){showError('np-error','El nombre es requerido.');return;}
  const data = {
    action:'create', nombre, descripcion:document.getElementById('np-desc').value,
    ods_id:document.getElementById('np-ods').value, estado:document.getElementById('np-estado').value,
    lider_id:document.getElementById('np-lider').value, temporada:document.getElementById('np-temporada').value,
    ubicacion:document.getElementById('np-ubicacion').value, usuarios_objetivo:document.getElementById('np-uo').value,
    actividades_total:document.getElementById('np-actot').value,
    fecha_inicio:document.getElementById('np-finicio').value, fecha_fin:document.getElementById('np-ffin').value
  };
  const res = await api('api/projects.php',data);
  if(res.success){closeModal('modalNuevoProyecto');toast('Proyecto creado exitosamente.');loadTabProyectos();loadProjectSelects();}
  else showError('np-error',res.error);
}

// ── Editar Proyecto ────────────────────────────
async function editarProyecto(id) {
  const res = await api(`api/projects.php?action=get&id=${id}`);
  if(!res.success){toast('No se pudo cargar el proyecto.','error');return;}
  const p = res.data;
  document.getElementById('ep-id').value = p.id;
  document.getElementById('ep-nombre').value = p.nombre;
  document.getElementById('ep-desc').value = p.descripcion||'';
  document.getElementById('ep-ods').value = p.ods_id||'';
  document.getElementById('ep-estado').value = p.estado;
  document.getElementById('ep-estado-wrap').style.display = 'none';
  document.getElementById('ep-estado').disabled = true;
  document.getElementById('ep-temporada').value = p.temporada||'';
  document.getElementById('ep-ubicacion').value = p.ubicacion||'';
  document.getElementById('ep-uo').value = p.usuarios_objetivo||0;
  document.getElementById('ep-progreso').value = p.progreso||0;
  document.getElementById('ep-finicio').value = p.fecha_inicio||'';
  document.getElementById('ep-ffin').value = p.fecha_fin||'';
  openModal('modalEditarProyecto');
}

async function guardarEdicion() {
  const id = document.getElementById('ep-id').value;
  const data = {
    action:'update', id, nombre:document.getElementById('ep-nombre').value,
    descripcion:document.getElementById('ep-desc').value, ods_id:document.getElementById('ep-ods').value,
    estado:document.getElementById('ep-estado').value, temporada:document.getElementById('ep-temporada').value,
    ubicacion:document.getElementById('ep-ubicacion').value, usuarios_objetivo:document.getElementById('ep-uo').value,
    progreso:document.getElementById('ep-progreso').value,
    fecha_inicio:document.getElementById('ep-finicio').value, fecha_fin:document.getElementById('ep-ffin').value
  };
  const res = await api('api/projects.php',data);
  if(res.success){closeModal('modalEditarProyecto');toast('Proyecto actualizado.');loadTabProyectos();}
  else showError('ep-error',res.error);
}

// ── Descartar Proyecto ─────────────────────────
async function descartarProyecto(id,nombre) {
  const motivo = prompt(`¿Motivo para descartar "${nombre}"?`);
  if(!motivo) return;
  const res = await api('api/projects.php',{action:'delete',id,motivo});
  if(res.success){toast('Proyecto descartado.');loadTabProyectos();}
  else toast(res.error,'error');
}

// ── Actividades ────────────────────────────────
async function submitActividad(e) {
  e.preventDefault();
  hideError('act-error');
  const pid = document.getElementById('act-proyecto-id').value || document.getElementById('act-proyecto-sel').value;
  if(!pid){showError('act-error','Selecciona un proyecto.');return;}
  const data = {
    action:'create', proyecto_id:pid,
    titulo:document.getElementById('act-titulo').value,
    descripcion:document.getElementById('act-desc').value,
    fecha:document.getElementById('act-fecha').value,
    tipo:document.getElementById('act-tipo').value,
    resultados:document.getElementById('act-resultados').value,
    estado:document.getElementById('act-estado').value
  };
  const res = await api('api/activities.php',data);
  if(res.success){
    toast('Actividad publicada exitosamente.');
    const savedPid = document.getElementById('act-proyecto-sel').value;
    document.getElementById('formActividad').reset();
    document.getElementById('act-proyecto-sel').value = savedPid;
    document.getElementById('act-proyecto-id').value = savedPid;
    loadActividades();
  }
  else showError('act-error',res.error);
}

function onActProyectoChange(pid) {
  loadActividades();
  if (USER_ROL === 'admin' && pid) {
    const proj = adminProjects.find(p => p.id == pid);
    if (proj && proj.estado === 'En revisión') {
      showError('act-error', '⚠️ Proyecto en revisión — no puedes publicar actividades hasta que el Super Admin lo apruebe.');
      const btn = document.querySelector('#formActividad button[type=submit]');
      if(btn) btn.disabled = true;
    } else {
      hideError('act-error');
      const btn = document.querySelector('#formActividad button[type=submit]');
      if(btn) btn.disabled = false;
    }
  }
}

async function loadActividades() {
  const pid = document.getElementById('act-proyecto-sel')?.value || document.getElementById('act-proyecto-id')?.value;
  const list = document.getElementById('actividadesList');
  if(!pid){
    if(list) list.innerHTML='<p style="text-align:center;color:var(--gray-400);font-size:.85rem">Selecciona un proyecto para ver sus actividades.</p>';
    return;
  }
  const res = await api(`api/activities.php?action=list&proyecto_id=${pid}`);
  if(!res.success||!res.data.length){list.innerHTML='<p style="text-align:center;color:var(--gray-400);font-size:.85rem">No hay actividades publicadas aún.</p>';return;}
  list.innerHTML = res.data.map(a=>`
    <div class="activity-item">
      <div class="activity-dot ${a.estado==='Borrador'?'borrador':''}"></div>
      <div style="flex:1">
        <div class="activity-title">${a.titulo}</div>
        <div class="activity-date">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
          ${a.fecha||'Sin fecha'}
          <span class="status-badge ${a.estado==='Publicado'?'status-Activo':'status-revision'}" style="margin-left:.35rem;font-size:.7rem">${a.estado}</span>
        </div>
      </div>
      <button class="btn-icon" onclick="eliminarActividad(${a.id})" style="color:var(--red)" title="Eliminar">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
      </button>
    </div>
  `).join('');
}

async function eliminarActividad(id) {
  if(!confirm('¿Eliminar esta actividad?')) return;
  const res = await api('api/activities.php',{action:'delete',id});
  if(res.success){toast('Actividad eliminada.');loadActividades();}
  else toast(res.error,'error');
}

// ── Métricas ───────────────────────────────────
async function loadMetrics(pid) {
  if(!pid) return;
  document.getElementById('metrics-proyecto-id').value = pid;
  if (USER_ROL === 'admin') {
    const proj = adminProjects.find(p => p.id == pid);
    const saveBtn = document.querySelector('#formMetricas button[type=submit]');
    if (proj && proj.estado === 'En revisión') {
      showError('metrics-error', '⚠️ Proyecto en revisión — no puedes editar métricas hasta que sea aprobado.');
      if(saveBtn) saveBtn.disabled = true;
    } else {
      hideError('metrics-error');
      if(saveBtn) saveBtn.disabled = false;
    }
  }
  const res = await api(`api/metrics.php?action=get&proyecto_id=${pid}`);
  if(!res.success) return;
  const m = res.data;
  document.getElementById('m-pob-obj').value = m.poblacion_objetivo||0;
  document.getElementById('m-linea-base').value = m.linea_base||0;
  document.getElementById('m-alcance-inicial').value = m.alcance_inicial||0;
  document.getElementById('m-recursos').value = m.recursos_asignados||'';
  document.getElementById('m-progreso').value = m.progreso_general||0;
  document.getElementById('m-beneficiarios').value = m.beneficiarios_actuales||0;
  document.getElementById('m-sesiones').value = m.sesiones_realizadas||0;
  document.getElementById('m-satisfaccion').value = m.satisfaccion||0;
  document.getElementById('m-alcance-total').value = m.alcance_total||0;
  document.getElementById('m-indice').value = m.indice_impacto||0;
  document.getElementById('m-sostenibilidad').value = m.sostenibilidad||0;
  document.getElementById('m-lecciones').value = m.lecciones_aprendidas||'';
}

async function saveMetrics(e) {
  e.preventDefault();
  const pid = document.getElementById('metrics-proyecto-id').value;
  if(!pid){showError('metrics-error','Selecciona un proyecto.');return;}
  hideError('metrics-error');
  const res = await api('api/metrics.php',{
    action:'save', proyecto_id:pid,
    poblacion_objetivo:document.getElementById('m-pob-obj').value,
    linea_base:document.getElementById('m-linea-base').value,
    alcance_inicial:document.getElementById('m-alcance-inicial').value,
    recursos_asignados:document.getElementById('m-recursos').value,
    progreso_general:document.getElementById('m-progreso').value,
    beneficiarios_actuales:document.getElementById('m-beneficiarios').value,
    sesiones_realizadas:document.getElementById('m-sesiones').value,
    satisfaccion:document.getElementById('m-satisfaccion').value,
    alcance_total:document.getElementById('m-alcance-total').value,
    indice_impacto:document.getElementById('m-indice').value,
    sostenibilidad:document.getElementById('m-sostenibilidad').value,
    lecciones_aprendidas:document.getElementById('m-lecciones').value
  });
  if(res.success) toast('Métricas guardadas exitosamente.');
  else showError('metrics-error',res.error);
}

// ── Timeline ───────────────────────────────────
async function loadTimeline(pid) {
  if(!pid) return;
  const res = await api(`api/projects.php?action=timeline&id=${pid}`);
  const list = document.getElementById('timelineList');
  if(!res.success||!res.data.length){list.innerHTML='<p style="text-align:center;color:var(--gray-400);padding:2rem">No hay eventos en el timeline.</p>';return;}
  list.innerHTML = res.data.map(t=>`
    <div class="timeline-item">
      <div class="timeline-dot ${(t.tipo||'actividad').toLowerCase()}"></div>
      <div class="timeline-content">
        <div class="timeline-date-type">
          <span>${t.fecha}</span>
          <span class="timeline-type-tag tag-${(t.tipo||'actividad').toLowerCase()}">${t.tipo}</span>
          ${t.evidencia?'<span class="timeline-type-tag tag-evidencia">📎 Evidencia</span>':''}
        </div>
        <div class="timeline-title">${t.titulo}</div>
        <div class="timeline-desc">${t.descripcion||''}</div>
      </div>
    </div>
  `).join('');
}

// ── Mis Proyectos ──────────────────────────────
async function loadMisProyectos() {
  const url = USER_ROL === 'admin'
    ? 'api/projects.php?action=my_led_projects'
    : USER_ROL === 'superadmin'
      ? 'api/projects.php?action=list'
      : 'api/projects.php?action=my_projects';
  const res = await api(url);
  const grid = document.getElementById('myProjectsGrid');
  if(!res.success||!res.data.length){
    const emptyMsg = USER_ROL === 'admin'
      ? 'No tienes proyectos creados aún.'
      : 'No estás inscrito en ningún proyecto. <a href="index.php#proyectos-section" style="color:var(--primary)">Ver proyectos disponibles</a>';
    grid.innerHTML=`<div style="grid-column:1/-1;text-align:center;padding:3rem;color:var(--gray-400)">${emptyMsg}</div>`;
    return;
  }
  grid.innerHTML = res.data.map(p=>`
    <div class="my-project-card">
      <div class="my-project-top">
        <div>
          <div class="my-project-name">${p.nombre}</div>
          <div class="my-project-code">${p.codigo}</div>
        </div>
        <div>
          <span class="ods-badge" style="background:${p.ods_color||'#2563eb'};font-size:.72rem">ODS ${p.ods_id}</span>
        </div>
      </div>
      <div style="display:flex;gap:.4rem;margin:.4rem 0;flex-wrap:wrap">
        <span class="status-badge status-${(p.estado||'').replace(' ','')}">${p.estado}</span>
        <span class="role-badge role-${p.rol_proyecto?.toLowerCase()||'participante'}" style="font-size:.72rem">${p.rol_proyecto}</span>
      </div>
      ${p.estado==='En revisión'?`<div style="background:#fef3c7;border:1px solid #fbbf24;border-radius:6px;padding:.3rem .6rem;font-size:.73rem;color:#92400e;margin:.2rem 0">⏳ Pendiente de aprobación del Super Admin</div>`:''}
      <div class="my-project-progress">
        <div class="progress-label"><span>↗ Avance del proyecto</span><span>${p.progreso}%</span></div>
        <div class="progress-bar"><div class="progress-fill" style="width:${p.progreso}%;background:${p.ods_color||'#2563eb'}"></div></div>
      </div>
      <div class="my-project-stats">
        <div class="my-stat"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><strong>${p.usuarios_actuales}</strong> Usuarios</div>
        <div class="my-stat"><svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/></svg><strong>${p.actividades_completadas}/${p.actividades_total}</strong> Actividades</div>
      </div>
      <div class="my-project-footer">
        <a href="proyecto.php?id=${p.id}" class="btn btn-outline btn-sm">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/></svg>
          Ver
        </a>
        <a href="proyecto.php?id=${p.id}" class="btn btn-primary btn-sm">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><rect x="18" y="3" width="4" height="18"/><rect x="10" y="8" width="4" height="13"/><rect x="2" y="13" width="4" height="8"/></svg>
          Dashboard
        </a>
      </div>
    </div>
  `).join('');
}

// ── Horas ──────────────────────────────────────
async function loadHoras() {
  const search = document.getElementById('horasSearch')?.value||'';
  const res = await api(`api/hours.php?action=list&search=${encodeURIComponent(search)}`);
  if(!res.success) return;
  if(res.stats){
    document.getElementById('stat-horas-total').textContent = res.stats.total_horas+'h';
    document.getElementById('stat-horas-pend').textContent = res.stats.pendientes;
    document.getElementById('stat-horas-aprobadas').textContent = res.stats.aprobadas+'h';
  }
  const tbody = document.getElementById('tbodyHoras');
  if(!res.data.length){tbody.innerHTML='<tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay registros.</td></tr>';return;}
  tbody.innerHTML = res.data.map(h=>`
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:.5rem">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          ${h.usuario_nombre}
        </div>
      </td>
      <td>${h.proyecto_nombre}</td>
      <td>${h.fecha}</td>
      <td><strong>${h.horas}h</strong></td>
      <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${h.descripcion}">${h.descripcion}</td>
      <td><span class="hours-state-badge hours-${h.estado}">${h.estado}</span></td>
      <td class="actions-cell">
        ${h.estado==='Pendiente'&&USER_ROL==='superadmin'?`
          <button class="btn-icon" title="Aprobar" onclick="updateHoraEstado(${h.id},'Aprobado')" style="color:var(--green)">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg>
          </button>
          <button class="btn-icon" title="Rechazar" onclick="updateHoraEstado(${h.id},'Rechazado')" style="color:var(--red)">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          </button>`:''}
        <button class="btn-icon" title="Eliminar" onclick="deleteHora(${h.id})" style="color:var(--red)">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
      </td>
    </tr>
  `).join('');
}

async function updateHoraEstado(id, estado) {
  const res = await api('api/hours.php',{action:'update_status',id,estado});
  if(res.success){toast(`Horas ${estado.toLowerCase()}.`);loadHoras();}
  else toast(res.error,'error');
}
async function deleteHora(id) {
  if(!confirm('¿Eliminar este registro?')) return;
  const res = await api('api/hours.php',{action:'delete',id});
  if(res.success){toast('Registro eliminado.');loadHoras();}
}
async function registrarHoras() {
  const pid = document.getElementById('h-proyecto').value;
  const fecha = document.getElementById('h-fecha').value;
  const horas = document.getElementById('h-horas').value;
  const desc = document.getElementById('h-desc').value;
  if(!pid||!fecha||!horas){showError('horas-error','Todos los campos son requeridos.');return;}
  const res = await api('api/hours.php',{action:'register',proyecto_id:pid,fecha,horas,descripcion:desc});
  if(res.success){closeModal('modalRegistrarHoras');toast(res.message);loadHoras();}
  else showError('horas-error',res.error);
}

// ── Testimonios ────────────────────────────────
async function loadTestimoniosPanel() {
  const res = await api('api/testimonials.php?action=list_admin');
  if(!res.success) return;
  if(res.stats){
    document.getElementById('stat-test-total').textContent=res.stats.total;
    document.getElementById('stat-test-visibles').textContent=res.stats.visibles;
    document.getElementById('stat-test-avg').textContent=res.stats.avg;
  }
  const tbody = document.getElementById('tbodyTestimonios');
  if(!res.data.length){tbody.innerHTML='<tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay testimonios.</td></tr>';return;}
  tbody.innerHTML = res.data.map(t=>`
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:.5rem">
          <div style="width:30px;height:30px;border-radius:50%;background:${t.color||'#2563eb'};display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;color:#fff;flex-shrink:0">${(t.persona_nombre||(t.iniciales||'U')).substring(0,2).toUpperCase()}</div>
          ${t.persona_nombre||t.usuario_nombre}
        </div>
      </td>
      <td>${t.proyecto_nombre}</td>
      <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${t.contenido}">"${t.contenido.substring(0,50)}..."</td>
      <td><span style="color:#f59e0b">${'★'.repeat(t.calificacion)}</span></td>
      <td><span class="status-badge ${t.visibilidad==='Visible'?'status-Activo':'status-revision'}">${t.visibilidad}</span></td>
      <td class="actions-cell">
        <button class="btn-icon" title="Cambiar visibilidad" onclick="toggleTestVis(${t.id})">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </button>
        <button class="btn-icon" title="Eliminar" onclick="deleteTestimonio(${t.id})" style="color:var(--red)">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/></svg>
        </button>
      </td>
    </tr>
  `).join('');
}



async function toggleTestVis(id) {
  const res = await api('api/testimonials.php',{action:'toggle_visibility',id});
  if(res.success){toast(`Testimonio ${res.visibilidad.toLowerCase()}.`);loadTestimoniosPanel();}
  else toast(res.error,'error');
}
async function deleteTestimonio(id) {
  if(!confirm('¿Eliminar este testimonio?')) return;
  const res = await api('api/testimonials.php',{action:'delete',id});
  if(res.success){toast('Testimonio eliminado.');loadTestimoniosPanel();}
}
async function guardarTestimonio() {
  const pid=document.getElementById('t-proyecto').value;
  const cont=document.getElementById('t-contenido').value;
  if(!pid||!cont){showError('test-error','Proyecto y contenido son requeridos.');return;}
  const persona=document.getElementById('t-persona')?.value||'';
  const res = await api('api/testimonials.php',{action:'create',proyecto_id:pid,contenido:cont,calificacion:document.getElementById('t-cal').value,visibilidad:document.getElementById('t-vis').value,persona_nombre:persona});
  if(res.success){closeModal('modalNuevoTestimonio');toast('Testimonio guardado.');loadTestimoniosPanel();}
  else showError('test-error',res.error);
}

// ── Usuarios (superadmin) ─────────────────────
async function loadUsers() {
  const search = document.getElementById('usersSearch')?.value||'';
  const rolFilter = document.getElementById('usersRolFilter')?.value||'';
  const res = await api('api/users.php?action=list');
  if(!res.success) return;
  const statsRes = await api('api/users.php?action=stats');
  if(statsRes.success){
    document.getElementById('stat-u-total').textContent=statsRes.total;
    document.getElementById('stat-u-admins').textContent=statsRes.admins;
    document.getElementById('stat-u-users').textContent=statsRes.users;
  }
  let data = res.data;
  if(search) data=data.filter(u=>u.nombre.toLowerCase().includes(search.toLowerCase())||u.email.toLowerCase().includes(search.toLowerCase()));
  if(rolFilter) data=data.filter(u=>u.rol===rolFilter);
  const tbody = document.getElementById('tbodyUsers');
  if(!data.length){tbody.innerHTML='<tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay usuarios.</td></tr>';return;}
  tbody.innerHTML = data.map(u=>`
    <tr>
      <td>
        <div class="user-row-info">
          <div class="user-row-avatar" style="background:${u.color}">${u.iniciales}</div>
          <div>
            <div style="font-weight:600">${u.nombre}</div>
            <div style="font-size:.78rem;color:var(--gray-400)">${u.email}</div>
          </div>
        </div>
      </td>
      <td><span class="role-badge role-${u.rol}">${u.rol==='superadmin'?'Super Admin':ucfirst(u.rol)}</span></td>
      <td>
        <button class="btn btn-outline btn-sm" onclick="openCambiarRol(${u.id},'${u.nombre}','${u.rol}')">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="1,4 1,10 7,10"/><path d="M3.51 15a9 9 0 1 0 .49-3.51"/></svg>
          Cambiar Rol
        </button>
      </td>
    </tr>
  `).join('');
}

function openCambiarRol(uid,nombre,rolActual){
  document.getElementById('cr-uid').value=uid;
  document.getElementById('cr-nombre').textContent=`Usuario: ${nombre}`;
  document.getElementById('cr-rol').value=rolActual;
  openModal('modalCambiarRol');
}
async function cambiarRol(){
  const uid=document.getElementById('cr-uid').value;
  const rol=document.getElementById('cr-rol').value;
  const res=await api('api/users.php',{action:'change_role',user_id:uid,rol});
  if(res.success){closeModal('modalCambiarRol');toast('Rol actualizado exitosamente.');loadUsers();}
  else toast(res.error,'error');
}

// ── Descartados ────────────────────────────────
async function loadDescartados() {
  const res = await api('api/projects.php?action=discarded');
  if(!res.success) return;
  const totalUsers = res.data.reduce((a,p)=>a+(+p.usuarios_actuales||0),0);
  document.getElementById('stat-d-total').textContent=res.data.length;
  document.getElementById('stat-d-afectados').textContent=totalUsers;
  document.getElementById('stat-d-recup').textContent=res.data.length;
  const tbody = document.getElementById('tbodyDescartados');
  if(!res.data.length){tbody.innerHTML='<tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay proyectos descartados.</td></tr>';return;}
  tbody.innerHTML = res.data.map(p=>`
    <tr>
      <td style="font-size:.78rem;color:var(--gray-400)">${p.codigo}</td>
      <td><strong>${p.nombre}</strong></td>
      <td>${p.ods_id?`ODS ${p.ods_id}`:'—'}</td>
      <td>${p.lider_nombre||'—'}</td>
      <td>${p.temporada||'—'}</td>
      <td>${p.usuarios_actuales}</td>
      <td>${p.fecha_descarte||'—'}</td>
      <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="${p.descartado_motivo||''}">${p.descartado_motivo||'—'}</td>
      <td class="actions-cell">
        <button class="btn btn-sm btn-secondary" onclick="restaurarProyecto(${p.id})">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="1,4 1,10 7,10"/><path d="M3.51 15a9 9 0 1 0 .49-3.51"/></svg>
          Restaurar
        </button>
        <button class="btn-icon" onclick="eliminarPermanente(${p.id})" style="color:var(--red)" title="Eliminar permanentemente">
          <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="3,6 5,6 21,6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
      </td>
    </tr>
  `).join('');
}

async function restaurarProyecto(id){
  const res=await api('api/projects.php',{action:'restore',id});
  if(res.success){toast('Proyecto restaurado exitosamente.');loadDescartados();loadTabProyectos();}
  else toast(res.error,'error');
}
async function eliminarPermanente(id){
  if(!confirm('¿Eliminar PERMANENTEMENTE este proyecto? Esta acción no se puede deshacer.')) return;
  const res=await api('api/projects.php',{action:'delete_permanent',id});
  if(res.success){toast('Proyecto eliminado permanentemente.');loadDescartados();}
  else toast(res.error,'error');
}

// ── En Revisión ────────────────────────────────
async function loadRevision() {
  const res = await api('api/projects.php?action=list&estado=' + encodeURIComponent('En revisión'));
  if(!res.success) return;
  const tbody = document.getElementById('tbodyRevision');
  if(!res.data.length){tbody.innerHTML='<tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--gray-400)">No hay proyectos pendientes de revisión.</td></tr>';return;}
  tbody.innerHTML = res.data.map(p=>`
    <tr>
      <td style="font-size:.78rem;color:var(--gray-400)">${p.codigo}</td>
      <td><a href="proyecto.php?id=${p.id}">${p.nombre}</a></td>
      <td><span class="ods-badge" style="background:${p.ods_color||'#2563eb'};font-size:.72rem">ODS ${p.ods_id}</span></td>
      <td>${p.lider_nombre||'—'}</td>
      <td>${p.temporada||'—'}</td>
      <td>${(p.created_at||'').slice(0,10)||'—'}</td>
      <td class="actions-cell">
        <button class="btn btn-sm btn-secondary" onclick="aprobarProyecto(${p.id})" style="color:var(--green)">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="20,6 9,17 4,12"/></svg>
          Aceptar
        </button>
        <button class="btn btn-sm btn-secondary" onclick="rechazarProyecto(${p.id},'${p.nombre}')" style="color:var(--red)">
          <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
          Rechazar
        </button>
      </td>
    </tr>
  `).join('');
}

async function aprobarProyecto(id){
  if(!confirm('¿Aprobar este proyecto y publicarlo como Activo?')) return;
  const res=await api('api/projects.php',{action:'approve',id});
  if(res.success){toast('Proyecto aprobado y publicado.');loadRevision();loadTabProyectos();}
  else toast(res.error,'error');
}
async function rechazarProyecto(id,nombre){
  const motivo = prompt(`¿Motivo para rechazar "${nombre}"? El proyecto se enviará a Descartados.`);
  if(!motivo) return;
  const res=await api('api/projects.php',{action:'delete',id,motivo});
  if(res.success){toast('Proyecto rechazado y enviado a Descartados.');loadRevision();loadTabProyectos();}
  else toast(res.error,'error');
}

// ── Actividad Calendario ───────────────────────
async function crearActividadCal() {
  const pid=document.getElementById('na-proyecto').value;
  const titulo=document.getElementById('na-titulo').value;
  const desc=document.getElementById('na-desc').value;
  const fecha=document.getElementById('na-fecha').value;
  const tipo=document.getElementById('na-tipo').value;
  if(!pid||!titulo){toast('Proyecto y título son requeridos.','error');return;}
  const res=await api('api/activities.php',{action:'create',proyecto_id:pid,titulo,descripcion:desc,fecha,tipo,estado:'Publicado'});
  if(res.success){closeModal('modalNuevaActividad');toast('Actividad creada.');}
  else toast(res.error,'error');
}

// ── Helper ucfirst ─────────────────────────────
function ucfirst(str) { return str.charAt(0).toUpperCase()+str.slice(1); }

// ── Timeline unificado (rol usuario) ──────────
async function loadTimelineUsuario() {
  const list = document.getElementById('timelineList');
  list.innerHTML = '<p style="text-align:center;color:var(--gray-400);padding:2rem">Cargando...</p>';
  const proyRes = await api('api/projects.php?action=my_projects');
  if (!proyRes.success || !proyRes.data.length) {
    list.innerHTML = '<p style="text-align:center;color:var(--gray-400);padding:2rem">No estás inscrito en ningún proyecto.</p>';
    return;
  }
  const timelines = await Promise.all(
    proyRes.data.map(p =>
      api(`api/projects.php?action=timeline&id=${p.id}`)
        .then(r => ({ proyecto: p, events: r.success ? r.data : [] }))
    )
  );
  let allEvents = [];
  timelines.forEach(({ proyecto, events }) => {
    events.forEach(e => allEvents.push({ ...e, proyecto_nombre: proyecto.nombre }));
  });
  if (!allEvents.length) {
    list.innerHTML = '<p style="text-align:center;color:var(--gray-400);padding:2rem">No hay eventos en el timeline de tus proyectos.</p>';
    return;
  }
  allEvents.sort((a, b) => new Date(b.fecha) - new Date(a.fecha));
  list.innerHTML = allEvents.map(t => `
    <div class="timeline-item">
      <div class="timeline-dot ${(t.tipo||'actividad').toLowerCase()}"></div>
      <div class="timeline-content">
        <div class="timeline-date-type">
          <span>${t.fecha}</span>
          <span class="timeline-type-tag tag-${(t.tipo||'actividad').toLowerCase()}">${t.tipo}</span>
          <span class="timeline-type-tag" style="background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd;font-size:.7rem">${t.proyecto_nombre}</span>
          ${t.evidencia?'<span class="timeline-type-tag tag-evidencia">📎 Evidencia</span>':''}
        </div>
        <div class="timeline-title">${t.titulo}</div>
        <div class="timeline-desc">${t.descripcion||''}</div>
      </div>
    </div>
  `).join('');
}

// ── Próximas Actividades (Calendario) ─────────
async function loadUpcomingActivities() {
  const res = await api('api/activities.php?action=upcoming');
  const panel = document.querySelector('#tab-calendario .upcoming-panel');
  if (!panel) return;
  const badge = panel.querySelector('.pending-badge');
  if (!res.success || !res.data.length) {
    if(badge) badge.textContent = '0 próximas';
    return;
  }
  if(badge) badge.textContent = res.data.length + ' próximas';
  const emptyState = panel.querySelector('.empty-state');
  if(emptyState) emptyState.style.display = 'none';
  let list = panel.querySelector('.upcoming-items');
  if (!list) {
    list = document.createElement('div');
    list.className = 'upcoming-items';
    list.style.cssText = 'padding:.25rem 0;overflow-y:auto;max-height:300px';
    panel.appendChild(list);
  }
  list.innerHTML = res.data.map(a => `
    <div style="padding:.55rem 0;border-bottom:1px solid var(--gray-100)">
      <div style="font-size:.82rem;font-weight:600;color:var(--gray-800)">${a.titulo}</div>
      <div style="font-size:.74rem;color:var(--gray-400);margin-top:.1rem">
        📅 ${a.fecha} &nbsp;·&nbsp; <span style="color:var(--primary);font-weight:500">${a.proyecto_nombre}</span>
      </div>
    </div>
  `).join('');
}

// ── Tab loaders ────────────────────────────────
window.loadTab_actividades = () => {
  if (USER_ROL === 'admin') {
    const sel = document.getElementById('act-proyecto-sel');
    if (sel && sel.options.length === 2 && !sel.value) {
      sel.selectedIndex = 1;
      document.getElementById('act-proyecto-id').value = sel.value;
    }
  }
  loadActividades();
};
window.loadTab_horas = () => { loadHoras(); };
window['loadTab_testimonios-panel'] = () => { loadTestimoniosPanel(); };
window.loadTab_timeline = () => {
  if (USER_ROL === 'usuario') {
    loadTimelineUsuario();
  } else if (USER_ROL === 'admin') {
    const sel = document.getElementById('timeline-proyecto-sel');
    if (sel && sel.options.length === 2) {
      sel.selectedIndex = 1;
      loadTimeline(sel.value);
    }
  }
};
window['loadTab_mis-proyectos'] = () => { loadMisProyectos(); };
window.loadTab_usuarios = () => { loadUsers(); };
window.loadTab_descartados = () => { loadDescartados(); };
window.loadTab_revision = () => { loadRevision(); };
window.loadTab_calendario = () => { renderCalendar('calendarWidget'); loadUpcomingActivities(); };

// ── Init ───────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  if (!USER_ROL) return; // sin sesión solo se muestra "Acceso Restringido"
  loadTabProyectos();
  loadProjectSelects();
  loadMisProyectos();
  renderCalendar('calendarWidget');
  loadUpcomingActivities();
  if (USER_ROL === 'usuario') loadTimelineUsuario();
});
</script>

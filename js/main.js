// =============================================
// IMPACTO SOCIAL — JAVASCRIPT PRINCIPAL
// =============================================

// Detectar ruta base
// Todas las páginas están en la raíz del proyecto, así que la base es la carpeta
// de la página actual; funciona sin importar cómo se llame la carpeta.
const BASE = location.pathname.replace(/[^/]*$/, '');

// ── Utilidades ─────────────────────────────
function api(endpoint, data = null, method = 'GET') {
  const url = BASE + endpoint;
  const opts = { method };
  if (data) {
    opts.method = 'POST';
    if (data instanceof FormData) {
      opts.body = data;
    } else {
      const fd = new FormData();
      Object.entries(data).forEach(([k, v]) => fd.append(k, v));
      opts.body = fd;
    }
  }
  return fetch(url, opts).then(r => r.json());
}

function toast(msg, type = 'success') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const icons = {
    success: '✓',
    error: '✕',
    info: 'ℹ'
  };
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `<span>${icons[type]}</span> ${msg}`;
  container.appendChild(el);
  setTimeout(() => {
    el.style.animation = 'slideIn .3s ease reverse';
    setTimeout(() => el.remove(), 280);
  }, 3800);
}

function showError(elementId, msg) {
  const el = document.getElementById(elementId);
  if (!el) return;
  el.innerHTML = `<svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> ${msg}`;
  el.style.display = 'flex';
}

function hideError(elementId) {
  const el = document.getElementById(elementId);
  if (el) el.style.display = 'none';
}

function starsHtml(n) {
  return Array.from({length: 5}, (_, i) => `<span style="color:${i < n ? '#f59e0b' : '#d1d5db'}">★</span>`).join('');
}

// ── User Menu ────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  const menu = document.getElementById('userMenu');
  const dropdown = document.getElementById('userDropdown');
  if (menu && dropdown) {
    menu.addEventListener('click', (e) => {
      e.stopPropagation();
      dropdown.classList.toggle('open');
    });
    document.addEventListener('click', () => dropdown.classList.remove('open'));
  }
});

// ── Auth ─────────────────────────────────────
async function logout() {
  await api('api/auth.php', { action: 'logout' });
  window.location.href = BASE + 'index.php';
}

// ── Modal helpers ─────────────────────────────
function openModal(id) {
  document.getElementById(id)?.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeModal(id) {
  document.getElementById(id)?.classList.remove('open');
  document.body.style.overflow = '';
}
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
    document.body.style.overflow = '';
  }
});

// ── Panel Tabs ────────────────────────────────
function initPanelTabs() {
  const tabs = document.querySelectorAll('.panel-tab');
  const contents = document.querySelectorAll('.tab-content');
  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.tab;
      tabs.forEach(t => t.classList.remove('active'));
      contents.forEach(c => c.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById('tab-' + target)?.classList.add('active');
      // Trigger load for specific tabs
      if (typeof window['loadTab_' + target] === 'function') window['loadTab_' + target]();
    });
  });
}

// ── Project Tabs (proyecto.php) ───────────────
function initProjectTabs() {
  const tabs = document.querySelectorAll('.project-tab');
  const contents = document.querySelectorAll('.project-tab-content');
  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      const target = tab.dataset.tab;
      tabs.forEach(t => t.classList.remove('active'));
      contents.forEach(c => c.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById('ptab-' + target)?.classList.add('active');
    });
  });
}

// ── Calendar ──────────────────────────────────
let calDate = new Date();
function renderCalendar(containerId) {
  const container = document.getElementById(containerId);
  if (!container) return;
  const year = calDate.getFullYear();
  const month = calDate.getMonth();
  const days = ['Su','Mo','Tu','We','Th','Fr','Sa'];
  const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  const first = new Date(year, month, 1).getDay();
  const total = new Date(year, month + 1, 0).getDate();
  const today = new Date();

  let html = `<div class="cal-header">
    <button class="cal-nav" onclick="calPrev('${containerId}')">‹</button>
    <span class="cal-title">${months[month]} ${year}</span>
    <button class="cal-nav" onclick="calNext('${containerId}')">›</button>
  </div>
  <div class="cal-grid">
    ${days.map(d => `<div class="cal-day-name">${d}</div>`).join('')}`;
  for (let i = 0; i < first; i++) html += `<div class="cal-day other-month">${new Date(year,month,-(first-i-1)).getDate()}</div>`;
  for (let d = 1; d <= total; d++) {
    const isToday = d === today.getDate() && month === today.getMonth() && year === today.getFullYear();
    html += `<div class="cal-day${isToday ? ' today' : ''}">${d}</div>`;
  }
  html += `</div><p style="text-align:center;font-size:.78rem;color:var(--gray-400);margin-top:.75rem">No hay actividades programadas para este día</p>`;
  container.innerHTML = html;
}
function calPrev(id) { calDate.setMonth(calDate.getMonth() - 1); renderCalendar(id); }
function calNext(id) { calDate.setMonth(calDate.getMonth() + 1); renderCalendar(id); }

// ── Filter Tabs (Projects) ─────────────────────
function initFilterTabs() {
  document.querySelectorAll('.filter-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
      tab.classList.add('active');
      filterProjects();
    });
  });
  const toggleActive = document.getElementById('toggle-active');
  if (toggleActive) toggleActive.addEventListener('change', () => filterProjects());
  const filterTemporada = document.getElementById('filter-temporada');
  if (filterTemporada) filterTemporada.addEventListener('change', () => filterProjects());
}

function filterProjects() {
  const cards = document.querySelectorAll('.project-card[data-ods]');
  const activeTab = document.querySelector('.filter-tab.active');
  const ods = activeTab?.dataset.ods || '';
  const estado = activeTab?.dataset.estado || '';
  const soloActivos = document.getElementById('toggle-active')?.checked;
  const temporada = document.getElementById('filter-temporada')?.value || '';
  let visibles = 0;
  cards.forEach(card => {
    const matchOds = !ods || card.dataset.ods == ods;
    const matchEstado = !estado || card.dataset.estado === estado;
    const matchActivo = !soloActivos || card.dataset.estado === 'Activo';
    const matchTemporada = !temporada || card.dataset.temporada === temporada;
    const visible = matchOds && matchEstado && matchActivo && matchTemporada;
    card.style.display = visible ? '' : 'none';
    if (visible) visibles++;
  });
  const emptyMsg = document.getElementById('projectsEmptyMsg');
  if (emptyMsg) emptyMsg.style.display = (cards.length && !visibles) ? '' : 'none';
}

// ── Drag & Drop Upload ─────────────────────────
function initDropZones() {
  document.querySelectorAll('.upload-area').forEach(zone => {
    zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
    zone.addEventListener('drop', e => {
      e.preventDefault();
      zone.classList.remove('dragover');
      const files = e.dataTransfer.files;
      handleFiles(files, zone);
    });
  });
}

function handleFiles(files, zone) {
  const grid = zone.nextElementSibling;
  if (!grid) return;
  Array.from(files).forEach(file => {
    const thumb = document.createElement('div');
    thumb.className = 'media-thumb';
    if (file.type.startsWith('image/')) {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      thumb.appendChild(img);
    } else {
      thumb.innerHTML = `<svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><polyline points="14,2 14,8 20,8"/></svg>`;
    }
    grid.appendChild(thumb);
  });
  toast('Archivos cargados exitosamente.');
}

// ── Color Picker Sync ──────────────────────────
function initColorPickers() {
  document.querySelectorAll('.color-picker-input').forEach(inp => {
    const preview = document.getElementById(inp.dataset.preview);
    inp.addEventListener('input', () => {
      if (preview) preview.style.background = inp.value;
      updateColorPreview();
    });
  });
}

function updateColorPreview() {
  const cp = document.getElementById('color-primary-input')?.value || '#2563eb';
  const cs = document.getElementById('color-secondary-input')?.value || '#14b8a6';
  const b1 = document.getElementById('preview-btn-primary');
  const b2 = document.getElementById('preview-btn-secondary');
  if (b1) b1.style.background = cp;
  if (b2) b2.style.background = cs;
}

// ── Chart Utilities ────────────────────────────
const chartDefaults = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1e293b', padding: 10, cornerRadius: 8 } }
};

function makeBarChart(canvasId, labels, datasets, options = {}) {
  const ctx = document.getElementById(canvasId)?.getContext('2d');
  if (!ctx) return;
  return new Chart(ctx, {
    type: 'bar',
    data: { labels, datasets },
    options: { ...chartDefaults, scales: { x: { grid: { display: false } }, y: { grid: { color: '#f1f5f9' }, beginAtZero: true } }, ...options }
  });
}

function makeLineChart(canvasId, labels, datasets, options = {}) {
  const ctx = document.getElementById(canvasId)?.getContext('2d');
  if (!ctx) return;
  return new Chart(ctx, {
    type: 'line',
    data: { labels, datasets },
    options: { ...chartDefaults, scales: { x: { grid: { display: false } }, y: { grid: { color: '#f1f5f9' } } }, elements: { line: { tension: .4 }, point: { radius: 4 } }, ...options }
  });
}

function makeDoughnutChart(canvasId, labels, data, colors) {
  const ctx = document.getElementById(canvasId)?.getContext('2d');
  if (!ctx) return;
  return new Chart(ctx, {
    type: 'doughnut',
    data: { labels, datasets: [{ data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
    options: { ...chartDefaults, plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }, tooltip: { backgroundColor: '#1e293b', padding: 10, cornerRadius: 8 } }, cutout: '65%' }
  });
}

function makeRadarChart(canvasId, labels, data) {
  const ctx = document.getElementById(canvasId)?.getContext('2d');
  if (!ctx) return;
  return new Chart(ctx, {
    type: 'radar',
    data: { labels, datasets: [{ data, backgroundColor: 'rgba(37,99,235,.2)', borderColor: '#2563eb', pointBackgroundColor: '#2563eb', pointRadius: 4 }] },
    options: { ...chartDefaults, scales: { r: { grid: { color: '#e2e8f0' }, ticks: { display: false }, pointLabels: { font: { size: 11 } } } } }
  });
}

// ── Init all ──────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initPanelTabs();
  initProjectTabs();
  initFilterTabs();
  initDropZones();
  initColorPickers();
});

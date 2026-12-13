<?php
$pageTitle = 'Resultados — Impacto Social';
require_once 'includes/header.php';
?>

<!-- HERO RESULTADOS -->
<div class="results-hero">
  <div class="results-hero-inner">
    <div class="results-hero-badge">PANTALLA DE RESULTADOS</div>
    <h1 class="results-hero-title">Visualizacion de Impacto Social</h1>
    <p class="results-hero-sub">Datos reales que demuestran la transformacion de comunidades. Cada numero representa una vida impactada.</p>
    <div class="results-kpi-grid" id="kpiGrid">
      <div class="kpi-card">
        <div class="kpi-val" id="kpi-impacto">92%</div>
        <div class="kpi-lbl">Impacto Global</div>
        <div class="kpi-sub">Índice de efectividad</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-val" id="kpi-benef">45,200</div>
        <div class="kpi-lbl">Total Beneficiarios</div>
        <div class="kpi-sub">Personas alcanzadas</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-val" id="kpi-completados">0</div>
        <div class="kpi-lbl">Proyectos Completados</div>
        <div class="kpi-sub" id="kpi-completados-sub">—</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-val" id="kpi-satisfaccion">96%</div>
        <div class="kpi-lbl">Satisfacción</div>
        <div class="kpi-sub">Promedio general</div>
      </div>
    </div>
  </div>
</div>

<!-- DASHBOARD DE IMPACTO -->
<section class="section bg-alt">
  <div class="section-inner">
    <h2 style="font-size:1.4rem;font-weight:800;color:var(--gray-900);margin-bottom:.35rem">Dashboard de Impacto</h2>
    <p style="color:var(--gray-500);font-size:.88rem;margin-bottom:1.75rem">Gráficas expandibles con indicadores clave de cada proyecto.</p>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1.5rem">
      <div class="chart-card">
        <h3 style="display:flex;justify-content:space-between;align-items:center">
          Comparativa por Proyecto
          <button class="btn-icon" title="Expandir" onclick="expandChart('chartComparativa')">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="15,3 21,3 21,9"/><polyline points="9,21 3,21 3,15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
          </button>
        </h3>
        <div class="chart-container"><canvas id="chartComparativa"></canvas></div>
      </div>
      <div class="chart-card">
        <h3 style="display:flex;justify-content:space-between;align-items:center">
          Índice por Area ODS
          <button class="btn-icon" title="Expandir" onclick="expandChart('chartRadar')">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="15,3 21,3 21,9"/><polyline points="9,21 3,21 3,15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
          </button>
        </h3>
        <div class="chart-container"><canvas id="chartRadar"></canvas></div>
      </div>
      <div class="chart-card">
        <h3 style="display:flex;justify-content:space-between;align-items:center">
          Beneficiarios por Área
          <button class="btn-icon" title="Expandir" onclick="expandChart('chartAreaBenef')">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><polyline points="15,3 21,3 21,9"/><polyline points="9,21 3,21 3,15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
          </button>
        </h3>
        <div class="chart-container"><canvas id="chartAreaBenef"></canvas></div>
      </div>
    </div>
  </div>
</section>

<!-- COMUNIDAD DE LA PLATAFORMA -->
<section class="section bg-light">
  <div class="section-inner">
    <h2 style="font-size:1.4rem;font-weight:800;color:var(--gray-900);margin-bottom:.35rem">Comunidad de la Plataforma</h2>
    <p style="color:var(--gray-500);font-size:.88rem;margin-bottom:1.75rem">Composición real de quienes forman parte de la plataforma: roles de usuarios, su participación en los proyectos y el estado del trabajo realizado.</p>
    <div class="demographics">
      <div class="demo-card">
        <h3>Usuarios por Rol</h3>
        <div style="height:200px"><canvas id="chartRolesUsuarios"></canvas></div>
      </div>
      <div class="demo-card">
        <h3>Participación en Proyectos</h3>
        <div style="height:200px"><canvas id="chartRolesProyecto"></canvas></div>
      </div>
      <div class="demo-card">
        <h3>Proyectos por Estado</h3>
        <div id="estadosProyectoList"><p style="text-align:center;color:var(--gray-400);font-size:.85rem">Cargando...</p></div>
      </div>
    </div>
  </div>
</section>

<!-- EVOLUCIÓN A LARGO PLAZO -->
<section class="section bg-alt">
  <div class="section-inner">
    <h2 style="font-size:1.4rem;font-weight:800;color:var(--gray-900);margin-bottom:.35rem">Evolucion a Largo Plazo</h2>
    <p style="color:var(--gray-500);font-size:.88rem;margin-bottom:1.75rem">Analisis del crecimiento y la tendencia del impacto social a traves del tiempo.</p>
    <div style="background:#fff;border:1px solid var(--gray-200);border-radius:var(--radius);padding:1.5rem;box-shadow:var(--shadow)">
      <div style="font-size:.85rem;color:var(--gray-500);margin-bottom:1rem">Tendencia de Crecimiento (2024 - 2025)</div>
      <div style="height:320px"><canvas id="chartTendencia"></canvas></div>
    </div>
  </div>
</section>

<!-- HISTORIAS DE IMPACTO -->
<section class="section bg-light">
  <div class="section-inner">
    <div style="text-align:center;margin-bottom:2rem">
      <h2 style="font-size:1.6rem;font-weight:800;color:var(--gray-900);margin-bottom:.5rem">Historias de Impacto</h2>
      <p style="color:var(--gray-500)">Testimonios con la calificación más alta: prueba de que el cambio es posible.</p>
    </div>
    <div class="testimonials-track" id="storiesTimeline">
      <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--gray-400)">Cargando historias...</div>
    </div>
  </div>
</section>

<!-- MODAL CHART EXPANDIDO -->
<div class="modal-overlay" id="modalChart">
  <div class="modal" style="max-width:800px">
    <div class="modal-header">
      <span class="modal-title" id="modalChartTitle">Gráfica</span>
      <button class="modal-close" onclick="closeModal('modalChart')">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
    </div>
    <div class="modal-body">
      <div style="height:400px"><canvas id="chartExpanded"></canvas></div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
<script>
let expandedChart = null;
const chartDataCache = {};

async function loadResults() {
  const res = await api('api/metrics.php?action=results');
  if (res.success) {
    document.getElementById('kpi-impacto').textContent = res.kpis.impacto_global + '%';
    document.getElementById('kpi-benef').textContent = Number(res.kpis.total_beneficiarios).toLocaleString();
    document.getElementById('kpi-completados').textContent = res.kpis.proyectos_completados;
    document.getElementById('kpi-completados-sub').textContent = 'De ' + res.kpis.total_proyectos + ' proyectos en total';
    document.getElementById('kpi-satisfaccion').textContent = res.kpis.satisfaccion + '%';

    // Tendencia
    if (res.tendencia && res.tendencia.length) {
      const labels = res.tendencia.map(t => t.periodo);
      const benef  = res.tendencia.map(t => t.beneficiarios);
      const impacto= res.tendencia.map(t => t.impacto_porcentaje);
      chartDataCache['tendencia'] = { labels, benef, impacto };
      new Chart(document.getElementById('chartTendencia').getContext('2d'), {
        data: {
          labels,
          datasets: [
            { type:'line', label:'Beneficiarios', data: benef, borderColor:'#14b8a6', backgroundColor:'transparent', yAxisID:'y', pointBackgroundColor:'#14b8a6', pointRadius:5, tension:.3 },
            { type:'line', label:'Impacto %',     data: impacto, borderColor:'#f97316', backgroundColor:'transparent', yAxisID:'y1', borderDash:[6,3], pointBackgroundColor:'#f97316', pointRadius:5, tension:.3 },
          ]
        },
        options: {
          responsive: true, maintainAspectRatio: false,
          plugins: { legend:{ position:'bottom', labels:{boxWidth:12} }, tooltip:{ mode:'index', intersect:false, backgroundColor:'#1e293b', padding:12, cornerRadius:8,
            callbacks:{ label: ctx => ctx.dataset.label+': '+(ctx.dataset.yAxisID==='y1'?ctx.raw+'%':ctx.raw.toLocaleString()) }
          }},
          scales: {
            x: { grid:{ display:false } },
            y: { position:'left', grid:{ color:'#f1f5f9' }, ticks:{ callback: v => v.toLocaleString() } },
            y1:{ position:'right', grid:{ display:false }, ticks:{ callback: v => v+'%' }, min:0, max:100 }
          }
        }
      });
    }

    // Historias de impacto: testimonios de 5 estrellas, igual que en Inicio
    const stl = document.getElementById('storiesTimeline');
    if (res.historias && res.historias.length) {
      stl.innerHTML = res.historias.map(t => `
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
    } else {
      stl.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:var(--gray-400)">Aún no hay testimonios con 5 estrellas.</p>';
    }
  }

  // Comparativa por proyecto
  const resByProj = await api('api/metrics.php?action=by_project');
  if (resByProj.success && resByProj.data.length) {
    const labels = resByProj.data.map(p => p.nombre.length>15 ? p.nombre.substring(0,15)+'…' : p.nombre);
    const dataUsers = resByProj.data.map(p => p.usuarios_actuales);
    const dataProg  = resByProj.data.map(p => p.progreso);
    chartDataCache['comparativa'] = { labels, dataUsers, dataProg };
    new Chart(document.getElementById('chartComparativa').getContext('2d'), {
      type:'bar',
      data:{ labels, datasets:[
        { label:'Beneficiarios', data:dataUsers, backgroundColor:'#14b8a6', borderRadius:4, barPercentage:.6 },
        { label:'Progreso %',   data:dataProg,  backgroundColor:'#6366f1', borderRadius:4, barPercentage:.6 }
      ]},
      options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{boxWidth:12}}, tooltip:{backgroundColor:'#1e293b',padding:10,cornerRadius:8}}, scales:{ x:{grid:{display:false}}, y:{grid:{color:'#f1f5f9'},beginAtZero:true}}}
    });
  }

  // Índice por Área ODS (avance promedio real por área)
  if (res.success && res.radar && res.radar.labels.length) {
    makeRadarChart('chartRadar', res.radar.labels, res.radar.data);
  } else {
    document.getElementById('chartRadar').parentElement.innerHTML = '<p style="text-align:center;color:var(--gray-400);font-size:.85rem;padding:2rem 0">Aún no hay proyectos asignados a un área ODS.</p>';
  }

  // Beneficiarios por área (acumulado real, top 3 áreas con más beneficiarios)
  if (res.success && res.area_benef && res.area_benef.series.length) {
    new Chart(document.getElementById('chartAreaBenef').getContext('2d'), {
      type:'line',
      data:{ labels: res.area_benef.labels, datasets: res.area_benef.series.map(s => ({
        label: s.label, data: s.data, backgroundColor: s.color+'4D', borderColor: s.color, fill:true, tension:.4
      }))},
      options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom', labels:{boxWidth:12}}, tooltip:{backgroundColor:'#1e293b',padding:10,cornerRadius:8,mode:'index'}}, scales:{ x:{grid:{display:false}}, y:{grid:{color:'#f1f5f9'},beginAtZero:true}}}
    });
  } else {
    document.getElementById('chartAreaBenef').parentElement.innerHTML = '<p style="text-align:center;color:var(--gray-400);font-size:.85rem;padding:2rem 0">Aún no hay suficientes datos de beneficiarios por área.</p>';
  }

  loadDemographics();
}

// Comunidad de la plataforma: roles de usuarios, participación en proyectos y estado de los proyectos
async function loadDemographics() {
  const res = await api('api/metrics.php?action=demographics');
  if (!res.success) return;

  const rolLabels = { usuario: 'Usuario', admin: 'Líder/Admin', superadmin: 'Super Admin' };
  const ru = res.roles_usuarios;
  makeDoughnutChart('chartRolesUsuarios',
    ru.map(r => (rolLabels[r.rol] || r.rol) + ' (' + r.total + ')'),
    ru.map(r => Number(r.total)),
    ['#2563eb','#7c3aed','#f97316']
  );

  const rp = res.roles_proyecto;
  new Chart(document.getElementById('chartRolesProyecto').getContext('2d'), {
    type:'bar',
    data:{ labels: rp.map(r => r.rol_proyecto), datasets:[{ data: rp.map(r => Number(r.total)), backgroundColor:'#10b981', borderRadius:3, barPercentage:.6 }]},
    options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false},tooltip:{backgroundColor:'#1e293b',padding:10,cornerRadius:8}}, scales:{ x:{grid:{color:'#f1f5f9'},beginAtZero:true,ticks:{precision:0}}, y:{grid:{display:false}}}}
  });

  const ep = res.estados_proyecto;
  const totalEstados = ep.reduce((a,e) => a + Number(e.total), 0);
  const estadosColor = { 'Activo':'#059669', 'Completado':'#2563eb', 'En revisión':'#f59e0b' };
  const list = document.getElementById('estadosProyectoList');
  if (!totalEstados) { list.innerHTML = '<p style="text-align:center;color:var(--gray-400);font-size:.85rem">Aún no hay proyectos registrados.</p>'; return; }
  list.innerHTML = ep.map(e => {
    const pct = Math.round(Number(e.total) / totalEstados * 100);
    return `
    <div class="edu-row">
      <span class="edu-label">${e.estado}</span>
      <div style="flex:2;height:6px;background:var(--gray-200);border-radius:3px;overflow:hidden">
        <div style="height:100%;width:${pct}%;background:${estadosColor[e.estado]||'var(--primary)'};border-radius:3px"></div>
      </div>
      <span class="edu-pct">${e.total} (${pct}%)</span>
    </div>`;
  }).join('');
}

function expandChart(canvasId) {
  const originalCanvas = document.getElementById(canvasId);
  if (!originalCanvas) return;
  const titles = {
    chartComparativa: 'Comparativa por Proyecto',
    chartRadar: 'Índice por Área ODS',
    chartAreaBenef: 'Beneficiarios por Área',
  };
  document.getElementById('modalChartTitle').textContent = titles[canvasId] || 'Gráfica';
  if (expandedChart) { expandedChart.destroy(); expandedChart = null; }
  const originalChart = Chart.getChart(originalCanvas);
  if (!originalChart) return;
  const ctx = document.getElementById('chartExpanded').getContext('2d');
  expandedChart = new Chart(ctx, { type: originalChart.config.type, data: JSON.parse(JSON.stringify(originalChart.data)), options: { ...originalChart.options, responsive:true, maintainAspectRatio:false } });
  openModal('modalChart');
}

loadResults();
</script>

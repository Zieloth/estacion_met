<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$cfg = [
    'station'  => STATION_NAME,
    'tz'       => TIMEZONE,
    'interval' => SEND_INTERVAL_S,
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars(STATION_NAME, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
  :root {
    --bg: #EAF0F4;
    --surface: #F7F9FA;
    --ink: #12263A;
    --muted: #566B7F;
    --line: #C9D5DE;
    --ok: #2F855A;
    --bad: #B42318;
    color-scheme: light;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    background: var(--bg);
    color: var(--ink);
    font-family: 'Instrument Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    line-height: 1.45;
  }
  .shell { max-width: 1180px; margin: 0 auto; padding: 24px 20px 56px; }

  header {
    display: flex; flex-wrap: wrap; gap: 12px 24px;
    align-items: center; justify-content: space-between;
    margin-bottom: 24px;
  }
  h1 { margin: 0; font-size: 1.55rem; font-weight: 600; letter-spacing: -0.01em; }
  header p { margin: 2px 0 0; color: var(--muted); font-size: 0.92rem; }

  .status {
    display: inline-flex; align-items: center; gap: 9px;
    padding: 7px 14px; border: 1px solid var(--line); border-radius: 999px;
    background: var(--surface); font-size: 0.9rem;
  }
  .dot { width: 9px; height: 9px; border-radius: 50%; background: var(--muted); }
  .status.live .dot { background: var(--ok); animation: pulse 2s ease-out infinite; }
  .status.stale .dot, .status.error .dot { background: var(--bad); }
  @keyframes pulse {
    0%   { box-shadow: 0 0 0 0 rgba(47,133,90,.5); }
    100% { box-shadow: 0 0 0 9px rgba(47,133,90,0); }
  }

  .board { display: grid; grid-template-columns: minmax(280px, 360px) 1fr; gap: 24px; align-items: start; }

  /* Lecturas actuales */
  .ledger {
    list-style: none; margin: 0; padding: 0;
    border: 1px solid var(--line); border-radius: 10px;
    background: var(--surface); overflow: hidden;
  }
  .ledger li + li { border-top: 1px solid var(--line); }
  .metric {
    display: grid; grid-template-columns: 1fr auto; align-items: baseline;
    width: 100%; padding: 14px 16px 14px 14px; margin: 0;
    border: 0; border-left: 6px solid var(--c);
    background: transparent; color: inherit; font: inherit; text-align: left; cursor: pointer;
  }
  .metric:hover { background: #fff; }
  .metric[aria-pressed="true"] { background: #fff; }
  .metric[aria-pressed="true"] .name { color: var(--ink); font-weight: 600; }
  .metric .name { color: var(--muted); font-size: 0.95rem; }
  .metric .val { font-size: 1.95rem; font-weight: 600; font-variant-numeric: tabular-nums; letter-spacing: -0.02em; }
  .metric .unit { margin-left: 4px; font-size: 0.88rem; font-weight: 400; color: var(--muted); letter-spacing: 0; }
  .metric .note { grid-column: 1 / -1; margin-top: 2px; font-size: 0.82rem; color: var(--muted); }

  /* Gráfica */
  .panel { border: 1px solid var(--line); border-radius: 10px; background: var(--surface); padding: 18px 20px 20px; }
  .panel-head { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
  .panel-head h2 { margin: 0; font-size: 1.15rem; font-weight: 600; }
  .ranges { display: inline-flex; border: 1px solid var(--line); border-radius: 8px; overflow: hidden; background: #fff; }
  .ranges button {
    padding: 6px 13px; border: 0; background: transparent; color: var(--muted);
    font: inherit; font-size: 0.88rem; cursor: pointer;
  }
  .ranges button + button { border-left: 1px solid var(--line); }
  .ranges button[aria-pressed="true"] { background: var(--ink); color: #fff; }
  .chart-box { position: relative; height: 340px; }
  .empty {
    display: none; position: absolute; inset: 0;
    align-items: center; justify-content: center; text-align: center;
    color: var(--muted); padding: 0 24px; background: var(--surface);
  }
  .stats { display: flex; flex-wrap: wrap; gap: 8px 36px; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--line); }
  .stats div { font-size: 0.88rem; color: var(--muted); }
  .stats strong { display: block; font-size: 1.1rem; font-weight: 600; color: var(--ink); font-variant-numeric: tabular-nums; }

  /* Tabla */
  .history { margin-top: 28px; }
  .history h2 { margin: 0 0 10px; font-size: 1.1rem; font-weight: 600; }
  .table-wrap { overflow-x: auto; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); }
  table { width: 100%; border-collapse: collapse; font-size: 0.92rem; font-variant-numeric: tabular-nums; }
  th, td { padding: 10px 14px; text-align: right; white-space: nowrap; }
  th:first-child, td:first-child { text-align: left; }
  th { font-weight: 500; color: var(--muted); border-bottom: 1px solid var(--line); }
  tbody tr + tr td { border-top: 1px solid #E1E9EE; }

  :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }

  @media (max-width: 860px) {
    .board { grid-template-columns: 1fr; }
    .chart-box { height: 280px; }
  }
  @media (prefers-reduced-motion: reduce) {
    .status.live .dot { animation: none; }
  }
</style>
</head>
<body>
<div class="shell">
  <header>
    <div>
      <h1 id="station"></h1>
      <p id="device">Esperando datos de la estación</p>
    </div>
    <div class="status" id="status"><span class="dot"></span><span id="status-text">Conectando…</span></div>
  </header>

  <main>
    <div class="board">
      <ol class="ledger" id="ledger"></ol>

      <section class="panel" aria-labelledby="chart-title">
        <div class="panel-head">
          <h2 id="chart-title"></h2>
          <div class="ranges" id="ranges" role="group" aria-label="Rango de tiempo"></div>
        </div>
        <div class="chart-box">
          <canvas id="chart" role="img" aria-label="Gráfica de la variable seleccionada"></canvas>
          <div class="empty" id="empty">Aún no llegan datos. Revisa que la URL y la clave del sketch coincidan con el servidor.</div>
        </div>
        <div class="stats" id="stats"></div>
      </section>
    </div>

    <section class="history">
      <h2>Últimos registros</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Hora</th><th>Temperatura (°C)</th><th>Humedad (%)</th>
              <th>Presión (hPa)</th><th>Lluvia (%)</th><th>UV (índice)</th>
            </tr>
          </thead>
          <tbody id="recent"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
const CFG = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const METRICS = [
  { key: 'temperature', label: 'Temperatura',  unit: '°C',    color: '#C2410C', dec: 1 },
  { key: 'humidity',    label: 'Humedad',      unit: '%',     color: '#1D6FB8', dec: 0 },
  { key: 'pressure',    label: 'Presión',      unit: 'hPa',   color: '#6D4AC4', dec: 1 },
  { key: 'rain_pct',    label: 'Lluvia',       unit: '%',     color: '#0E7C86', dec: 0 },
  { key: 'uv_index',    label: 'Radiación UV', unit: 'índice', color: '#A86B00', dec: 1 },
];
const RANGES = { '1h': '1 hora', '24h': '24 horas', '7d': '7 días', '30d': '30 días' };
const LEVELS = {
  rain_pct: v => v < 10 ? 'Seco' : v < 35 ? 'Llovizna' : v < 70 ? 'Lluvia' : 'Lluvia fuerte',
  uv_index: v => v < 3 ? 'Bajo' : v < 6 ? 'Moderado' : v < 8 ? 'Alto' : v < 11 ? 'Muy alto' : 'Extremo',
};

const state = { metric: 'temperature', range: '24h', data: null, lastTs: null, skew: 0, failed: false };
const $ = id => document.getElementById(id);
const nf = (v, d) => new Intl.NumberFormat('es-CO', { minimumFractionDigits: d, maximumFractionDigits: d }).format(v);
const metricOf = key => METRICS.find(m => m.key === key);

function fmtTime(ts, withDate) {
  const opts = { timeZone: CFG.tz, hour: '2-digit', minute: '2-digit', hour12: false };
  if (withDate) { opts.day = '2-digit'; opts.month = 'short'; }
  return new Intl.DateTimeFormat('es-CO', opts).format(new Date(ts * 1000));
}

function fmtAge(sec) {
  if (sec < 5) return 'ahora mismo';
  if (sec < 60) return `hace ${sec} s`;
  if (sec < 3600) return `hace ${Math.floor(sec / 60)} min`;
  if (sec < 86400) return `hace ${Math.floor(sec / 3600)} h`;
  return `hace ${Math.floor(sec / 86400)} d`;
}

/* ---------- Construcción de la interfaz ---------- */
$('station').textContent = CFG.station;

$('ledger').innerHTML = METRICS.map(m => `
  <li>
    <button class="metric" type="button" data-key="${m.key}" style="--c:${m.color}" aria-pressed="${m.key === state.metric}">
      <span class="name">${m.label}</span>
      <span><span class="val" id="v-${m.key}">–</span><span class="unit">${m.unit}</span></span>
      <span class="note" id="n-${m.key}">Sin datos</span>
    </button>
  </li>`).join('');

$('ranges').innerHTML = Object.entries(RANGES).map(([k, label]) =>
  `<button type="button" data-range="${k}" aria-pressed="${k === state.range}">${label}</button>`).join('');

$('ledger').addEventListener('click', e => {
  const btn = e.target.closest('.metric');
  if (!btn) return;
  state.metric = btn.dataset.key;
  document.querySelectorAll('.metric').forEach(b => b.setAttribute('aria-pressed', b === btn));
  renderChart();
  renderStats();
});

$('ranges').addEventListener('click', e => {
  const btn = e.target.closest('button[data-range]');
  if (!btn) return;
  state.range = btn.dataset.range;
  document.querySelectorAll('#ranges button').forEach(b => b.setAttribute('aria-pressed', b === btn));
  load();
});

const chart = new Chart($('chart'), {
  type: 'line',
  data: { labels: [], datasets: [{ data: [], borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, tension: 0.25, fill: true }] },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { display: false },
      tooltip: { callbacks: { label: c => ` ${nf(c.parsed.y, metricOf(state.metric).dec + 1)} ${metricOf(state.metric).unit}` } },
    },
    scales: {
      x: { grid: { display: false }, ticks: { color: '#566B7F', maxTicksLimit: 8, maxRotation: 0 } },
      y: { grid: { color: '#DCE5EB' }, ticks: { color: '#566B7F' } },
    },
  },
});

/* ---------- Renderizado ---------- */
function renderLedger() {
  const latest = state.data && state.data.latest;
  METRICS.forEach(m => {
    const valEl = $('v-' + m.key), noteEl = $('n-' + m.key);
    if (!latest) { valEl.textContent = '–'; noteEl.textContent = 'Sin datos'; return; }
    const v = Number(latest[m.key]);
    valEl.textContent = nf(v, m.dec);
    const parts = [];
    if (LEVELS[m.key]) parts.push(LEVELS[m.key](v));
    const s = state.data.stats[m.key];
    if (s) parts.push(`mín ${nf(s.min, m.dec)} – máx ${nf(s.max, m.dec)}`);
    noteEl.textContent = parts.join(' · ') || 'Sin datos';
  });
}

function renderChart() {
  const m = metricOf(state.metric);
  const series = (state.data && state.data.series) || [];
  const withDate = state.range === '7d' || state.range === '30d';
  $('chart-title').textContent = `${m.label} (${m.unit}) · ${RANGES[state.range]}`;
  $('empty').style.display = series.length ? 'none' : 'flex';
  const ds = chart.data.datasets[0];
  chart.data.labels = series.map(p => fmtTime(p.t, withDate));
  ds.data = series.map(p => p[m.key]);
  ds.borderColor = m.color;
  ds.backgroundColor = m.color + '22';
  chart.update();
}

function renderStats() {
  const m = metricOf(state.metric);
  const s = state.data && state.data.stats[m.key];
  $('stats').innerHTML = s
    ? [['Mínimo', s.min], ['Promedio', s.avg], ['Máximo', s.max]]
        .map(([l, v]) => `<div>${l}<strong>${nf(v, m.dec + 1)} ${m.unit}</strong></div>`).join('')
    : '';
}

function renderTable() {
  const rows = (state.data && state.data.recent) || [];
  $('recent').innerHTML = rows.map(r => `
    <tr>
      <td>${fmtTime(r.ts, true)}</td>
      <td>${nf(r.temperature, 1)}</td>
      <td>${nf(r.humidity, 0)}</td>
      <td>${nf(r.pressure, 1)}</td>
      <td>${nf(r.rain_pct, 0)}</td>
      <td>${nf(r.uv_index, 1)}</td>
    </tr>`).join('');
}

function renderStatus() {
  const box = $('status'), text = $('status-text');
  box.className = 'status';
  if (state.failed) {
    box.classList.add('error');
    text.textContent = 'No se pudo consultar el servidor';
    return;
  }
  if (!state.lastTs) { text.textContent = 'Sin datos todavía'; return; }
  const age = Math.max(0, Math.round(Date.now() / 1000 + state.skew - state.lastTs));
  if (age <= CFG.interval * 3) {
    box.classList.add('live');
    text.textContent = `En línea · actualizado ${fmtAge(age)}`;
  } else {
    box.classList.add('stale');
    text.textContent = `Sin señal · último dato ${fmtAge(age)}`;
  }
}

/* ---------- Carga de datos ---------- */
async function load() {
  try {
    const res = await fetch(`data.php?range=${encodeURIComponent(state.range)}`, { cache: 'no-store' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    state.data = await res.json();
    state.failed = false;
    state.skew = state.data.server_time - Date.now() / 1000;
    state.lastTs = state.data.latest ? Number(state.data.latest.ts) : null;
    if (state.data.latest) $('device').textContent = `Dispositivo ${state.data.latest.device_id}`;
    renderLedger(); renderChart(); renderStats(); renderTable();
  } catch (err) {
    console.error(err);
    state.failed = true;
  }
  renderStatus();
}

load();
setInterval(load, 30000);
setInterval(renderStatus, 1000);
</script>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Simulador de dispositivo - NFT Control</title>
<style>
:root{--bg:#e9eeeb;--panel:#fbfcfb;--ink:#17231f;--mut:#5d6d66;--line:#cdd7d1;--acc:#0f6b5c;--warn:#b4540a;--bad:#b3261e;--con:#14201c}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.45 "Segoe UI",system-ui,sans-serif}
header{position:sticky;top:0;z-index:5;display:flex;flex-wrap:wrap;gap:12px 18px;align-items:flex-end;padding:12px 20px;background:var(--panel);border-bottom:1px solid var(--line)}
h1{margin:0;font-size:1.15rem}
h2{margin:0 0 10px;font-size:1rem}
.sub{color:var(--mut);font-size:.85rem}
.fld{display:flex;flex-direction:column;gap:3px;font-size:.8rem;color:var(--mut)}
.fld input{font:inherit;color:var(--ink);padding:6px 8px;border:1px solid var(--line);border-radius:4px;background:#fff}
#url{width:340px;max-width:100%}#cod{width:190px}#int{width:70px}
button{font:inherit;cursor:pointer;border:1px solid var(--line);background:#fff;color:var(--ink);padding:7px 12px;border-radius:4px}
button:hover{border-color:var(--acc)}
button.main{background:var(--acc);border-color:var(--acc);color:#fff;font-weight:600;min-width:130px}
button.main.stop{background:var(--bad);border-color:var(--bad)}
:focus-visible{outline:2px solid var(--acc);outline-offset:2px}
.state{margin-left:auto;display:flex;align-items:center;gap:8px;font-weight:600}
.dot{width:11px;height:11px;border-radius:50%;background:#9aa6a0}
.dot.ok{background:#2e9e5b}.dot.error{background:var(--bad)}
main{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:16px;padding:16px 20px;max-width:1200px;margin:0 auto}
@media(max-width:820px){main{grid-template-columns:1fr}#url{width:100%}.state{margin-left:0}}
section,aside>div{background:var(--panel);border:1px solid var(--line);border-radius:6px;padding:14px;margin-bottom:16px}
#sens{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.card{border:1px solid var(--line);border-radius:6px;padding:10px;background:#fff}
.card.alert{border-color:var(--warn);background:#fff6ee}
.top{display:flex;justify-content:space-between;align-items:baseline;gap:6px;font-size:.85rem}
.val{font-variant-numeric:tabular-nums;color:var(--mut)}.val b{font-size:1.35rem;color:var(--ink)}
.card.alert .val b{color:var(--warn)}
input[type=range]{width:100%;accent-color:var(--acc);margin:6px 0 2px}
.chk{display:flex;gap:6px;align-items:center;font-size:.8rem;color:var(--mut)}
.esc{display:flex;flex-wrap:wrap;gap:8px}
.pills{display:flex;flex-wrap:wrap;gap:8px}
.pill{padding:4px 10px;border-radius:12px;background:#e3e9e5;font-size:.85rem}
.pill b{font-weight:600}.pill.on{background:#d3eadc}.pill.off{background:#e3e9e5}.pill.bad{background:#f6d9d6;color:var(--bad)}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;text-align:center}
.stats b{display:block;font-size:1.2rem;font-variant-numeric:tabular-nums}.stats span{font-size:.75rem;color:var(--mut)}
#log{background:var(--con);color:#b9e4d0;height:300px;overflow-y:auto;padding:10px;border-radius:4px;font:.82rem/1.5 Consolas,"Courier New",monospace}
#log div.bad{color:#ff8a80}#log div.warn{color:#ffc27a}#log div.info{color:#8fd3ee}#log div.cmd{color:#f5e27a;font-weight:600}#log div.ok{color:#8be0a6}
.bar{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px}.bar h2{margin:0}
details{margin-top:10px;font-size:.85rem}summary{cursor:pointer;color:var(--mut)}
pre{background:#f0f4f1;border:1px solid var(--line);border-radius:4px;padding:8px;overflow:auto;max-height:180px;font-size:.78rem;margin:6px 0}
</style>
</head>
<body>

<header>
  <div><h1>Simulador de dispositivo</h1><div class="sub">Hace el papel del ESP32: envía lecturas y recibe comandos</div></div>
  <label class="fld">URL de la API<input id="url" type="text"></label>
  <label class="fld">Código del dispositivo<input id="cod" type="text" value="ESP32_NFT_SIMULADO"></label>
  <label class="fld">Cada (s)<input id="int" type="number" min="1" value="3"></label>
  <button id="go" class="main">Iniciar envío</button>
  <div class="state"><span class="dot" id="dot"></span><span id="stTxt">Detenido</span></div>
</header>

<main>
  <div>
    <section>
      <h2>Sensores</h2>
      <p class="sub" style="margin:-4px 0 10px">En automático cada valor varía solo. Mueve un deslizador o marca la casilla para fijarlo a mano. Una tarjeta naranja indica que ese valor provocará una alerta.</p>
      <div id="sens"></div>
    </section>
    <section>
      <h2>Escenarios rápidos</h2>
      <div class="esc">
        <button data-esc="normal">Todo normal</button>
        <button data-esc="flujo">Bajo flujo</button>
        <button data-esc="nivel">Depósito bajo</button>
        <button data-esc="ph">pH anormal</button>
        <button data-esc="temp">Temperatura alta</button>
        <button data-esc="critico">Todo crítico</button>
      </div>
    </section>
  </div>

  <aside>
    <div>
      <h2>Estado de los actuadores</h2>
      <div class="sub" style="margin-bottom:8px">Los fija el dashboard; el simulador solo los obedece.</div>
      <div class="pills" id="act"></div>
    </div>
    <div>
      <div class="stats">
        <div><b id="cOk">0</b><span>Enviados</span></div>
        <div><b id="cErr">0</b><span>Con error</span></div>
        <div><b id="cId">-</b><span>Último ID</span></div>
        <div><b id="cMs">-</b><span>Respuesta (ms)</span></div>
      </div>
    </div>
    <div>
      <div class="bar"><h2>Consola</h2><button id="clr">Limpiar</button></div>
      <div id="log"><div class="info">Listo. Revisa la URL y pulsa Iniciar envío.</div></div>
      <details><summary>Ver último JSON enviado y recibido</summary>
        <div class="sub">Enviado</div><pre id="jTx">-</pre>
        <div class="sub">Recibido</div><pre id="jRx">-</pre>
      </details>
    </div>
  </aside>
</main>

<script>
const $ = id => document.getElementById(id);

/* ---------- 1. Sensores: valor base, variación y límites del slider ---------- */
const SENS = [
  {k:'flujo', n:'Flujo de agua',        u:'LPM', min:0, max:25,  st:.1,  base:13.5, jit:.5,  d:1},
  {k:'nivel', n:'Nivel del depósito',   u:'%',   min:0, max:100, st:1,   base:85,   jit:.6,  d:0},
  {k:'ph',    n:'pH del agua',          u:'',    min:3, max:10,  st:.01, base:6.1,  jit:.04, d:2},
  {k:'tagua', n:'Temperatura del agua', u:'°C',  min:5, max:40,  st:.1,  base:21.5, jit:.15, d:1},
  {k:'tamb',  n:'Temperatura ambiente', u:'°C',  min:0, max:45,  st:.1,  base:24.5, jit:.2,  d:1},
  {k:'hum',   n:'Humedad ambiente',     u:'%',   min:0, max:100, st:1,   base:65,   jit:.8,  d:0}
];
SENS.forEach(s => { s.v = s.base; s.man = false; });

// Umbrales que usa alert_service.php (solo para pintar la tarjeta en naranja)
const ALERTA = {
  flujo: v => v < 5, nivel: v => v < 15,
  ph: v => v < 5.5 || v > 6.8, tagua: v => v > 25
};

/* ---------- 2. Estado interno del "hardware" ---------- */
let bomba = 1, modo = 'AUTOMATICO', emerg = false;
let timer = null, corriendo = false, ocupado = false;
let nOk = 0, nErr = 0, ultimoMs = null;

const bombaEfectiva = () => (emerg ? 0 : bomba);
const valorEnvio = s => (s.k === 'flujo' && !bombaEfectiva()) ? 0 : s.v;   // bomba apagada = sin flujo
const fmt = (s, v) => (+v).toFixed(s.d);

/* ---------- 3. Pantalla: tarjetas de sensores ---------- */
$('sens').innerHTML = SENS.map(s => `
  <div class="card" id="c_${s.k}">
    <div class="top"><label for="s_${s.k}">${s.n}</label><span class="val"><b id="v_${s.k}">-</b> ${s.u}</span></div>
    <input type="range" id="s_${s.k}" min="${s.min}" max="${s.max}" step="${s.st}" value="${s.base}">
    <label class="chk"><input type="checkbox" id="m_${s.k}"> Fijar valor a mano</label>
  </div>`).join('');

SENS.forEach(s => {
  $('s_' + s.k).addEventListener('input', e => {          // mover el slider = fijar a mano
    s.man = true; s.v = +e.target.value; $('m_' + s.k).checked = true; pintar();
  });
  $('m_' + s.k).addEventListener('change', e => {         // casilla: manual / automático
    s.man = e.target.checked; if (s.man) s.v = +$('s_' + s.k).value; pintar();
  });
});

function pintar() {
  SENS.forEach(s => {
    const v = valorEnvio(s);
    $('v_' + s.k).textContent = fmt(s, v);
    if (!s.man) $('s_' + s.k).value = s.v;
    $('c_' + s.k).classList.toggle('alert', ALERTA[s.k] ? ALERTA[s.k](v) : false);
  });
}

function actuadores() {
  const b = bombaEfectiva();
  $('act').innerHTML =
    `<span class="pill ${b ? 'on' : 'off'}">Bomba: <b>${b ? 'ENCENDIDA' : 'APAGADA'}</b></span>` +
    `<span class="pill">Modo: <b>${modo}</b></span>` +
    `<span class="pill ${emerg ? 'bad' : ''}">Emergencia: <b>${emerg ? 'ACTIVA' : 'no'}</b></span>`;
  pintar();
}

/* ---------- 4. Escenarios rápidos ---------- */
const ESC = {
  normal:{}, flujo:{flujo:2}, nivel:{nivel:8}, ph:{ph:7.4}, temp:{tagua:28},
  critico:{flujo:2, nivel:8, ph:7.4, tagua:28}
};
document.querySelectorAll('[data-esc]').forEach(btn => btn.addEventListener('click', () => {
  const n = btn.dataset.esc;
  SENS.forEach(s => {
    const v = ESC[n][s.k];
    s.man = v !== undefined;
    $('m_' + s.k).checked = s.man;
    if (s.man) { s.v = v; $('s_' + s.k).value = v; }
  });
  pintar();
  log(`Escenario aplicado: ${btn.textContent}`, 'info');
}));

/* ---------- 5. Consola y contadores ---------- */
function log(msg, tipo = '') {
  const el = $('log');
  el.insertAdjacentHTML('beforeend', `<div class="${tipo}">[${new Date().toLocaleTimeString()}] ${msg}</div>`);
  while (el.children.length > 200) el.removeChild(el.firstChild);
  el.scrollTop = el.scrollHeight;
}
$('clr').onclick = () => { $('log').innerHTML = ''; };

function estado(k) {
  $('dot').className = 'dot ' + (k === 'ok' ? 'ok' : k === 'error' ? 'error' : '');
  $('stTxt').textContent = k === 'ok' ? 'Conectado' : k === 'error' ? 'Con error' : 'Detenido';
}
function contadores(id) {
  $('cOk').textContent = nOk; $('cErr').textContent = nErr;
  if (id !== undefined) $('cId').textContent = id;
  $('cMs').textContent = ultimoMs ?? '-';
}

/* ---------- 6. Variación automática (los valores cambian poco a poco) ---------- */
function variar() {
  SENS.forEach(s => {
    if (s.man) return;
    s.v += (s.base - s.v) * .25 + (Math.random() - .5) * 2 * s.jit;
    s.v = Math.min(s.max, Math.max(s.min, s.v));
  });
}

/* ---------- 7. Envío de telemetría y lectura de comandos ---------- */
async function enviar() {
  if (ocupado) return;                       // no solapar peticiones lentas
  ocupado = true;
  variar();
  const g = k => { const s = SENS.find(x => x.k === k); return +fmt(s, valorEnvio(s)); };
  const payload = {
    codigo_dispositivo:   $('cod').value.trim(),
    flujo_agua_lpm:       g('flujo'),
    estado_bomba:         bombaEfectiva(),
    nivel_deposito:       g('nivel'),
    ph_agua:              g('ph'),
    temp_agua_c:          g('tagua'),
    temp_ambiente_c:      g('tamb'),
    humedad_ambiente_pct: g('hum'),
    modo_operativo:       modo
  };
  pintar();
  $('jTx').textContent = JSON.stringify(payload, null, 2);
  log(`Envío: flujo ${payload.flujo_agua_lpm} LPM | nivel ${payload.nivel_deposito}% | pH ${payload.ph_agua} | agua ${payload.temp_agua_c}°C | bomba ${payload.estado_bomba}`);

  const ctl = new AbortController();
  const corte = setTimeout(() => ctl.abort(), 5000);
  const t0 = performance.now();
  let idNuevo;
  try {
    const res = await fetch($('url').value.trim(), {
      method: 'POST', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify(payload), signal: ctl.signal
    });
    ultimoMs = Math.round(performance.now() - t0);
    const txt = await res.text();
    let d = null; try { d = JSON.parse(txt); } catch (e) {}
    $('jRx').textContent = d ? JSON.stringify(d, null, 2) : txt.slice(0, 1500);

    if (res.ok && d) {
      nOk++; idNuevo = d.id; estado('ok');
      log(`Registrado con ID ${d.id} (${ultimoMs} ms)`, 'ok');
      if (d.alertas_creadas && d.alertas_creadas.length) log(`Alertas generadas: ${d.alertas_creadas.join(', ')}`, 'warn');
      if (d.comandos) aplicar(d.comandos);
    } else {
      nErr++; estado('error');
      log(`Error ${res.status}: ${d ? (d.mensaje || 'sin detalle') : 'la respuesta no es JSON; revisa que la URL apunte a api/telemetria.php'}`, 'bad');
    }
  } catch (e) {
    nErr++; estado('error'); ultimoMs = null;
    log(e.name === 'AbortError' ? 'Sin respuesta en 5 s. Se reintenta en el próximo ciclo.'
                                : 'No se pudo conectar. Revisa la URL y que Apache y MySQL estén encendidos.', 'bad');
  } finally {
    clearTimeout(corte); ocupado = false; contadores(idNuevo);
  }
}

// Aplica lo que el dashboard ordenó (viene en la respuesta de la API)
function aplicar(c) {
  const cambios = [];
  if ('parada_emergencia' in c) {
    const e = !!c.parada_emergencia;
    if (e !== emerg) { emerg = e; cambios.push(e ? 'PARADA DE EMERGENCIA activada' : 'Parada de emergencia liberada'); }
  }
  if ('estado_bomba' in c) {
    const b = parseInt(c.estado_bomba) ? 1 : 0;
    if (b !== bomba) { bomba = b; cambios.push('Bomba ' + (b ? 'ON' : 'OFF')); }
  }
  if (c.modo_operativo && c.modo_operativo !== modo) { modo = c.modo_operativo; cambios.push('Modo ' + modo); }
  if (cambios.length) log('Comando del dashboard: ' + cambios.join(' | '), 'cmd');
  actuadores();
}

/* ---------- 8. Iniciar / detener ---------- */
const intervalo = () => Math.max(1, parseInt($('int').value) || 3);

function reiniciarTimer() { clearInterval(timer); timer = setInterval(enviar, intervalo() * 1000); }

$('go').onclick = () => {
  corriendo = !corriendo;
  if (corriendo) {
    guardar(); log('Transmisión iniciada', 'info'); enviar(); reiniciarTimer();
  } else {
    clearInterval(timer); estado('stop'); log('Transmisión detenida', 'info');
  }
  $('go').textContent = corriendo ? 'Detener envío' : 'Iniciar envío';
  $('go').classList.toggle('stop', corriendo);
};
$('int').addEventListener('change', () => { if (corriendo) { guardar(); reiniciarTimer(); } });

/* ---------- 9. Recordar la configuración en el navegador ---------- */
function guardar() {
  try { localStorage.setItem('sim_cfg', JSON.stringify({url: $('url').value, cod: $('cod').value, int: $('int').value})); } catch (e) {}
}
(function iniciar() {
  // URL por defecto: carpeta donde está este archivo + api/telemetria.php
  $('url').value = location.protocol.startsWith('http')
    ? new URL('api/telemetria.php', location.href).href
    : 'http://localhost/nft-control/api/telemetria.php';
  try {
    const c = JSON.parse(localStorage.getItem('sim_cfg') || 'null');
    if (c) { $('url').value = c.url || $('url').value; $('cod').value = c.cod || $('cod').value; $('int').value = c.int || 3; }
  } catch (e) {}
  actuadores(); contadores();
})();
</script>
</body>
</html>
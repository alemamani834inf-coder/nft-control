// assets/dashboard.js

const $ = id => document.getElementById(id);

/* ==========================================================================
   1. CONFIGURACIÓN: único lugar para tiempos y umbrales
   ========================================================================== */
const CONFIG = {
    api: { obtener: 'api/obtener_telemetria.php', control: 'api/control_dispositivo.php' },
    sondeoMs: 3000,          // cada cuánto se consulta la API
    sinConexionSeg: 30,      // sin lecturas nuevas durante este tiempo = sin conexión
    // Mismos umbrales que api/services/alert_service.php
    umbrales: {
        flujo:    { min: 5.0 },
        nivel:    { min: 15 },
        ph:       { min: 5.5, max: 6.8 },
        tempAgua: { max: 25.0 }
    }
};

// Dice si un valor está fuera de rango: { fuera, nivel: 'normal'|'bajo'|'alto', texto }
function evaluar(clave, valor) {
    const u = CONFIG.umbrales[clave] || {};
    const v = parseFloat(valor);
    if (u.min !== undefined && v < u.min) return { fuera: true,  nivel: 'bajo',   texto: 'Bajo' };
    if (u.max !== undefined && v > u.max) return { fuera: true,  nivel: 'alto',   texto: 'Alto' };
    return { fuera: false, nivel: 'normal', texto: 'Normal' };
}

/* ==========================================================================
   2. ESTADO COMPARTIDO: lo que las tarjetas leen
   ========================================================================== */
const Estado = {
    ultima: null,       // última lectura (fila de telemetría)
    historico: [],      // últimas 20 lecturas, de antigua a reciente
    alertas: [],        // últimas 5 alertas
    comando: null,      // lo que ordenó el dashboard: { estado_bomba, modo_operativo, parada_emergencia }
    conexion: 'sindatos', // 'sindatos' | 'conectado' | 'sinconexion' | 'servidor'
    edadSeg: null       // segundos desde la última lectura
};

let ahoraServidor = null;   // hora que informó el servidor en la última consulta
let recibidoEn = 0;         // momento (reloj del navegador) en que llegó esa respuesta
let ultimoId = 0;
let consultando = false;
let falloServidor = false;

/* ==========================================================================
   3. COMUNICACIÓN CON LA API
   ========================================================================== */
// fetch con control de sesión: si la API responde 401, vuelve al login
async function apiFetch(url, options) {
    const res = await fetch(url, options);
    if (res.status === 401) {
        window.location.href = 'index.php?error=acceso_denegado';
        throw new Error('Sesión expirada');
    }
    return res;
}

async function consultar() {
    if (consultando) return;              // no solapar consultas lentas
    consultando = true;
    try {
        // Telemetría y estado de los comandos (bomba, modo, emergencia) se piden en paralelo
        const [res, resCmd] = await Promise.all([
            apiFetch(CONFIG.api.obtener),
            apiFetch(CONFIG.api.control).catch(() => null)
        ]);
        const d = await res.json();
        if (d.status !== 'exito') throw new Error(d.mensaje || 'Respuesta no válida');
        try { if (resCmd && resCmd.ok) Estado.comando = await resCmd.json(); } catch (e) {}

        falloServidor = false;
        ahoraServidor = d.ahora || null;
        recibidoEn = Date.now();
        Estado.ultima = d.ultima_lectura;
        Estado.historico = d.historico || [];
        Estado.alertas = d.alertas || [];

        const idActual = Estado.ultima ? parseInt(Estado.ultima.id) : 0;
        const nueva = idActual !== ultimoId;      // ¿llegó una lectura distinta a la anterior?
        ultimoId = idActual;

        actualizarConexion();
        // Aviso a las tarjetas: "hay datos". Cada tarjeta se suscribe a este evento.
        document.dispatchEvent(new CustomEvent('telemetria', { detail: { estado: Estado, nueva } }));
    } catch (e) {
        if (e.message === 'Sesión expirada') return;
        falloServidor = true;
        actualizarConexion();
    } finally {
        consultando = false;
    }
}

/* ==========================================================================
   4. CONEXIÓN: ¿está llegando información?
   ========================================================================== */
const aFecha = s => new Date(String(s).replace(' ', 'T'));

// Segundos desde la última lectura, usando la hora del servidor (no la del navegador)
function edadLectura() {
    if (!Estado.ultima) return null;
    const base = ahoraServidor ? aFecha(ahoraServidor).getTime() + (Date.now() - recibidoEn) : Date.now();
    return Math.max(0, Math.round((base - aFecha(Estado.ultima.registrado_en).getTime()) / 1000));
}

function hace(s) {
    if (s === null) return '';
    if (s < 60) return `hace ${s} s`;
    if (s < 3600) return `hace ${Math.floor(s / 60)} min`;
    return `hace ${Math.floor(s / 3600)} h`;
}

const ESTADOS_CONEXION = {
    conectado:   ['ok',    'En línea'],
    sinconexion: ['aviso', 'Sin conexión'],
    servidor:    ['error', 'Servidor no responde'],
    sindatos:    ['',      'Sin datos']
};

function actualizarConexion() {
    const edad = edadLectura();
    Estado.edadSeg = edad;

    let c = 'sindatos';
    if (falloServidor) c = 'servidor';
    else if (Estado.ultima) c = edad > CONFIG.sinConexionSeg ? 'sinconexion' : 'conectado';

    const cambio = c !== Estado.conexion;
    Estado.conexion = c;

    $('puntoConexion').className = 'punto ' + ESTADOS_CONEXION[c][0];
    $('txtConexion').textContent = ESTADOS_CONEXION[c][1];
    $('txtUltimoUpdate').textContent = Estado.ultima
        ? `Última lectura: ${Estado.ultima.registrado_en.split(' ')[1] || Estado.ultima.registrado_en} (${hace(edad)})`
        : (falloServidor ? 'No se pudo consultar la API.' : 'Esperando datos…');

    if (cambio) document.dispatchEvent(new CustomEvent('conexion', { detail: Estado }));
}

/* ==========================================================================
   5. SONDEO: consulta periódica (se pausa si la pestaña no está visible)
   ========================================================================== */
let timerSondeo = null;
function iniciarSondeo() { detenerSondeo(); consultar(); timerSondeo = setInterval(consultar, CONFIG.sondeoMs); }
function detenerSondeo() { clearInterval(timerSondeo); }

document.addEventListener('visibilitychange', () => document.hidden ? detenerSondeo() : iniciarSondeo());
setInterval(actualizarConexion, 1000);   // mantiene al día el "hace N s" entre consultas

/* ==========================================================================
   7. TARJETAS DE SENSORES: flujo, pH, temperatura del agua y nivel del depósito
   ========================================================================== */
const KPIS = [
    { id: 'tileFlujo', clave: 'flujo',    campo: 'flujo_agua_lpm', unidad: 'LPM', dec: 1 },
    { id: 'tilePh',    clave: 'ph',       campo: 'ph_agua',        unidad: '',    dec: 2 },
    { id: 'tileTemp',  clave: 'tempAgua', campo: 'temp_agua_c',    unidad: '°C',  dec: 1 },
    { id: 'tileNivel', clave: 'nivel',    campo: 'nivel_deposito', unidad: '%',   dec: 0 }
];

// Texto del rango, tomado de CONFIG para no repetir los números
function textoRango(k) {
    const u = CONFIG.umbrales[k.clave], un = k.unidad ? ' ' + k.unidad : '';
    if (u.min !== undefined && u.max !== undefined) return `Óptimo ${u.min}–${u.max}`;
    if (u.min !== undefined) return `Mínimo ${u.min}${un}`;
    return `Máximo ${u.max}${un}`;
}

// Minigráfico: línea con las últimas lecturas, escalada a su propio mínimo y máximo
function dibujarSpark(svg, valores) {
    if (valores.length < 2) { svg.innerHTML = ''; return; }
    const min = Math.min(...valores), max = Math.max(...valores);
    const pts = valores.map((v, i) => {
        const x = (i / (valores.length - 1)) * 120;
        const y = max === min ? 16 : 28 - ((v - min) / (max - min)) * 24;
        return x.toFixed(1) + ',' + y.toFixed(1);
    }).join(' ');
    svg.innerHTML =
        `<polygon points="0,32 ${pts} 120,32" fill="currentColor" opacity=".12"/>` +
        `<polyline points="${pts}" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>`;
}

function pintarKPIs(estado) {
    const u = estado.ultima;
    KPIS.forEach(k => {
        const t = $(k.id);
        const q = nombre => t.querySelector(`[data-r="${nombre}"]`);
        q('rango').textContent = textoRango(k);

        if (!u) {                                   // todavía no hay datos
            q('valor').textContent = '--'; q('chip').textContent = '--';
            t.classList.remove('fuera');
            return;
        }
        const v = parseFloat(u[k.campo]);
        const ev = evaluar(k.clave, v);
        q('valor').textContent = v.toFixed(k.dec);
        q('chip').textContent = ev.texto;
        t.classList.toggle('fuera', ev.fuera);

        if (k.clave === 'nivel') {
            q('agua').style.height = Math.max(0, Math.min(100, v)) + '%';
            q('marcamin').style.bottom = CONFIG.umbrales.nivel.min + '%';   // línea del mínimo
        } else {
            dibujarSpark(q('spark'), estado.historico.map(h => parseFloat(h[k.campo])));
        }
    });
}

document.addEventListener('telemetria', e => pintarKPIs(e.detail.estado));
document.addEventListener('conexion', e => {        // sin conexión: los valores se ven apagados
    KPIS.forEach(k => $(k.id).classList.toggle('obsoleto', e.detail.conexion !== 'conectado' && e.detail.conexion !== 'sindatos'));
});
pintarKPIs(Estado);

/* ==========================================================================
   8. TARJETA DE ESTADO DEL SISTEMA: resume todo en una frase
   ========================================================================== */
const NOMBRES_SENSOR = { flujo: 'Flujo de agua', ph: 'pH', tempAgua: 'Temperatura del agua', nivel: 'Nivel del depósito' };
const NOMBRES_MODO = { AUTOMATICO: 'Automático', MANUAL: 'Manual', MANTENIMIENTO: 'Mantenimiento' };

// Decide el estado general. El orden de las reglas es el orden de gravedad.
function diagnosticar(estado) {
    const u = estado.ultima, cmd = estado.comando;

    if (estado.conexion === 'servidor')
        return { nivel: 'sinconexion', titulo: 'No se puede consultar el servidor',
                 detalle: 'Revisa que Apache y MySQL estén encendidos. Se reintenta automáticamente.' };
    if (!u)
        return { nivel: 'sinconexion', titulo: 'Esperando datos', detalle: 'Aún no hay lecturas del dispositivo.' };
    if (estado.conexion === 'sinconexion')
        return { nivel: 'sinconexion', titulo: 'Sin conexión con el dispositivo',
                 detalle: `La última lectura fue ${hace(estado.edadSeg)}. Los valores mostrados son los últimos recibidos.` };

    if (cmd && cmd.parada_emergencia)
        return { nivel: 'critico', titulo: 'Parada de emergencia activa',
                 detalle: 'La bomba está apagada por orden de emergencia.' };

    const bombaOn = parseInt(u.estado_bomba) === 1;
    if (bombaOn && evaluar('flujo', u.flujo_agua_lpm).fuera)
        return { nivel: 'critico', titulo: 'La bomba está encendida pero no circula agua',
                 detalle: `Flujo actual: ${parseFloat(u.flujo_agua_lpm).toFixed(1)} LPM. Revisa la bomba y las tuberías.` };

    // Avisos de menor gravedad: bomba apagada y valores fuera de rango
    // (el flujo bajo con la bomba apagada es normal, por eso no se cuenta)
    const avisos = [];
    if (!bombaOn) avisos.push({ corto: 'Bomba apagada', largo: 'La bomba está apagada y el cultivo no recibe agua.' });
    KPIS.forEach(k => {
        if (k.clave === 'flujo') return;
        const v = parseFloat(u[k.campo]), ev = evaluar(k.clave, v);
        if (ev.fuera) avisos.push({
            corto: `${NOMBRES_SENSOR[k.clave]} fuera de rango`,
            largo: `${NOMBRES_SENSOR[k.clave]}: ${v.toFixed(k.dec)}${k.unidad ? ' ' + k.unidad : ''} (${ev.texto.toLowerCase()}).`
        });
    });

    if (avisos.length === 1) return { nivel: 'atencion', titulo: avisos[0].corto, detalle: avisos[0].largo };
    if (avisos.length > 1)
        return { nivel: 'atencion', titulo: `${avisos.length} puntos requieren atención`, detalle: avisos.map(a => a.largo).join(' ') };

    return { nivel: 'estable', titulo: 'Sistema estable', detalle: 'Bomba encendida y todos los valores dentro de rango.' };
}

function pintarEstado() {
    const u = Estado.ultima, d = diagnosticar(Estado);
    $('tileEstado').dataset.estado = d.nivel;
    $('estTitulo').textContent = d.titulo;
    $('estDetalle').textContent = d.detalle;
    $('estBomba').textContent = u ? (parseInt(u.estado_bomba) === 1 ? 'encendida' : 'apagada') : '--';
    $('estModo').textContent = u ? (NOMBRES_MODO[u.modo_operativo] || u.modo_operativo || '--') : '--';
    $('estConexion').textContent = ESTADOS_CONEXION[Estado.conexion][1];
    $('estTempAmb').textContent = u ? parseFloat(u.temp_ambiente_c).toFixed(1) + ' °C' : '--';
    $('estHum').textContent = u ? Math.round(u.humedad_ambiente_pct) + ' %' : '--';
}

document.addEventListener('telemetria', pintarEstado);
document.addEventListener('conexion', pintarEstado);
document.addEventListener('comando', pintarEstado);   // tras enviar una orden
setInterval(pintarEstado, 1000);     // mantiene al día el "hace N s" en el estado sin conexión
pintarEstado();

/* ==========================================================================
   9. TARJETA DE CONTROL: bomba, modo y parada de emergencia
   ========================================================================== */
let enviando = false;     // hay una orden en camino
let errorCmd = false;     // la última orden falló

// Dibuja los controles a partir de lo que hay guardado en el servidor (Estado.comando)
function pintarControl() {
    if (enviando) return;                       // no pisar lo que el usuario acaba de hacer
    const c = Estado.comando, u = Estado.ultima;
    const emerg = !!(c && c.parada_emergencia);
    const orden = c ? (emerg ? 0 : parseInt(c.estado_bomba)) : null;   // con emergencia, la orden efectiva es apagar

    const sw = $('swBomba');
    if (c) sw.checked = orden === 1;
    sw.disabled = !c || emerg;                  // con emergencia activa, la bomba no se puede encender
    $('lblBomba').textContent = !c ? '--'
        : emerg ? 'Bloqueada por la parada de emergencia'
        : `Orden: ${orden === 1 ? 'encendida' : 'apagada'}` + (u ? `. Estado real: ${parseInt(u.estado_bomba) === 1 ? 'encendida' : 'apagada'}.` : '');

    document.querySelectorAll('#segModo button').forEach(b => {
        b.setAttribute('aria-pressed', !!(c && c.modo_operativo === b.dataset.modo));
        b.disabled = !c;
    });

    const be = $('btnEmergencia');
    be.textContent = emerg ? 'Liberar parada de emergencia' : 'Parada de emergencia';
    be.classList.toggle('liberar', emerg);
    be.disabled = !c;

    // ¿El dispositivo ya cumplió la orden? (lo sabemos cuando su próxima lectura coincide)
    let texto = 'Sincronizado', aviso = false;
    if (errorCmd) { texto = errorCmd === true ? 'No se pudo enviar la orden' : errorCmd; aviso = true; }
    else if (!c) { texto = 'Leyendo estado…'; }
    else if (Estado.conexion === 'sinconexion' || Estado.conexion === 'servidor') { texto = 'Dispositivo sin conexión'; aviso = true; }
    else if (u) {
        const bombaPend = parseInt(u.estado_bomba) !== orden;
        const modoPend = !!NOMBRES_MODO[u.modo_operativo] && u.modo_operativo !== c.modo_operativo;
        if (bombaPend || modoPend) { texto = 'Esperando al dispositivo…'; aviso = true; }
    }
    $('cmdSync').textContent = texto;
    $('cmdSync').classList.toggle('aviso', aviso);
}

// Envía una orden a la API y actualiza el estado con su respuesta
async function enviarComando(payload) {
    enviando = true; errorCmd = false;
    ['swBomba', 'btnEmergencia'].forEach(id => $(id).disabled = true);
    document.querySelectorAll('#segModo button').forEach(b => b.disabled = true);
    $('cmdSync').textContent = 'Enviando orden…';
    $('cmdSync').classList.add('aviso');
    try {
        const res = await apiFetch(CONFIG.api.control, {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
        });
        const d = await res.json();
        if (d.status !== 'exito') throw new Error(d.mensaje || 'Error');
        Estado.comando = d.estado;
    } catch (e) {
        if (e.message === 'Sesión expirada') return;
        errorCmd = e.message || true;          // texto que devolvió la API (por ejemplo, emergencia activa)
        setTimeout(() => { errorCmd = false; pintarControl(); }, 5000);
        consultar();                            // vuelve a leer el estado real guardado
    } finally {
        enviando = false;
        pintarControl();
        document.dispatchEvent(new CustomEvent('comando'));
    }
}

$('swBomba').addEventListener('change', e => enviarComando({ estado_bomba: e.target.checked ? 1 : 0 }));

document.querySelectorAll('#segModo button').forEach(b =>
    b.addEventListener('click', () => enviarComando({ modo_operativo: b.dataset.modo })));

$('btnEmergencia').addEventListener('click', () => {
    const activa = !!(Estado.comando && Estado.comando.parada_emergencia);
    if (activa) {
        if (confirm('¿Liberar la parada de emergencia? La bomba seguirá apagada hasta que la enciendas.'))
            enviarComando({ parada_emergencia: false });
    } else if (confirm('¿Confirmar parada de emergencia? La bomba se apagará de inmediato.')) {
        enviarComando({ parada_emergencia: true, estado_bomba: 0 });
    }
});

document.addEventListener('telemetria', pintarControl);
document.addEventListener('conexion', pintarControl);
pintarControl();

/* ==========================================================================
   10. GRÁFICA CON PESTAÑAS (Chart.js): caudal, pH y temperatura, ambiente
   ========================================================================== */
const PESTANAS = {
    caudal: {
        cero: true,
        series: [{ campo: 'flujo_agua_lpm', nombre: 'Flujo (LPM)', color: '#1d7f95', eje: 'y' }],
        limite: { nombre: 'Mínimo', valor: () => CONFIG.umbrales.flujo.min }
    },
    fisico: {
        series: [
            { campo: 'ph_agua',     nombre: 'pH',                color: '#1d7f95', eje: 'y' },
            { campo: 'temp_agua_c', nombre: 'Temp. del agua (°C)', color: '#14231d', eje: 'y1' }
        ]
    },
    ambiente: {
        series: [
            { campo: 'temp_ambiente_c',      nombre: 'Temp. ambiente (°C)', color: '#1d7f95', eje: 'y' },
            { campo: 'humedad_ambiente_pct', nombre: 'Humedad (%)',         color: '#14231d', eje: 'y1' }
        ]
    }
};

let grafico = null, pestana = 'caudal';

// Crea la gráfica de la pestaña activa (se vuelve a crear al cambiar de pestaña)
function construirGrafico() {
    const cv = $('cvHistorial');
    if (!cv) return;
    if (typeof Chart === 'undefined') {
        cv.parentElement.innerHTML = '<p class="vacio">No se pudo cargar la gráfica (Chart.js necesita conexión a internet).</p>';
        return;
    }
    if (grafico) grafico.destroy();

    Chart.defaults.font.family = '"Public Sans", "Segoe UI", system-ui, sans-serif';
    Chart.defaults.color = '#5b6b64';

    const cfg = PESTANAS[pestana];
    const datasets = cfg.series.map(s => ({
        label: s.nombre, data: [], yAxisID: s.eje,
        borderColor: s.color, backgroundColor: s.color, borderWidth: 2, pointRadius: 2, tension: 0.3
    }));
    if (cfg.limite) datasets.push({      // línea punteada del umbral de alerta
        label: cfg.limite.nombre, data: [], yAxisID: 'y',
        borderColor: '#c4660a', borderDash: [6, 4], borderWidth: 1.5, pointRadius: 0
    });

    const scales = { y: { position: 'left', beginAtZero: !!cfg.cero, grid: { color: '#e3e9e5' } } };
    if (cfg.series.length > 1) scales.y1 = { position: 'right', grid: { drawOnChartArea: false } };

    grafico = new Chart(cv, {
        type: 'line',
        data: { labels: [], datasets },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            scales
        }
    });
    actualizarGrafico();
}

// Pasa los datos del histórico a la gráfica
function actualizarGrafico() {
    if (!grafico) return;
    const h = Estado.historico, cfg = PESTANAS[pestana];
    grafico.data.labels = h.map(r => r.registrado_en.split(' ')[1] || r.registrado_en);
    cfg.series.forEach((s, i) => { grafico.data.datasets[i].data = h.map(r => parseFloat(r[s.campo])); });
    if (cfg.limite) grafico.data.datasets[cfg.series.length].data = h.map(() => cfg.limite.valor());
    grafico.update('none');
}

document.querySelectorAll('#segGrafica button').forEach(b => b.addEventListener('click', () => {
    pestana = b.dataset.tab;
    document.querySelectorAll('#segGrafica button').forEach(x => x.setAttribute('aria-pressed', x === b));
    construirGrafico();
}));

document.addEventListener('telemetria', e => { if (e.detail.nueva) actualizarGrafico(); });   // solo si llegó una lectura nueva
construirGrafico();

/* ==========================================================================
   11. ALERTAS RECIENTES Y ÚLTIMAS LECTURAS
   ========================================================================== */
const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const TITULOS_TABLA = { flujo: 'Flujo (LPM)', ph: 'pH', tempAgua: 'Agua (°C)', nivel: 'Nivel (%)' };

// "BAJO_FLUJO" -> "Bajo flujo"
function tipoAlerta(t) {
    const x = String(t).toLowerCase().replace(/_/g, ' ');
    return x.charAt(0).toUpperCase() + x.slice(1);
}
// "2026-11-22 13:45:10" -> "22/11 13:45"
const fechaCorta = f => `${f.slice(8, 10)}/${f.slice(5, 7)} ${f.slice(11, 16)}`;

function pintarAlertas() {
    const a = Estado.alertas;
    $('listaAlertas').innerHTML = a.length
        ? a.map(x => `<li><b>${esc(tipoAlerta(x.tipo_alerta))}</b><time>${esc(fechaCorta(x.creado_en))}</time><span>${esc(x.descripcion)}</span></li>`).join('')
        : '<li class="vacio">Sin alertas registradas.</li>';
}

function pintarLecturas() {
    const filas = Estado.historico.slice(-8).reverse();     // las 8 más recientes, la última primero
    if (!filas.length) { $('tablaLecturas').innerHTML = '<tbody><tr><td class="vacio">Sin lecturas todavía.</td></tr></tbody>'; return; }

    const cab = '<tr><th>Hora</th>' + KPIS.map(k => `<th>${TITULOS_TABLA[k.clave]}</th>`).join('') + '<th>Bomba</th></tr>';
    const cuerpo = filas.map(r => {
        const bombaOn = parseInt(r.estado_bomba) === 1;
        const celdas = KPIS.map(k => {
            const v = parseFloat(r[k.campo]);
            // flujo bajo con la bomba apagada es normal: no se resalta
            const fuera = evaluar(k.clave, v).fuera && !(k.clave === 'flujo' && !bombaOn);
            return `<td class="${fuera ? 'fuera' : ''}">${v.toFixed(k.dec)}</td>`;
        }).join('');
        return `<tr><td>${esc(r.registrado_en.split(' ')[1] || '')}</td>${celdas}<td>${bombaOn ? 'ON' : 'OFF'}</td></tr>`;
    }).join('');
    $('tablaLecturas').innerHTML = `<thead>${cab}</thead><tbody>${cuerpo}</tbody>`;
}

document.addEventListener('telemetria', e => { if (e.detail.nueva) { pintarAlertas(); pintarLecturas(); } });
pintarLecturas();

/* ==========================================================================
   12. ARRANQUE
   ========================================================================== */
iniciarSondeo();
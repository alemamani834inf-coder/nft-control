<?php
require_once __DIR__ . '/api/middleware/auth.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NFT Control - Dashboard de Monitoreo</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Chart.js para Gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', system-ui, sans-serif; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: all 0.3s ease; }
        .kpi-icon { font-size: 2rem; opacity: 0.8; }
        .kpi-value { font-size: 1.8rem; font-weight: 700; }
        .pulse-online { display: inline-block; width: 10px; height: 10px; border-radius: 50%; background-color: #28a745; box-shadow: 0 0 8px #28a745; }
        .chart-container { position: relative; height: 260px; width: 100%; }

        /* EFECTO VISUAL DE ALERTA EN TARJETAS (PARPADEO EN ROJO) */
        @keyframes pulseRed {
            0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); border-color: #dc3545 !important; }
            70% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); border-color: #dc3545 !important; }
            100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); border-color: #dc3545 !important; }
        }

        .kpi-alerta-critica {
            animation: pulseRed 1.5s infinite;
            background-color: #fff5f5 !important;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-droplet-half text-success me-2"></i>NFT-Control Monitor</a>
        <div class="d-flex align-items-center">
            <span class="navbar-text text-white small me-3">
                <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Operador') ?>
            </span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm fw-bold">
                <i class="bi bi-box-arrow-right me-1"></i>Salir
            </a>
        </div>
    </div>
</nav>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="bi bi-droplet-half text-success me-2"></i>NFT-Control Monitor</a>
        <span class="navbar-text text-white small">
            <span class="pulse-online me-1"></span> Sistema NFT en Tiempo Real
        </span>
    </div>
</nav>

<div class="container pb-5">
    <!-- Encabezado -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Panel de Control General</h3>
            <small class="text-muted" id="txtUltimoUpdate">Inicializando métricas...</small>
        </div>
        <span class="badge bg-primary px-3 py-2 fs-6" id="badgeEstadoBomba">BOMBA: --</span>
    </div>

    <!-- TARJETAS KPIS CON ESTADOS DINÁMICOS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card card-custom p-3 bg-white border-start border-4 border-primary" id="cardFlujo">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-bold">Flujo de Agua</span>
                        <div class="kpi-value text-primary" id="valFlujo">-- LPM</div>
                    </div>
                    <i class="bi bi-water kpi-icon text-primary" id="iconFlujo"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card card-custom p-3 bg-white border-start border-4 border-success" id="cardPh">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-bold">pH del Agua</span>
                        <div class="kpi-value text-success" id="valPh">--</div>
                    </div>
                    <i class="bi bi-journal-medical kpi-icon text-success" id="iconPh"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card card-custom p-3 bg-white border-start border-4 border-info" id="cardTempAgua">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-bold">Temp. Agua</span>
                        <div class="kpi-value text-info" id="valTempAgua">-- °C</div>
                    </div>
                    <i class="bi bi-thermometer-half kpi-icon text-info" id="iconTemp"></i>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card card-custom p-3 bg-white border-start border-4 border-warning" id="cardNivel">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <span class="text-muted small fw-bold">Nivel Depósito</span>
                        <div class="kpi-value text-warning" id="valNivel">-- %</div>
                    </div>
                    <i class="bi bi-percent kpi-icon text-warning" id="iconNivel"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL DE CONTROL INTERACTIVO -->
    <div class="card card-custom p-4 bg-white mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold m-0 text-dark"><i class="bi bi-sliders text-success me-2"></i>Control del Sistema Físico</h5>
            <small class="text-muted" id="txtEstadoComando">Estado de comandos: Sincronizado</small>
        </div>
        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="p-3 border rounded bg-light d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold d-block">Bomba Principal</span>
                        <small class="text-muted" id="lblEstadoBombaCmd">Estado deseado: ON</small>
                    </div>
                    <div class="form-check form-switch form-switch-md">
                        <input class="form-check-input" type="checkbox" id="switchBombaCmd" style="width: 3em; height: 1.5em;" onchange="actualizarComandoBomba(this.checked)" checked>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 border rounded bg-light">
                    <label class="fw-bold form-label mb-1 small text-muted">Modo de Operación</label>
                    <select class="form-select form-select-sm" id="selectModoCmd" onchange="actualizarComandoModo(this.value)">
                        <option value="AUTOMATICO">AUTOMÁTICO</option>
                        <option value="MANUAL">MANUAL (Forzado)</option>
                        <option value="MANTENIMIENTO">MANTENIMIENTO</option>
                    </select>
                </div>
            </div>

            <div class="col-md-4">
                <button class="btn btn-danger w-100 py-3 fw-bold shadow-sm" id="btnEmergencia" onclick="ejecutarParadaEmergencia()">
                    <i class="bi bi-octagon-fill me-2"></i>PARADA DE EMERGENCIA
                </button>
            </div>
        </div>
    </div>

    <!-- ZONA DE GRÁFICOS DE ALTA FRECUENCIA -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card card-custom p-4 bg-white">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-activity text-primary me-2"></i>Caudal de Agua en Tiempo Real (LPM)</h6>
                <div class="chart-container">
                    <canvas id="chartFlujo"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-custom p-4 bg-white">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-graph-up text-success me-2"></i>Monitoreo de pH y Temperatura del Agua</h6>
                <div class="chart-container">
                    <canvas id="chartQuimico"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- HISTÓRICO Y PANEL DE ALERTAS -->
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card card-custom p-4 bg-white">
                <h5 class="fw-bold mb-3">Últimas Transmisiones</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha/Hora</th>
                                <th>Flujo</th>
                                <th>pH</th>
                                <th>Temp. H2O</th>
                                <th>Nivel</th>
                                <th>Modo</th>
                            </tr>
                        </thead>
                        <tbody id="tablaHistorico">
                            <tr><td colspan="6" class="text-center text-muted">Cargando datos...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-custom p-4 bg-white border-start border-4 border-danger">
                <h5 class="fw-bold mb-3 text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Alertas Recientes</h5>
                <ul class="list-group list-group-flush" id="listaAlertas">
                    <li class="list-group-item text-muted text-center py-3">Sin alertas activas.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
const API_OBTENER = 'api/obtener_telemetria.php';
const API_CONTROL = 'api/control_dispositivo.php';

// fetch con control de sesión: si la API responde 401 (sesión expirada), vuelve al login
async function apiFetch(url, options) {
    const res = await fetch(url, options);
    if (res.status === 401) {
        window.location.href = 'index.php?error=acceso_denegado';
        throw new Error('Sesión expirada');
    }
    return res;
}
let chartFlujoInst, chartQuimicoInst;
let ultimoIdProcesado = 0;
//login
// 1. Inicialización de Gráficos
function inicializarGraficos() {
    const ctxFlujo = document.getElementById('chartFlujo').getContext('2d');
    chartFlujoInst = new Chart(ctxFlujo, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Flujo (LPM)',
                data: [],
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.15)',
                borderWidth: 2,
                pointRadius: 3,
                spanGaps: true,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 400, easing: 'linear' },
            scales: { y: { min: 0, max: 20 } }
        }
    });

    const ctxQuimico = document.getElementById('chartQuimico').getContext('2d');
    chartQuimicoInst = new Chart(ctxQuimico, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                { label: 'pH', data: [], borderColor: '#198754', borderWidth: 2, pointRadius: 3, spanGaps: true, yAxisID: 'yPh', tension: 0.4 },
                { label: 'Temp Agua (°C)', data: [], borderColor: '#0dcaf0', borderWidth: 2, pointRadius: 3, spanGaps: true, yAxisID: 'yTemp', tension: 0.4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 400, easing: 'linear' },
            scales: {
                yPh: { type: 'linear', position: 'left', min: 4, max: 9 },
                yTemp: { type: 'linear', position: 'right', min: 10, max: 35, grid: { drawOnChartArea: false } }
            }
        }
    });
}

// 2. Evaluador de Alertas Visuales en KPIs
function actualizarKPIs(u) {
    // Flujo de Agua (< 5.0 LPM = ALERTA)
    const cardFlujo = document.getElementById('cardFlujo');
    const valFlujo = parseFloat(u.flujo_agua_lpm);
    document.getElementById('valFlujo').innerText = `${valFlujo} LPM`;
    if (valFlujo < 5.0) {
        cardFlujo.classList.add('kpi-alerta-critica');
        document.getElementById('iconFlujo').className = 'bi bi-exclamation-triangle-fill kpi-icon text-danger';
    } else {
        cardFlujo.classList.remove('kpi-alerta-critica');
        document.getElementById('iconFlujo').className = 'bi bi-water kpi-icon text-primary';
    }

    // pH (Rango óptimo: 5.5 - 6.8)
    const cardPh = document.getElementById('cardPh');
    const valPh = parseFloat(u.ph_agua);
    document.getElementById('valPh').innerText = valPh;
    if (valPh < 5.5 || valPh > 6.8) {
        cardPh.classList.add('kpi-alerta-critica');
        document.getElementById('iconPh').className = 'bi bi-exclamation-triangle-fill kpi-icon text-danger';
    } else {
        cardPh.classList.remove('kpi-alerta-critica');
        document.getElementById('iconPh').className = 'bi bi-journal-medical kpi-icon text-success';
    }

    // Temp Agua (> 26.0°C o < 15.0°C = ALERTA)
    const cardTemp = document.getElementById('cardTempAgua');
    const valTemp = parseFloat(u.temp_agua_c);
    document.getElementById('valTempAgua').innerText = `${valTemp} °C`;
    if (valTemp > 26.0 || valTemp < 15.0) {
        cardTemp.classList.add('kpi-alerta-critica');
        document.getElementById('iconTemp').className = 'bi bi-thermometer-high kpi-icon text-danger';
    } else {
        cardTemp.classList.remove('kpi-alerta-critica');
        document.getElementById('iconTemp').className = 'bi bi-thermometer-half kpi-icon text-info';
    }

    // Nivel Depósito (< 20% = ALERTA)
    const cardNivel = document.getElementById('cardNivel');
    const valNivel = parseInt(u.nivel_deposito);
    document.getElementById('valNivel').innerText = `${valNivel} %`;
    if (valNivel < 20) {
        cardNivel.classList.add('kpi-alerta-critica');
        document.getElementById('iconNivel').className = 'bi bi-exclamation-circle-fill kpi-icon text-danger';
    } else {
        cardNivel.classList.remove('kpi-alerta-critica');
        document.getElementById('iconNivel').className = 'bi bi-percent kpi-icon text-warning';
    }

    // Timestamp & Estado Bomba
    document.getElementById('txtUltimoUpdate').innerText = `Última sincronización: ${u.registrado_en}`;
    const badgeBomba = document.getElementById('badgeEstadoBomba');
    if (parseInt(u.estado_bomba) === 1) {
        badgeBomba.innerText = 'BOMBA: ENCENDIDA';
        badgeBomba.className = 'badge bg-success px-3 py-2 fs-6';
    } else {
        badgeBomba.innerText = 'BOMBA: APAGADA';
        badgeBomba.className = 'badge bg-danger px-3 py-2 fs-6';
    }
}

// 3. Envío de Comandos
async function enviarComando(payload) {
    try {
        document.getElementById('txtEstadoComando').innerText = 'Enviando comando a API...';
        const res = await apiFetch(API_CONTROL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (data.status === 'exito') {
            document.getElementById('txtEstadoComando').innerText = 'Comando registrado (esperando respuesta ESP32)';
        }
    } catch (err) {
        console.error('Error al enviar comando:', err);
    }
}

function actualizarComandoBomba(encendida) {
    const val = encendida ? 1 : 0;
    document.getElementById('lblEstadoBombaCmd').innerText = `Estado deseado: ${encendida ? 'ON' : 'OFF'}`;
    enviarComando({ estado_bomba: val });
}

function actualizarComandoModo(modo) {
    enviarComando({ modo_operativo: modo });
}

function ejecutarParadaEmergencia() {
    if (confirm('¿Confirmar parada de emergencia? La bomba se apagará inmediatamente.')) {
        document.getElementById('switchBombaCmd').checked = false;
        document.getElementById('lblEstadoBombaCmd').innerText = 'Estado deseado: OFF (EMERGENCIA)';
        enviarComando({ parada_emergencia: true, estado_bomba: 0 });
    }
}

// 4. Carga Inicial y Polling Híbrido
async function cargarEstadoInicial() {
    try {
        const res = await apiFetch(API_OBTENER);
        const data = await res.json();

        if (data.status === 'exito' && data.historico) {
            data.historico.forEach(item => {
                const hora = item.registrado_en.split(' ')[1] || item.registrado_en;
                chartFlujoInst.data.labels.push(hora);
                chartFlujoInst.data.datasets[0].data.push(item.flujo_agua_lpm);

                chartQuimicoInst.data.labels.push(hora);
                chartQuimicoInst.data.datasets[0].data.push(item.ph_agua);
                chartQuimicoInst.data.datasets[1].data.push(item.temp_agua_c);
            });

            chartFlujoInst.update('none');
            chartQuimicoInst.update('none');

            if (data.ultima_lectura) {
                ultimoIdProcesado = parseInt(data.ultima_lectura.id);
                actualizarKPIs(data.ultima_lectura);
            }

            actualizarTabla(data.historico);
            actualizarAlertas(data.alertas);
        }
    } catch (err) {
        console.error('Error en carga inicial:', err);
    }
}

function actualizarTabla(lista) {
    let html = '';
    const copia = [...lista].reverse();
    copia.slice(0, 8).forEach(row => {
        html += `
            <tr>
                <td class="small">${row.registrado_en}</td>
                <td><span class="badge bg-primary-subtle text-primary">${row.flujo_agua_lpm} LPM</span></td>
                <td><strong>${row.ph_agua}</strong></td>
                <td>${row.temp_agua_c} °C</td>
                <td>${row.nivel_deposito}%</td>
                <td><span class="badge ${row.modo_operativo === 'ONLINE' ? 'bg-success' : 'bg-warning'}">${row.modo_operativo}</span></td>
            </tr>
        `;
    });
    document.getElementById('tablaHistorico').innerHTML = html;
}

function actualizarAlertas(alertas) {
    if (alertas && alertas.length > 0) {
        let html = '';
        alertas.forEach(a => {
            html += `
                <li class="list-group-item px-0 py-2 border-bottom">
                    <div class="fw-bold text-danger small"><i class="bi bi-exclamation-circle me-1"></i>${a.tipo_alerta}</div>
                    <div class="small text-dark">${a.descripcion}</div>
                    <div class="text-muted text-end" style="font-size:0.75rem;">${a.creado_en}</div>
                </li>
            `;
        });
        document.getElementById('listaAlertas').innerHTML = html;
    } else {
        document.getElementById('listaAlertas').innerHTML = '<li class="list-group-item text-muted text-center py-3">Sin alertas activas.</li>';
    }
}

async function bucleMonitoreo() {
    try {
        const res = await apiFetch(API_OBTENER);
        const data = await res.json();

        if (data.status === 'exito' && data.ultima_lectura) {
            const u = data.ultima_lectura;
            const nuevoId = parseInt(u.id);

            if (nuevoId > ultimoIdProcesado) {
                ultimoIdProcesado = nuevoId;
                const hora = u.registrado_en.split(' ')[1] || u.registrado_en;

                chartFlujoInst.data.labels.push(hora);
                chartFlujoInst.data.datasets[0].data.push(u.flujo_agua_lpm);

                chartQuimicoInst.data.labels.push(hora);
                chartQuimicoInst.data.datasets[0].data.push(u.ph_agua);
                chartQuimicoInst.data.datasets[1].data.push(u.temp_agua_c);

                if (chartFlujoInst.data.labels.length > 15) {
                    chartFlujoInst.data.labels.shift();
                    chartFlujoInst.data.datasets[0].data.shift();
                    chartQuimicoInst.data.labels.shift();
                    chartQuimicoInst.data.datasets[0].data.shift();
                    chartQuimicoInst.data.datasets[1].data.shift();
                }

                chartFlujoInst.update();
                chartQuimicoInst.update();

                actualizarKPIs(u);
                actualizarTabla(data.historico);
                actualizarAlertas(data.alertas);
            }
        }
    } catch (err) {
        console.error('Error en monitoreo:', err);
    } finally {
        setTimeout(bucleMonitoreo, 500);
    }
}

window.addEventListener('DOMContentLoaded', async () => {
    inicializarGraficos();
    await cargarEstadoInicial();
    bucleMonitoreo();
});
</script>

</body>
</html>
<?php
require_once __DIR__ . '/api/middleware/auth.php';   // protege la página
$paginaActual = 'panel';                              
$v = filemtime(__DIR__ . '/assets/dashboard.css');    
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de control - NFT Control</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/dashboard.css?v=<?= $v ?>">
</head>
<body>

<div class="velo" id="velo"></div>
<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="contenido">
    <header class="topbar">
        <button class="btn-menu" id="btnMenu" aria-label="Abrir menú" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div>
            <h1>Panel de control</h1>
            <p id="txtUltimoUpdate">Esperando datos…</p>
        </div>
        <div class="conexion">
            <span class="punto" id="puntoConexion"></span>
            <span id="txtConexion">Sin datos</span>
        </div>
    </header>

    <main class="bento">
        <section class="tile t-estado" id="tileEstado" data-estado="sinconexion">
            <h2>Estado del sistema</h2>
            <div class="est-frase">
                <p class="est-titulo" id="estTitulo">Esperando datos…</p>
                <p class="est-detalle" id="estDetalle"></p>
            </div>
            <div class="est-chips">
                <span class="est-chip">Bomba <b id="estBomba">--</b></span>
                <span class="est-chip">Modo <b id="estModo">--</b></span>
                <span class="est-chip">Conexión <b id="estConexion">--</b></span>
            </div>
            <div class="est-ambiente">
                <div><span>Temperatura ambiente</span><b id="estTempAmb">--</b></div>
                <div><span>Humedad ambiente</span><b id="estHum">--</b></div>
            </div>
        </section>

        <section class="tile kpi t-flujo" id="tileFlujo">
            <div class="kpi-cab"><h2>Flujo de agua</h2><span class="chip" data-r="chip">--</span></div>
            <div class="kpi-valor"><b data-r="valor">--</b><span>LPM</span></div>
            <div class="kpi-rango" data-r="rango"></div>
            <svg class="spark" data-r="spark" viewBox="0 0 120 32" preserveAspectRatio="none" aria-hidden="true"></svg>
        </section>

        <section class="tile kpi t-ph" id="tilePh">
            <div class="kpi-cab"><h2>pH del agua</h2><span class="chip" data-r="chip">--</span></div>
            <div class="kpi-valor"><b data-r="valor">--</b><span></span></div>
            <div class="kpi-rango" data-r="rango"></div>
            <svg class="spark" data-r="spark" viewBox="0 0 120 32" preserveAspectRatio="none" aria-hidden="true"></svg>
        </section>

        <section class="tile kpi t-temp" id="tileTemp">
            <div class="kpi-cab"><h2>Temperatura del agua</h2><span class="chip" data-r="chip">--</span></div>
            <div class="kpi-valor"><b data-r="valor">--</b><span>°C</span></div>
            <div class="kpi-rango" data-r="rango"></div>
            <svg class="spark" data-r="spark" viewBox="0 0 120 32" preserveAspectRatio="none" aria-hidden="true"></svg>
        </section>

        <section class="tile kpi t-nivel" id="tileNivel">
            <div class="kpi-cab"><h2>Nivel del depósito</h2><span class="chip" data-r="chip">--</span></div>
            <div class="nivel-cuerpo">
                <div class="tanque" aria-hidden="true">
                    <div class="agua" data-r="agua"></div>
                    <i class="marca-min" data-r="marcamin"></i>
                </div>
                <div>
                    <div class="kpi-valor"><b data-r="valor">--</b><span>%</span></div>
                    <div class="kpi-rango" data-r="rango"></div>
                </div>
            </div>
        </section>

        <section class="tile t-control" id="tileControl">
            <div class="kpi-cab"><h2>Control del sistema</h2><span class="chip" id="cmdSync">--</span></div>

            <div class="ctl-bloque">
                <div>
                    <div class="ctl-titulo">Bomba principal</div>
                    <div class="ctl-sub" id="lblBomba">--</div>
                </div>
                <label class="switch">
                    <input type="checkbox" role="switch" id="swBomba" aria-label="Encender o apagar la bomba principal">
                    <span></span>
                </label>
            </div>

            <div class="ctl-bloque ctl-col">
                <div class="ctl-titulo">Modo de operación</div>
                <div class="seg" id="segModo" role="group" aria-label="Modo de operación">
                    <button type="button" data-modo="AUTOMATICO">Automático</button>
                    <button type="button" data-modo="MANUAL">Manual</button>
                    <button type="button" data-modo="MANTENIMIENTO">Mantenimiento</button>
                </div>
            </div>

            <button type="button" class="btn-emerg" id="btnEmergencia">Parada de emergencia</button>
        </section>

        <section class="tile t-grafica" id="tileGrafica">
            <div class="kpi-cab">
                <h2>Historial (últimas 20 lecturas)</h2>
                <div class="seg seg-chico" id="segGrafica" role="group" aria-label="Variables de la gráfica">
                    <button type="button" data-tab="caudal" aria-pressed="true">Caudal</button>
                    <button type="button" data-tab="fisico" aria-pressed="false">pH y temperatura</button>
                    <button type="button" data-tab="ambiente" aria-pressed="false">Ambiente</button>
                </div>
            </div>
            <div class="grafica-caja"><canvas id="cvHistorial" role="img" aria-label="Gráfica del historial de lecturas"></canvas></div>
        </section>

        <section class="tile t-alertas" id="tileAlertas">
            <h2>Alertas recientes</h2>
            <ul class="alertas" id="listaAlertas"><li class="vacio">Sin alertas registradas.</li></ul>
        </section>

        <section class="tile t-lecturas" id="tileLecturas">
            <h2>Últimas lecturas</h2>
            <div class="tabla-caja"><table class="tabla" id="tablaLecturas"></table></div>
        </section>
    </main>
</div>

<script src="assets/menu.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/dashboard.js?v=<?= filemtime(__DIR__ . '/assets/dashboard.js') ?>"></script>
</body>
</html>
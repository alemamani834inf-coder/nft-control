<?php
// api/obtener_telemetria.php

// Cabeceras CORS y tipo de contenido JSON
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';

try {
    // 1. Obtener la última lectura individual para los KPIs instantáneos
    $sqlUltimo = "SELECT t.*, d.codigo_dispositivo, d.nombre AS nombre_dispositivo, d.ultimo_ping 
                  FROM telemetria t
                  INNER JOIN dispositivos d ON t.dispositivo_id = d.id
                  WHERE d.codigo_dispositivo = 'ESP32_NFT_SIMULADO'
                  ORDER BY t.id DESC LIMIT 1";
                  
    $stmtUltimo = $pdo->query($sqlUltimo);
    $ultimaLectura = $stmtUltimo->fetch(PDO::FETCH_ASSOC);

    // 2. Obtener el histórico de las últimas 20 lecturas para precargar las gráficas en orden cronológico
    $sqlHistorico = "SELECT * FROM (
                        SELECT t.id, t.flujo_agua_lpm, t.estado_bomba, t.nivel_deposito,
                               t.ph_agua, t.temp_agua_c, t.temp_ambiente_c, t.humedad_ambiente_pct,
                               t.modo_operativo, t.registrado_en
                        FROM telemetria t
                        INNER JOIN dispositivos d ON t.dispositivo_id = d.id
                        WHERE d.codigo_dispositivo = 'ESP32_NFT_SIMULADO'
                        ORDER BY t.id DESC LIMIT 20
                     ) AS sub
                     ORDER BY id ASC";
                     
    $stmtHist = $pdo->query($sqlHistorico);
    $historico = $stmtHist->fetchAll(PDO::FETCH_ASSOC);

    // 3. Obtener las últimas 5 alertas registradas para el panel lateral
    $sqlAlertas = "SELECT a.id, a.tipo_alerta, a.descripcion, a.creado_en 
                   FROM alertas a
                   INNER JOIN dispositivos d ON a.dispositivo_id = d.id
                   WHERE d.codigo_dispositivo = 'ESP32_NFT_SIMULADO'
                   ORDER BY a.id DESC LIMIT 5";
                   
    $stmtAlertas = $pdo->query($sqlAlertas);
    $alertas = $stmtAlertas->fetchAll(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        'status'         => 'exito',
        'ultima_lectura' => $ultimaLectura ?: null,
        'historico'      => $historico,
        'alertas'        => $alertas
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'mensaje' => 'Error al consultar la BD: ' . $e->getMessage()
    ]);
}
?>
<?php
// test/test_runner.php

$endpoint = 'http://localhost/nft-control/api/telemetria.php';

$escenarioActual = 'NORMAL'; 

$escenarios = [
    'NORMAL' => [
        'codigo_dispositivo'   => 'ESP32_NFT_SIMULADO',
        'flujo_agua_lpm'       => 13.5,
        'estado_bomba'         => 1,
        'nivel_deposito'       => 85,
        'ph_agua'              => 6.2,
        'temp_agua_c'          => 21.0,
        'temp_ambiente_c'      => 24.5,
        'humedad_ambiente_pct' => 60,
        'modo_operativo'       => 'ONLINE'
    ],
    'ALERTA_PH' => [
        'codigo_dispositivo'   => 'ESP32_NFT_SIMULADO',
        'flujo_agua_lpm'       => 12.0,
        'estado_bomba'         => 1,
        'nivel_deposito'       => 80,
        'ph_agua'              => 7.5, // Generará alerta de pH fuera de rango
        'temp_agua_c'          => 22.0,
        'temp_ambiente_c'      => 25.0,
        'humedad_ambiente_pct' => 55,
        'modo_operativo'       => 'ONLINE'
    ]
];

$payload = json_encode($escenarios[$escenarioActual] ?? $escenarios['NORMAL']);

$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<pre>";
echo "====== PRUEBA DE API TELEMETRÍA (NUEVAS VARIABLES) ======\n";
echo "Escenario probado : $escenarioActual\n";
echo "Código HTTP       : $httpCode\n";
echo "Respuesta Servidor:\n";
echo json_encode(json_decode($response), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
echo "\n========================================================";
?>
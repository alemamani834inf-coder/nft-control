<?php
// api/control_dispositivo.php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$archivoEstado = __DIR__ . '/estado_control.json';

// Estado por defecto si no existe el archivo
if (!file_exists($archivoEstado)) {
    $estadoInicial = [
        'estado_bomba'   => 1, // 1: Encendida, 0: Apagada
        'modo_operativo' => 'AUTOMATICO',
        'parada_emergencia' => false,
        'ultimo_cambio'  => date('Y-m-d H:i:s')
    ];
    file_put_contents($archivoEstado, json_encode($estadoInicial));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $estadoActual = json_decode(file_get_contents($archivoEstado), true);

    if (isset($input['estado_bomba'])) {
        $estadoActual['estado_bomba'] = (int)$input['estado_bomba'];
    }
    if (isset($input['modo_operativo'])) {
        $estadoActual['modo_operativo'] = $input['modo_operativo'];
    }
    if (isset($input['parada_emergencia'])) {
        $estadoActual['parada_emergencia'] = (bool)$input['parada_emergencia'];
        if ($estadoActual['parada_emergencia']) {
            $estadoActual['estado_bomba'] = 0; // Si hay emergencia, apagar bomba
        }
    }

    $estadoActual['ultimo_cambio'] = date('Y-m-d H:i:s');
    file_put_contents($archivoEstado, json_encode($estadoActual));

    echo json_encode(['status' => 'exito', 'estado' => $estadoActual]);
    exit;
}

// Si es GET, devolver el estado actual
echo file_get_contents($archivoEstado);
?>
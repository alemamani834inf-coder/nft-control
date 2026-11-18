<?php
// api/telemetria.php

// 1. Limpieza total de búfer y supresión de contenido HTML
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_clean();
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/validator.php';
require_once __DIR__ . '/services/alert_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['status' => 'error', 'mensaje' => 'Método no permitido. Use POST.']);
    exit;
}

$inputData = json_decode(file_get_contents('php://input'), true);

$validacion = TelemetriaValidator::validar($inputData);
if (!$validacion['valido']) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['status' => 'error', 'mensaje' => $validacion['mensaje']]);
    exit;
}

try {
    // Buscar dispositivo activo
    $stmt = $pdo->prepare("SELECT id FROM dispositivos WHERE codigo_dispositivo = ? AND estado = 'ACTIVO'");
    $stmt->execute([$inputData['codigo_dispositivo']]); // Corrección de la flecha ->
    $dispositivo = $stmt->fetch();

    if (!$dispositivo) {
        ob_clean();
        http_response_code(404);
        echo json_encode(['status' => 'error', 'mensaje' => 'Dispositivo no registrado o inactivo.']);
        exit;
    }

    $dispositivoId = $dispositivo['id'];

    // Actualizar último ping
    $pdo->prepare("UPDATE dispositivos SET ultimo_ping = NOW() WHERE id = ?")->execute([$dispositivoId]);

    // Insertar telemetría completa
    $sqlInsert = "INSERT INTO telemetria (
                    dispositivo_id, flujo_agua_lpm, estado_bomba, nivel_deposito,
                    ph_agua, temp_agua_c, temp_ambiente_c, humedad_ambiente_pct,
                    modo_operativo, registrado_en
                  ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                  
    $stmtInsert = $pdo->prepare($sqlInsert);
    $stmtInsert->execute([
        $dispositivoId,
        $inputData['flujo_agua_lpm'],
        $inputData['estado_bomba'],
        $inputData['nivel_deposito'],
        $inputData['ph_agua'],
        $inputData['temp_agua_c'],
        $inputData['temp_ambiente_c'],
        $inputData['humedad_ambiente_pct'],
        $inputData['modo_operativo'] ?? 'ONLINE',
        $inputData['registrado_en'] ?? date('Y-m-d H:i:s')
    ]);

    $telemetriaId = $pdo->lastInsertId();

    // Evaluar alertas mediante el servicio
    $alertService = new AlertService($pdo);
    $alertas = $alertService->evaluarYRegistrar($dispositivoId, $inputData);

    // Cargar comandos/estado de control activo
    $archivoEstado = __DIR__ . '/estado_control.json';
    $comandosActivos = file_exists($archivoEstado) 
        ? json_decode(file_get_contents($archivoEstado), true) 
        : ['estado_bomba' => 1, 'modo_operativo' => 'AUTOMATICO'];

    // Vaciamos el búfer antes de imprimir la respuesta final
    ob_clean();

    http_response_code(201);
    echo json_encode([
        'status'          => 'exito',
        'mensaje'         => 'Lectura registrada correctamente.',
        'id'              => $telemetriaId,
        'alertas_creadas' => $alertas,
        'comandos'        => $comandosActivos // Se envía al simulador
    ]);

} catch (PDOException $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'mensaje' => 'Error de BD: ' . $e->getMessage()]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'mensaje' => 'Error General: ' . $e->getMessage()]);
}
?>
<?php
require_once __DIR__ . '/middleware/auth_api.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/dispositivo.php';
header('Content-Type: application/json; charset=utf-8');

const MODOS_VALIDOS = ['AUTOMATICO', 'MANUAL', 'MANTENIMIENTO'];

function responder(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

try {
    $dispositivo = dispositivoActual($pdo, $_GET['dispositivo'] ?? null);
    if (!$dispositivo) responder(404, ['status' => 'error', 'mensaje' => 'No hay un dispositivo activo.']);
    $id = (int)$dispositivo['id'];

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(leerComandos($pdo, $id));
        exit;
    }

    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) responder(400, ['status' => 'error', 'mensaje' => 'Solicitud no válida.']);

    $actual = leerComandos($pdo, $id);
    $bomba  = $actual['estado_bomba'];
    $modo   = $actual['modo_operativo'];
    $emerg  = $actual['parada_emergencia'];

    if (array_key_exists('modo_operativo', $in)) {
        if (!in_array($in['modo_operativo'], MODOS_VALIDOS, true)) {
            responder(400, ['status' => 'error', 'mensaje' => 'Modo operativo no válido.']);
        }
        $modo = $in['modo_operativo'];
    }

    if (array_key_exists('parada_emergencia', $in)) {
        $emerg = (bool)$in['parada_emergencia'];
        if ($emerg) $bomba = 0;                 // activar la emergencia apaga la bomba; liberarla la deja apagada
    }

    if (array_key_exists('estado_bomba', $in)) {
        $b = (int)$in['estado_bomba'];
        if ($b !== 0 && $b !== 1) responder(400, ['status' => 'error', 'mensaje' => 'Estado de bomba no válido.']);
        if ($b === 1 && $emerg) {
            responder(409, ['status' => 'error', 'mensaje' => 'La bomba no se puede encender con la parada de emergencia activa. Libérela primero.']);
        }
        $bomba = $b;
    }

    $pdo->prepare("UPDATE comandos_dispositivo
                   SET estado_bomba = ?, modo_operativo = ?, parada_emergencia = ?, actualizado_en = ?, actualizado_por = ?
                   WHERE dispositivo_id = ?")
        ->execute([$bomba, $modo, (int)$emerg, date('Y-m-d H:i:s'), $_SESSION['usuario_id'] ?? null, $id]);

    echo json_encode(['status' => 'exito', 'estado' => leerComandos($pdo, $id)]);

} catch (PDOException $e) {
    error_log('control_dispositivo: ' . $e->getMessage());  
    responder(500, ['status' => 'error', 'mensaje' => 'Error interno al guardar la orden.']);
}
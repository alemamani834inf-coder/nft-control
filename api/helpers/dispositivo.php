<?php
function dispositivoActual(PDO $pdo, ?string $codigo = null): ?array {
    if ($codigo) {
        $st = $pdo->prepare("SELECT id, codigo_dispositivo FROM dispositivos WHERE codigo_dispositivo = ? AND estado = 'ACTIVO'");
        $st->execute([$codigo]);
    } else {
        $st = $pdo->query("SELECT id, codigo_dispositivo FROM dispositivos WHERE estado = 'ACTIVO' ORDER BY id ASC LIMIT 1");
    }
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function leerComandos(PDO $pdo, int $dispositivoId): array {
    $pdo->prepare("INSERT IGNORE INTO comandos_dispositivo (dispositivo_id) VALUES (?)")->execute([$dispositivoId]);
    $st = $pdo->prepare("SELECT estado_bomba, modo_operativo, parada_emergencia, actualizado_en FROM comandos_dispositivo WHERE dispositivo_id = ?");
    $st->execute([$dispositivoId]);
    $f = $st->fetch(PDO::FETCH_ASSOC);
    return [
        'estado_bomba'      => (int)$f['estado_bomba'],
        'modo_operativo'    => $f['modo_operativo'],
        'parada_emergencia' => (bool)$f['parada_emergencia'],
        'ultimo_cambio'     => $f['actualizado_en']
    ];
}
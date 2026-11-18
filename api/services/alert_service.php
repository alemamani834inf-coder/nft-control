<?php
// api/services/alert_service.php

class AlertService {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function evaluarYRegistrar($dispositivoId, $data) {
        $alertasGeneradas = [];

        // 1. Alerta de Caudal
        if (isset($data['flujo_agua_lpm']) && $data['flujo_agua_lpm'] < 5.0) {
            $this->crearAlerta($dispositivoId, 'BAJO_FLUJO', "Flujo de agua bajo: {$data['flujo_agua_lpm']} LPM.");
            $alertasGeneradas[] = 'BAJO_FLUJO';
        }

        // 2. Alerta de Nivel de Depósito
        if (isset($data['nivel_deposito']) && $data['nivel_deposito'] < 15) {
            $this->crearAlerta($dispositivoId, 'DEPOSITO_BAJO', "Nivel de depósito crítico: {$data['nivel_deposito']}%.");
            $alertasGeneradas[] = 'DEPOSITO_BAJO';
        }

        // 3. Alerta de pH fuera de rango (Óptimo NFT: 5.5 - 6.8)
        if (isset($data['ph_agua']) && ($data['ph_agua'] < 5.5 || $data['ph_agua'] > 6.8)) {
            $this->crearAlerta($dispositivoId, 'PH_ANORMAL', "pH fuera del rango óptimo: {$data['ph_agua']}.");
            $alertasGeneradas[] = 'PH_ANORMAL';
        }

        // 4. Alerta de Temperatura del Agua alta (> 25°C)
        if (isset($data['temp_agua_c']) && $data['temp_agua_c'] > 25.0) {
            $this->crearAlerta($dispositivoId, 'TEMP_AGUA_ALTA', "Temperatura de agua alta: {$data['temp_agua_c']}°C.");
            $alertasGeneradas[] = 'TEMP_AGUA_ALTA';
        }

        return $alertasGeneradas;
    }

    private function crearAlerta($dispositivoId, $tipo, $descripcion) {
        $sql = "INSERT INTO alertas (dispositivo_id, tipo_alerta, descripcion) VALUES (?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$dispositivoId, $tipo, $descripcion]);
    }
}
?>
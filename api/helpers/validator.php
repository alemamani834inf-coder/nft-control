<?php
// api/helpers/validator.php

class TelemetriaValidator {
    public static function validar($data) {
        if (!$data || !is_array($data)) {
            return ['valido' => false, 'mensaje' => 'Estructura JSON inválida o vacía.'];
        }

        // Lista de campos requeridos
        $camposRequeridos = [
            'codigo_dispositivo', 'flujo_agua_lpm', 'estado_bomba', 
            'nivel_deposito', 'ph_agua', 'temp_agua_c', 
            'temp_ambiente_c', 'humedad_ambiente_pct'
        ];

        foreach ($camposRequeridos as $campo) {
            if (!array_key_exists($campo, $data)) {
                return ['valido' => false, 'mensaje' => "El campo '$campo' es obligatorio."];
            }
        }

        // Validaciones específicas
        if (!is_numeric($data['flujo_agua_lpm']) || $data['flujo_agua_lpm'] < 0) {
            return ['valido' => false, 'mensaje' => 'El flujo de agua debe ser numérico positivo.'];
        }

        if (!is_numeric($data['ph_agua']) || $data['ph_agua'] < 0 || $data['ph_agua'] > 14) {
            return ['valido' => false, 'mensaje' => 'El pH del agua debe estar entre 0.0 y 14.0.'];
        }

        if (!is_numeric($data['temp_agua_c']) || $data['temp_agua_c'] < -10 || $data['temp_agua_c'] > 60) {
            return ['valido' => false, 'mensaje' => 'La temperatura del agua está fuera de rango.'];
        }

        if (!is_numeric($data['humedad_ambiente_pct']) || $data['humedad_ambiente_pct'] < 0 || $data['humedad_ambiente_pct'] > 100) {
            return ['valido' => false, 'mensaje' => 'La humedad debe ser un porcentaje entre 0 y 100.'];
        }

        return ['valido' => true];
    }
}
?>
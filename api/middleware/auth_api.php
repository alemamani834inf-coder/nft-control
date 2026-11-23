<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers/sesion.php';

if (!validarSesionActiva($pdo)) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'mensaje' => 'Sesión no válida. Inicie sesión.']);
    exit;
}

// Libera el bloqueo de sesión para no frenar las peticiones dashboard
session_write_close();
?>
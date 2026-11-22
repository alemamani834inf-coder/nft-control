<?php
// api/middleware/auth_api.php - Protege ENDPOINTS JSON usados por el dashboard
// Responde 401 en JSON en vez de redirigir.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'mensaje' => 'Sesión no válida. Inicie sesión.']);
    exit;
}

// Libera el bloqueo de sesión para no frenar las peticiones paralelas del dashboard
session_write_close();
?>
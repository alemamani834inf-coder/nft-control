<?php
// middleware/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si existe una sesión activa
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php?error=acceso_denegado');
    exit;
}
?>
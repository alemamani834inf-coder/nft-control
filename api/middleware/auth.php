<?php
// api/middleware/auth.php - Protege PÁGINAS (redirige al login)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php?error=acceso_denegado'); // antes apuntaba a login.php (no existe)
    exit;
}
?>
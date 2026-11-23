<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../helpers/sesion.php';

if (!validarSesionActiva($pdo)) {
    header('Location: index.php?error=acceso_denegado');
    exit;
}
?>
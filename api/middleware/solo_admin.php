<?php
require_once __DIR__ . '/auth.php';

if (($_SESSION['usuario_rol'] ?? '') !== 'ADMIN') {
    header('Location: dashboard.php');   
    exit;
}
?>
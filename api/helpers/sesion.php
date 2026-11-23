<?php
function validarSesionActiva(PDO $pdo): bool {
    if (!isset($_SESSION['usuario_id'])) return false;

    $st = $pdo->prepare("SELECT nombre, rol, activo FROM usuarios WHERE id = ?");
    $st->execute([$_SESSION['usuario_id']]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!$u || !(int)$u['activo']) {
        $_SESSION = [];
        session_destroy();
        return false;
    }
    $_SESSION['usuario_nombre'] = $u['nombre'];   
    $_SESSION['usuario_rol']    = $u['rol'];
    return true;
}
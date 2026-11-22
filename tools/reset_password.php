<?php
// tools/reset_password.php - SOLO línea de comandos
// Uso:  php tools/reset_password.php <usuario> <nueva_contraseña>
// Ej.:  php tools/reset_password.php adminnft MiClaveSegura2026
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la consola.');
}

if ($argc !== 3) {
    exit("Uso: php tools/reset_password.php <usuario> <nueva_contraseña>\n");
}

[$script, $usuario, $nueva] = $argv;

if (strlen($nueva) < 8) {
    exit("La contraseña debe tener al menos 8 caracteres.\n");
}

require_once __DIR__ . '/../config/db.php';

$hash = password_hash($nueva, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email = ?");
$stmt->execute([$hash, $usuario]);

echo $stmt->rowCount() > 0
    ? "Contraseña actualizada para '$usuario'.\n"
    : "No existe ningún usuario '$usuario' (o la contraseña ya era la misma).\n";

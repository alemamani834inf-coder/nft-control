<?php
require_once __DIR__ . '/middleware/auth_api.php';
header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, array $datos): void {
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}
function error(int $codigo, string $mensaje): void { responder($codigo, ['status' => 'error', 'mensaje' => $mensaje]); }

if (($_SESSION['usuario_rol'] ?? '') !== 'ADMIN') error(403, 'Solo el administrador puede gestionar usuarios.');
$miId = (int)$_SESSION['usuario_id'];

// Valida una contraseña nueva     devuelve el mensaje de error o null si es correcta
function revisarClave(array $in): ?string {
    $p = (string)($in['password'] ?? '');
    if (strlen($p) < 8)  return 'La contraseña debe tener al menos 8 caracteres.';
    if (strlen($p) > 72) return 'La contraseña no puede superar los 72 caracteres.';
    if ($p !== (string)($in['password2'] ?? '')) return 'Las contraseñas no coinciden.';
    return null;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $lista = $pdo->query("SELECT id, nombre, email, rol, activo, creado_en FROM usuarios ORDER BY rol ASC, nombre ASC")
                     ->fetchAll(PDO::FETCH_ASSOC);
        responder(200, ['status' => 'exito', 'yo' => $miId, 'usuarios' => $lista]);
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) error(403, 'Token de seguridad no válido. Recargue la página.');

    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) error(400, 'Solicitud no válida.');
    $accion = $in['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim((string)($in['nombre'] ?? ''));
        $email  = trim((string)($in['email'] ?? ''));
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) error(400, 'El nombre debe tener entre 2 y 100 caracteres.');
        if (!preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $email))   error(400, 'El usuario solo puede tener letras, números y . _ - @ (3 a 60 caracteres).');
        if ($msg = revisarClave($in)) error(400, $msg);

        $st = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $st->execute([$email]);
        if ($st->fetch()) error(409, 'Ya existe un usuario con ese nombre de usuario.');

        $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, activo) VALUES (?, ?, ?, 'OPERADOR', 1)")
            ->execute([$nombre, $email, password_hash($in['password'], PASSWORD_DEFAULT)]);
        responder(201, ['status' => 'exito', 'mensaje' => "Operador «{$nombre}» creado."]);
    }

    $id = (int)($in['id'] ?? 0);
    $st = $pdo->prepare("SELECT id, rol FROM usuarios WHERE id = ?");
    $st->execute([$id]);
    $objetivo = $st->fetch(PDO::FETCH_ASSOC);
    if (!$objetivo) error(404, 'El usuario no existe.');

    if ($accion === 'password') {
        if ($msg = revisarClave($in)) error(400, $msg);
        $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([password_hash($in['password'], PASSWORD_DEFAULT), $id]);
        responder(200, ['status' => 'exito', 'mensaje' => 'Contraseña actualizada.']);
    }

    if ($accion === 'estado') {
        $activo = !empty($in['activo']) ? 1 : 0;
        if (!$activo && $id === $miId) error(400, 'No puede desactivar su propio usuario.');
        if (!$activo && $objetivo['rol'] === 'ADMIN') {       // siempre debe quedar un administrador activo
            $st = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE rol = 'ADMIN' AND activo = 1 AND id <> ?");
            $st->execute([$id]);
            if ((int)$st->fetchColumn() === 0) error(400, 'Debe quedar al menos un administrador activo.');
        }
        $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?")->execute([$activo, $id]);
        responder(200, ['status' => 'exito', 'mensaje' => $activo ? 'Usuario activado.' : 'Usuario desactivado.']);
    }

    error(400, 'Acción no reconocida.');

} catch (PDOException $e) {
    error_log('usuarios: ' . $e->getMessage());
    error(500, 'Error interno. Intente de nuevo.');
}
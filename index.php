<?php
// index.php - Inicio de sesión

// Cookie de sesión más segura (debe ir ANTES de session_start)
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,      // JS no puede leer la cookie
    'samesite' => 'Lax',     // mitiga CSRF básico
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();
require_once __DIR__ . '/config/db.php';

// Si ya tiene sesión activa, redirigir al Dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'acceso_denegado') {
    $error = 'Debe iniciar sesión para acceder al panel.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // NO se aplica htmlspecialchars a las credenciales: alteraría la contraseña.
    // La salida se escapa al imprimir y la consulta usa parámetros preparados.
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email !== '' && $password !== '') {
        try {
            $stmt = $pdo->prepare("SELECT id, nombre, password, rol FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($usuario && password_verify($password, $usuario['password'])) {
                session_regenerate_id(true); // evita fijación de sesión

                $_SESSION['usuario_id']     = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_rol']    = $usuario['rol'];

                header('Location: dashboard.php');
                exit;
            }

            usleep(500000); // frena ataques de fuerza bruta
            $error = 'Credenciales incorrectas. Verifique usuario y contraseña.';
        } catch (PDOException $e) {
            $error = 'Error de conexión en el servidor.';
        }
    } else {
        $error = 'Por favor complete todos los campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NFT Control - Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body { background-color: #9a9898; font-family: 'Segoe UI', system-ui, sans-serif; }
        .login-card { border: 1px solid #7a7979; background-color: #b0aaaa; border-radius: 12px; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="container" style="max-width: 420px;">
    <div class="card login-card p-4 text-white shadow-lg">
        <div class="text-center mb-4">
            <i class="bi bi-droplet-half text-success display-4"></i>
            <h4 class="fw-bold mt-2 mb-0">NFT-Control</h4>
            <small class="text-muted">Acceso al Panel de Control SCADA</small>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php">
            <div class="mb-3">
                <label class="form-label small text-muted">Usuario</label>
                <div class="input-group">
                    <span class="input-group-text border-secondary text-muted"><i class="bi bi-envelope"></i></span>
                    <input type="text" name="email" class="form-control  text-dark border-secondary" placeholder="usuario" required autocomplete="email">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small text-muted">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text border-secondary text-muted"><i class="bi bi-key"></i></span>
                    <input type="password" name="password" class="form-control text-dark border-secondary" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-success w-100 fw-bold py-2">
                <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar al Sistema
            </button>
        </form>
    </div>
</div>

</body>
</html>
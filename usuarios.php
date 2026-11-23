<?php
require_once __DIR__ . '/api/middleware/solo_admin.php';   // solo ADMIN; el operador vuelve al panel
$paginaActual = 'usuarios';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));   // token para los formularios
$v = filemtime(__DIR__ . '/assets/dashboard.css');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <title>Usuarios - NFT Control</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/dashboard.css?v=<?= $v ?>">
</head>
<body>

<div class="velo" id="velo"></div>
<?php include __DIR__ . '/partials/sidebar.php'; ?>

<div class="contenido">
    <header class="topbar">
        <button class="btn-menu" id="btnMenu" aria-label="Abrir menú" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div>
            <h1>Usuarios</h1>
            <p>Quién puede entrar al sistema</p>
        </div>
    </header>

    <main class="bento">
        <section class="tile t-nuevo">
            <h2>Nuevo operador</h2>
            <p class="sub-form">Los operadores solo ven el Panel de control.</p>
            <form class="form" id="formNuevo" autocomplete="off">
                <label class="campo">Nombre completo
                    <input type="text" id="nNombre" maxlength="100" required>
                </label>
                <label class="campo">Usuario
                    <input type="text" id="nEmail" maxlength="60" required>
                    <small>Con este nombre inicia sesión. Letras, números y . _ - @</small>
                </label>
                <label class="campo">Contraseña
                    <input type="password" id="nPass" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <small>Mínimo 8 caracteres.</small>
                </label>
                <label class="campo">Repetir contraseña
                    <input type="password" id="nPass2" minlength="8" maxlength="72" autocomplete="new-password" required>
                </label>
                <p class="aviso-form" id="msgForm" role="status"></p>
                <button type="submit" class="btn primario">Crear operador</button>
            </form>
        </section>

        <section class="tile t-lista">
            <h2>Usuarios registrados</h2>
            <div class="tabla-caja"><table class="tabla izq" id="tablaUsuarios"></table></div>
            <p class="aviso-form" id="msgLista" role="status"></p>
        </section>
    </main>
</div>

<dialog id="dlgPass">
    <form id="formPass" class="form">
        <h2 id="dlgTitulo">Cambiar contraseña</h2>
        <label class="campo">Nueva contraseña
            <input type="password" id="pNueva" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label class="campo">Repetir contraseña
            <input type="password" id="pRep" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <p class="aviso-form err" id="pMsg" role="alert"></p>
        <div class="botones">
            <button type="button" class="btn" id="pCancelar">Cancelar</button>
            <button type="submit" class="btn primario">Guardar</button>
        </div>
    </form>
</dialog>

<script src="assets/menu.js"></script>
<script src="assets/usuarios.js?v=<?= filemtime(__DIR__ . '/assets/usuarios.js') ?>"></script>
</body>
</html>
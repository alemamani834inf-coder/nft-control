<?php

$paginaActual = $paginaActual ?? '';

$modulos = [
    [
        'id'    => 'panel',
        'texto' => 'Panel',
        'url'   => 'dashboard.php',
        'roles' => ['ADMIN', 'OPERADOR'],
        'icono' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><rect x="3" y="3" width="7.5" height="9" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="5.5" rx="1.5"/><rect x="13.5" y="11.5" width="7.5" height="9.5" rx="1.5"/><rect x="3" y="15" width="7.5" height="6" rx="1.5"/></svg>',
    ],
    [
        'id'    => 'usuarios',
        'texto' => 'Usuarios',
        'url'   => 'usuarios.php',
        'roles' => ['ADMIN'],   // el operador no ve esta opción
        'icono' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14.2c2.4.3 4 2.2 4 4.8"/></svg>',
    ],
];

// Cada usuario solo ve los módulos de su rol
$rolActual = $_SESSION['usuario_rol'] ?? '';
$modulos   = array_filter($modulos, fn($m) => in_array($rolActual, $m['roles'], true));

$nombre  = $_SESSION['usuario_nombre'] ?? 'Usuario';
$rol     = ($_SESSION['usuario_rol'] ?? '') === 'ADMIN' ? 'Administrador' : 'Operador';
$inicial = mb_strtoupper(mb_substr($nombre, 0, 1));
?>
<aside class="side" id="side" aria-label="Navegación principal">
    <div class="marca">
        <svg viewBox="0 0 24 24" fill="none" stroke="#7fd1c1" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c3.5 4.6 6 7.6 6 11a6 6 0 0 1-12 0c0-3.4 2.5-6.4 6-11z"/></svg>
        <span>NFT-Control</span>
    </div>

    <ul class="nav">
        <?php foreach ($modulos as $m): ?>
            <li>
                <a href="<?= htmlspecialchars($m['url']) ?>" title="<?= htmlspecialchars($m['texto']) ?>"
                   <?= $m['id'] === $paginaActual ? 'aria-current="page"' : '' ?>>
                    <?= $m['icono'] ?>
                    <span class="nav-txt"><?= htmlspecialchars($m['texto']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="usuario">
        <div class="avatar" aria-hidden="true"><?= htmlspecialchars($inicial) ?></div>
        <div class="u-datos">
            <b><?= htmlspecialchars($nombre) ?></b>
            <span><?= $rol ?></span>
        </div>
        <a href="logout.php" class="salir" title="Cerrar sesión" aria-label="Cerrar sesión">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M16 8l4 4-4 4M20 12H9"/></svg>
        </a>
    </div>
</aside>
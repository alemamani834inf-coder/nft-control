<?php
// config/db.php

$host     = 'localhost';
$dbname   = 'nft_control';
$user     = 'root';      // Usuario por defecto en entornos de desarrollo local (XAMPP/Laragon)
$password = '';          // Contraseña por defecto (vacía)

try {
    // Instancia de PDO con soporte UTF-8 explícito
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones ante errores SQL
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Retorna arreglos asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Utiliza preparaciones nativas
    ]);
} catch (PDOException $e) {
    // Si la conexión falla, responde con código HTTP 500 y un mensaje en formato JSON
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'mensaje' => 'Error de conexión a la Base de Datos A: ' . $e->getMessage()
    ]);
    exit;
}
?>
<?php
// Detecta si estás ejecutando el proyecto en tu PC (localhost) o ya subido en Hostinger
$es_local = in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1']);

// En local usa el host remoto de Hostinger; ya subido en el hosting usa 'localhost'
$host     = $es_local ? 'srv1448.hstgr.io' : 'localhost';
$db_name  = 'u492244081_restnts_dgo';
$username = 'u492244081_restnts_dgo';
$password = 'Restaurantes_dg0';

try {
    $dsn = "mysql:host=$host;port=3306;dbname=$db_name;charset=utf8mb4";
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, $username, $password, $opciones);
} catch (PDOException $e) {
    die("Error de conexión con la base de datos: " . $e->getMessage());
}

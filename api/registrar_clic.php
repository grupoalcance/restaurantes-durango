<?php
require_once '../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $restId = (int)($data['restaurante_id'] ?? 0);
    $tipo   = $data['tipo'] ?? '';
    $validos = ['whatsapp', 'maps', 'menu', 'compartir'];

    if ($restId > 0 && in_array($tipo, $validos, true)) {
        $stmt = $pdo->prepare("INSERT INTO estadisticas_clics (restaurante_id, tipo_evento) VALUES (?, ?)");
        $stmt->execute([$restId, $tipo]);
    }
}
http_response_code(204);

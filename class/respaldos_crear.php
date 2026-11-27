<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
requerir_rol('admin'); // Solo administradores crean respaldos
header('Content-Type: application/json; charset=utf-8');

include('../ajax/db_connect.php');
require_once __DIR__ . '/../ajax/respaldo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit();
}

try {
    set_time_limit(120);
    $archivo = generar_respaldo($conn, true);
    rotar_respaldos();
    echo json_encode(['status' => 'success', 'message' => 'Respaldo creado: ' . $archivo, 'archivo' => $archivo]);
} catch (Throwable $e) {
    error_log('respaldos_crear: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'No se pudo crear el respaldo. Revisa el log del servidor.']);
}

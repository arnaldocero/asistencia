<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
requerir_rol('admin'); // Solo administradores gestionan usuarios
header('Content-Type: application/json; charset=utf-8');

include('../ajax/db_connect.php');

try {
    $result = $conn->query("SELECT id_usuario, nombre_usuario, email, rol, activo, fecha_creacion, bloqueado_hasta
                            FROM usuarios ORDER BY activo DESC, nombre_usuario");
} catch (mysqli_sql_exception $e) {
    // Sin la migración 2026-11-26_login_intentos.sql: se lista sin información de bloqueo
    error_log('usuarios_listar: ' . $e->getMessage());
    $result = $conn->query("SELECT id_usuario, nombre_usuario, email, rol, activo, fecha_creacion, NULL AS bloqueado_hasta
                            FROM usuarios ORDER BY activo DESC, nombre_usuario");
}
if (!$result) {
    echo json_encode(['status' => 'error', 'message' => 'Error al cargar los usuarios.' . registrar_error_bd($conn->error)]);
    exit();
}

$usuarios = [];
while ($row = $result->fetch_assoc()) {
    $row['es_yo'] = ((int)$row['id_usuario'] === (int)$_SESSION['usuario_id']);
    // Bloqueado por intentos fallidos de login: minutos que faltan (0 = no bloqueado)
    $segundos = $row['bloqueado_hasta'] ? strtotime($row['bloqueado_hasta']) - time() : 0;
    $row['minutos_bloqueo'] = $segundos > 0 ? (int)ceil($segundos / 60) : 0;
    unset($row['bloqueado_hasta']);
    $usuarios[] = $row;
}

echo json_encode(['status' => 'success', 'data' => $usuarios]);
$conn->close();

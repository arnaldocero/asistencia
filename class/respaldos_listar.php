<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
requerir_rol('admin'); // Solo administradores ven y descargan respaldos
header('Content-Type: application/json; charset=utf-8');

include('../ajax/db_connect.php');
require_once __DIR__ . '/../ajax/respaldo.php';

try {
    $respaldos = listar_respaldos();
} catch (Throwable $e) {
    error_log('respaldos_listar: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'No se pudo leer la carpeta de respaldos. Revisa el log del servidor.']);
    exit();
}

// Último respaldo automático (del Cron), para avisar si dejó de ejecutarse
$ultimo_automatico = null;
foreach ($respaldos as $r) {
    if (!$r['manual']) {
        $ultimo_automatico = $r['fecha'];
        break;
    }
}

echo json_encode([
    'status' => 'success',
    'dias_guardar' => RESPALDO_DIAS_GUARDAR,
    'ultimo_automatico' => $ultimo_automatico ? date('Y-m-d H:i', $ultimo_automatico) : null,
    'horas_desde_automatico' => $ultimo_automatico ? (int)floor((time() - $ultimo_automatico) / 3600) : null,
    'data' => array_map(function ($r) {
        return [
            'archivo' => $r['archivo'],
            'fecha'   => date('Y-m-d H:i', $r['fecha']),
            'tamano_kb' => round($r['tamano'] / 1024, 1),
            'manual'  => $r['manual'],
        ];
    }, $respaldos),
]);

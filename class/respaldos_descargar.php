<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
requerir_rol('admin'); // Solo administradores descargan respaldos

include('../ajax/db_connect.php');
require_once __DIR__ . '/../ajax/respaldo.php';

// Solo nombres de respaldo válidos (evita pedir otros archivos del servidor)
$archivo = $_GET['archivo'] ?? '';
if (!preg_match(RESPALDO_PATRON, $archivo)) {
    http_response_code(400);
    exit('Archivo no válido');
}
$ruta = carpeta_respaldos() . DIRECTORY_SEPARATOR . $archivo;
if (!is_file($ruta)) {
    http_response_code(404);
    exit('El respaldo no existe');
}

header('Content-Type: application/gzip');
header('Content-Disposition: attachment; filename="' . $archivo . '"');
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: no-store');
readfile($ruta);

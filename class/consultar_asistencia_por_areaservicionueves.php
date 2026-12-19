<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');
date_default_timezone_set('America/Bogota');
include('../ajax/db_connect.php');

$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');
$turno = isset($_GET['turno']) ? $_GET['turno'] : 'mañana';

// Rangos de hora de entrada de cada servicio. Son continuos en la mañana: cada niño
// cuenta en un solo servicio (los segundos :59 evitan perder a quien entra en el límite).
switch ($turno) {
    case 'mañana':
        // Servicio de 8:30 a 10:30 am (antes era a las 9:00); se cuenta desde media hora antes
        $hora_inicio = '08:00:00';
        $hora_fin = '10:30:59';
        break;
    case 'mediodia':
        // Servicio de 11:00 am
        $hora_inicio = '10:31:00';
        $hora_fin = '13:00:00';
        break;
    case 'tarde':
        // Servicio de 4:00 pm
        $hora_inicio = '15:30:00';
        $hora_fin = '18:00:00';
        break;
    default:
        echo json_encode([]);
        exit;
}

// Consulta para obtener cantidad por área
$sql = "
    SELECT 
        ar.nombre_area,
        COUNT(*) AS cantidad
    FROM asistencia a
    INNER JOIN tbl_areas ar ON ar.id_area = a.id_area
    WHERE 
        a.fecha_asistencia = ?
        AND a.hora_entrada BETWEEN ? AND ?
    GROUP BY a.id_area
    LIMIT 4
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $fecha, $hora_inicio, $hora_fin);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$total_general = 0;

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
    $total_general += $row['cantidad'];
}

// Agregar fila final con total
$data[] = [
    'nombre_area' => 'TOTAL',
    'cantidad' => $total_general
];

echo json_encode($data);
?>

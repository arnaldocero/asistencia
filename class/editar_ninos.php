<?php
require_once __DIR__ . '/verificar_sesion_api.php'; // Solo usuarios con sesión iniciada
header('Content-Type: application/json');
include('../ajax/db_connect.php');
require_once __DIR__ . '/../ajax/areas.php';

// Mostrar errores (solo para desarrollo)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_nino = isset($_POST['idNino']) ? $_POST['idNino'] : null;
    $nombre_nino = $_POST['fname'];
    $apellido_nino = $_POST['lname'];
    $fecha_nacimiento = $_POST['fechaNacimiento'];
    $nombre_padre = $_POST['padrename'];
    $telefono_delpadre = $_POST['padrephone'];

    // Nuevo campo: diagnóstico (checkbox)
    // Texto '0'/'1' para la columna ENUM('0','1')
    $tiene_diagnostico = isset($_POST['diagnostico']) ? '1' : '0';

    // Calcular área según edad (rangos en tbl_areas)
    $edad = calcular_edad($fecha_nacimiento);
    if ($edad === null) {
        echo json_encode(['status' => 'error', 'message' => 'Fecha de nacimiento inválida']);
        exit();
    }
    $area = obtener_area_por_edad($conn, $edad);
    if ($area === null) {
        echo json_encode(['status' => 'error', 'message' => 'Edad fuera de rango permitido (mínimo ' . edad_minima_areas($conn) . ' años)']);
        exit();
    }

    if ($id_nino) {
        $stmt = $conn->prepare("UPDATE ninos 
            SET nombre = ?, apellido = ?, fecha_nacimiento = ?, nombre_padre = ?, telefono = ?, idarea = ?, tiene_diagnostico = ?
            WHERE id_nino = ?");

        if ($stmt === false) {
            echo json_encode(['status' => 'error', 'message' => 'Error al preparar la consulta.' . registrar_error_bd($conn->error)]);
            exit();
        }

        // Tipos: s = string, i = int
        $stmt->bind_param("sssssisi", 
            $nombre_nino, 
            $apellido_nino, 
            $fecha_nacimiento, 
            $nombre_padre, 
            $telefono_delpadre, 
            $area, 
            $tiene_diagnostico, 
            $id_nino
        );

        if ($stmt->execute()) {
            // Reemplazar los diagnósticos del niño por los marcados en el formulario
            $id_nino_int = (int)$id_nino;
            $stmtDel = $conn->prepare("DELETE FROM nino_diagnostico WHERE id_nino = ?");
            $stmtDel->bind_param("i", $id_nino_int);
            $stmtDel->execute();
            $stmtDel->close();

            if ($tiene_diagnostico && !empty($_POST['diagnosticos']) && is_array($_POST['diagnosticos'])) {
                $stmtDiag = $conn->prepare("INSERT INTO nino_diagnostico (id_nino, id_diagnostico) VALUES (?, ?)");
                foreach ($_POST['diagnosticos'] as $id_diagnostico) {
                    $id_diag_int = (int)$id_diagnostico;
                    $stmtDiag->bind_param("ii", $id_nino_int, $id_diag_int);
                    $stmtDiag->execute();
                }
                $stmtDiag->close();
            }

            echo json_encode(['status' => 'success', 'message' => 'Niño actualizado exitosamente']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar el niño.' . registrar_error_bd($stmt->error)]);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'ID de niño no proporcionado']);
    }

    $conn->close();
} else {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
}
?>
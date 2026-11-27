<?php
session_start();
include('../ajax/db_connect.php'); // Archivo que conecta a la base de datos

// Límite de intentos: 3 contraseñas equivocadas seguidas bloquean al usuario 15 minutos.
// El administrador puede desbloquearlo antes desde la pantalla Usuarios.
const LOGIN_MAX_INTENTOS = 3;
const LOGIN_MINUTOS_BLOQUEO = 15;

// Respuestas (las interpreta authentication-login.php):
//   success | error_usuario | error_inactivo
//   error_contrasena|<intentos que quedan> | error_bloqueado|<minutos que faltan>
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_usuario = $_POST['nombre_usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    // Prepara la consulta SQL para evitar inyecciones SQL
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE nombre_usuario = ?");
    $stmt->bind_param("s", $nombre_usuario);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $id_usuario = (int)$row['id_usuario'];

        // Si aún no se ejecutó la migración 2026-11-26_login_intentos.sql, no hay límite
        $con_limite = array_key_exists('intentos_fallidos', $row) && array_key_exists('bloqueado_hasta', $row);

        // Bloqueado: no se revisa la contraseña hasta que pase el tiempo
        if ($con_limite && !empty($row['bloqueado_hasta']) && strtotime($row['bloqueado_hasta']) > time()) {
            $faltan = (int)ceil((strtotime($row['bloqueado_hasta']) - time()) / 60);
            echo 'error_bloqueado|' . $faltan;
            exit();
        }

        // Verifica la contraseña
        if (password_verify($contrasena, $row['contrasena'])) {
            // Usuario desactivado desde la pantalla de usuarios
            // (si la columna aún no existe, se considera activo)
            if (isset($row['activo']) && (int)$row['activo'] === 0) {
                echo 'error_inactivo';
                exit();
            }

            // Entró bien: el contador de intentos vuelve a cero
            if ($con_limite && ((int)$row['intentos_fallidos'] > 0 || !empty($row['bloqueado_hasta']))) {
                $stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id_usuario = ?");
                $stmt->bind_param("i", $id_usuario);
                $stmt->execute();
            }

            // Nuevo ID de sesión al autenticarse (evita fijación de sesión) y nuevo token CSRF
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            // Inicia sesión
            $_SESSION['usuario_id'] = $row['id_usuario'];
            $_SESSION['usuario_nombre'] = $row['nombre_usuario'];
            $_SESSION['usuario_rol'] = $row['rol'];
            echo 'success';
        } elseif ($con_limite) {
            // Contraseña equivocada: sumar el intento (en la base, para que dos intentos
            // simultáneos cuenten los dos) y bloquear al llegar al límite
            $stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = intentos_fallidos + 1 WHERE id_usuario = ?");
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();

            $stmt = $conn->prepare("SELECT intentos_fallidos FROM usuarios WHERE id_usuario = ?");
            $stmt->bind_param("i", $id_usuario);
            $stmt->execute();
            $intentos = (int)$stmt->get_result()->fetch_assoc()['intentos_fallidos'];

            if ($intentos >= LOGIN_MAX_INTENTOS) {
                $hasta = date('Y-m-d H:i:s', time() + LOGIN_MINUTOS_BLOQUEO * 60);
                $stmt = $conn->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = ? WHERE id_usuario = ?");
                $stmt->bind_param("si", $hasta, $id_usuario);
                $stmt->execute();
                error_log("login: usuario '" . $row['nombre_usuario'] . "' bloqueado " . LOGIN_MINUTOS_BLOQUEO . " min por " . LOGIN_MAX_INTENTOS . " intentos fallidos desde " . ($_SERVER['REMOTE_ADDR'] ?? '?'));
                echo 'error_bloqueado|' . LOGIN_MINUTOS_BLOQUEO;
            } else {
                echo 'error_contrasena|' . (LOGIN_MAX_INTENTOS - $intentos);
            }
        } else {
            echo 'error_contrasena';
        }
    } else {
        echo 'error_usuario';
    }
}
?>

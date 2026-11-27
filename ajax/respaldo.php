<?php
// Respaldos de la base de datos: genera un .sql.gz completo (estructura + datos)
// en PHP puro, sin depender de mysqldump ni de exec(), que muchos hostings desactivan.
// Lo usan scripts/respaldo_bd.php (Cron diario) y la pantalla Respaldos (admin).

const RESPALDO_DIAS_GUARDAR = 30;
const RESPALDO_PATRON = '/^asistencia_\d{4}-\d{2}-\d{2}_\d{6}(_manual)?\.sql\.gz$/';

// Carpeta de respaldos, FUERA de la carpeta pública de la web.
// Por defecto: dos niveles por encima del proyecto
//   servidor: /home/usuario/public_html/asistenciacasakids -> /home/usuario/respaldos_asistencia
//   local:    C:\xampp\htdocs\Asistencia                     -> C:\xampp\respaldos_asistencia
// Se puede cambiar con 'carpeta_respaldos' en config/config.local.php.
function carpeta_respaldos()
{
    $carpeta = $GLOBALS['config']['carpeta_respaldos'] ?? '';
    if ($carpeta === '') {
        $carpeta = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'respaldos_asistencia';
    }
    if (!is_dir($carpeta) && !mkdir($carpeta, 0700, true)) {
        throw new RuntimeException("No se pudo crear la carpeta de respaldos: $carpeta");
    }
    // Por si alguien la configura dentro de la web: que no se pueda descargar
    if (!file_exists($carpeta . '/.htaccess')) {
        @file_put_contents($carpeta . '/.htaccess', "Require all denied\n");
    }
    return $carpeta;
}

// Genera el respaldo y devuelve el nombre del archivo creado.
function generar_respaldo($conn, $manual = false)
{
    $carpeta = carpeta_respaldos();
    $nombre = 'asistencia_' . date('Y-m-d_His') . ($manual ? '_manual' : '') . '.sql.gz';
    $temporal = $carpeta . DIRECTORY_SEPARATOR . $nombre . '.parcial';

    $gz = gzopen($temporal, 'wb6');
    if (!$gz) {
        throw new RuntimeException("No se pudo escribir en $carpeta");
    }

    $bd = $conn->query("SELECT DATABASE() AS bd")->fetch_assoc()['bd'];
    gzwrite($gz, "-- Respaldo de la base `$bd` - Casa Kids Asistencia\n"
        . "-- Generado: " . date('Y-m-d H:i:s') . ($manual ? " (manual)" : " (automático)") . "\n"
        . "-- Restaurar: phpMyAdmin > seleccionar la base > Importar > este archivo .sql.gz\n\n"
        . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

    $tablas = [];
    $vistas = [];
    $res = $conn->query("SHOW FULL TABLES");
    while ($fila = $res->fetch_row()) {
        if ($fila[1] === 'VIEW') {
            $vistas[] = $fila[0];
        } else {
            $tablas[] = $fila[0];
        }
    }

    foreach ($tablas as $tabla) {
        $crear = $conn->query("SHOW CREATE TABLE `$tabla`")->fetch_row()[1];
        gzwrite($gz, "-- Tabla `$tabla`\nDROP TABLE IF EXISTS `$tabla`;\n$crear;\n\n");

        // Filas en bloques de 200 por INSERT (lectura sin cargar toda la tabla en memoria)
        $res = $conn->query("SELECT * FROM `$tabla`", MYSQLI_USE_RESULT);
        $bloque = [];
        while ($fila = $res->fetch_row()) {
            $valores = array_map(function ($v) use ($conn) {
                return $v === null ? 'NULL' : "'" . $conn->real_escape_string($v) . "'";
            }, $fila);
            $bloque[] = '(' . implode(',', $valores) . ')';
            if (count($bloque) === 200) {
                gzwrite($gz, "INSERT INTO `$tabla` VALUES\n" . implode(",\n", $bloque) . ";\n");
                $bloque = [];
            }
        }
        $res->free();
        if ($bloque) {
            gzwrite($gz, "INSERT INTO `$tabla` VALUES\n" . implode(",\n", $bloque) . ";\n");
        }
        gzwrite($gz, "\n");
    }

    foreach ($vistas as $vista) {
        $crear = $conn->query("SHOW CREATE VIEW `$vista`")->fetch_row()[1];
        gzwrite($gz, "DROP VIEW IF EXISTS `$vista`;\n$crear;\n\n");
    }

    gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n-- Fin del respaldo\n");
    gzclose($gz);

    // Solo se publica con su nombre final cuando está completo
    $final = $carpeta . DIRECTORY_SEPARATOR . $nombre;
    if (!rename($temporal, $final)) {
        @unlink($temporal);
        throw new RuntimeException("No se pudo guardar el respaldo $nombre");
    }
    return $nombre;
}

// Borra los respaldos con más de RESPALDO_DIAS_GUARDAR días. Devuelve cuántos borró.
function rotar_respaldos()
{
    $limite = time() - RESPALDO_DIAS_GUARDAR * 86400;
    $borrados = 0;
    foreach (listar_respaldos() as $r) {
        if ($r['fecha'] < $limite && @unlink(carpeta_respaldos() . DIRECTORY_SEPARATOR . $r['archivo'])) {
            $borrados++;
        }
    }
    // Restos de un respaldo interrumpido
    foreach (glob(carpeta_respaldos() . DIRECTORY_SEPARATOR . '*.parcial') ?: [] as $parcial) {
        if (filemtime($parcial) < time() - 3600) {
            @unlink($parcial);
        }
    }
    return $borrados;
}

// [['archivo' => ..., 'tamano' => bytes, 'fecha' => timestamp, 'manual' => bool], ...], más reciente primero
function listar_respaldos()
{
    $carpeta = carpeta_respaldos();
    $lista = [];
    foreach (scandir($carpeta) ?: [] as $archivo) {
        if (preg_match(RESPALDO_PATRON, $archivo)) {
            $ruta = $carpeta . DIRECTORY_SEPARATOR . $archivo;
            // La fecha sale del nombre (asistencia_AAAA-MM-DD_HHMMSS...): no cambia si el
            // archivo se copia o se sube por FTP, a diferencia de la fecha de modificación
            $fecha = DateTime::createFromFormat('Y-m-d_His', substr($archivo, 11, 17));
            $lista[] = [
                'archivo' => $archivo,
                'tamano'  => filesize($ruta),
                'fecha'   => $fecha ? $fecha->getTimestamp() : filemtime($ruta),
                'manual'  => strpos($archivo, '_manual') !== false,
            ];
        }
    }
    usort($lista, fn($a, $b) => $b['fecha'] <=> $a['fecha']);
    return $lista;
}

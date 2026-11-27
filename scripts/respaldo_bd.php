<?php
// Respaldo automático de la base de datos (para el Cron de cPanel, una vez al día).
//
// Comando del Cron (ajustar la ruta de PHP si el hosting usa otra):
//   /usr/local/bin/php /home/medical6/public_html/asistenciacasakids/scripts/respaldo_bd.php
//
// Genera un .sql.gz en la carpeta de respaldos (fuera de public_html) y borra los
// de más de 30 días. Solo se ejecuta por línea de comandos, nunca desde la web.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Solo se ejecuta desde el Cron.\n");
}

require __DIR__ . '/../ajax/db_connect.php';
require __DIR__ . '/../ajax/respaldo.php';

try {
    $inicio = microtime(true);
    $archivo = generar_respaldo($conn);
    $borrados = rotar_respaldos();
    $ruta = carpeta_respaldos() . DIRECTORY_SEPARATOR . $archivo;
    printf("Respaldo creado: %s (%.1f KB en %.1f s). Respaldos antiguos borrados: %d\n",
        $ruta, filesize($ruta) / 1024, microtime(true) - $inicio, $borrados);
} catch (Throwable $e) {
    error_log('respaldo_bd: ' . $e->getMessage());
    fwrite(STDERR, 'ERROR en el respaldo: ' . $e->getMessage() . "\n");
    exit(1);
}

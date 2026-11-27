-- Límite de intentos fallidos de login: 3 contraseñas equivocadas seguidas
-- bloquean al usuario 15 minutos. El administrador puede desbloquearlo antes.
-- En MySQL (no MariaDB) quitar "IF NOT EXISTS".
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS bloqueado_hasta DATETIME NULL DEFAULT NULL;

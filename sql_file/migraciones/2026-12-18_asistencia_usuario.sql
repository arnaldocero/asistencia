-- Auditoría: qué usuario hizo cada check-in.
-- Las asistencias anteriores quedan en NULL (ese dato no se guardaba).
-- Si se ejecuta dos veces, la segunda da "Duplicate column name" y no cambia nada.
ALTER TABLE asistencia
    ADD COLUMN id_usuario_registro INT(11) NULL DEFAULT NULL,
    ADD KEY idx_asistencia_usuario (id_usuario_registro),
    ADD CONSTRAINT fk_asistencia_usuario FOREIGN KEY (id_usuario_registro) REFERENCES usuarios (id_usuario);

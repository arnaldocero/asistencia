-- Auditoría: quién quitó a un niño de la lista del día (botón "Ingresado") y cuándo.
-- Se conserva aunque la asistencia se recupere después.
-- Si se ejecuta dos veces, la segunda da "Duplicate column name" y no cambia nada.
ALTER TABLE asistencia
    ADD COLUMN id_usuario_quito INT(11) NULL DEFAULT NULL,
    ADD COLUMN fecha_quito DATETIME NULL DEFAULT NULL,
    ADD KEY idx_asistencia_quito (id_usuario_quito),
    ADD CONSTRAINT fk_asistencia_quito FOREIGN KEY (id_usuario_quito) REFERENCES usuarios (id_usuario);

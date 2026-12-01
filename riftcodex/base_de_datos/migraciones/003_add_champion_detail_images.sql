ALTER TABLE campeones
    ADD COLUMN imagen_icono VARCHAR(500) NULL AFTER imagen,
    ADD COLUMN imagen_fondo VARCHAR(500) NULL AFTER imagen_icono;

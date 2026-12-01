CREATE TABLE IF NOT EXISTS champion_ability_effects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    habilidad_id INT NOT NULL,
    tipo VARCHAR(40) NOT NULL,
    categoria VARCHAR(12) NOT NULL,
    aplicacion VARCHAR(20) NOT NULL,
    es_condicional TINYINT(1) NOT NULL DEFAULT 0,
    condicion VARCHAR(255) NULL,
    dificultad TINYINT UNSIGNED NOT NULL DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ability_effects_habilidad (habilidad_id),
    INDEX idx_ability_effects_tipo (tipo),
    CONSTRAINT fk_ability_effects_habilidad
        FOREIGN KEY (habilidad_id) REFERENCES champion_abilities(id)
        ON DELETE CASCADE
);

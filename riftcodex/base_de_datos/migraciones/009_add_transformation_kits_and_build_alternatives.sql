CREATE TABLE IF NOT EXISTS champion_ability_kits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campeon_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    habilidades_json LONGTEXT NOT NULL,
    orden INT NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ability_kits_campeon (campeon_id),
    CONSTRAINT fk_ability_kits_campeon
        FOREIGN KEY (campeon_id) REFERENCES campeones(id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS champion_build_item_alternatives (
    id INT AUTO_INCREMENT PRIMARY KEY,
    build_id INT NOT NULL,
    item_id INT NOT NULL,
    orden INT NOT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_build_alternative_item (build_id, orden, item_id),
    INDEX idx_build_alternatives_build (build_id),
    INDEX idx_build_alternatives_item (item_id),
    CONSTRAINT fk_build_alternatives_build
        FOREIGN KEY (build_id) REFERENCES champion_builds(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_build_alternatives_item
        FOREIGN KEY (item_id) REFERENCES items(id)
        ON DELETE CASCADE
);

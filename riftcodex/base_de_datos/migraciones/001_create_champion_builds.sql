CREATE TABLE IF NOT EXISTS schema_migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    migration VARCHAR(255) NOT NULL UNIQUE,
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS champion_builds (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campeon_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol VARCHAR(50) NULL,
    descripcion TEXT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_champion_builds_campeon (campeon_id),
    CONSTRAINT fk_champion_builds_campeon
        FOREIGN KEY (campeon_id) REFERENCES campeones(id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS champion_build_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    build_id INT NOT NULL,
    item_id INT NOT NULL,
    orden INT NOT NULL,
    INDEX idx_champion_build_items_build (build_id),
    INDEX idx_champion_build_items_item (item_id),
    CONSTRAINT fk_champion_build_items_build
        FOREIGN KEY (build_id) REFERENCES champion_builds(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_champion_build_items_item
        FOREIGN KEY (item_id) REFERENCES items(id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS champion_traits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campeon_id INT NOT NULL,
    engage TINYINT UNSIGNED NOT NULL DEFAULT 0,
    poke TINYINT UNSIGNED NOT NULL DEFAULT 0,
    frontline TINYINT UNSIGNED NOT NULL DEFAULT 0,
    curacion TINYINT UNSIGNED NOT NULL DEFAULT 0,
    dano_fisico TINYINT UNSIGNED NOT NULL DEFAULT 0,
    dano_magico TINYINT UNSIGNED NOT NULL DEFAULT 0,
    escalado TINYINT UNSIGNED NOT NULL DEFAULT 0,
    control TINYINT UNSIGNED NOT NULL DEFAULT 0,
    revisado TINYINT(1) NOT NULL DEFAULT 0,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_champion_traits_campeon (campeon_id),
    CONSTRAINT fk_champion_traits_campeon
        FOREIGN KEY (campeon_id) REFERENCES campeones(id)
        ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS champion_abilities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campeon_id INT NOT NULL,
    slot VARCHAR(12) NOT NULL,
    nombre VARCHAR(100) NULL,
    control_objetivo TINYINT(1) NOT NULL DEFAULT 0,
    control_area TINYINT(1) NOT NULL DEFAULT 0,
    control_suave TINYINT(1) NOT NULL DEFAULT 0,
    movilidad TINYINT UNSIGNED NOT NULL DEFAULT 0,
    antimovilidad TINYINT(1) NOT NULL DEFAULT 0,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_champion_abilities_slot (campeon_id, slot),
    INDEX idx_champion_abilities_campeon (campeon_id),
    CONSTRAINT fk_champion_abilities_campeon
        FOREIGN KEY (campeon_id) REFERENCES campeones(id)
        ON DELETE CASCADE
);

INSERT INTO champion_traits (campeon_id)
SELECT c.id
FROM campeones c
WHERE NOT EXISTS (
    SELECT 1 FROM champion_traits ct WHERE ct.campeon_id = c.id
);

INSERT INTO champion_abilities (campeon_id, slot)
SELECT c.id, 'q' FROM campeones c
WHERE NOT EXISTS (SELECT 1 FROM champion_abilities ca WHERE ca.campeon_id = c.id AND ca.slot = 'q');

INSERT INTO champion_abilities (campeon_id, slot)
SELECT c.id, 'w' FROM campeones c
WHERE NOT EXISTS (SELECT 1 FROM champion_abilities ca WHERE ca.campeon_id = c.id AND ca.slot = 'w');

INSERT INTO champion_abilities (campeon_id, slot)
SELECT c.id, 'e' FROM campeones c
WHERE NOT EXISTS (SELECT 1 FROM champion_abilities ca WHERE ca.campeon_id = c.id AND ca.slot = 'e');

INSERT INTO champion_abilities (campeon_id, slot)
SELECT c.id, 'r' FROM campeones c
WHERE NOT EXISTS (SELECT 1 FROM champion_abilities ca WHERE ca.campeon_id = c.id AND ca.slot = 'r');

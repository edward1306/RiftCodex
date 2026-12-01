CREATE TABLE IF NOT EXISTS configuracion_sitio (
    clave VARCHAR(100) PRIMARY KEY,
    valor TEXT NULL,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sugerencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    mensaje TEXT NOT NULL,
    respuesta_admin TEXT NULL,
    respuesta_leida TINYINT(1) NOT NULL DEFAULT 0,
    respondida_por INT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    respondida_en TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_sugerencias_user_id (user_id),
    INDEX idx_sugerencias_creado_en (creado_en),
    INDEX idx_sugerencias_pending (user_id, respuesta_leida, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sugerencias_bloqueos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bloqueado_hasta DATETIME NULL,
    motivo VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_sugerencias_bloqueos_user_id (user_id),
    INDEX idx_sugerencias_bloqueos_hasta (bloqueado_hasta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE campeones ADD COLUMN actualizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'campeones' AND COLUMN_NAME = 'actualizado_en'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE usuarios ADD COLUMN rol VARCHAR(20) NOT NULL DEFAULT ''user''',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'rol'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE sugerencias ADD COLUMN respuesta_leida TINYINT(1) NOT NULL DEFAULT 0 AFTER respuesta_admin',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sugerencias' AND COLUMN_NAME = 'respuesta_leida'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE sugerencias ADD INDEX idx_sugerencias_pending (user_id, respuesta_leida, creado_en)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sugerencias' AND INDEX_NAME = 'idx_sugerencias_pending'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE campeon_counters ADD INDEX idx_counters_campeon_counter (campeon_id, counter_id)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'campeon_counters' AND INDEX_NAME = 'idx_counters_campeon_counter'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE campeon_fuertes ADD INDEX idx_fuertes_campeon_fuerte (campeon_id, fuerte_id)',
        'SELECT 1'
    )
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'campeon_fuertes' AND INDEX_NAME = 'idx_fuertes_campeon_fuerte'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

UPDATE items
SET imagen = 'assets/logo.webp'
WHERE imagen = 'assets/logo.png';

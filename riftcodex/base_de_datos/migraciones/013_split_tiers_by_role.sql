-- Reanudable: el gestor conserva cambios DDL aun cuando una ejecucion falle.
SET @tier_add_rol_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE meta_tierlist ADD COLUMN rol VARCHAR(10) NULL AFTER campeon_id',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meta_tierlist' AND COLUMN_NAME = 'rol'
);
PREPARE tier_statement FROM @tier_add_rol_sql;
EXECUTE tier_statement;
DEALLOCATE PREPARE tier_statement;

-- Completar solamente las filas heredadas que todavia no tienen posicion.
UPDATE meta_tierlist m
INNER JOIN campeones c ON c.id = m.campeon_id
SET m.rol = SUBSTRING_INDEX(REPLACE(LOWER(c.rol), ' ', ''), ',', 1)
WHERE m.rol IS NULL OR m.rol = '';

-- Limpiar duplicados de intentos interrumpidos antes de crear la clave unica.
DELETE duplicate_row FROM meta_tierlist original_row
INNER JOIN meta_tierlist duplicate_row
    ON duplicate_row.campeon_id = original_row.campeon_id
   AND duplicate_row.rol = original_row.rol
   AND duplicate_row.id > original_row.id;

SET @tier_require_rol_sql = (
    SELECT IF(IS_NULLABLE = 'YES',
        'ALTER TABLE meta_tierlist MODIFY rol VARCHAR(10) NOT NULL',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meta_tierlist' AND COLUMN_NAME = 'rol'
);
PREPARE tier_statement FROM @tier_require_rol_sql;
EXECUTE tier_statement;
DEALLOCATE PREPARE tier_statement;

SET @tier_unique_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE meta_tierlist ADD UNIQUE KEY uq_meta_tier_campeon_rol (campeon_id, rol)',
        'SELECT 1')
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meta_tierlist'
      AND INDEX_NAME = 'uq_meta_tier_campeon_rol'
);
PREPARE tier_statement FROM @tier_unique_sql;
EXECUTE tier_statement;
DEALLOCATE PREPARE tier_statement;

-- La clave unica permite completar las posiciones con INSERT IGNORE sin tablas temporales.
-- Se toma como base la posicion principal de la ficha, conservando las otras ya editadas.
INSERT IGNORE INTO meta_tierlist (campeon_id, tier, rol)
SELECT m.campeon_id, m.tier, r.rol
FROM meta_tierlist m
INNER JOIN campeones c ON c.id = m.campeon_id
INNER JOIN (
    SELECT 'top' AS rol UNION ALL SELECT 'jungla' UNION ALL SELECT 'mid'
    UNION ALL SELECT 'adc' UNION ALL SELECT 'support'
) r ON FIND_IN_SET(r.rol, REPLACE(LOWER(c.rol), ' ', '')) > 0
WHERE m.rol = SUBSTRING_INDEX(REPLACE(LOWER(c.rol), ' ', ''), ',', 1);

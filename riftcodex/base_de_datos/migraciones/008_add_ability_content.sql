SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE champion_abilities ADD COLUMN imagen VARCHAR(500) NULL AFTER nombre',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'champion_abilities'
      AND COLUMN_NAME = 'imagen'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @migration_sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE champion_abilities ADD COLUMN descripcion TEXT NULL AFTER imagen',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'champion_abilities'
      AND COLUMN_NAME = 'descripcion'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

INSERT INTO champion_abilities (campeon_id, slot)
SELECT c.id, 'p'
FROM campeones c
WHERE NOT EXISTS (
    SELECT 1
    FROM champion_abilities ca
    WHERE ca.campeon_id = c.id
      AND ca.slot = 'p'
);


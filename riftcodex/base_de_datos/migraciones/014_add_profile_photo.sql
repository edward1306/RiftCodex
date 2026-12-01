-- Reanudable si el ALTER termina antes de que el gestor registre la migracion.
SET @profile_photo_sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE usuarios ADD COLUMN foto_perfil MEDIUMBLOB NULL',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios' AND COLUMN_NAME = 'foto_perfil'
);
PREPARE profile_photo_statement FROM @profile_photo_sql;
EXECUTE profile_photo_statement;
DEALLOCATE PREPARE profile_photo_statement;

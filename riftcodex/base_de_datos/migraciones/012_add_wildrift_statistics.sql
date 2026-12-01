CREATE TABLE IF NOT EXISTS wildrift_stats_cache (
    cache_key VARCHAR(32) PRIMARY KEY,
    payload MEDIUMTEXT NULL,
    source_date DATETIME NULL,
    etag VARCHAR(512) NULL,
    last_modified VARCHAR(255) NULL,
    fetched_at DATETIME NULL,
    last_checked_at DATETIME NULL,
    last_attempt_at DATETIME NULL,
    next_refresh_at DATETIME NULL,
    last_error TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS champion_external_ids (
    campeon_id INT NOT NULL PRIMARY KEY,
    external_id VARCHAR(64) NULL,
    riot_key VARCHAR(20) NULL,
    hero_id VARCHAR(20) NULL,
    mapping_source VARCHAR(12) NOT NULL DEFAULT 'auto',
    UNIQUE KEY uq_champion_stats_external_id (external_id),
    CONSTRAINT fk_champion_external_ids_champion FOREIGN KEY (campeon_id) REFERENCES campeones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS item_category_assignments (
    item_id INT NOT NULL,
    categoria VARCHAR(24) NOT NULL,
    PRIMARY KEY (item_id, categoria),
    CONSTRAINT fk_item_category_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO item_category_assignments (item_id, categoria)
SELECT id, categoria FROM items
WHERE categoria IN ('peleadores', 'asesinos', 'tiradores', 'magicos', 'defensivos', 'soporte', 'botas');

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
require dirname(__DIR__) . '/conexion.php';
require dirname(__DIR__) . '/servicios/gestor_migraciones.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$originalDatabase = $conn->query('SELECT DATABASE() AS name')->fetch_assoc()['name'];
$database = 'riftcodex_tiers_qa_' . bin2hex(random_bytes(4));
$created = false;

function tier_qa_check($condition, $label) {
    if (!$condition) throw new RuntimeException($label);
    echo 'PASS ' . $label . PHP_EOL;
}
function tier_qa_rows($conn) {
    $rows = [];
    foreach ($conn->query('SELECT campeon_id, rol, tier FROM meta_tierlist ORDER BY campeon_id, rol') as $row) {
        $rows[$row['campeon_id'] . ':' . $row['rol']] = $row['tier'];
    }
    return $rows;
}

try {
    $conn->query('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4');
    $created = true;
    $conn->select_db($database);
    $conn->query('CREATE TABLE campeones (id INT PRIMARY KEY, nombre VARCHAR(100), rol VARCHAR(100)) ENGINE=InnoDB');
    $conn->query("INSERT INTO campeones VALUES (1, 'Akali', 'top,mid'), (2, 'Corki', 'mid,adc')");
    $oldSchema = "CREATE TABLE meta_tierlist (id INT AUTO_INCREMENT PRIMARY KEY, campeon_id INT NOT NULL, tier ENUM('S+','S','A','B','C') NOT NULL, INDEX(campeon_id)) ENGINE=InnoDB";
    $conn->query($oldSchema);
    $conn->query("INSERT INTO meta_tierlist(campeon_id,tier) VALUES (1,'A'),(2,'S')");
    $file = dirname(__DIR__) . '/base_de_datos/migraciones/013_split_tiers_by_role.sql';
    tier_qa_check(!preg_match('/\b(?:CREATE|DROP)\s+TEMPORARY\b/i', file_get_contents($file)), 'no requiere permiso CREATE TEMPORARY TABLE');

    run_sql_file($conn, $file);
    tier_qa_check(tier_qa_rows($conn) === ['1:mid' => 'A', '1:top' => 'A', '2:adc' => 'S', '2:mid' => 'S'], 'migra los tiers anteriores a cada linea');
    $conn->query("UPDATE meta_tierlist SET tier='S+' WHERE campeon_id=1 AND rol='top'");
    $conn->query("INSERT INTO meta_tierlist(campeon_id,tier,rol) VALUES (1,'B','support')");
    run_sql_file($conn, $file);
    $rows = tier_qa_rows($conn);
    tier_qa_check(count($rows) === 5 && $rows['1:top'] === 'S+' && $rows['1:mid'] === 'A' && $rows['1:support'] === 'B', 'repetir la migracion conserva tiers independientes y picks fuera de rol');

    $conn->query('DROP TABLE meta_tierlist');
    $conn->query($oldSchema);
    $conn->query('ALTER TABLE meta_tierlist ADD COLUMN rol VARCHAR(10) NULL AFTER campeon_id');
    $conn->query("INSERT INTO meta_tierlist(campeon_id,tier,rol) VALUES (1,'A','top'),(1,'A','top'),(2,'S',NULL)");
    run_sql_file($conn, $file);
    tier_qa_check(tier_qa_rows($conn) === ['1:mid' => 'A', '1:top' => 'A', '2:adc' => 'S', '2:mid' => 'S'], 'reanuda tras columna creada y limpia duplicados parciales');
    $index = $conn->query("SELECT COUNT(*) n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='meta_tierlist' AND INDEX_NAME='uq_meta_tier_campeon_rol'")->fetch_assoc();
    tier_qa_check((int) $index['n'] === 2, 'crea la clave unica campeon-linea');
} finally {
    $conn->select_db($originalDatabase);
    if ($created) $conn->query('DROP DATABASE `' . $database . '`');
}

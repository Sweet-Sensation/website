<?php
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$pdo = $db->connect();

$sqlFile = __DIR__ . '/../certificate_feature_schema.sql';
if (!file_exists($sqlFile)) {
    die("SQL file NOT found at $sqlFile\n");
}

$sql = file_get_contents($sqlFile);
echo "Executing SQL from $sqlFile...\n";

try {
    $pdo->exec($sql);
    echo "Successfully updated database schema.\n";
    
    // Check if tables are now present
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Updated tables list: " . implode(", ", $tables) . "\n";
} catch (PDOException $e) {
    die("Error executing SQL: " . $e->getMessage() . "\n");
}

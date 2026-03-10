<?php
// User: Upload this to public_html/db_check.php and visit it in your browser.
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

try {
    $db = new Database();
    $pdo = $db->connect();
    echo "<h1>Database Connection: OK</h1>";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<h3>Tables found:</h3><ul>";
    foreach ($tables as $t) { echo "<li>$t</li>"; }
    echo "</ul>";

    if (!in_array('certificates', $tables) || !in_array('lesson_completions', $tables)) {
        echo "<p style='color:red'><b>ERROR: Missing required tables!</b> Please run the SQL script I provided.</p>";
    } else {
        echo "<p style='color:green'>Required tables are present.</p>";
        
        $count = $pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();
        echo "<p>Total certificates generated: $count</p>";
        
        if (isset($_GET['code'])) {
            $code = $_GET['code'];
            $stmt = $pdo->prepare("SELECT * FROM certificates WHERE certificate_code = ?");
            $stmt->execute([$code]);
            $cert = $stmt->fetch();
            if ($cert) {
                echo "<p style='color:green'>Certificate code '$code' FOUND.</p>";
                echo "<pre>" . print_r($cert, true) . "</pre>";
            } else {
                echo "<p style='color:red'>Certificate code '$code' NOT FOUND.</p>";
            }
        }
    }
} catch (Exception $e) {
    echo "<h1>Error:</h1><pre>" . $e->getMessage() . "</pre>";
}

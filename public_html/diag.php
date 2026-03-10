<?php
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$pdo = $db->connect();

echo "All courses:\n";
$courses = $pdo->query("SELECT id, title FROM courses")->fetchAll();
foreach ($courses as $c) {
    echo "ID: {$c['id']}, Title: {$c['title']}\n";
}

echo "\nAll users:\n";
$users = $pdo->query("SELECT id, name, email FROM users")->fetchAll();
foreach ($users as $u) {
    echo "ID: {$u['id']}, Name: {$u['name']}, Email: {$u['email']}\n";
}

echo "\nAll lessons count: " . $pdo->query("SELECT COUNT(*) FROM lessons")->fetchColumn() . "\n";

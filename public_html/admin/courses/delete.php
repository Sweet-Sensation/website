<?php
require_once __DIR__ . '/../../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

// Auth check
if (!$auth->isLoggedIn() || $auth->getCurrentUser()['role'] !== 'admin') {
    header('Location: ../../login.php');
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = intval($_POST['id'] ?? 0);

if (!$id) {
    header('Location: index.php?error=invalid');
    exit;
}

$conn = $db->connect();

// Verify the course exists
$stmt = $conn->prepare("SELECT id, title FROM courses WHERE id = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    header('Location: index.php?error=notfound');
    exit;
}

try {
    // Delete related data first (lessons, enrollments)
    $conn->prepare("DELETE FROM lessons WHERE course_id = ?")->execute([$id]);
    $conn->prepare("DELETE FROM enrollments WHERE course_id = ?")->execute([$id]);

    // Delete the course
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);

    header('Location: index.php?success=deleted');
    exit;
} catch (Exception $e) {
    header('Location: index.php?error=failed');
    exit;
}

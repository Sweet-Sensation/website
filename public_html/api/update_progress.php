<?php
require_once __DIR__ . '/../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../private/');
$dotenv->load();

// Start session
Auth::initSession();

$db = new Database();
$auth = new Auth($db);

header('Content-Type: application/json');

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = $auth->getCurrentUser();
$userId = $user['id'];

// Get POST data
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$courseId = $input['course_id'] ?? null;
$lessonId = $input['lesson_id'] ?? null;
$progressSeconds = $input['progress_seconds'] ?? null;

if (!$courseId || !$lessonId || $progressSeconds === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

try {
    $pdo = $db->connect();

    // Verify Enrollment or Preview Status
    $enrollStmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
    $enrollStmt->execute([$userId, $courseId]);
    $isEnrolled = $enrollStmt->rowCount() > 0;

    $lessonStmt = $pdo->prepare("SELECT * FROM lessons WHERE id = ? AND course_id = ?");
    $lessonStmt->execute([$lessonId, $courseId]);
    $lesson = $lessonStmt->fetch(PDO::FETCH_ASSOC);

    if (!$lesson) {
        http_response_code(404);
        echo json_encode(['error' => 'Lesson not found']);
        exit;
    }

    if (!$isEnrolled && !$lesson['is_preview']) {
        http_response_code(403);
        echo json_encode(['error' => 'You do not have access to this lesson']);
        exit;
    }

    // Insert or update progress
    $stmt = $pdo->prepare("
        INSERT INTO video_progress (user_id, course_id, lesson_id, progress_seconds) 
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE progress_seconds = VALUES(progress_seconds)
    ");
    $stmt->execute([$userId, $courseId, $lessonId, floatval($progressSeconds)]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    error_log("Update Progress Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'An internal server error occurred']);
}

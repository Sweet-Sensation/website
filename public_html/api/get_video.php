<?php
require_once __DIR__ . '/../../private/vendor/autoload.php';
use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../private/');
$dotenv->load();

// Start session
\App\Auth::initSession();

header('Content-Type: application/json');

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = $auth->getCurrentUser();
$userId = $user['id'];
$courseId = $_GET['course_id'] ?? null;
$lessonId = $_GET['lesson_id'] ?? null;

if (!$courseId || !$lessonId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

$pdo = $db->connect();

// 1. Check Enrollment
$enrollStmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$enrollStmt->execute([$userId, $courseId]);
$isEnrolled = $enrollStmt->rowCount() > 0;

// 2. Get Lesson
$lessonStmt = $pdo->prepare("SELECT is_preview, video_id FROM lessons WHERE id = ? AND course_id = ?");
$lessonStmt->execute([$lessonId, $courseId]);
$lesson = $lessonStmt->fetch(PDO::FETCH_ASSOC);

if (!$lesson) {
    http_response_code(404);
    echo json_encode(['error' => 'Lesson not found']);
    exit;
}

// 3. Access Control
if (!$isEnrolled && !$lesson['is_preview']) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit;
}

// Return Video ID (Base64 encoded for slight obfuscation in transit, though trivial to decode)
echo json_encode(['video_id' => base64_encode($lesson['video_id'])]);

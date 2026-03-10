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

if (!$courseId || !$lessonId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing course_id or lesson_id']);
    exit;
}

try {
    $pdo = $db->connect();

    // 1. Verify Enrollment or Preview Status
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
        echo json_encode(['error' => 'You do not have access to complete this lesson']);
        exit;
    }

    // 2. Mark lesson as complete
    $completeStmt = $pdo->prepare("
        INSERT IGNORE INTO lesson_completions (user_id, lesson_id, course_id) 
        VALUES (?, ?, ?)
    ");
    $completeStmt->execute([$userId, $lessonId, $courseId]);

    // 3. Check total progress
    $totalLessonsStmt = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE course_id = ?");
    $totalLessonsStmt->execute([$courseId]);
    $totalLessons = (int)$totalLessonsStmt->fetchColumn();

    $completedLessonsStmt = $pdo->prepare("SELECT COUNT(*) FROM lesson_completions WHERE user_id = ? AND course_id = ?");
    $completedLessonsStmt->execute([$userId, $courseId]);
    $completedLessons = (int)$completedLessonsStmt->fetchColumn();

    $progressPct = ($totalLessons > 0) ? round(($completedLessons / $totalLessons) * 100) : 0;
    
    $certificateGenerated = false;
    $certificateCode = null;

    // 4. Generate certificate if completed and enrolled
    if ((int)$progressPct === 100 && $isEnrolled) {
        // Check if certificate already exists
        $certCheckStmt = $pdo->prepare("SELECT * FROM certificates WHERE user_id = ? AND course_id = ?");
        $certCheckStmt->execute([$userId, $courseId]);
        $existingCert = $certCheckStmt->fetch(PDO::FETCH_ASSOC);

        if (!$existingCert) {
            // Generate unique code (e.g., CRT-8a4b29c)
            $code = 'CRT-' . substr(md5(uniqid($userId . $courseId, true)), 0, 8);
            
            $certInsertStmt = $pdo->prepare("
                INSERT INTO certificates (user_id, course_id, certificate_code)
                VALUES (?, ?, ?)
            ");
            $certInsertStmt->execute([$userId, $courseId, $code]);
            
            $certificateGenerated = true;
            $certificateCode = $code;
        } else {
            $certificateCode = $existingCert['certificate_code'];
        }
    }

    echo json_encode([
        'success' => true,
        'progress_percentage' => $progressPct,
        'completed_lessons' => $completedLessons,
        'total_lessons' => $totalLessons,
        'certificate_generated' => $certificateGenerated,
        'certificate_code' => $certificateCode
    ]);

} catch (PDOException $e) {
    error_log("Complete Lesson Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'An internal server error occurred']);
}

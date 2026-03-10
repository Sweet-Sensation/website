<?php
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

// Start session
\App\Auth::initSession();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$user = $auth->getCurrentUser();
$userId = $user['id'];

// Get Course ID
$courseId = $_GET['id'] ?? null;

if (!$courseId) {
    header("Location: dashboard.php");
    exit;
}

$pdo = $db->connect();

// 1. Check Enrollment
$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->execute([$userId, $courseId]);
$isEnrolled = $stmt->rowCount() > 0;

// 2. Get Course Details
$courseStmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$courseStmt->execute([$courseId]);
$course = $courseStmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    die("Course not found");
}

// 3. Get Lessons
$lessonStmt = $pdo->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_num ASC");
$lessonStmt->execute([$courseId]);
$lessons = $lessonStmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Determine Current Lesson
$currentLessonId = $_GET['lesson_id'] ?? ($lessons[0]['id'] ?? null);
$currentLesson = null;
if ($currentLessonId) {
    foreach ($lessons as $l) {
        if ($l['id'] == $currentLessonId) {
            $currentLesson = $l;
            break;
        }
    }
}

// 4.5 Get Course Video Progress
$savedVideoTime = 0;
if ($currentLesson && $isEnrolled) {
    $progressStmt = $pdo->prepare("SELECT progress_seconds FROM video_progress WHERE user_id = ? AND lesson_id = ?");
    $progressStmt->execute([$userId, $currentLesson['id']]);
    $savedVideoTime = (float)$progressStmt->fetchColumn() ?: 0;
}

// Find prev/next
$currentIndex = $currentLesson ? array_search($currentLesson, $lessons) : -1;
$prevLesson = ($currentIndex > 0) ? $lessons[$currentIndex - 1] : null;
$nextLesson = isset($lessons[$currentIndex + 1]) ? $lessons[$currentIndex + 1] : null;
$isNextUnlock = $nextLesson && ($isEnrolled || $nextLesson['is_preview']);

// Access Control
if (!$isEnrolled && (!$currentLesson || !$currentLesson['is_preview'])) {
    header("Location: course.php?id=" . $courseId);
    exit;
}

$pageTitle = $course['title'] . ' - Watch';

// 4. Fetch Course Features (What's Included)
$courseFeatures = [];
try {
    $featStmt = $pdo->prepare("SELECT * FROM course_features WHERE course_id = ? ORDER BY sort_order ASC");
    $featStmt->execute([$courseId]);
    $courseFeatures = $featStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 5. Fetch Instructor Profile for Support
try {
    $instrStmt = $pdo->query("SELECT * FROM instructor_profile LIMIT 1");
    $instructor = $instrStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $instructor = null;
}

$extraHead = '
<link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
<style>
    /* ============================================
       WATCH PAGE – MOBILE-FIRST DESIGN SYSTEM
    ============================================ */

    /* --- Fonts --- */
    @import url("https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=Inter:wght@400;500;600&display=swap");

    /* --- Un-stick the global nav on this page --- */
    nav.fixed { position: relative !important; }

    /* --- Variables --- */
    :root {
        --tc: #c05a41;
        --tc-dark: #a24b37;
        --cream: #fdfaf1;
        --bark: #4a3b34;
        --wheat: #e8d8c3;
        --watch-bg: #0e0b09;
        --sidebar-bg: #1a1410;
        --sidebar-border: rgba(232,216,195,0.10);
        --header-h: 64px;
    }

    /* --- Reset for watch page --- */
    body { overflow-x: hidden; }

    /* ============================================
       LAYOUT SHELL
    ============================================ */
    .watch-shell {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        background: var(--watch-bg);
    }

    /* On desktop: side-by-side */
    @media (min-width: 1024px) {
        .watch-shell {
            flex-direction: row;
        }
    }

    /* ============================================
       VIDEO PANEL (left/top)
    ============================================ */
    .video-panel {
        flex: none;
        display: flex;
        flex-direction: column;
        background: var(--watch-bg);
        min-width: 0;
    }
    @media (min-width: 1024px) {
        .video-panel { flex: 1; }
    }

    /* ---- Video Wrapper ---- */
    .video-wrapper {
        position: relative;
        width: 100%;
        aspect-ratio: 16/9;
        background: #000;
        overflow: hidden;
        z-index: 30;
    }

    /* Sticky video on mobile scroll */
    @media (max-width: 1023px) {
        .video-wrapper {
            position: sticky;
            top: 0;
            z-index: 30;
        }
    }

    /* ---- Plyr Overrides ---- */
    .plyr__video-embed iframe {
        top: -50%;
        height: 200%;
        pointer-events: none;
    }
    .plyr {
        height: 100%;
        width: 100%;
    }
    #player-container {
        position: absolute;
        inset: 0;
        background: #000;
    }

    /* ============================================
       BRANDING OVERLAYS (show when paused)
    ============================================ */
    .privacy-mask-top {
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 80px;
        background: linear-gradient(to bottom, rgba(14,11,9,0.95) 0%, rgba(14,11,9,0.7) 50%, transparent 100%);
        z-index: 5;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.4s ease;
        display: flex;
        align-items: center;
        padding: 0 24px;
        justify-content: space-between;
    }
    .privacy-mask-bottom {
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 120px;
        background: linear-gradient(to top, rgba(14,11,9,0.95) 0%, rgba(14,11,9,0.7) 40%, transparent 100%);
        z-index: 5;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.4s ease;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        padding-bottom: 20px;
    }
    .pause-center-content {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        z-index: 6;
        opacity: 0;
        pointer-events: none;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        transform: scale(1.1);
        text-align: center;
        padding: 20px;
        background: rgba(14, 11, 9, 0.2);
        backdrop-filter: blur(2px);
    }
    .plyr--paused .privacy-mask-top,
    .plyr--paused .privacy-mask-bottom,
    .plyr--paused .pause-center-content { opacity: 1; pointer-events: none; }
    .plyr--paused .pause-center-content { transform: scale(1); }

    .pause-status {
        background: var(--tc);
        color: #fff;
        font-family: "Inter", sans-serif;
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.2em;
        padding: 4px 12px;
        border-radius: 4px;
        margin-bottom: 16px;
        box-shadow: 0 4px 12px rgba(192,90,65,0.3);
    }
    .pause-lesson-title {
        font-family: "Playfair Display", serif;
        font-size: clamp(1.2rem, 5vw, 2.2rem);
        color: #fff;
        margin-bottom: 8px;
        text-shadow: 0 2px 10px rgba(0,0,0,0.5);
    }
    .pause-course-title {
        font-family: "Inter", sans-serif;
        font-size: clamp(0.7rem, 2vw, 0.9rem);
        color: rgba(255,255,255,0.7);
        margin-bottom: 24px;
        text-transform: uppercase;
        letter-spacing: 0.1em;
    }
    .pause-resume-hint {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #fff;
        font-family: "Inter", sans-serif;
        font-size: 13px;
        font-weight: 500;
        background: rgba(255,255,255,0.1);
        padding: 10px 20px;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.1);
    }
    .pause-resume-hint i { font-size: 18px; color: var(--tc); }

    .brand-logo-area { display: flex; align-items: center; gap: 10px; }
    .brand-icon {
        width: 30px; height: 30px;
        background: linear-gradient(135deg, #e8734a, #c0392b);
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 14px;
        box-shadow: 0 0 10px rgba(232,115,74,0.5);
        flex-shrink: 0;
    }
    .brand-text-wrap { display: flex; flex-direction: column; line-height: 1.1; }
    .brand-name {
        font-family: "Playfair Display", serif;
        font-weight: 700; font-size: 13px;
        color: #fff; letter-spacing: 0.02em;
    }
    .brand-name span { color: #e8734a; }
    .brand-tagline {
        font-family: "Inter", sans-serif;
        font-size: 8px; color: rgba(255,255,255,0.45);
        letter-spacing: 0.12em; text-transform: uppercase;
    }
    .brand-badge {
        font-family: "Inter", sans-serif;
        font-size: 8px; color: rgba(232,115,74,0.8);
        border: 1px solid rgba(232,115,74,0.3);
        padding: 2px 7px; border-radius: 20px;
        letter-spacing: 0.1em; text-transform: uppercase;
        background: rgba(232,115,74,0.06);
    }
    .watermark-text {
        font-family: "Playfair Display", serif;
        font-size: 10px; color: rgba(255,255,255,0.35);
        letter-spacing: 0.25em; text-transform: uppercase;
        user-select: none; pointer-events: none;
        text-shadow: 0 0 16px rgba(232,115,74,0.3);
    }

    /* Removed click-layer CSS */

    /* ---- Loader ---- */
    .video-loader {
        position: absolute; inset: 0;
        display: flex; align-items: center; justify-content: center;
        z-index: 10; background: #000;
    }
    .loader-spinner {
        width: 44px; height: 44px;
        border: 3px solid rgba(255,255,255,0.12);
        border-top-color: var(--tc);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ---- End Overlay ---- */
    .video-end-overlay {
        position: absolute; inset: 0;
        background: rgba(14,11,9,0.96);
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        z-index: 20;
        opacity: 0; pointer-events: none;
        transition: opacity 0.3s;
    }
    .video-end-overlay.visible { opacity: 1; pointer-events: auto; }
    .end-title {
        font-family: "Playfair Display", serif;
        font-size: clamp(1.15rem, 4vw, 1.6rem);
        color: #fff; margin-bottom: 1.5rem; text-align: center;
        padding: 0 1rem;
    }
    .end-actions { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }
    .btn-end {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 10px 22px; border-radius: 999px;
        font-family: "Inter", sans-serif; font-size: 14px;
        font-weight: 600; cursor: pointer; transition: all 0.2s;
        text-decoration: none;
    }
    .btn-end-outline {
        border: 1px solid rgba(255,255,255,0.25);
        color: #fff; background: transparent;
    }
    .btn-end-outline:hover { background: rgba(255,255,255,0.08); }
    .btn-end-primary {
        background: var(--tc); color: #fff; border: none;
        box-shadow: 0 4px 20px rgba(192,90,65,0.4);
    }
    .btn-end-primary:hover { background: var(--tc-dark); }
    .btn-end-amber {
        background: #e09a2b; color: #fff; border: none;
        box-shadow: 0 4px 18px rgba(224,154,43,0.35);
    }
    .btn-end-amber:hover { background: #c8871e; }

    /* ============================================
       LESSON INFO BAR (below video on mobile)
    ============================================ */
    .lesson-info-bar {
        padding: 20px 20px 16px;
        background: var(--watch-bg);
    }
    @media (min-width: 1024px) {
        .lesson-info-bar { padding: 32px 36px 20px; }
    }

    .lesson-number {
        font-family: "Inter", sans-serif;
        font-size: 11px; font-weight: 700;
        color: var(--tc); letter-spacing: 0.14em;
        text-transform: uppercase; margin-bottom: 8px;
    }
    .lesson-title {
        font-family: "Playfair Display", serif;
        font-size: clamp(1.4rem, 5vw, 2rem);
        font-weight: 700; color: #fff;
        line-height: 1.25; margin: 0;
    }

    /* ============================================
       PREV / NEXT NAVIGATION BAR
    ============================================ */
    .lesson-nav-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 14px 16px;
        background: rgba(255,255,255,0.03);
        border-top: 1px solid var(--sidebar-border);
        border-bottom: 1px solid var(--sidebar-border);
    }
    @media (min-width: 1024px) {
        .lesson-nav-bar { padding: 16px 36px; }
    }

    .nav-btn {
        display: inline-flex; align-items: center; gap: 6px;
        font-family: "Inter", sans-serif; font-size: 13px;
        font-weight: 500; color: rgba(255,255,255,0.55);
        text-decoration: none; padding: 8px 14px;
        border-radius: 8px; border: 1px solid transparent;
        transition: all 0.2s; line-height: 1;
        background: transparent;
    }
    .nav-btn:hover { color: #fff; background: rgba(255,255,255,0.06); }
    .nav-btn-next {
        background: var(--tc);
        color: #fff !important;
        border-color: transparent;
        box-shadow: 0 3px 14px rgba(192,90,65,0.35);
    }
    .nav-btn-next:hover { background: var(--tc-dark); }
    .nav-btn-buy {
        background: #e09a2b; color: #fff !important;
        border-color: transparent;
        box-shadow: 0 3px 14px rgba(224,154,43,0.3);
    }
    .nav-btn-buy:hover { background: #c8871e; }
    .nav-btn-finish {
        background: #5f7a5f; color: #fff !important;
        border-color: transparent;
    }
    .nav-btn-finish:hover { background: #4e664e; }
    .nav-btn-placeholder { opacity: 0; pointer-events: none; width: 90px; }

    /* ============================================
       LESSON DRAWER
    ============================================ */
    .lesson-drawer {
        overflow-y: auto;
        flex: 1;
    }

    /* ============================================
       SIDEBAR
    ============================================ */
    .lesson-sidebar {
        background: var(--sidebar-bg);
        display: flex;
        flex-direction: column;
        order: 2; /* On mobile: below the video panel */
        z-index: 40;
        flex: 1;
    }
    @media (min-width: 1024px) {
        .lesson-sidebar {
            width: 320px;
            flex-shrink: 0;
            height: 100vh;
            position: sticky;
            top: 0;
            overflow: hidden;
            border-left: 1px solid var(--sidebar-border);
            flex: none;
        }
    }

    /* Sidebar header (desktop) */
    .sidebar-header {
        padding: 20px;
        border-bottom: 1px solid var(--sidebar-border);
        flex-shrink: 0;
    }
    @media (max-width: 1023px) { .sidebar-header { display: none; } }

    .sidebar-course-title {
        font-family: "Playfair Display", serif;
        font-size: 16px; font-weight: 700;
        color: #fff; line-height: 1.3; margin: 0 0 4px;
    }
    .sidebar-lesson-count {
        font-family: "Inter", sans-serif;
        font-size: 12px; color: rgba(255,255,255,0.4);
    }

    /* ============================================
       LESSON LIST ITEMS
    ============================================ */
    .lesson-list { list-style: none; margin: 0; padding: 0; }

    .lesson-item a, .lesson-item-locked {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--sidebar-border);
        text-decoration: none;
        transition: background 0.15s;
        cursor: pointer;
        position: relative;
    }
    @media (min-width: 1024px) {
        .lesson-item a, .lesson-item-locked { padding: 13px 20px; }
    }
    .lesson-item a:hover { background: rgba(255,255,255,0.05); }
    .lesson-item-locked { opacity: 0.5; cursor: default; }

    .lesson-item-active a {
        background: rgba(192,90,65,0.12);
        border-left: 3px solid var(--tc);
    }
    .lesson-item-active a:hover { background: rgba(192,90,65,0.16); }

    /* Number badge */
    .lesson-num {
        width: 26px; height: 26px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-family: "Inter", sans-serif;
        font-size: 11px; font-weight: 600;
        flex-shrink: 0;
        background: rgba(255,255,255,0.06);
        color: rgba(255,255,255,0.4);
    }
    .lesson-item-active .lesson-num {
        background: var(--tc);
        color: #fff;
    }

    /* Title */
    .lesson-item-title {
        flex: 1; min-width: 0;
        font-family: "Inter", sans-serif;
        font-size: 13px; font-weight: 500;
        color: rgba(255,255,255,0.65);
        white-space: nowrap; overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.4;
    }
    .lesson-item-active .lesson-item-title {
        color: #fff; font-weight: 600;
    }

    /* Badges */
    .badge-free {
        font-family: "Inter", sans-serif;
        font-size: 9px; font-weight: 700;
        color: var(--tc); border: 1px solid var(--tc);
        padding: 2px 6px; border-radius: 4px;
        flex-shrink: 0; letter-spacing: 0.05em;
        text-transform: uppercase;
    }
    .badge-lock {
        font-size: 16px !important;
        color: rgba(255,255,255,0.25);
        flex-shrink: 0;
    }
    .badge-playing {
        display: flex; align-items: center; gap: 2px;
        flex-shrink: 0;
    }
    .badge-playing span {
        display: block; width: 2px;
        background: var(--tc);
        border-radius: 2px;
        animation: eq-bar 0.8s ease-in-out infinite alternate;
    }
    .badge-playing span:nth-child(1) { height: 8px; animation-delay: 0s; }
    .badge-playing span:nth-child(2) { height: 12px; animation-delay: 0.2s; }
    .badge-playing span:nth-child(3) { height: 6px; animation-delay: 0.4s; }
    @keyframes eq-bar { to { opacity: 0.3; transform: scaleY(0.4); } }

    /* ============================================
       MOBILE BOTTOM STRIP
    ============================================ */
    /* (already handled by drawer-toggle-btn above) */

    /* ============================================
       RESPONSIVE HEADER HEIGHT OVERRIDE
    ============================================ */
    @media (max-width: 767px) {
        :root { --header-h: 60px; }
    }

    /* ============================================
       UTILITY – scrollbar dark theme for sidebar
    ============================================ */
    .lesson-drawer::-webkit-scrollbar { width: 4px; }
    .lesson-drawer::-webkit-scrollbar-track { background: transparent; }
    .lesson-drawer::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.12); border-radius: 4px; }

    /* ============================================
       PROGRESS BAR (top of page)
    ============================================ */
    .course-progress-bar {
        width: 100%;
        height: 2px;
        background: rgba(255,255,255,0.06);
        position: relative;
    }
    .course-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--tc), #e8734a);
        transition: width 0.5s ease;
    }


</style>
';

include 'header.php';

// Fetch user's completed lessons for this course
$completedLessons = [];
$userCertificateCode = null;
if ($isEnrolled) {
    $completedStmt = $pdo->prepare("SELECT lesson_id FROM lesson_completions WHERE user_id = ? AND course_id = ?");
    $completedStmt->execute([$userId, $courseId]);
    $completedLessons = $completedStmt->fetchAll(PDO::FETCH_COLUMN);

    $certCheckStmt = $pdo->prepare("SELECT certificate_code FROM certificates WHERE user_id = ? AND course_id = ?");
    $certCheckStmt->execute([$userId, $courseId]);
    $userCertificateCode = $certCheckStmt->fetchColumn();

    // Fallback: If 100% complete but no certificate record exists yet, create it now.
    // This handles cases where the API trigger might have been missed or failed.
    if (!$userCertificateCode && count($completedLessons) === count($lessons) && count($lessons) > 0) {
        $userCertificateCode = 'CRT-' . substr(md5(uniqid($userId . $courseId, true)), 0, 8);
        $stmt = $pdo->prepare("INSERT IGNORE INTO certificates (user_id, course_id, certificate_code) VALUES (?, ?, ?)");
        $stmt->execute([$userId, $courseId, $userCertificateCode]);
        
        // Final check to get the actual code in case of race condition / INSERT IGNORE
        $certCheckStmt->execute([$userId, $courseId]);
        $userCertificateCode = $certCheckStmt->fetchColumn();
    }
}

// Compute progress % based on DB
$totalLessons = count($lessons);
$progressPct = ($totalLessons > 0)
    ? round((count($completedLessons) / $totalLessons) * 100)
    : 0;
?>

<div class="watch-shell">

    <!-- ====================================================
         VIDEO PANEL (left on desktop, top on mobile)
    ==================================================== -->
    <main class="video-panel">

        <!-- Progress bar -->
        <div class="course-progress-bar">
            <div class="course-progress-fill" style="width:<?= $progressPct ?>%"></div>
        </div>

        <?php if ($currentLesson): ?>

        <!-- Video Wrapper -->
        <div class="video-wrapper">
            <div id="player-container">
                <!-- Loader -->
                <div class="video-loader" id="video-loader">
                    <div class="loader-spinner"></div>
                </div>

                <!-- Plyr target -->
                <div id="player"></div>

                <!-- Branding overlays -->
                <div class="privacy-mask-top">
                    <div class="brand-logo-area">
                        <div class="brand-icon">🎂</div>
                        <div class="brand-text-wrap">
                            <div class="brand-name">Sweet<span>Sensation</span></div>
                            <div class="brand-tagline">Learn · Bake · Create</div>
                        </div>
                    </div>
                    <div class="brand-badge">Premium Course</div>
                </div>
                <div class="privacy-mask-bottom">
                    <div class="watermark-text">sweetsensation.in &nbsp;·&nbsp; all rights reserved</div>
                </div>

                <!-- Pause Central Content -->
                <div class="pause-center-content">
                    <div class="pause-status">Video Paused</div>
                    <h2 class="pause-lesson-title"><?= htmlspecialchars($currentLesson['title']) ?></h2>
                    <div class="pause-course-title"><?= htmlspecialchars($course['title']) ?></div>
                    <div class="pause-resume-hint">
                        <span class="material-icons-round" style="color:var(--tc)">play_circle</span>
                        Click anywhere to resume
                    </div>
                </div>

                <!-- End Overlay -->
                <div id="end-overlay" class="video-end-overlay">
                    <div class="end-title">🎉 Lesson Completed!</div>
                    <div class="end-actions">
                        <button id="btn-replay" class="btn-end btn-end-outline">
                            <span class="material-icons-round" style="font-size:18px">replay</span>
                            Replay
                        </button>
                        <div id="end-overlay-next-action" style="display:inline-flex; gap:12px;">
                            <?php if ($nextLesson): ?>
                                <?php if ($isNextUnlock): ?>
                                <a href="watch.php?id=<?= $courseId ?>&lesson_id=<?= $nextLesson['id'] ?>"
                                   class="btn-end btn-end-primary">
                                    Next Lesson
                                    <span class="material-icons-round" style="font-size:18px">arrow_forward</span>
                                </a>
                                <?php else: ?>
                                <a href="course.php?id=<?= $courseId ?>" class="btn-end btn-end-amber">
                                    <span class="material-icons-round" style="font-size:18px">shopping_cart</span>
                                    Buy this Course
                                </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if (!empty($userCertificateCode)): ?>
                                <a href="certificate.php?code=<?= htmlspecialchars($userCertificateCode) ?>" class="btn-end btn-end-amber" target="_blank">
                                    <span class="material-icons-round" style="font-size:18px">workspace_premium</span>
                                    View Certificate
                                </a>
                                <?php endif; ?>
                            <a href="dashboard.php" class="btn-end btn-end-primary">
                                <span class="material-icons-round" style="font-size:18px">check_circle</span>
                                Back to Dashboard
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div><!-- /video-wrapper -->

        <!-- Plyr + logic -->
        <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
        <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const courseId = <?= json_encode($courseId) ?>;
            const lessonId = <?= json_encode($currentLesson['id']) ?>;
            const loader   = document.getElementById('video-loader');
            
                    // Expose the server-rendered certificate code and saved video time to JS
                    let knownCertificateCode = <?= json_encode($userCertificateCode) ?>;
                    const dbSavedTime = <?= json_encode($savedVideoTime) ?>;

                    try {
                        const response = await fetch(`api/get_video.php?course_id=${courseId}&lesson_id=${lessonId}`);
                        if (!response.ok) throw new Error(await response.text() || 'Failed to load video');

                        let data;
                        try { data = await response.json(); } catch(e) { throw new Error('Invalid server response'); }
                        if (!data.video_id) throw new Error('No video ID returned');

                        const videoId = atob(data.video_id);
                        const playerEl = document.getElementById('player');
                        if (playerEl) {
                            const embedDiv = document.createElement('div');
                            embedDiv.setAttribute('id', 'player');
                            embedDiv.setAttribute('data-plyr-provider', 'youtube');
                            embedDiv.setAttribute('data-plyr-embed-id', videoId);
                            playerEl.replaceWith(embedDiv);

                            const player = new Plyr(embedDiv, {
                                controls: ['play-large','play','progress','current-time','mute','volume','captions','settings','pip','airplay','fullscreen'],
                                youtube: { noCookie:true, rel:0, showinfo:0, iv_load_policy:3, modestbranding:1, controls:0, disablekb:1, fs:0 }
                            });

                            player.on('ready', () => {
                                if (loader) loader.style.display = 'none';

                                if (dbSavedTime > 0) {
                                    player.currentTime = parseFloat(dbSavedTime);
                                }

                                let lastTimeUpdate = 0;
                                player.on('timeupdate', () => {
                                    if (!player.ended && player.currentTime > 0) {
                                        const now = Date.now();
                                        // Send progress update to API every 5 seconds to prevent rate limiting
                                        if (now - lastTimeUpdate > 5000) {
                                            lastTimeUpdate = now;
                                            fetch('api/update_progress.php', {
                                                method: 'POST',
                                                headers: {'Content-Type': 'application/json'},
                                                body: JSON.stringify({
                                                    course_id: courseId,
                                                    lesson_id: lessonId,
                                                    progress_seconds: player.currentTime
                                                })
                                            }).catch(err => console.error('Error saving progress:', err));
                                        }
                                    }
                                });

                        document.getElementById('btn-replay')?.addEventListener('click', () => {
                            player.restart(); player.play();
                        });

                        // Move overlays into Plyr container (fullscreen support)
                        const pc = player.elements.container;
                        if (pc) {
                            ['privacy-mask-top','privacy-mask-bottom','pause-center-content'].forEach(cls => {
                                const el = document.querySelector('.' + cls);
                                if (el) {
                                    pc.appendChild(el);
                                    // Add click listener to resume video
                                    el.style.pointerEvents = 'auto'; // allow clicking the overlay
                                    el.addEventListener('click', (e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        player.play();
                                    });
                                }
                            });
                            ['end-overlay'].forEach(id => {
                                const el = document.getElementById(id);
                                if (el) pc.appendChild(el);
                            });
                        }

                        // Add keyboard shortcut for Space to play/pause
                        window.addEventListener('keydown', (e) => {
                            if (e.key === ' ' || e.code === 'Space') {
                                // Ignore if user is typing in an input or textarea
                                const activeTag = document.activeElement.tagName.toLowerCase();
                                if (activeTag === 'input' || activeTag === 'textarea' || document.activeElement.isContentEditable) {
                                    return;
                                }

                                e.preventDefault(); // Prevent page scroll
                                player.togglePlay();
                            }
                        });
                    });

                    player.on('play', () => {
                        ['privacy-mask-top','privacy-mask-bottom','pause-center-content'].forEach(cls => {
                            const el = document.querySelector('.' + cls);
                            if (el) { el.style.opacity='0'; el.style.pointerEvents='none'; }
                        });
                        document.getElementById('end-overlay')?.classList.remove('visible');
                    });
                    player.on('pause', () => {
                        ['privacy-mask-top','privacy-mask-bottom','pause-center-content'].forEach(cls => {
                            const el = document.querySelector('.' + cls);
                            if (el) { el.style.opacity='1'; el.style.pointerEvents='auto'; }
                        });
                    });
                    
                    let lessonCompleted = false;
                    player.on('ended', async () => {
                        // Reset progress in database to 0 upon completion
                        fetch('api/update_progress.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({
                                course_id: courseId,
                                lesson_id: lessonId,
                                progress_seconds: 0
                            })
                        }).catch(err => console.error('Error resting progress:', err));
                        
                        document.getElementById('end-overlay')?.classList.add('visible');
                        
                        if (!lessonCompleted) {
                            try {
                                const payload = {
                                    course_id: courseId,
                                    lesson_id: lessonId
                                };
                                const compRes = await fetch('api/complete_lesson.php', {
                                    method: 'POST',
                                    headers: {'Content-Type': 'application/json'},
                                    body: JSON.stringify(payload)
                                });
                                
                                if (compRes.ok) {
                                    const compData = await compRes.json();
                                    lessonCompleted = true;
                                    
                                    // Update progress bar
                                    const progressBar = document.querySelector('.course-progress-fill');
                                    if (progressBar) {
                                        progressBar.style.width = compData.progress_percentage + '%';
                                    }
                                    
                                    // Make completed lesson checked in sidebar
                                    const currentLessonLi = document.querySelector('.lesson-item-active .lesson-num');
                                    if (currentLessonLi) {
                                        currentLessonLi.innerHTML = '<span class="material-icons-round" style="font-size:14px">check</span>';
                                    }
                                    
                                    // Update our known certificate code
                                    if (compData.certificate_code) {
                                        knownCertificateCode = compData.certificate_code;
                                    }
                                    
                                    // Re-render the actions container to show the button if a code exists and this is the end of the course
                                    if (knownCertificateCode && compData.progress_percentage === 100) {
                                        const actionContainer = document.getElementById('end-overlay-next-action');
                                        if (actionContainer) {
                                            actionContainer.innerHTML = `
                                                <a href="certificate.php?code=${knownCertificateCode}" class="btn-end btn-end-amber" target="_blank">
                                                    <span class="material-icons-round" style="font-size:18px">workspace_premium</span>
                                                    View Certificate
                                                </a>
                                                <a href="dashboard.php" class="btn-end btn-end-primary">
                                                    <span class="material-icons-round" style="font-size:18px">check_circle</span>
                                                    Back to Dashboard
                                                </a>
                                            `;
                                        }
                                    }
                                }
                            } catch (error) {
                                console.error('Failed to mark lesson complete:', error);
                            }
                        }
                    });
                }
            } catch(err) {
                console.error(err);
                if (loader) loader.innerHTML = `
                    <div style="text-align:center">
                        <span class="material-icons-round" style="color:var(--tc);font-size:40px;display:block;margin-bottom:8px">error</span>
                        <p style="color:rgba(255,255,255,0.6);font-size:13px;font-family:Inter,sans-serif">${err.message}</p>
                    </div>`;
            }
        });
        </script>

        <!-- Lesson Title Bar -->
        <div class="lesson-info-bar">
            <div class="lesson-number">Lesson <?= $currentIndex + 1 ?> of <?= $totalLessons ?></div>
            <h1 class="lesson-title"><?= htmlspecialchars($currentLesson['title']) ?></h1>
        </div>

        <!-- Prev / Next Nav -->
        <div class="lesson-nav-bar">
            <!-- Prev -->
            <div>
                <?php if ($prevLesson): ?>
                <a href="watch.php?id=<?= $courseId ?>&lesson_id=<?= $prevLesson['id'] ?>" class="nav-btn">
                    <span class="material-icons-round" style="font-size:18px">arrow_back</span>
                    <span class="hidden sm:inline">Previous</span>
                </a>
                <?php else: ?>
                <span class="nav-btn nav-btn-placeholder"></span>
                <?php endif; ?>
            </div>

            <!-- Course title center -->
            <span style="font-family:'Playfair Display',serif;font-size:13px;color:rgba(255,255,255,0.3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;text-align:center"
                  class="hidden sm:inline">
                <?= htmlspecialchars($course['title']) ?>
            </span>

            <!-- Next -->
            <div>
                <?php if ($nextLesson): ?>
                    <?php if ($isNextUnlock): ?>
                    <a href="watch.php?id=<?= $courseId ?>&lesson_id=<?= $nextLesson['id'] ?>" class="nav-btn nav-btn-next">
                        <span class="hidden sm:inline">Next</span>
                        <span class="material-icons-round" style="font-size:18px">arrow_forward</span>
                    </a>
                    <?php else: ?>
                    <a href="course.php?id=<?= $courseId ?>" class="nav-btn nav-btn-buy">
                        <span class="material-icons-round" style="font-size:18px">shopping_cart</span>
                        <span class="hidden sm:inline">Buy Course</span>
                    </a>
                    <?php endif; ?>
                <?php else: ?>
                <a href="dashboard.php" class="nav-btn nav-btn-finish" onclick="fetch('api/complete_lesson.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({course_id: <?= $courseId ?>, lesson_id: <?= $currentLesson['id'] ?>})})">
                    <span class="material-icons-round" style="font-size:18px">check_circle</span>
                    <span class="hidden sm:inline">Finish</span>
                </a>
                <?php endif; ?>
            </div>
        </div>



        <?php else: ?>
        <!-- No Lessons State -->
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:60px 20px;text-align:center;">
            <span class="material-icons-round" style="font-size:60px;color:rgba(255,255,255,0.15);margin-bottom:16px">videocam_off</span>
            <p style="font-family:'Playfair Display',serif;font-size:1.2rem;color:rgba(255,255,255,0.4)">No lessons available yet.</p>
        </div>
        <?php endif; ?>

    </main><!-- /video-panel -->


    <!-- ====================================================
         LESSON SIDEBAR (desktop: right column, mobile: collapsible)
    ==================================================== -->
    <aside class="lesson-sidebar">

        <!-- Header – desktop only -->
        <div class="sidebar-header">
            <p class="sidebar-course-title"><?= htmlspecialchars($course['title']) ?></p>
            <p class="sidebar-lesson-count"><?= $totalLessons ?> lesson<?= $totalLessons !== 1 ? 's' : '' ?></p>
        </div>



        <!-- Lesson list (drawer on mobile, always-open on desktop) -->
        <div class="lesson-drawer" id="lesson-drawer" aria-hidden="true">
            <ul class="lesson-list">
                <?php foreach ($lessons as $index => $lesson): ?>
                <?php
                    $isUnlock = $isEnrolled || $lesson['is_preview'];
                    $isActive = $currentLesson && ($lesson['id'] == $currentLesson['id']);
                    $link = $isUnlock ? "watch.php?id={$courseId}&lesson_id={$lesson['id']}" : "course.php?id={$courseId}";
                    $itemClass = $isActive ? 'lesson-item lesson-item-active' : 'lesson-item';
                ?>
                <li class="<?= $itemClass ?>">
                    <?php if ($isUnlock): ?>
                    <a href="<?= $link ?>">
                        <span class="lesson-num">
                            <?php if (in_array($lesson['id'], $completedLessons)): ?>
                                <span class="material-icons-round" style="font-size:14px">check</span>
                            <?php else: ?>
                                <?= $index + 1 ?>
                            <?php endif; ?>
                        </span>
                        <span class="lesson-item-title"><?= htmlspecialchars($lesson['title']) ?></span>
                        <?php if ($isActive): ?>
                        <span class="badge-playing" aria-label="Now playing">
                            <span></span><span></span><span></span>
                        </span>
                        <?php elseif ($lesson['is_preview'] && !$isEnrolled): ?>
                        <span class="badge-free">Free</span>
                        <?php endif; ?>
                    </a>
                    <?php else: ?>
                    <div class="lesson-item-locked">
                        <span class="lesson-num"><?= $index + 1 ?></span>
                        <span class="lesson-item-title"><?= htmlspecialchars($lesson['title']) ?></span>
                        <span class="material-icons-round badge-lock">lock</span>
                    </div>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>

    </aside><!-- /lesson-sidebar -->

</div><!-- /watch-shell -->



<?php include 'footer.php'; ?>

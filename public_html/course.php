<?php 
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$auth = new \App\Auth($db);

// Fetch Course Logic BEFORE header
$course_id = $_GET['id'] ?? null;
$course = null;

if ($course_id) {
    $stmt = $db->connect()->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch Lessons
    $lessonStmt = $db->connect()->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_num ASC");
    $lessonStmt->execute([$course_id]);
    $lessons = $lessonStmt->fetchAll(PDO::FETCH_ASSOC);

    // Check Enrollment
    $isEnrolled = false;
    if ($auth->isLoggedIn()) {
        $user = $auth->getCurrentUser();
        $enrollStmt = $db->connect()->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
        $enrollStmt->execute([$user['id'], $course_id]);
        if ($enrollStmt->rowCount() > 0) {
            $isEnrolled = true;
        }
    }
}

if (!$course) {
    header("Location: courses.php");
    exit;
}

// Fetch Instructor Profile
$defaultPhoto = 'https://lh3.googleusercontent.com/aida-public/AB6AXuAIMCRo1LKjstPjVwISKccis4RZN1nkRFcqs-x80Nf_fj-ZH1xTxXVhXl737ViWV0b_kjIM7dg204r8wrNfpTcwKJb04Rag4fM5cKC7TitUv0wZy2ELhMayxlQLgJzHmuQA2mlQ-TvDC8_8QvPQjZ_VM9IKRn5esebmBaYWMWP4t2o728ASQZ5isvfBUwLW0yG2IS8CmXBgcpGcmK4LHlPCc-w_4lXWDKx8aMRNGqAUGfaGtpng2DQhjknBcsokxBjvQEkq--wc57lW';
try {
    $instrStmt = $db->connect()->query("SELECT * FROM instructor_profile LIMIT 1");
    $instructor = $instrStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $instructor = null;
}
$instrName    = $instructor['name']    ?? 'Priya Sharma';
$instrTitle   = $instructor['title']   ?? 'Master Baker & Founder';
$instrTagline = $instructor['tagline'] ?? "I can't wait to see what you create. Happy baking!";
$instrPhoto   = ($instructor && $instructor['photo']) ? '/' . $instructor['photo'] : $defaultPhoto;

// Fetch Course Features (What's Included)
$courseFeatures = [];
try {
    $featStmt = $db->connect()->prepare("SELECT * FROM course_features WHERE course_id = ? ORDER BY sort_order ASC");
    $featStmt->execute([$course_id]);
    $courseFeatures = $featStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Table may not exist yet — use defaults
    $courseFeatures = [];
}
// Default fallback only when no features have been added yet for this course
if (empty($courseFeatures)) {
    $courseFeatures = [
        ['icon' => 'videocam',      'label' => '12 HD Video Lessons'],
        ['icon' => 'menu_book',     'label' => 'Downloadable Recipe PDF'],
        ['icon' => 'verified',      'label' => 'Completion Certificate'],
        ['icon' => 'all_inclusive', 'label' => 'Lifetime Access'],
    ];
}

$pageTitle = $course['title'] . ' | Sweet Sensation';
$extraHead = <<<HTML
<style>
    /* ===== COURSE PAGE STYLES ===== */
    .course-hero {
        background: #ffffff;
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid #f0e8d8;
    }
    .course-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse at 80% 40%, rgba(192,90,65,0.06) 0%, transparent 70%);
        z-index: 0;
    }
    .hero-thumbnail {
        border-radius: 16px;
        box-shadow: 0 32px 80px rgba(0,0,0,0.45), 0 0 0 1px rgba(255,255,255,0.07);
        overflow: hidden;
        position: relative;
    }
    .hero-thumbnail::after {
        content: '';
        position: absolute;
        inset: 0;
        border-radius: 16px;
        box-shadow: inset 0 1px 0 rgba(255,255,255,0.15);
        pointer-events: none;
    }
    .badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(192,90,65,0.15);
        border: 1px solid rgba(192,90,65,0.35);
        color: #e8a090;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        padding: 5px 14px;
        border-radius: 100px;
    }
    .stat-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fdfaf1;
        border: 1px solid #e8d8c3;
        padding: 8px 14px;
        border-radius: 100px;
        font-size: 13px;
        color: rgba(74,59,52,0.85);
    }
    .stat-chip .material-icons-round { font-size: 16px; color: #c05a41; }
    .stat-chip strong { color: #4a3b34; }
    .price-badge {
        background: linear-gradient(135deg, rgba(192,90,65,0.12), rgba(192,90,65,0.04));
        border: 1px solid rgba(192,90,65,0.25);
        border-radius: 12px;
        padding: 6px 18px;
        display: inline-block;
    }
    .enroll-btn-hero {
        background: linear-gradient(135deg, #c05a41, #a84030);
        color: white;
        padding: 16px 36px;
        border-radius: 12px;
        font-family: 'Crimson Pro', serif;
        font-size: 20px;
        font-weight: 700;
        letter-spacing: 0.02em;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 8px 32px rgba(192,90,65,0.4), 0 2px 8px rgba(0,0,0,0.2);
        transition: all 0.25s ease;
        border: none;
        cursor: pointer;
    }
    .enroll-btn-hero:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 40px rgba(192,90,65,0.5), 0 4px 12px rgba(0,0,0,0.25);
        background: linear-gradient(135deg, #cc6249, #b44538);
    }
    .features-strip {
        background: #fff;
        border-bottom: 1px solid #f0e8d8;
    }
    .feature-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 18px 0;
        border-bottom: 1px solid #f0e8d8;
        color: #5a4840;
        font-size: 14px;
        font-weight: 500;
    }
    .feature-item:last-child { border-bottom: none; }
    .feature-item .material-icons-round { color: #c05a41; font-size: 22px; flex-shrink: 0; }
    @media (min-width: 640px) {
        .feature-item { border-bottom: none; border-right: 1px solid #f0e8d8; padding: 20px 24px; }
        .feature-item:last-child { border-right: none; }
    }
    .section-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #c05a41;
        margin-bottom: 8px;
        display: block;
    }
    .section-title {
        font-family: 'Crimson Pro', serif;
        font-size: clamp(26px, 5vw, 34px);
        font-weight: 700;
        color: #4a3b34;
        line-height: 1.2;
    }
    .divider-terracotta {
        width: 48px;
        height: 3px;
        background: #c05a41;
        border-radius: 2px;
        margin: 16px 0 24px;
    }
    .curriculum-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid rgba(232,216,195,0.6);
        transition: background 0.18s, transform 0.18s;
        gap: 12px;
        text-decoration: none;
        color: inherit;
    }
    .curriculum-item:last-child { border-bottom: none; }
    .curriculum-item.unlocked:hover {
        background: #fdf6ed;
        transform: translateX(3px);
    }
    .curriculum-item.locked { opacity: 0.62; }
    .curriculum-item .lesson-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .curriculum-item .lesson-icon.play { background: rgba(192,90,65,0.12); }
    .curriculum-item .lesson-icon.locked-icon { background: rgba(74,59,52,0.07); }
    .curriculum-item .lesson-icon .material-icons-round { font-size: 20px; }
    .curriculum-item .lesson-icon.play .material-icons-round { color: #c05a41; }
    .curriculum-item .lesson-icon.locked-icon .material-icons-round { color: rgba(74,59,52,0.4); }
    .free-tag {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #c05a41;
        background: rgba(192,90,65,0.1);
        border: 1px solid rgba(192,90,65,0.25);
        padding: 2px 8px;
        border-radius: 100px;
    }
    .lesson-num {
        font-family: 'Crimson Pro', serif;
        font-size: 12px;
        color: rgba(74,59,52,0.45);
        white-space: nowrap;
        flex-shrink: 0;
    }
    .includes-card {
        background: #fff;
        border: 1px solid #f0e8d8;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 4px 24px rgba(74,59,52,0.06);
    }
    .includes-row {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid #f7f0e4;
        font-size: 14px;
        color: #5a4840;
    }
    .includes-row:last-child { border-bottom: none; }
    .includes-row .icon-wrap {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(192,90,65,0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .includes-row .material-icons-round { color: #c05a41; font-size: 18px; }
    .instructor-card {
        background: linear-gradient(135deg, #fdfaf1 0%, #f5ede0 100%);
        border: 1px solid rgba(192,90,65,0.15);
        border-radius: 16px;
        padding: 28px;
        text-align: center;
        box-shadow: 0 4px 24px rgba(74,59,52,0.06);
    }
    .instructor-avatar {
        width: 88px;
        height: 88px;
        border-radius: 50%;
        object-fit: cover;
        margin: 0 auto 16px;
        border: 4px solid white;
        box-shadow: 0 8px 24px rgba(74,59,52,0.18);
    }
    .quote-mark {
        font-size: 48px;
        line-height: 1;
        color: rgba(192,90,65,0.2);
        font-family: Georgia, serif;
        margin-bottom: -8px;
        display: block;
    }
    /* Sticky CTA Bar */
    .sticky-cta {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 100;
        background: rgba(74,59,52,0.97);
        backdrop-filter: blur(12px);
        border-top: 1px solid rgba(255,255,255,0.08);
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        transform: translateY(100%);
        transition: transform 0.35s cubic-bezier(0.34,1.56,0.64,1);
        box-shadow: 0 -8px 32px rgba(0,0,0,0.25);
    }
    .sticky-cta.visible { transform: translateY(0); }
    .sticky-cta .price-text {
        font-family: 'Crimson Pro', serif;
        font-size: 26px;
        font-weight: 700;
        color: #e8d8c3;
    }
    .sticky-cta .course-name {
        font-size: 12px;
        color: rgba(232,216,195,0.55);
        font-weight: 500;
        letter-spacing: 0.04em;
        margin-top: 2px;
    }
    .sticky-enroll-btn {
        background: linear-gradient(135deg, #c05a41, #a84030);
        color: white;
        padding: 13px 28px;
        border-radius: 10px;
        font-family: 'Crimson Pro', serif;
        font-size: 17px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        flex-shrink: 0;
        box-shadow: 0 4px 16px rgba(192,90,65,0.4);
        transition: all 0.2s ease;
    }
    .sticky-enroll-btn:hover {
        background: linear-gradient(135deg, #cc6249, #b44538);
        transform: translateY(-1px);
    }
    /* Trust badges */
    .trust-badge {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: rgba(74,59,52,0.6);
        font-weight: 500;
    }
    .trust-badge .material-icons-round { font-size: 15px; color: #7c8c7c; }
    /* About section bullets */
    .about-bullet {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 12px;
        font-size: 15px;
        color: rgba(74,59,52,0.8);
    }
    .about-bullet .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #c05a41;
        flex-shrink: 0;
        margin-top: 7px;
    }
    /* Rating stars */
    .stars {
        display: inline-flex;
        gap: 2px;
    }
    .stars .material-icons-round { font-size: 16px; color: #f5a623; }
    /* Scroll padding for sticky nav */
    body { padding-bottom: 80px; }
    @media (min-width: 768px) { body { padding-bottom: 0; } }
</style>
HTML;
include 'header.php';
?>

<!-- ======================================================
     HERO SECTION — Mobile First
     ====================================================== -->
<section class="course-hero pt-24 pb-10 md:pt-32 md:pb-16">
    <div class="max-w-6xl mx-auto px-5 relative z-10">

        <!-- Mobile: Thumbnail first, then text -->
        <div class="flex flex-col-reverse md:flex-row md:items-center gap-8 md:gap-14">

            <!-- Left: Course Info -->
            <div class="flex-1 min-w-0">
                <span class="badge-pill mb-5 inline-flex">
                    <span class="material-icons-round" style="font-size:13px;">school</span>
                    Online Course
                </span>

                <h1 class="text-3xl sm:text-4xl md:text-5xl font-bold font-serif text-bark leading-tight mb-4">
                    <?= htmlspecialchars($course['title']) ?>
                </h1>

                <p class="text-base text-bark/60 font-light leading-relaxed mb-6 max-w-lg">
                    <?= htmlspecialchars($course['description']) ?>
                </p>

                <!-- Stats row -->
                <div class="flex flex-wrap gap-2 mb-7">
                    <span class="stat-chip">
                        <span class="material-icons-round">star</span>
                        <strong>4.9</strong>
                        <span style="color:rgba(74,59,52,0.45); font-size:12px;">(120+ reviews)</span>
                    </span>
                    <span class="stat-chip">
                        <span class="material-icons-round">schedule</span>
                        2.5 Hours
                    </span>
                    <span class="stat-chip">
                        <span class="material-icons-round">signal_cellular_alt</span>
                        Intermediate
                    </span>
                </div>

                <!-- Price + CTA -->
                <div class="flex flex-wrap items-center gap-4 mb-6">
                    <div class="price-badge">
                        <span class="font-serif font-bold text-3xl text-terracotta">₹<?= number_format($course['price'], 0) ?></span>
                    </div>
                    <?php if ($isEnrolled): ?>
                        <a href="watch.php?id=<?= $course['id'] ?>&lesson_id=<?= $lessons[0]['id'] ?? '' ?>"
                           class="enroll-btn-hero">
                            <span class="material-icons-round" style="font-size:20px;">play_circle</span>
                            Continue Learning
                        </a>
                    <?php else: ?>
                        <a href="cart.php?action=add&id=<?= $course['id'] ?>" class="enroll-btn-hero" id="hero-enroll-btn">
                            <span class="material-icons-round" style="font-size:20px;">shopping_bag</span>
                            Enroll Now
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Trust badges -->
                <div class="flex flex-wrap gap-5">
                    <div class="trust-badge">
                        <span class="material-icons-round">lock</span>Secure Checkout
                    </div>
                    <div class="trust-badge">
                        <span class="material-icons-round">all_inclusive</span>Lifetime Access
                    </div>
                    <div class="trust-badge">
                        <span class="material-icons-round">verified</span>Certificate Included
                    </div>
                </div>
            </div>

            <!-- Right: Thumbnail -->
            <div class="w-full md:w-[420px] flex-shrink-0">
                <div class="hero-thumbnail">
                    <img src="<?= htmlspecialchars($course['thumbnail']) ?>"
                         alt="<?= htmlspecialchars($course['title']) ?>"
                         class="w-full object-cover aspect-video md:aspect-auto md:h-72">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================
     FEATURES STRIP
     ====================================================== -->
<section class="features-strip">
    <div class="max-w-6xl mx-auto px-5">
        <div class="flex flex-col sm:flex-row sm:items-stretch">
            <?php foreach ($courseFeatures as $feat): ?>
            <div class="feature-item flex-1">
                <span class="material-icons-round"><?= htmlspecialchars($feat['icon']) ?></span>
                <span><?= htmlspecialchars($feat['label']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ======================================================
     MAIN CONTENT — About + Curriculum | Sidebar
     ====================================================== -->
<section class="py-14 md:py-20 bg-cream">
    <div class="max-w-6xl mx-auto px-5">
        <div class="flex flex-col lg:flex-row gap-12 lg:gap-16">

            <!-- ── Main Column ── -->
            <div class="flex-1 min-w-0 space-y-14">

                <!-- ABOUT THIS COURSE -->
                <div id="about-section">
                    <span class="section-label">Overview</span>
                    <h2 class="section-title">About This Course</h2>
                    <div class="divider-terracotta"></div>

                    <p class="text-bark/70 font-light leading-relaxed mb-6 text-[15px]">
                        Join us in this comprehensive masterclass where we break down the science and art of baking.
                        Whether you are a beginner or looking to refine your skills, this course offers in-depth
                        knowledge, troubleshooting guides, and professional techniques.
                    </p>

                    <div class="space-y-1">
                        <div class="about-bullet"><span class="dot"></span><span>Understanding ingredients and their roles</span></div>
                        <div class="about-bullet"><span class="dot"></span><span>Mixing methods and baking temperatures</span></div>
                        <div class="about-bullet"><span class="dot"></span><span>Decoration and finishing techniques</span></div>
                        <div class="about-bullet"><span class="dot"></span><span>Storage and shelf-life management</span></div>
                    </div>


                </div>

                <!-- COURSE CURRICULUM -->
                <div id="curriculum-section">
                    <span class="section-label">Lessons</span>
                    <h2 class="section-title">Course Curriculum</h2>
                    <div class="divider-terracotta"></div>

                    <div style="border: 1px solid #f0e8d8; border-radius: 16px; overflow: hidden; background: #fff; box-shadow: 0 4px 24px rgba(74,59,52,0.06);">
                        <?php if (empty($lessons)): ?>
                            <div class="p-8 text-center text-bark/50">No lessons added yet.</div>
                        <?php else: ?>
                            <?php foreach ($lessons as $lesson): ?>
                                <?php
                                    $isUnlock = $isEnrolled || $lesson['is_preview'];
                                    $icon = $isUnlock ? 'play_arrow' : 'lock';
                                    $iconWrapClass = $isUnlock ? 'play' : 'locked-icon';
                                    $rowClass = $isUnlock ? 'unlocked' : 'locked';
                                    $link = $isUnlock ? "watch.php?id={$course['id']}&lesson_id={$lesson['id']}" : 'javascript:void(0)';
                                ?>
                                <a href="<?= $link ?>" class="curriculum-item <?= $rowClass ?>">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="lesson-icon <?= $iconWrapClass ?>">
                                            <span class="material-icons-round"><?= $icon ?></span>
                                        </div>
                                        <div class="min-w-0">
                                            <h4 class="font-semibold text-bark text-[14px] truncate"><?= htmlspecialchars($lesson['title']) ?></h4>
                                            <?php if ($lesson['is_preview'] && !$isEnrolled): ?>
                                                <span class="free-tag">Free Preview</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <span class="lesson-num">Lesson <?= $lesson['order_num'] ?></span>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div><!-- /main column -->

            <!-- ── Sidebar (Desktop only) ── -->
            <div class="hidden lg:flex flex-col gap-6 w-72 flex-shrink-0">

                <!-- Enroll Card -->
                <div class="bg-white border border-wheat/60 rounded-2xl overflow-hidden shadow-sm"
                     style="box-shadow: 0 4px 32px rgba(74,59,52,0.09);">
                    <div style="background: linear-gradient(135deg,#4a3b34,#3a2d28); padding: 20px 24px;">
                        <div class="font-serif font-bold text-3xl text-terracotta">
                            ₹<?= number_format($course['price'], 0) ?>
                        </div>
                        <div class="text-wheat/55 text-xs mt-1">One-time payment · Lifetime access</div>
                    </div>
                    <div class="p-5">
                        <?php if ($isEnrolled): ?>
                            <a href="watch.php?id=<?= $course['id'] ?>&lesson_id=<?= $lessons[0]['id'] ?? '' ?>"
                               class="enroll-btn-hero w-full justify-center text-center block mb-4"
                               style="font-size:17px; padding:14px 20px; border-radius:10px;">
                                <span class="material-icons-round" style="font-size:18px;">play_circle</span>
                                Continue Learning
                            </a>
                        <?php else: ?>
                            <a href="cart.php?action=add&id=<?= $course['id'] ?>"
                               class="enroll-btn-hero w-full justify-center text-center block mb-4"
                               style="font-size:17px; padding:14px 20px; border-radius:10px;">
                                <span class="material-icons-round" style="font-size:18px;">shopping_bag</span>
                                Enroll Now
                            </a>
                        <?php endif; ?>
                        <div class="flex flex-col gap-2 mt-2">
                            <div class="trust-badge justify-center"><span class="material-icons-round">lock</span>Secure Checkout</div>
                            <div class="trust-badge justify-center"><span class="material-icons-round">replay</span>30-day money back guarantee</div>
                        </div>
                    </div>
                </div>



                <!-- Instructor Card -->
                <div class="instructor-card">
                    <img src="<?= htmlspecialchars($instrPhoto) ?>" alt="<?= htmlspecialchars($instrName) ?>"
                         class="instructor-avatar">
                    <span class="section-label" style="font-size:10px;">Your Instructor</span>
                    <h4 class="font-bold font-serif text-xl text-bark mb-1"><?= htmlspecialchars($instrName) ?></h4>
                    <p class="text-xs text-bark/55 mb-4" style="font-weight:500; letter-spacing:0.04em;">
                        <?= htmlspecialchars($instrTitle) ?>
                    </p>
                    <span class="quote-mark">"</span>
                    <p class="text-bark/75 text-sm italic leading-relaxed">
                        <?= htmlspecialchars($instrTagline) ?>
                    </p>
                </div>

            </div><!-- /sidebar -->

        </div><!-- /flex row -->
    </div>
</section>

<!-- ======================================================
     INSTRUCTOR SECTION — Mobile only (below curriculum)
     ====================================================== -->
<section class="lg:hidden py-10 bg-white border-t border-wheat/50">
    <div class="max-w-6xl mx-auto px-5">
        <span class="section-label">Meet Your Instructor</span>
        <div class="flex items-start gap-5 mt-3">
            <img src="<?= htmlspecialchars($instrPhoto) ?>" alt="<?= htmlspecialchars($instrName) ?>"
                 class="w-20 h-20 rounded-full object-cover border-4 border-white flex-shrink-0"
                 style="box-shadow: 0 6px 20px rgba(74,59,52,0.18);">
            <div>
                <h3 class="font-bold font-serif text-xl text-bark"><?= htmlspecialchars($instrName) ?></h3>
                <p class="text-xs text-bark/55 mb-3" style="font-weight:500;"><?= htmlspecialchars($instrTitle) ?></p>
                <p class="text-bark/70 text-sm italic leading-relaxed">"<?= htmlspecialchars($instrTagline) ?>"</p>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================
     STICKY CTA BAR — Mobile only
     ====================================================== -->
<div class="sticky-cta lg:hidden" id="sticky-cta">
    <div>
        <div class="price-text">₹<?= number_format($course['price'], 0) ?></div>
        <div class="course-name"><?= htmlspecialchars(mb_strimwidth($course['title'], 0, 28, '…')) ?></div>
    </div>
    <?php if ($isEnrolled): ?>
        <a href="watch.php?id=<?= $course['id'] ?>&lesson_id=<?= $lessons[0]['id'] ?? '' ?>"
           class="sticky-enroll-btn">
            Continue →
        </a>
    <?php else: ?>
        <a href="cart.php?action=add&id=<?= $course['id'] ?>" class="sticky-enroll-btn">
            Enroll Now →
        </a>
    <?php endif; ?>
</div>

<script>
(function() {
    var cta = document.getElementById('sticky-cta');
    var heroBtn = document.getElementById('hero-enroll-btn');
    if (!cta) return;

    function checkVisibility() {
        if (!heroBtn) { cta.classList.add('visible'); return; }
        var rect = heroBtn.getBoundingClientRect();
        // Show sticky bar only when the hero enroll button is scrolled out of view
        if (rect.bottom < 0 || rect.top > window.innerHeight) {
            cta.classList.add('visible');
        } else {
            cta.classList.remove('visible');
        }
    }
    window.addEventListener('scroll', checkVisibility, { passive: true });
    checkVisibility();
})();
</script>

<?php include 'footer.php'; ?>

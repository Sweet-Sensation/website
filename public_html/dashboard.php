<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Dashboard | Sweet Sensation</title>
    <link href="https://fonts.googleapis.com/css2?family=Crimson+Pro:ital,wght@0,400;0,600;0,700;1,400&amp;family=Public+Sans:wght@300;400;500;600&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "terracotta": "#c05a41",
                        "terracotta-dark": "#a24b37",
                        "cream": "#fdfaf1",
                        "sage": "#7c8c7c",
                        "wheat": "#e8d8c3",
                        "bark": "#4a3b34",
                    },
                    fontFamily: {
                        "serif": ["Crimson Pro", "serif"],
                        "sans": ["Public Sans", "sans-serif"]
                    }
                },
            },
        }
    </script>
    <style type="text/tailwindcss">
        body { @apply bg-cream text-bark font-sans; }
        h1, h2, h3, h4 { @apply font-serif; }
    </style>
</head>
<body class="selection:bg-terracotta selection:text-white flex flex-col min-h-screen">
    <nav class="fixed w-full z-50 bg-cream/90 backdrop-blur-md border-b border-wheat">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-2 cursor-pointer">
                    <span class="material-icons-round text-terracotta text-3xl">cookie</span>
                    <span class="font-serif font-bold text-2xl text-bark tracking-tight">Sweet<span class="text-terracotta italic">Sensation</span></span>
                </a>
                <div class="hidden md:flex items-center space-x-6">
                    <span class="text-sage text-sm font-semibold hidden md:inline-block">Welcome, <?= htmlspecialchars($user['name']) ?></span>
                    <a class="text-bark font-medium hover:text-terracotta transition-colors" href="logout.php">Logout</a>
                </div>
                <!-- Mobile button -->
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-btn" class="text-bark transition-colors hover:text-terracotta">
                        <span class="material-icons-round text-3xl">menu</span>
                    </button>
                </div>
            </div>
        </div>
        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden absolute top-20 left-0 w-full bg-cream border-b border-wheat shadow-lg animate-[fadeIn_0.3s_ease-out]">
            <div class="flex flex-col p-6 space-y-4 text-center">
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="index.php">Home</a>
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="courses.php">Courses</a>
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="about.php">About</a>
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="testimonials.php">Testimonials</a>
                
                <hr class="border-wheat border-dashed my-2">
                
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="dashboard.php">Dashboard</a>
                <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                    <a class="text-terracotta font-bold" href="admin/index.php">Admin Panel</a>
                <?php endif; ?>
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="cart.php">Cart</a>
                <a class="text-bark hover:text-terracotta transition-colors font-medium" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <main class="flex-grow pt-32 pb-12 px-6">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-end mb-12">
                <div>
                     <h1 class="text-4xl font-bold text-bark mb-4">My Dashboard</h1>
                     <p class="text-bark/70 text-lg">Continue where you left off.</p>
                </div>
            </div>


            <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
            <div class="bg-bark text-wheat p-6 rounded-xl mb-12 flex justify-between items-center shadow-lg">
                <div>
                    <h2 class="text-2xl font-bold font-serif mb-1">Admin Access</h2>
                    <p class="opacity-80">Manage courses, users, and orders.</p>
                </div>
                <a href="admin/index.php" class="bg-terracotta hover:bg-terracotta-dark text-white px-6 py-3 rounded-md font-bold transition-colors flex items-center gap-2">
                    <span class="material-icons-round">admin_panel_settings</span>
                    Go to Admin Panel
                </a>
            </div>
            <?php endif; ?>

            <div>
                <h2 class="text-2xl font-bold text-bark mb-6 border-b border-wheat pb-4">My Courses</h2>
                <?php
                // Fetch enrolled courses and any related certificates
                $stmt = $db->connect()->prepare("
                    SELECT c.*, e.enrolled_at, cert.certificate_code 
                    FROM courses c 
                    JOIN enrollments e ON c.id = e.course_id 
                    LEFT JOIN certificates cert ON cert.course_id = c.id AND cert.user_id = e.user_id
                    WHERE e.user_id = ? 
                    ORDER BY e.enrolled_at DESC
                ");
                $stmt->execute([$user['id']]);
                $myCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($myCourses) > 0):
                ?>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($myCourses as $course): ?>
                    <div class="group bg-white border border-wheat hover:border-terracotta/50 transition-all hover:shadow-lg rounded-sm overflow-hidden flex flex-col h-full">
                        <a href="watch.php?id=<?= $course['id'] ?>" class="block aspect-video overflow-hidden relative">
                            <img src="<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 bg-black/20 group-hover:bg-black/10 transition-colors flex items-center justify-center">
                                <span class="material-icons-round text-white text-5xl opacity-80 group-hover:opacity-100 group-hover:scale-110 transition-all drop-shadow-lg">play_circle_filled</span>
                            </div>
                        </a>
                        <div class="p-6 flex flex-col flex-grow">
                            <a href="watch.php?id=<?= $course['id'] ?>" class="block">
                                <h3 class="font-bold text-xl text-bark hover:text-terracotta transition-colors mb-2 line-clamp-1"><?= htmlspecialchars($course['title']) ?></h3>
                            </a>
                            <a href="watch.php?id=<?= $course['id'] ?>" class="flex items-center justify-between text-sm text-bark/60 mt-4 hover:text-terracotta transition-colors">
                                <span>Continue Learning</span>
                                <span class="material-icons-round">arrow_forward</span>
                            </a>
                            <?php if (!empty($course['certificate_code'])): ?>
                            <div class="mt-auto pt-4 border-t border-wheat/50 relative z-10">
                                <a href="certificate.php?code=<?= htmlspecialchars($course['certificate_code']) ?>" target="_blank" class="flex items-center justify-center gap-2 w-full py-2 px-4 rounded-md bg-[#e09a2b]/10 text-[#e09a2b] hover:bg-[#e09a2b]/20 hover:text-[#c8871e] font-semibold transition-colors border border-[#e09a2b]/30">
                                    <span class="material-icons-round text-sm">workspace_premium</span>
                                    View Certificate
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="bg-white border border-wheat rounded-xl p-12 text-center">
                    <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center mx-auto mb-4 text-terracotta">
                         <span class="material-icons-round text-3xl">sentiment_satisfied</span>
                    </div>
                    <h3 class="text-2xl font-bold text-bark mb-2">No courses yet</h3>
                    <p class="text-bark/60 mb-8 max-w-md mx-auto">You haven't enrolled in any courses yet. Explore our catalog to start learning.</p>
                    <a href="index.php#courses" class="inline-block bg-terracotta hover:bg-terracotta-dark text-white px-8 py-3 rounded-md font-bold transition-colors">
                        Browse Courses
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            const icon = btn ? btn.querySelector('span') : null;
            
            if(btn && menu && icon) {
                btn.addEventListener('click', function() {
                    const isHidden = menu.classList.toggle('hidden');
                    icon.textContent = isHidden ? 'menu' : 'close';
                });
            }
        });
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);
$isLoggedIn = $auth->isLoggedIn();
$user = $isLoggedIn ? $auth->getCurrentUser() : null;

$pageTitle = isset($pageTitle) ? $pageTitle : 'Sweet Sensation | Online Cake Making Academy';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <link href="https://fonts.googleapis.com" rel="preconnect" />
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect" />
    <link
        href="https://fonts.googleapis.com/css2?family=Crimson+Pro:ital,wght@0,400;0,600;0,700;1,400&amp;family=Public+Sans:wght@300;400;500;600&amp;display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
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
        :root {
            --primary: #c05a41;
            --cream-bg: #fdfaf1;
            --sage-accent: #7c8c7c;
        }
        body {
            @apply bg-cream text-bark font-sans;
        }
        h1, h2, h3, h4 {
            @apply font-serif;
        }
        .magazine-shadow {
            box-shadow: 20px 20px 60px #e3e0d9, -20px -20px 60px #ffffff;
        }
        .recipe-card {
            @apply border-b border-wheat last:border-0 md:border-b-0 md:border-r last:border-r-0 border-dashed;
        }
        .hero-overlay {
            background: linear-gradient(to right, rgba(74, 59, 52, 0.8) 0%, rgba(74, 59, 52, 0.4) 50%, rgba(74, 59, 52, 0) 100%);
        }
    </style>
    <?= isset($extraHead) ? $extraHead : '' ?>
</head>

<body class="selection:bg-terracotta selection:text-white">
    <nav class="fixed w-full z-50 bg-cream/90 backdrop-blur-md border-b border-wheat">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-2 cursor-pointer">
                    <span class="material-icons-round text-terracotta text-3xl">cookie</span>
                    <span class="font-serif font-bold text-2xl text-bark tracking-tight">Sweet<span
                            class="text-terracotta italic">Sensation</span></span>
                </a>
                <div class="hidden md:flex items-center space-x-10 text-sm uppercase tracking-widest font-semibold">
                    <a class="text-bark hover:text-terracotta transition-colors" href="index.php">Home</a>
                    <a class="text-bark hover:text-terracotta transition-colors" href="courses.php">Courses</a>
                    <a class="text-bark hover:text-terracotta transition-colors" href="about.php">About</a>
                    <a class="text-bark hover:text-terracotta transition-colors" href="testimonials.php">Testimonials</a>
                </div>
                <div class="hidden md:flex items-center space-x-6">
                    <?php if ($isLoggedIn): ?>
                         <a class="text-bark font-medium hover:text-terracotta transition-colors" href="dashboard.php">Dashboard</a>
                         <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                             <a class="text-terracotta font-bold hover:text-terracotta-dark transition-colors border border-terracotta px-3 py-1 rounded-full text-xs uppercase tracking-wider" href="admin/index.php">Admin Panel</a>
                         <?php endif; ?>
                         <div class="relative group">
                            <a class="text-bark font-medium hover:text-terracotta transition-colors flex items-center gap-1" href="cart.php">
                                <span class="material-icons-round">shopping_bag</span>
                                <?php if(isset($_SESSION['cart']) && count($_SESSION['cart']) > 0): ?>
                                    <span class="absolute -top-2 -right-2 bg-terracotta text-white text-[10px] w-4 h-4 flex items-center justify-center rounded-full"><?= count($_SESSION['cart']) ?></span>
                                <?php endif; ?>
                            </a>
                         </div>
                         <a class="text-bark font-medium hover:text-terracotta transition-colors" href="logout.php">Logout</a>
                    <?php else: ?>
                        <a class="text-bark font-medium hover:text-terracotta transition-colors" href="login.php">Login</a>
                        <a class="bg-terracotta hover:bg-terracotta-dark text-white px-7 py-3 rounded-sm font-serif text-lg transition-all"
                            href="register.php">
                            Join for Free
                        </a>
                    <?php endif; ?>
                </div>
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
                
                <?php if ($isLoggedIn): ?>
                    <a class="text-bark hover:text-terracotta transition-colors font-medium" href="dashboard.php">Dashboard</a>
                    <?php if (isset($user['role']) && $user['role'] === 'admin'): ?>
                        <a class="text-terracotta font-bold" href="admin/index.php">Admin Panel</a>
                    <?php endif; ?>
                    <a class="text-bark hover:text-terracotta transition-colors font-medium" href="cart.php">
                        Cart (<?= isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0 ?>)
                    </a>
                    <a class="text-bark hover:text-terracotta transition-colors font-medium" href="logout.php">Logout</a>
                <?php else: ?>
                    <div class="flex flex-col gap-3 mt-2">
                        <a class="text-bark hover:text-terracotta transition-colors font-medium" href="login.php">Login</a>
                        <a class="bg-terracotta hover:bg-terracotta-dark text-white px-6 py-3 rounded-sm font-serif transition-all w-full" 
                           href="register.php">Join for Free</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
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

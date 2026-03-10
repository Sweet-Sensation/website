<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phone = $_POST['phone'] ?? '';

    $result = $auth->register($name, $email, $password, $phone);
    if ($result['status']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>Register | Sweet Sensation</title>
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
                <div class="flex items-center space-x-6">
                    <a class="text-bark font-medium hover:text-terracotta transition-colors" href="login.php">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow flex items-center justify-center pt-24 pb-12 px-6">
        <div class="w-full max-w-md bg-white p-8 rounded-xl shadow-lg border border-wheat">
            <h1 class="text-3xl font-bold text-bark mb-2 text-center">Join the Academy</h1>
            <p class="text-center text-bark/60 mb-8">Start your sweet journey today</p>
            
            <?php if ($error): ?>
                <div class="bg-red-50 text-terracotta p-3 rounded mb-4 text-sm font-medium">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 text-sage p-3 rounded mb-4 text-sm font-medium">
                    <?= htmlspecialchars($success) ?> <a href="login.php" class="underline font-bold">Login now.</a>
                </div>
            <?php else: ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-bark/80 mb-1">Full Name</label>
                    <input type="text" name="name" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-bark/80 mb-1">Email Address</label>
                    <input type="email" name="email" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-bark/80 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                </div>
                <div>
                    <label class="block text-sm font-medium text-bark/80 mb-1">Phone (Optional)</label>
                    <input type="text" name="phone" class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                </div>
                <button type="submit" class="w-full bg-terracotta hover:bg-terracotta-dark text-white py-3 rounded-md font-bold transition-colors shadow-md mt-2">
                    Create Account
                </button>
            </form>
            <?php endif; ?>
            <p class="mt-6 text-center text-sm text-bark/60">
                Already have an account? <a href="login.php" class="text-terracotta font-bold hover:underline">Login here</a>
            </p>
        </div>
    </main>
</body>
</html>

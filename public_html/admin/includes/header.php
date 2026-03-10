<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?= isset($pageTitle) ? $pageTitle . ' | ' : '' ?>SS LMS Admin</title>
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
<body class="selection:bg-terracotta selection:text-white flex min-h-screen bg-cream">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        
        <!-- Top Bar -->
        <div class="h-20 bg-white border-b border-wheat/20 flex items-center justify-between px-8 sticky top-0 z-30">
            <h1 class="text-2xl font-bold text-bark"><?= isset($pageTitle) ? $pageTitle : 'Dashboard' ?></h1>
            
            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-bark"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin') ?></p>
                    <p class="text-xs text-bark/60">Administrator</p>
                </div>
                <div class="h-10 w-10 bg-terracotta/10 rounded-full flex items-center justify-center text-terracotta font-bold">
                    <?= strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)) ?>
                </div>
            </div>
        </div>

        <!-- Content Srcoll Area -->
        <div class="flex-1 overflow-auto p-8">

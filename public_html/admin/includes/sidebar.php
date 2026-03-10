<aside class="w-64 bg-bark text-white flex flex-col h-screen sticky top-0 border-r border-wheat/10">
    <div class="h-20 flex items-center px-6 border-b border-wheat/10">
        <a href="/admin/index.php" class="flex items-center gap-2 cursor-pointer group">
            <span class="material-icons-round text-terracotta text-3xl group-hover:scale-110 transition-transform">admin_panel_settings</span>
            <span class="font-serif font-bold text-xl tracking-tight">Admin<span class="text-terracotta italic">Panel</span></span>
        </a>
    </div>

    <nav class="flex-1 overflow-y-auto py-6 px-3 space-y-1">
        <?php
        $currentPage = basename($_SERVER['PHP_SELF']);
        $currentDir = basename(dirname($_SERVER['PHP_SELF']));
        
        $navItems = [
            [
                'title' => 'Dashboard',
                'icon' => 'dashboard',
                'href' => '/admin/index.php',
                'active' => $currentPage === 'index.php' && $currentDir === 'admin'
            ],
            [
                'title' => 'Courses',
                'icon' => 'school',
                'href' => '/admin/courses/index.php',
                'active' => $currentDir === 'courses'
            ],
            [
                'title' => 'Instructor',
                'icon' => 'person',
                'href' => '/admin/instructor/index.php',
                'active' => $currentDir === 'instructor'
            ],
            [
                'title' => 'Users',
                'icon' => 'people',
                'href' => '/admin/users/index.php',
                'active' => $currentDir === 'users'
            ],
            [
                'title' => 'Transactions',
                'icon' => 'receipt_long',
                'href' => '/admin/transactions.php',
                'active' => $currentPage === 'transactions.php'
            ],
            [
                'title' => 'Change Password',
                'icon' => 'password',
                'href' => '/admin/change_password.php',
                'active' => $currentPage === 'change_password.php'
            ]
        ];
        ?>

        <?php foreach ($navItems as $item): ?>
        <a href="<?= $item['href'] ?>" class="flex items-center gap-3 px-4 py-3 rounded-lg transition-colors <?= $item['active'] ? 'bg-terracotta text-white font-medium' : 'text-wheat/70 hover:bg-white/5 hover:text-white' ?>">
            <span class="material-icons-round text-[20px]"><?= $item['icon'] ?></span>
            <span><?= $item['title'] ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-wheat/10">
        <a href="/logout.php" class="flex items-center gap-3 px-4 py-3 rounded-lg text-wheat/70 hover:bg-red-500/10 hover:text-red-400 transition-colors">
            <span class="material-icons-round text-[20px]">logout</span>
            <span>Logout</span>
        </a>
    </div>
</aside>

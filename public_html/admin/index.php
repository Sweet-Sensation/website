<?php
require_once __DIR__ . '/../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$user = $auth->getCurrentUser();
if ($user['role'] !== 'admin') {
    die("Access Denied");
}

$conn = $db->connect();

// Fetch Stats
// 1. Total Revenue
$stmtRev = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE status='success'");
$totalRevenue = $stmtRev->fetchColumn() ?: 0;

// 2. Total Students
$stmtStudents = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'");
$totalStudents = $stmtStudents->fetchColumn();

// 3. Total Courses
$stmtCourses = $conn->query("SELECT COUNT(*) FROM courses");
$totalCourses = $stmtCourses->fetchColumn();

// 4. Active Enrollments
$stmtEnroll = $conn->query("SELECT COUNT(*) FROM enrollments");
$totalEnrollments = $stmtEnroll->fetchColumn();

// Recent Transactions
$stmtRecentTrans = $conn->query("
    SELECT t.*, u.name as user_name, c.title as course_title 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    JOIN courses c ON t.course_id = c.id 
    ORDER BY t.created_at DESC 
    LIMIT 5
");
$recentTransactions = $stmtRecentTrans->fetchAll();

// New Users
$stmtNewUsers = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$newUsers = $stmtNewUsers->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<!-- Stats Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Revenue -->
    <div class="bg-white p-6 rounded-xl border border-wheat/20 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-bark/60 text-sm font-medium uppercase tracking-wider">Total Revenue</p>
            <p class="text-3xl font-bold text-terracotta mt-1">₹<?= number_format($totalRevenue) ?></p>
        </div>
        <div class="h-12 w-12 rounded-full bg-green-100 flex items-center justify-center text-green-600">
            <span class="material-icons-round">payments</span>
        </div>
    </div>

    <!-- Students -->
    <div class="bg-white p-6 rounded-xl border border-wheat/20 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-bark/60 text-sm font-medium uppercase tracking-wider">Total Students</p>
            <p class="text-3xl font-bold text-bark mt-1"><?= number_format($totalStudents) ?></p>
        </div>
        <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">
            <span class="material-icons-round">people</span>
        </div>
    </div>

    <!-- Courses -->
    <div class="bg-white p-6 rounded-xl border border-wheat/20 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-bark/60 text-sm font-medium uppercase tracking-wider">Active Courses</p>
            <p class="text-3xl font-bold text-bark mt-1"><?= number_format($totalCourses) ?></p>
        </div>
        <div class="h-12 w-12 rounded-full bg-orange-100 flex items-center justify-center text-orange-600">
            <span class="material-icons-round">school</span>
        </div>
    </div>

    <!-- Enrollments -->
    <div class="bg-white p-6 rounded-xl border border-wheat/20 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-bark/60 text-sm font-medium uppercase tracking-wider">Enrollments</p>
            <p class="text-3xl font-bold text-bark mt-1"><?= number_format($totalEnrollments) ?></p>
        </div>
        <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center text-purple-600">
            <span class="material-icons-round">class</span>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Recent Transactions -->
    <div class="bg-white rounded-xl border border-wheat/20 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-wheat/10 flex justify-between items-center">
            <h3 class="font-bold text-lg text-bark">Recent Transactions</h3>
            <a href="transactions.php" class="text-terracotta text-sm font-medium hover:underline">View All</a>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="bg-wheat/10 text-bark/60">
                <tr>
                    <th class="p-4 font-serif">User</th>
                    <th class="p-4 font-serif">Course</th>
                    <th class="p-4 font-serif text-right">Amount</th>
                    <th class="p-4 font-serif text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wheat/10">
                <?php foreach ($recentTransactions as $t): ?>
                <tr>
                    <td class="p-4 font-medium text-bark"><?= htmlspecialchars($t['user_name']) ?></td>
                    <td class="p-4 text-bark/80 truncate max-w-[150px]"><?= htmlspecialchars($t['course_title']) ?></td>
                    <td class="p-4 text-right font-bold text-bark">₹<?= number_format($t['amount']) ?></td>
                    <td class="p-4 text-center">
                        <span class="px-2 py-1 rounded text-xs font-bold <?= $t['status'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                            <?= ucfirst($t['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($recentTransactions)): ?>
                    <tr><td colspan="4" class="p-6 text-center text-bark/50">No recent transactions.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- New Users -->
    <div class="bg-white rounded-xl border border-wheat/20 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-wheat/10 flex justify-between items-center">
            <h3 class="font-bold text-lg text-bark">Newest Members</h3>
            <a href="users/index.php" class="text-terracotta text-sm font-medium hover:underline">View All</a>
        </div>
        <div class="divide-y divide-wheat/10">
            <?php foreach ($newUsers as $u): ?>
            <div class="p-4 flex items-center justify-between hover:bg-cream/30 transition-colors">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-bark/10 flex items-center justify-center text-bark font-bold text-sm">
                        <?= strtoupper(substr($u['name'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="font-medium text-bark"><?= htmlspecialchars($u['name']) ?></p>
                        <p class="text-xs text-bark/60"><?= htmlspecialchars($u['email']) ?></p>
                    </div>
                </div>
                <span class="text-xs text-bark/40 font-mono">
                    <?= date('M d', strtotime($u['created_at'])) ?>
                </span>
            </div>
            <?php endforeach; ?>
             <?php if(empty($newUsers)): ?>
                <div class="p-6 text-center text-bark/50">No users found.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

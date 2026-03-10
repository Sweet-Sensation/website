<?php
require_once __DIR__ . '/../../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || $auth->getCurrentUser()['role'] !== 'admin') {
    header('Location: ../../login.php');
    exit;
}

$conn = $db->connect();

// Search logic
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM users";
$params = [];

if ($search) {
    $sql .= " WHERE name LIKE ? OR email LIKE ?";
    $params = ["%$search%", "%$search%"];
}

$sql .= " ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
include __DIR__ . '/../includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <div>
        <h2 class="text-2xl font-bold text-bark">All Users</h2>
        <p class="text-bark/60">Manage registered students and administrators</p>
    </div>
    
    <form class="flex items-center gap-2">
        <div class="relative">
            <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-bark/40 text-lg">search</span>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search users..." class="pl-10 pr-4 py-2 border border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta text-sm w-64">
        </div>
        <button type="submit" class="bg-bark text-white px-4 py-2 rounded-lg font-bold hover:bg-opacity-90 transition-opacity text-sm">Search</button>
    </form>
</div>

<div class="bg-white border border-wheat/20 rounded-xl overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead class="bg-wheat/10 text-bark/60 uppercase text-xs tracking-wider border-b border-wheat/10">
            <tr>
                <th class="p-4 font-bold">Name</th>
                <th class="p-4 font-bold">Email</th>
                <th class="p-4 font-bold">Role</th>
                <th class="p-4 font-bold">Joined</th>
                <th class="p-4 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-wheat/10">
            <?php foreach ($users as $u): ?>
            <tr class="hover:bg-cream/30 transition-colors">
                <td class="p-4">
                    <div class="flex items-center gap-3">
                         <div class="h-8 w-8 rounded-full bg-terracotta/10 flex items-center justify-center text-terracotta font-bold text-xs">
                            <?= strtoupper(substr($u['name'], 0, 1)) ?>
                        </div>
                        <span class="font-bold text-bark"><?= htmlspecialchars($u['name']) ?></span>
                    </div>
                </td>
                <td class="p-4 text-bark/70 text-sm"><?= htmlspecialchars($u['email']) ?></td>
                <td class="p-4">
                    <?php if($u['role'] === 'admin'): ?>
                        <span class="bg-purple-100 text-purple-700 px-2 py-1 rounded text-xs font-bold uppercase tracking-wide">Admin</span>
                    <?php else: ?>
                        <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded text-xs font-bold uppercase tracking-wide">Student</span>
                    <?php endif; ?>
                </td>
                <td class="p-4 text-sm text-bark/60 text-right font-mono">
                    <?= date('M d, Y', strtotime($u['created_at'])) ?>
                </td>
                <td class="p-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <!-- History (Purchased Courses) -->
                         <a href="history.php?id=<?= $u['id'] ?>" class="p-2 text-bark/60 hover:text-terracotta hover:bg-terracotta/10 rounded-full transition-colors" title="Purchase History">
                            <span class="material-icons-round text-lg">receipt_long</span>
                        </a>
                        <!-- Edit Role -->
                        <a href="edit.php?id=<?= $u['id'] ?>" class="p-2 text-bark/60 hover:text-blue-600 hover:bg-blue-50 rounded-full transition-colors" title="Edit User">
                            <span class="material-icons-round text-lg">edit</span>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
             <?php if(empty($users)): ?>
                <tr><td colspan="5" class="p-8 text-center text-bark/50 italic">No users found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

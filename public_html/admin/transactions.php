<?php
require_once __DIR__ . '/../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || $auth->getCurrentUser()['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$conn = $db->connect();

// Search Filter
$search = $_GET['search'] ?? '';
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (t.rp_payment_id LIKE ? OR t.rp_order_id LIKE ? OR u.email LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Fetch Transactions
$sql = "
    SELECT t.*, u.name as user_name, u.email as user_email, c.title as course_title 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    JOIN courses c ON t.course_id = c.id 
    $where
    ORDER BY t.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$pageTitle = 'Transactions';
include __DIR__ . '/includes/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <div>
        <h2 class="text-2xl font-bold text-bark">Transactions</h2>
        <p class="text-bark/60">Global payment history</p>
    </div>
    
    <form class="flex items-center gap-2">
        <div class="relative">
            <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-bark/40 text-lg">search</span>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ID or Email..." class="pl-10 pr-4 py-2 border border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta text-sm w-64">
        </div>
        <button type="submit" class="bg-bark text-white px-4 py-2 rounded-lg font-bold hover:bg-opacity-90 transition-opacity text-sm">Filter</button>
        <?php if($search): ?>
            <a href="transactions.php" class="text-terracotta text-sm font-bold hover:underline ml-2">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="bg-white border border-wheat/20 rounded-xl overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead class="bg-wheat/10 text-bark/60 uppercase text-xs tracking-wider border-b border-wheat/10">
            <tr>
                <th class="p-4 font-bold">Details</th>
                <th class="p-4 font-bold">User</th>
                <th class="p-4 font-bold">Course</th>
                <th class="p-4 font-bold text-right">Amount</th>
                <th class="p-4 font-bold text-center">Status</th>
                <th class="p-4 font-bold text-right">Date</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-wheat/10">
            <?php foreach ($transactions as $t): ?>
            <tr class="hover:bg-cream/30 transition-colors">
                <td class="p-4">
                    <p class="text-xs text-bark/40 font-mono">Order: <?= htmlspecialchars($t['rp_order_id']) ?></p>
                    <p class="text-xs text-bark/40 font-mono">PayID: <?= htmlspecialchars($t['rp_payment_id']) ?></p>
                </td>
                <td class="p-4">
                    <p class="font-bold text-bark text-sm"><?= htmlspecialchars($t['user_name']) ?></p>
                    <p class="text-xs text-bark/60"><?= htmlspecialchars($t['user_email']) ?></p>
                </td>
                <td class="p-4 text-bark/80 text-sm"><?= htmlspecialchars($t['course_title']) ?></td>
                <td class="p-4 text-right font-mono font-bold text-bark">₹<?= number_format($t['amount']) ?></td>
                <td class="p-4 text-center">
                     <span class="px-2 py-1 rounded text-xs font-bold <?= $t['status'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                        <?= ucfirst($t['status']) ?>
                    </span>
                </td>
                <td class="p-4 text-right text-sm text-bark/60">
                    <?= date('M d, Y H:i', strtotime($t['created_at'])) ?>
                </td>
            </tr>
            <?php endforeach; ?>
             <?php if(empty($transactions)): ?>
                <tr><td colspan="6" class="p-8 text-center text-bark/50 italic">No transactions found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

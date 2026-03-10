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
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit;
}

// Fetch User
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$targetUser = $stmt->fetch();

// Fetch Transactions
$stmtTrans = $conn->prepare("
    SELECT t.*, c.title as course_title 
    FROM transactions t 
    JOIN courses c ON t.course_id = c.id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC
");
$stmtTrans->execute([$id]);
$transactions = $stmtTrans->fetchAll();

// Fetch Enrollments (Direct enrollments might exist without transaction if mutually added, but for now just list transactions)

$pageTitle = 'User History';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
         <div>
            <h2 class="text-2xl font-bold text-bark">Purchase History</h2>
            <p class="text-bark/60">For user: <span class="font-bold text-terracotta"><?= htmlspecialchars($targetUser['name']) ?></span></p>
         </div>
         <a href="index.php" class="text-bark/60 hover:text-bark flex items-center gap-1">
             <span class="material-icons-round">arrow_back</span> Back
         </a>
    </div>

    <div class="bg-white border border-wheat/20 rounded-xl overflow-hidden shadow-sm">
        <table class="w-full text-left border-collapse">
            <thead class="bg-wheat/10 text-bark/60 uppercase text-xs tracking-wider border-b border-wheat/10">
                <tr>
                    <th class="p-4 font-bold">Details</th>
                    <th class="p-4 font-bold">Course</th>
                    <th class="p-4 font-bold text-right">Amount</th>
                    <th class="p-4 font-bold text-center">Status</th>
                    <th class="p-4 font-bold text-right">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-wheat/10">
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td class="p-4">
                        <p class="text-xs text-bark/40 font-mono">Order ID: <?= htmlspecialchars($t['rp_order_id']) ?></p>
                        <p class="text-xs text-bark/40 font-mono">Payment ID: <?= htmlspecialchars($t['rp_payment_id']) ?></p>
                    </td>
                    <td class="p-4 font-bold text-bark"><?= htmlspecialchars($t['course_title']) ?></td>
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
                    <tr><td colspan="5" class="p-8 text-center text-bark/50 italic">No transactions found for this user.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

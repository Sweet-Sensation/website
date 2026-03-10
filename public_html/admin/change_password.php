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
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Fetch the user's current password hash from DB, just to be sure it's fresh
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $dbUser = $stmt->fetch();

    if (!$dbUser || !password_verify($currentPassword, $dbUser['password'])) {
        $error = 'Incorrect current password.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($updateStmt->execute([$hashedPassword, $user['id']])) {
            $message = 'Password changed successfully.';
        } else {
            $error = 'Failed to change password.';
        }
    }
}

$pageTitle = 'Change Password';
include __DIR__ . '/includes/header.php';
?>

<div class="max-w-xl mx-auto bg-white p-8 rounded-xl border border-wheat/20 shadow-sm mt-8">
    <h2 class="text-2xl font-bold text-bark mb-6">Change Password</h2>

    <?php if ($message): ?>
        <div class="bg-green-50 text-green-700 p-4 rounded-md mb-6 border border-green-200">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="bg-red-50 text-red-700 p-4 rounded-md mb-6 border border-red-200">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <div>
            <label class="block text-sm font-medium text-bark/80 mb-1">Current Password</label>
            <input type="password" name="current_password" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-bark/80 mb-1">New Password</label>
            <input type="password" name="new_password" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-bark/80 mb-1">Confirm New Password</label>
            <input type="password" name="confirm_password" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
        </div>

        <button type="submit" class="w-full bg-terracotta hover:bg-terracotta-dark text-white py-3 rounded-md font-bold transition-colors">
            Update Password
        </button>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

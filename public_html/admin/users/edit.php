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

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$userToEdit = $stmt->fetch();

if (!$userToEdit) {
    die("User not found");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'];
    if (in_array($role, ['student', 'admin'])) {
        // Prevent editing self role to student (lockout prevention)
        if ($userToEdit['id'] == $auth->getCurrentUser()['id'] && $role == 'student') {
            $error = "You cannot demote yourself.";
        } else {
             $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
             if ($stmt->execute([$role, $id])) {
                 $success = "User role updated.";
                 // Refresh
                 $userToEdit['role'] = $role;
             } else {
                 $error = "Failed to update role.";
             }
        }
    } else {
        $error = "Invalid role.";
    }
}

$pageTitle = 'Edit User';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
         <h2 class="text-2xl font-bold text-bark">Edit User</h2>
         <a href="index.php" class="text-bark/60 hover:text-bark flex items-center gap-1">
             <span class="material-icons-round">arrow_back</span> Back
         </a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded mb-6 flex items-center gap-2">
            <span class="material-icons-round">error</span>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded mb-6 flex items-center gap-2">
            <span class="material-icons-round">check_circle</span>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-8 rounded-xl border border-wheat/20 shadow-sm space-y-6">
        <div class="flex items-center gap-4 mb-6 pb-6 border-b border-wheat/10">
            <div class="h-16 w-16 rounded-full bg-terracotta flex items-center justify-center text-white font-bold text-2xl">
                <?= strtoupper(substr($userToEdit['name'], 0, 1)) ?>
            </div>
            <div>
                <h3 class="font-bold text-xl text-bark"><?= htmlspecialchars($userToEdit['name']) ?></h3>
                <p class="text-bark/60"><?= htmlspecialchars($userToEdit['email']) ?></p>
            </div>
        </div>

        <form method="POST">
            <label class="block text-sm font-bold text-bark mb-2">Role</label>
            <div class="space-y-3">
                <label class="flex items-center gap-3 p-4 border border-wheat/20 rounded-lg cursor-pointer hover:bg-cream/20 transition-colors <?= $userToEdit['role'] === 'student' ? 'ring-2 ring-terracotta border-transparent' : '' ?>">
                    <input type="radio" name="role" value="student" class="text-terracotta focus:ring-terracotta" <?= $userToEdit['role'] === 'student' ? 'checked' : '' ?>>
                    <div>
                        <span class="font-bold text-bark block">Student</span>
                        <span class="text-xs text-bark/60 block">Regular access to purchased courses.</span>
                    </div>
                </label>
                
                <label class="flex items-center gap-3 p-4 border border-wheat/20 rounded-lg cursor-pointer hover:bg-cream/20 transition-colors <?= $userToEdit['role'] === 'admin' ? 'ring-2 ring-terracotta border-transparent' : '' ?>">
                    <input type="radio" name="role" value="admin" class="text-terracotta focus:ring-terracotta" <?= $userToEdit['role'] === 'admin' ? 'checked' : '' ?>>
                    <div>
                        <span class="font-bold text-bark block">Administrator</span>
                        <span class="text-xs text-bark/60 block">Full access to admin panel and course management.</span>
                    </div>
                </label>
            </div>

            <div class="pt-6 mt-6 border-t border-wheat/10 flex justify-end">
                <button type="submit" class="bg-terracotta hover:bg-terracotta-dark text-white px-8 py-2 rounded-lg font-bold shadow-md transition-all">Update Role</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

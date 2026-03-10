<?php
require_once __DIR__ . '/../private/vendor/autoload.php';

use App\Database;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = (new Database())->connect();

$adminEmail = 'admin@sweetsensation.in';
$adminPass = 'admin123';
$hashedPass = password_hash($adminPass, PASSWORD_BCRYPT);

try {
    // Check if user exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$adminEmail]);
    $user = $stmt->fetch();

    if ($user) {
        // Update password and role
        $stmt = $db->prepare("UPDATE users SET password = ?, role = 'admin' WHERE email = ?");
        $stmt->execute([$hashedPass, $adminEmail]);
        echo "Successfully updated password and role for: " . htmlspecialchars($adminEmail) . "<br>";
    } else {
        // Insert new admin user
        $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute(['Admin User', $adminEmail, $hashedPass]);
        echo "Successfully created new admin user: " . htmlspecialchars($adminEmail) . "<br>";
    }
    
    echo "You can now login with:<br>";
    echo "Email: " . htmlspecialchars($adminEmail) . "<br>";
    echo "Password: " . htmlspecialchars($adminPass) . "<br>";
    echo "<br><a href='login.php'>Go to Login</a>";
    
    // Security warning
    echo "<br><br><strong style='color:red;'>SECURITY WARNING: Please delete this file (reset_admin.php) from your server immediately after logging in!</strong>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

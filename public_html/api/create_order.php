<?php
require_once __DIR__ . '/../../private/vendor/autoload.php';
use App\Database;
use App\Auth;
use App\Payment;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../private/');
$dotenv->load();

header('Content-Type: application/json');

// Start session
\App\Auth::initSession();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = $auth->getCurrentUser();

// Recalculate Total
$total = 0;
// Cart Items
$cartItems = [];
if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    if (!empty($ids)) {
        $stmt = $db->connect()->query("SELECT price FROM courses WHERE id IN ($ids)");
        $prices = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $total = array_sum($prices);
    }
}

if ($total <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Cart is empty or invalid']);
    exit;
}

try {
    $payment = new Payment();
    // Receipt ID can be timestamp + user_id
    $receiptId = 'rcpt_' . time() . '_' . $user['id'];
    $orderId = $payment->createOrder($total, $receiptId);

    if ($orderId) {
        echo json_encode(['order_id' => $orderId, 'amount' => $total * 100, 'currency' => 'INR', 'key_id' => $_ENV['RAZORPAY_KEY_ID']]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create Razorpay order']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

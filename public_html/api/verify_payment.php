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
$userId = $user['id'];

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['razorpay_payment_id']) || !isset($input['razorpay_order_id']) || !isset($input['razorpay_signature'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing payment details']);
    exit;
}

try {
    $payment = new Payment();
    $attributes = [
        'razorpay_payment_id' => $input['razorpay_payment_id'],
        'razorpay_order_id' => $input['razorpay_order_id'],
        'razorpay_signature' => $input['razorpay_signature']
    ];

    $isValid = $payment->verifySignature($attributes);

    if ($isValid) {
        $pdo = $db->connect();
        
        // transactional integrity
        $pdo->beginTransaction();

        try {
            // Get Cart Items
            $cartItems = [];
             if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
                $ids = implode(',', array_map('intval', $_SESSION['cart']));
                if (!empty($ids)) {
                    $stmt = $pdo->query("SELECT id, title, price FROM courses WHERE id IN ($ids)");
                    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
            
            if (empty($cartItems)) {
                throw new Exception("Cart is empty during verification");
            }

            foreach ($cartItems as $item) {
                // Record Transaction
                 $stmt = $pdo->prepare("INSERT INTO transactions (user_id, course_id, rp_payment_id, rp_order_id, amount, status) VALUES (?, ?, ?, ?, ?, 'success')");
                 $stmt->execute([$userId, $item['id'], $input['razorpay_payment_id'], $input['razorpay_order_id'], $item['price']]);

                 // Enroll User
                 // Check if already enrolled to avoid duplicates? Unique constraint?
                 // Simple check
                 $checkStmt = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
                 $checkStmt->execute([$userId, $item['id']]);
                 if ($checkStmt->rowCount() == 0) {
                     $enrollStmt = $pdo->prepare("INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)");
                     $enrollStmt->execute([$userId, $item['id']]);
                 }
            }

            $pdo->commit();
            
            // Clear Cart
            unset($_SESSION['cart']);
            
            // Send Application Email
            try {
                $mailService = new \App\MailService();
                $total = 0;
                foreach ($cartItems as $item) $total += $item['price'];
                
                $mailService->sendOrderConfirmation($user, $cartItems, $total, $input['razorpay_order_id']);
            } catch (\Exception $e) {
                error_log("Failed to send order email: " . $e->getMessage());
            }

            echo json_encode(['success' => true]);

        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }

    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid Signature']);
    }
} catch (Exception $e) {
    http_response_code(500);
    error_log("Payment Verification Error: " . $e->getMessage());
    echo json_encode(['error' => 'Payment verification failed']);
}

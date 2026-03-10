<?php
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Payment;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

echo "Environment loaded.\n";
echo "Key ID: " . substr($_ENV['RAZORPAY_KEY_ID'], 0, 5) . "...\n";

try {
    $payment = new Payment();
    echo "Payment class instantiated.\n";
    
    $orderId = $payment->createOrder(1, "test_Check_" . time());
    
    if ($orderId) {
        echo "SUCCESS: Order created. ID: " . $orderId . "\n";
    } else {
        echo "FAILURE: Order creation failed (returned null).\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

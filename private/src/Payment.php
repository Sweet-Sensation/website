<?php
namespace App;

use Razorpay\Api\Api;
use Exception;

class Payment {
    private $api;

    public function __construct() {
        if (!isset($_ENV['RAZORPAY_KEY_ID']) || !isset($_ENV['RAZORPAY_KEY_SECRET'])) {
            throw new Exception("Razorpay keys are not set in environment variables.");
        }
        $this->api = new Api($_ENV['RAZORPAY_KEY_ID'], $_ENV['RAZORPAY_KEY_SECRET']);
    }

    public function createOrder($amount, $receipt) {
        try {
            // Razorpay expects amount in paise
            $orderData = [
                'receipt'         => (string) $receipt,
                'amount'          => $amount * 100,
                'currency'        => 'INR',
                'payment_capture' => 1
            ];
            
            $razorpayOrder = $this->api->order->create($orderData);
            return $razorpayOrder['id'];
        } catch (Exception $e) {
            error_log("Razorpay Order Creation Error: " . $e->getMessage());
            return null;
        }
    }

    public function verifySignature($attributes) {
        try {
            $this->api->utility->verifyPaymentSignature($attributes);
            return true;
        } catch (Exception $e) {
            error_log("Razorpay Signature Verification Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function fetchPayment($paymentId) {
        try {
            return $this->api->payment->fetch($paymentId);
        } catch (Exception $e) {
            return null;
        }
    }
}

<?php

namespace App;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService {
    private $mailer;

    public function __construct() {
        $this->mailer = new PHPMailer(true);
        $this->setup();
    }

    private function setup() {
        // Standard check for required env vars
        if (empty($_ENV['SMTP_HOST'])) {
            error_log("MailService: SMTP_HOST not set. Email definitions will fail.");
            return;
        }

        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host       = $_ENV['SMTP_HOST'];
            $this->mailer->SMTPAuth   = true;
            $this->mailer->Username   = $_ENV['SMTP_USER'];
            $this->mailer->Password   = $_ENV['SMTP_PASS'];
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port       = $_ENV['SMTP_PORT'];
            $this->mailer->SMTPDebug  = 0; // Set to 2 temporarily for debugging
            $this->mailer->Timeout    = 30;
            
            // Default sender
            $this->mailer->setFrom($_ENV['SMTP_FROM_EMAIL'], $_ENV['SMTP_FROM_NAME']);
            
            $this->mailer->isHTML(true);
            error_log("MailService: Setup OK. Host={$_ENV['SMTP_HOST']}, User={$_ENV['SMTP_USER']}");
        } catch (Exception $e) {
            error_log("MailService Setup Error: " . $e->getMessage() . " | SMTP: {$this->mailer->ErrorInfo}");
        }
    }

    public function sendWelcomeEmail($user) {
        try {
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = 'Welcome to Sweet Sensation Academy!';
            
            $body = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #4a3b34;'>
                <h1 style='color: #c05a41;'>Welcome, {$user['name']}!</h1>
                <p>We are thrilled to have you join our community of bakers.</p>
                <p>Start exploring our courses and turn your passion into a profession.</p>
                <br>
                <a href='" . $_ENV['APP_URL'] . "/login.php' style='background-color: #c05a41; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Login to your Account</a>
                <br><br>
                <p>Happy Baking,<br>Sweet Sensation Team</p>
            </body>
            </html>
            ";
            
            $this->mailer->Body = $body;
            $this->mailer->send();
            error_log("MailService: Welcome email sent to {$user['email']}");
            return true;
        } catch (Exception $e) {
            error_log("Welcome Email Error: " . $e->getMessage() . " | SMTP Detail: {$this->mailer->ErrorInfo}");
            return false;
        }
    }

    public function sendOrderConfirmation($user, $items, $total, $orderId) {
        try {
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = 'Order Confirmation - #' . $orderId;
            
            $itemsHtml = '<ul>';
            foreach ($items as $item) {
                $itemsHtml .= "<li><strong>{$item['title']}</strong> - ₹" . number_format($item['price'], 0) . "</li>";
            }
            $itemsHtml .= '</ul>';

            $body = "
            <html>
            <body style='font-family: Arial, sans-serif; color: #4a3b34;'>
                <h1 style='color: #c05a41;'>Order Confirmed!</h1>
                <p>Hi {$user['name']},</p>
                <p>Thank you for your purchase. Your order #{$orderId} has been successfully processed.</p>
                <h3>Order Details:</h3>
                {$itemsHtml}
                <p><strong>Total: ₹" . number_format($total, 0) . "</strong></p>
                <br>
                <p>You can verify your purchase and access your courses from your dashboard.</p>
                <a href='" . $_ENV['APP_URL'] . "/dashboard.php' style='background-color: #c05a41; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a>
                <br><br>
                <p>Happy Baking,<br>Sweet Sensation Team</p>
            </body>
            </html>
            ";
            
            $this->mailer->Body = $body;
            $this->mailer->send();
            error_log("MailService: Order confirmation sent to {$user['email']} for order {$orderId}");
            return true;
        } catch (Exception $e) {
            error_log("Order Email Error: " . $e->getMessage() . " | SMTP Detail: {$this->mailer->ErrorInfo}");
            return false;
        }
    }
}

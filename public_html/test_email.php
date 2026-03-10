<?php
/**
 * TEMPORARY EMAIL TEST SCRIPT
 * DELETE THIS FILE AFTER TESTING!
 * Access via: yourdomain.com/test_email.php?key=test123
 */

if (!isset($_GET['key']) || $_GET['key'] !== 'test123') {
    die('Unauthorized');
}

require_once __DIR__ . '/../private/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

echo "<h2>Email Test Runner</h2>";
echo "<pre>";
echo "SMTP_HOST  : " . ($_ENV['SMTP_HOST'] ?? 'NOT SET') . "\n";
echo "SMTP_PORT  : " . ($_ENV['SMTP_PORT'] ?? 'NOT SET') . "\n";
echo "SMTP_USER  : " . ($_ENV['SMTP_USER'] ?? 'NOT SET') . "\n";
echo "SMTP_PASS  : " . (isset($_ENV['SMTP_PASS']) ? '****' . substr($_ENV['SMTP_PASS'], -3) : 'NOT SET') . "\n";
echo "FROM_EMAIL : " . ($_ENV['SMTP_FROM_EMAIL'] ?? 'NOT SET') . "\n";
echo "</pre>";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $_ENV['SMTP_HOST'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $_ENV['SMTP_USER'];
    $mail->Password   = $_ENV['SMTP_PASS'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $_ENV['SMTP_PORT'];
    $mail->SMTPDebug  = 2; // Full debug output
    $mail->Timeout    = 30;

    $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], $_ENV['SMTP_FROM_NAME']);
    $mail->addAddress($_ENV['SMTP_USER']); // Send test email to yourself

    $mail->isHTML(true);
    $mail->Subject = 'Test Email from Sweet Sensation';
    $mail->Body    = '<h1>It works!</h1><p>SMTP is configured correctly.</p>';

    echo "<h3>Attempting to send...</h3><pre>";
    ob_start();
    $mail->send();
    $output = ob_get_clean();
    echo htmlspecialchars($output);
    echo "</pre>";
    echo "<h2 style='color:green;'>✅ Email Sent Successfully!</h2>";

} catch (Exception $e) {
    $output = ob_get_clean();
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    echo "<h2 style='color:red;'>❌ Failed: " . htmlspecialchars($e->getMessage()) . "</h2>";
    echo "<p><strong>SMTP Detail:</strong> " . htmlspecialchars($mail->ErrorInfo) . "</p>";
}
?>

<?php
// Debug email sending
echo "<h1>Email Debug Test</h1>";

// Test basic mail function
$test_email = 'test@example.com'; // Change this to your real email for testing
$subject = 'Test Email from Ferrys Restobar';
$message = '<h2>Test</h2><p>This is a test email.</p>';
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= 'From: Ferrys Restobar <noreply@localhost>' . "\r\n";

echo "<p>Testing mail() function...</p>";
$result = mail($test_email, $subject, $message, $headers);

if ($result) {
    echo "<p style='color: green;'>Mail function returned TRUE</p>";
} else {
    echo "<p style='color: red;'>Mail function returned FALSE</p>";
}

// Check if email_log.txt exists and show contents
if (file_exists('email_log.txt')) {
    echo "<h2>Email Log:</h2>";
    echo "<pre>" . file_get_contents('email_log.txt') . "</pre>";
} else {
    echo "<p>No email log file found yet.</p>";
}

// Show PHP mail configuration
echo "<h2>PHP Mail Configuration:</h2>";
echo "<p>SMTP: " . ini_get('SMTP') . "</p>";
echo "<p>smtp_port: " . ini_get('smtp_port') . "</p>";
echo "<p>sendmail_path: " . ini_get('sendmail_path') . "</p>";
echo "<p>sendmail_from: " . ini_get('sendmail_from') . "</p>";
?>
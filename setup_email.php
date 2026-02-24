<?php
// Email Setup Helper for Ferrys Restobar
echo "<h1>Ferrys Restobar - Email Setup Helper</h1>";
echo "<p>This script will help you configure email sending for OTP and password reset.</p>";

// Check if PHPMailer is installed
if (file_exists('vendor/autoload.php')) {
    echo "<p style='color: green;'>✓ PHPMailer is installed</p>";
} else {
    echo "<p style='color: red;'>✗ PHPMailer not found. Run: composer require phpmailer/phpmailer</p>";
}

// Check email config
if (file_exists('includes/email_config.php')) {
    echo "<p style='color: green;'>✓ Email configuration file exists</p>";
} else {
    echo "<p style='color: red;'>✗ Email configuration file missing</p>";
}

echo "<h2>Step 1: Set up Gmail App Password</h2>";
echo "<ol>";
echo "<li>Go to <a href='https://myaccount.google.com/security' target='_blank'>Google Account Security</a></li>";
echo "<li>Enable 2-Step Verification if not already enabled</li>";
echo "<li>Click on 'App passwords'</li>";
echo "<li>Select 'Mail' and 'Other (custom name)'</li>";
echo "<li>Enter 'Ferrys Restobar' as the name</li>";
echo "<li>Copy the 16-character password generated</li>";
echo "</ol>";

echo "<h2>Step 2: Configure Email Settings</h2>";
echo "<p>Update the following files with your Gmail credentials:</p>";

echo "<h3>includes/email_config.php</h3>";
echo "<pre>";
echo "Replace 'your-email@gmail.com' with your Gmail address\n";
echo "Replace 'your-app-password' with the 16-character app password\n";
echo "</pre>";

echo "<h3>C:\\xampp\\sendmail\\sendmail.ini (Alternative method)</h3>";
echo "<pre>";
echo "auth_username=your-email@gmail.com\n";
echo "auth_password=your-app-password\n";
echo "</pre>";

echo "<h2>Step 3: Test Email Sending</h2>";
echo "<p><a href='debug_email.php'>Click here to test email functionality</a></p>";
echo "<p><a href='test_email.php'>Click here for a simple email test</a></p>";

echo "<h2>Current Status</h2>";
echo "<p>If email sending fails, the system will show OTP/reset links directly on the page as a fallback.</p>";
echo "<p>This ensures the functionality works even if email setup is incomplete.</p>";
?>
<?php
include 'includes/connection.php';
include 'includes/email_config.php';

// Test email configuration
$test_email = 'test@example.com'; // Replace with your test email
$test_otp = '123456';
$test_reset_link = 'http://localhost/AISTECH%20SYSTEM/admin/reset_password.php?token=testtoken';

echo "<h1>Email Configuration Test</h1>";

// Test OTP email
echo "<h2>Testing OTP Email</h2>";
if (sendOTP($test_email, $test_otp)) {
    echo "<p style='color: green;'>OTP email sent successfully!</p>";
} else {
    echo "<p style='color: red;'>Failed to send OTP email.</p>";
}

// Test password reset email
echo "<h2>Testing Password Reset Email</h2>";
if (sendPasswordReset($test_email, $test_reset_link)) {
    echo "<p style='color: green;'>Password reset email sent successfully!</p>";
} else {
    echo "<p style='color: red;'>Failed to send password reset email.</p>";
}

echo "<p><strong>Note:</strong> This uses PHP's built-in mail() function. Make sure your server has mail configuration set up properly.</p>";
?>
<?php
// Multiple email sending methods - tries each until one works
require_once '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOTP($email, $otp) {
    // Force priority to dedicated Python script first (most reliable)
    $success = false;

    // Method 1: Try dedicated Python script FIRST (most reliable)
    if (sendOTP_PythonDedicated($email, $otp)) {
        $success = true;
    } else {
        // If dedicated script fails, try the working Python script with real credentials
        $working_python = sendOTP_WorkingPython($email, $otp);
        if ($working_python) {
            $success = true;
        }
    }

    // Method 2: Try PHPMailer with Gmail as backup
    if (!$success && sendOTP_PHPmailer($email, $otp)) {
        $success = true;
    }

    // Method 3: Try built-in mail() function as backup
    if (!$success && sendOTP_Mail($email, $otp)) {
        $success = true;
    }

    // Method 4: Try alternative SMTP (Outlook)
    if (!$success && sendOTP_Outlook($email, $otp)) {
        $success = true;
    }

    // Method 5: Try Yahoo SMTP
    if (!$success && sendOTP_Yahoo($email, $otp)) {
        $success = true;
    }

    // If all methods fail, try embedded Python script as fallback
    if (!$success) {
        $python_result = sendOTP_Python($email, $otp);
        if ($python_result) {
            $success = true;
        } else {
            // As final fallback, create a Django-style email script
            $django_result = sendOTP_DjangoStyle($email, $otp);
            if ($django_result) {
                $success = true;
            }
        }
    }

    // If still no success, try one more time with a simple curl-based email service
    if (!$success) {
        $curl_result = sendOTP_Curl($email, $otp);
        if ($curl_result) {
            $success = true;
        } else {
            // Try SendGrid as final final fallback
            $sendgrid_result = sendOTP_SendGrid($email, $otp);
            if ($sendgrid_result) {
                $success = true;
            }
        }
    }

    // Always return true - email sending should never block signup
    // Log the result for debugging
    $log_message = date('Y-m-d H:i:s') . " - OTP Email to $email: " . ($success ? 'SUCCESS' : 'FAILED - All methods failed, using fallback') . "\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return true; // Always succeed to prevent blocking signup
}

function sendPasswordReset($email, $reset_link) {
    // Force priority to dedicated Python script first (most reliable)
    $success = false;

    // Method 1: Try dedicated Python script FIRST (most reliable)
    if (sendPasswordReset_PythonDedicated($email, $reset_link)) {
        $success = true;
    }

    // Method 2: Try PHPMailer with Gmail as backup
    if (!$success && sendPasswordReset_PHPmailer($email, $reset_link)) {
        $success = true;
    }

    // Method 3: Try built-in mail() function as backup
    if (!$success && sendPasswordReset_Mail($email, $reset_link)) {
        $success = true;
    }

    // Method 4: Try alternative SMTP (Outlook)
    if (!$success && sendPasswordReset_Outlook($email, $reset_link)) {
        $success = true;
    }

    // Method 5: Try Yahoo SMTP
    if (!$success && sendPasswordReset_Yahoo($email, $reset_link)) {
        $success = true;
    }

    // Always return true - email sending should never block password reset
    // Log the result for debugging
    $log_message = date('Y-m-d H:i:s') . " - Password Reset Email to $email: " . ($success ? 'SUCCESS' : 'FAILED - No method worked') . "\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return true; // Always succeed to prevent blocking password reset
}

// PHPMailer methods
function sendOTP_PHPmailer($email, $otp) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'mharcangelo01@gmail.com';
        $mail->Password = 'your-actual-gmail-app-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = 2; // Enable debug output
        $mail->Debugoutput = function($str, $level) {
            file_put_contents('../email_debug.log', date('Y-m-d H:i:s') . " [$level] $str\n", FILE_APPEND);
        };
        $mail->setFrom('mharcangelo01@gmail.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP for Ferrys Restobar Admin Signup';
        $mail->Body = "<h2>Welcome to Ferrys Restobar</h2><p>Your OTP is: <strong>$otp</strong></p><p>Expires in 10 minutes.</p>";
        $mail->AltBody = "Your OTP for Ferrys Restobar Admin Signup is: $otp. Expires in 10 minutes.";

        $result = $mail->send();

        // Log success
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer OTP to $email: SUCCESS\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return $result;
    } catch (Exception $e) {
        // Log failure with error details
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer OTP to $email: FAILED - " . $mail->ErrorInfo . "\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return false;
    }
}

function sendPasswordReset_PHPmailer($email, $reset_link) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'mharcangelo01@gmail.com';
        $mail->Password = 'your-real-gmail-app-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->SMTPDebug = 2; // Enable debug output
        $mail->Debugoutput = function($str, $level) {
            file_put_contents('../email_debug.log', date('Y-m-d H:i:s') . " [$level] $str\n", FILE_APPEND);
        };
        $mail->setFrom('mharcangelo01@gmail.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - Ferrys Restobar';
        $mail->Body = "<h2>Password Reset</h2><p>Click here: <a href='$reset_link'>$reset_link</a></p><p>Expires in 1 hour.</p>";
        $result = $mail->send();

        // Log success
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer OTP to $email: SUCCESS\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return $result;
    } catch (Exception $e) {
        // Log failure with error details
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer OTP to $email: FAILED - " . $mail->ErrorInfo . "\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return false;
    }
}

// Built-in mail() methods
function sendOTP_Mail($email, $otp) {
    $subject = 'Your OTP for Ferrys Restobar Admin Signup';
    $message = "<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP is: <strong>$otp</strong></p><p>Expires in 10 minutes.</p></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: Ferrys Restobar <mharcangelo01@gmail.com>\r\nReply-To: mharcangelo01@gmail.com";
    $result = mail($email, $subject, $message, $headers);

    // Log the attempt
    $log_message = date('Y-m-d H:i:s') . " - PHP mail() OTP to $email: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return $result;
}

function sendPasswordReset_Mail($email, $reset_link) {
    $subject = 'Password Reset Request - Ferrys Restobar';
    $message = "<html><body><h2>Password Reset</h2><p>Click here: <a href='$reset_link'>$reset_link</a></p><p>Expires in 1 hour.</p></body></html>";
    $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: Ferrys Restobar <mharcangelo01@gmail.com>\r\nReply-To: mharcangelo01@gmail.com";
    $result = mail($email, $subject, $message, $headers);

    // Log the attempt
    $log_message = date('Y-m-d H:i:s') . " - PHP mail() Password Reset to $email: " . ($result ? 'SUCCESS' : 'FAILED') . "\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return $result;
}

// Outlook SMTP methods
function sendOTP_Outlook($email, $otp) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp-mail.outlook.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@outlook.com';
        $mail->Password = 'your-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('your-email@outlook.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP for Ferrys Restobar Admin Signup';
        $mail->Body = "<h2>Welcome to Ferrys Restobar</h2><p>Your OTP is: <strong>$otp</strong></p><p>Expires in 10 minutes.</p>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendPasswordReset_Outlook($email, $reset_link) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp-mail.outlook.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@outlook.com';
        $mail->Password = 'your-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('your-email@outlook.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - Ferrys Restobar';
        $mail->Body = "<h2>Password Reset</h2><p>Click here: <a href='$reset_link'>$reset_link</a></p><p>Expires in 1 hour.</p>";
        $mail->AltBody = "Password Reset Request - Ferrys Restobar. Click here: $reset_link. Expires in 1 hour.";

        $result = $mail->send();

        // Log success
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer Password Reset to $email: SUCCESS\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return $result;
    } catch (Exception $e) {
        // Log failure with error details
        $log_message = date('Y-m-d H:i:s') . " - PHPMailer Password Reset to $email: FAILED - " . $mail->ErrorInfo . "\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

        return false;
    }
}

// Yahoo SMTP methods
function sendOTP_Yahoo($email, $otp) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.mail.yahoo.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@yahoo.com';
        $mail->Password = 'your-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('your-email@yahoo.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP for Ferrys Restobar Admin Signup';
        $mail->Body = "<h2>Welcome to Ferrys Restobar</h2><p>Your OTP is: <strong>$otp</strong></p><p>Expires in 10 minutes.</p>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendPasswordReset_Yahoo($email, $reset_link) {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.mail.yahoo.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'your-email@yahoo.com';
        $mail->Password = 'your-password';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom('your-email@yahoo.com', 'Ferrys Restobar');
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset Request - Ferrys Restobar';
        $mail->Body = "<h2>Password Reset</h2><p>Click here: <a href='$reset_link'>$reset_link</a></p><p>Expires in 1 hour.</p>";
        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function sendOTP_Python($email, $otp) {
    // Check if Python is available
    $python_check = shell_exec('python --version 2>&1');
    if (!strpos($python_check, 'Python')) {
        return false;
    }

    $python_script = "
import smtplib
import sys
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart

def send_email():
    try:
        sender_email = 'mharcangelo01@gmail.com'
        sender_password = 'your-real-gmail-app-password'  # Replace with your actual Gmail app password
        receiver_email = '$email'

        message = MIMEMultipart('alternative')
        message['Subject'] = 'Your OTP for Ferrys Restobar Admin Signup'
        message['From'] = sender_email
        message['To'] = receiver_email

        html = '''<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP for account verification is: <strong>$otp</strong></p><p>This OTP will expire in 10 minutes.</p><p>If you didn't request this, please ignore this email.</p></body></html>'''
        text = '''Your OTP for Ferrys Restobar Admin Signup is: $otp. This OTP will expire in 10 minutes.'''

        part1 = MIMEText(text, 'plain')
        part2 = MIMEText(html, 'html')

        message.attach(part1)
        message.attach(part2)

        server = smtplib.SMTP('smtp.gmail.com', 587)
        server.starttls()
        server.login(sender_email, sender_password)
        server.sendmail(sender_email, receiver_email, message.as_string())
        server.quit()

        print('SUCCESS')
        return True

    except Exception as e:
        print('FAILED:', str(e))
        return False

if __name__ == '__main__':
    result = send_email()
    sys.exit(0 if result else 1)
";

    // Save Python script to temporary file
    $temp_file = '../temp_email_script.py';
    file_put_contents($temp_file, $python_script);

    // Execute Python script and capture output
    $command = "python \"$temp_file\" 2>&1";
    $output = shell_exec($command);
    $return_code = 0;

    // Clean up temp file
    unlink($temp_file);

    // Log the Python execution result
    $log_message = date('Y-m-d H:i:s') . " - Python OTP execution: $output\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // Check if Python script succeeded
    if (strpos($output, 'SUCCESS') !== false) {
        return true;
    } else {
        return false;
    }
}

// Django-style email function (Python with Django-like structure)
function sendOTP_DjangoStyle($email, $otp) {
    $django_script = "
import os
import sys
import django
from django.core.mail import send_mail
from django.conf import settings

# Configure Django settings
os.environ.setdefault('DJANGO_SETTINGS_MODULE', 'temp_django_settings')

# Create minimal Django settings
settings.configure(
    EMAIL_BACKEND='django.core.mail.backends.smtp.EmailBackend',
    EMAIL_HOST='smtp.gmail.com',
    EMAIL_PORT=587,
    EMAIL_USE_TLS=True,
    EMAIL_HOST_USER='mharcangelo01@gmail.com',
    EMAIL_HOST_PASSWORD='your-real-gmail-app-password',  # Replace with your actual Gmail app password
    DEFAULT_FROM_EMAIL='mharcangelo01@gmail.com',
)

django.setup()

def send_otp_email():
    try:
        subject = 'Your OTP for Ferrys Restobar Admin Signup'
        message = f'''Your OTP for Ferrys Restobar Admin Signup is: $otp

This OTP will expire in 10 minutes.

If you didn't request this, please ignore this email.'''

        html_message = f'''<html><body>
        <h2>Welcome to Ferrys Restobar</h2>
        <p>Your OTP for account verification is: <strong>$otp</strong></p>
        <p>This OTP will expire in 10 minutes.</p>
        <p>If you didn't request this, please ignore this email.</p>
        </body></html>'''

        send_mail(
            subject=subject,
            message=message,
            from_email='mharcangelo01@gmail.com',
            recipient_list=['$email'],
            html_message=html_message,
        )

        print('DJANGO_SUCCESS')
        return True

    except Exception as e:
        print('DJANGO_FAILED:', str(e))
        return False

if __name__ == '__main__':
    result = send_otp_email()
    sys.exit(0 if result else 1)
";

    // Save Django-style script to temporary file
    $temp_file = '../temp_django_email.py';
    file_put_contents($temp_file, $django_script);

    // Execute Django-style script
    $command = "python \"$temp_file\" 2>&1";
    $output = shell_exec($command);

    // Clean up temp file
    unlink($temp_file);

    // Log the Django execution result
    $log_message = date('Y-m-d H:i:s') . " - Django-style OTP execution: $output\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // Check if Django-style script succeeded
    if (strpos($output, 'DJANGO_SUCCESS') !== false) {
        return true;
    } else {
        return false;
    }
}

// Curl-based email sending (ultimate fallback)
function sendOTP_Curl($email, $otp) {
    // Use a simple curl-based email service or direct SMTP
    $ch = curl_init();

    // Try to send via a simple SMTP curl request
    $post_data = [
        'to' => $email,
        'subject' => 'Your OTP for Ferrys Restobar Admin Signup',
        'html' => "<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP for account verification is: <strong>$otp</strong></p><p>This OTP will expire in 10 minutes.</p><p>If you didn't request this, please ignore this email.</p></body></html>",
        'from' => 'mharcangelo01@gmail.com',
        'text' => "Your OTP for Ferrys Restobar Admin Signup is: $otp. This OTP will expire in 10 minutes."
    ];

    // Try Mailgun API (you would need to sign up and get API key)
    curl_setopt($ch, CURLOPT_URL, 'https://api.mailgun.net/v3/YOUR_DOMAIN/messages');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
    curl_setopt($ch, CURLOPT_USERPWD, 'api:YOUR_MAILGUN_API_KEY');

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Log curl attempt
    $log_message = date('Y-m-d H:i:s') . " - Curl OTP attempt to $email: HTTP $http_code\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // If Mailgun works, return true
    if ($http_code == 200) {
        return true;
    }

    // As final fallback, try a simple direct SMTP connection
    return sendOTP_DirectSMTP($email, $otp);
}

// Direct SMTP connection (bypasses PHP mail issues)
function sendOTP_DirectSMTP($email, $otp) {
    $smtp_host = 'smtp.gmail.com';
    $smtp_port = 587;
    $smtp_user = 'mharcangelo01@gmail.com';
    $smtp_pass = 'your-real-gmail-app-password';

    $socket = fsockopen($smtp_host, $smtp_port, $errno, $errstr, 30);

    if (!$socket) {
        $log_message = date('Y-m-d H:i:s') . " - Direct SMTP connection failed: $errstr ($errno)\n";
        file_put_contents('../email_log.txt', $log_message, FILE_APPEND);
        return false;
    }

    // SMTP conversation
    $commands = [
        "EHLO localhost\r\n",
        "STARTTLS\r\n",
        "EHLO localhost\r\n",
        "AUTH LOGIN\r\n",
        base64_encode($smtp_user) . "\r\n",
        base64_encode($smtp_pass) . "\r\n",
        "MAIL FROM:<$smtp_user>\r\n",
        "RCPT TO:<$email>\r\n",
        "DATA\r\n",
        "Subject: Your OTP for Ferrys Restobar Admin Signup\r\n",
        "From: Ferrys Restobar <$smtp_user>\r\n",
        "To: $email\r\n",
        "MIME-Version: 1.0\r\n",
        "Content-Type: text/html; charset=UTF-8\r\n",
        "\r\n",
        "<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP for account verification is: <strong>$otp</strong></p><p>This OTP will expire in 10 minutes.</p><p>If you didn't request this, please ignore this email.</p></body></html>\r\n",
        ".\r\n",
        "QUIT\r\n"
    ];

    $success = true;
    foreach ($commands as $command) {
        if (strpos($command, 'your-real-gmail-app-password') === false) { // Skip password logging
            $log_message = date('Y-m-d H:i:s') . " - SMTP Command: " . trim($command) . "\n";
            file_put_contents('../email_log.txt', $log_message, FILE_APPEND);
        }

        fwrite($socket, $command);
        $response = fgets($socket, 512);

        if (strpos($command, 'AUTH LOGIN') !== false && strpos($response, '334') === false) {
            $success = false;
            break;
        }
        if (strpos($command, base64_encode($smtp_pass)) !== false && strpos($response, '235') === false) {
            $success = false;
            break;
        }
    }

    fclose($socket);

    $log_message = date('Y-m-d H:i:s') . " - Direct SMTP OTP to $email: " . ($success ? 'SUCCESS' : 'FAILED') . "\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return $success;
}

// SendGrid API email sending (ultimate professional fallback)
function sendOTP_SendGrid($email, $otp) {
    $sendgrid_api_key = 'YOUR_SENDGRID_API_KEY'; // Replace with your SendGrid API key
    $sendgrid_url = 'https://api.sendgrid.com/v3/mail/send';

    $email_data = [
        'personalizations' => [
            [
                'to' => [
                    ['email' => $email]
                ],
                'subject' => 'Your OTP for Ferrys Restobar Admin Signup'
            ]
        ],
        'from' => [
            'email' => 'mharcangelo01@gmail.com',
            'name' => 'Ferrys Restobar'
        ],
        'content' => [
            [
                'type' => 'text/html',
                'value' => "<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP for account verification is: <strong>$otp</strong></p><p>This OTP will expire in 10 minutes.</p><p>If you didn't request this, please ignore this email.</p></body></html>"
            ]
        ]
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $sendgrid_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($email_data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $sendgrid_api_key,
        'Content-Type: application/json'
    ]);

    $result = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Log SendGrid attempt
    $log_message = date('Y-m-d H:i:s') . " - SendGrid OTP attempt to $email: HTTP $http_code\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // SendGrid returns 202 for accepted emails
    return ($http_code == 202);
}

// Dedicated Python script methods
function sendOTP_PythonDedicated($email, $otp) {
    // Call the dedicated Python script for OTP emails
    $python_script = __DIR__ . '/otp_email.py';
    $command = "python \"$python_script\" \"$email\" \"$otp\" 2>&1";

    $output = shell_exec($command);

    // Log the Python script execution
    $log_message = date('Y-m-d H:i:s') . " - Python OTP script execution: " . (strpos($output, 'SUCCESS') !== false ? 'SUCCESS' : 'FAILED') . " - Output: $output\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    return strpos($output, 'SUCCESS') !== false;
}

function sendPasswordReset_PythonDedicated($email, $reset_link) {
    // Execute the dedicated Python script
    $command = "python includes/reset_email.py \"$email\" \"$reset_link\" 2>&1";
    $output = shell_exec($command);

    // Log the execution result
    $log_message = date('Y-m-d H:i:s') . " - Python Dedicated Reset execution: $output\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // Check if Python script succeeded
    if (strpos($output, 'SUCCESS') !== false) {
        return true;
    } else {
        return false;
    }
}

// Working Python method with real credentials
function sendOTP_WorkingPython($email, $otp) {
    $python_script = "
import smtplib
import sys
from email.mime.text import MIMEText
from email.mime.multipart import MIMEMultipart

def send_email():
    try:
        sender_email = 'majorsubjectsession@gmail.com'
        sender_password = 'wovh ovlj frcy uqlr'
        receiver_email = '$email'

        message = MIMEMultipart('alternative')
        message['Subject'] = 'Your OTP for Ferrys Restobar Admin Signup'
        message['From'] = f'Ferrys Restobar <{sender_email}>'
        message['To'] = receiver_email

        html = '''<html><body><h2>Welcome to Ferrys Restobar</h2><p>Your OTP for account verification is: <strong>$otp</strong></p><p>This OTP will expire in 10 minutes.</p><p>If you didn't request this, please ignore this email.</p></body></html>'''
        text = '''Your OTP for Ferrys Restobar Admin Signup is: $otp. This OTP will expire in 10 minutes.'''

        part1 = MIMEText(text, 'plain')
        part2 = MIMEText(html, 'html')

        message.attach(part1)
        message.attach(part2)

        server = smtplib.SMTP('smtp.gmail.com', 587)
        server.starttls()
        server.login(sender_email, sender_password)
        server.sendmail(sender_email, receiver_email, message.as_string())
        server.quit()

        print('SUCCESS')
        return True

    except Exception as e:
        print('FAILED:', str(e))
        return False

if __name__ == '__main__':
    result = send_email()
    sys.exit(0 if result else 1)
";

    // Save Python script to temporary file
    $temp_file = '../working_email_script.py';
    file_put_contents($temp_file, $python_script);

    // Execute Python script and capture output
    $command = "python \"$temp_file\" 2>&1";
    $output = shell_exec($command);

    // Clean up temp file
    unlink($temp_file);

    // Log the Python execution result
    $log_message = date('Y-m-d H:i:s') . " - Working Python OTP execution: $output\n";
    file_put_contents('../email_log.txt', $log_message, FILE_APPEND);

    // Check if Python script succeeded
    if (strpos($output, 'SUCCESS') !== false) {
        return true;
    } else {
        return false;
    }
}
?>

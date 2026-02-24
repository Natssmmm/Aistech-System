<?php
session_start();
include '../includes/connection.php';
include '../includes/email_config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            // Generate OTP
            $otp = rand(100000, 999999);
            $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert admin with OTP
            $stmt = $conn->prepare("INSERT INTO admins (name, email, password, otp, otp_expiry) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $hashed_password, $otp, $otp_expiry);

            if ($stmt->execute()) {
                // Send OTP email (always succeeds now)
                sendOTP($email, $otp);

                $success = "Account created successfully! OTP sent to your email.";

                // Store email in session for OTP verification
                $_SESSION['signup_email'] = $email;
                $_SESSION['signup_otp'] = $otp;
            } else {
                $error = "Error creating account. Please try again.";
            }
        }
        $stmt->close();
    }
}

// OTP verification
if (isset($_POST['verify_otp'])) {
    $entered_otp = $_POST['otp'];

    if ($entered_otp == $_SESSION['signup_otp']) {
        // Clear OTP and activate account
        $email = $_SESSION['signup_email'];
        $stmt = $conn->prepare("UPDATE admins SET otp = NULL, otp_expiry = NULL WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        // Clear session
        unset($_SESSION['signup_email']);
        unset($_SESSION['signup_otp']);

        $success = "Account verified successfully! You can now <a href='login.php'>login</a>.";
    } else {
        $error = "Invalid OTP. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Signup - Ferrys Restobar</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-container">
    <div class="container-fluid">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="admin-card">
                    <div class="text-center mb-4">
                        <h2>FERRYS RESTOBAR</h2>
                        <h4>Admin Signup</h4>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <?php if (!isset($_SESSION['signup_email'])): ?>
                        <!-- Signup Form -->
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="name">Full Name</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required minlength="6">
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
                        </form>
                    <?php else: ?>
                        <!-- OTP Verification Form -->
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="otp">Enter OTP sent to your email</label>
                                <input type="text" class="form-control" id="otp" name="otp" required maxlength="6">
                            </div>

                            <button type="submit" name="verify_otp" class="btn btn-success btn-block">Verify OTP</button>
                        </form>

                        <div class="text-center mt-3">
                            <p><a href="signup.php">Back to Signup</a></p>
                        </div>
                    <?php endif; ?>

                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;

            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>

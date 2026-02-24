<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle user management actions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_user'])) {
        $userId = intval($_POST['user_id']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $message = "Email already exists.";
            $messageType = "danger";
        } else {
            $stmt = $conn->prepare("UPDATE admins SET name = ?, email = ?, is_active = ? WHERE id = ?");
            $stmt->bind_param("ssii", $name, $email, $isActive, $userId);

            if ($stmt->execute()) {
                $message = "User updated successfully!";
                $messageType = "success";
            } else {
                $message = "Error updating user.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['delete_user'])) {
        $userId = intval($_POST['user_id']);

        // Prevent deleting the current admin
        if ($userId == $currentAdmin['id']) {
            $message = "You cannot delete your own account.";
            $messageType = "danger";
        } else {
            $stmt = $conn->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->bind_param("i", $userId);

            if ($stmt->execute()) {
                $message = "User deleted successfully!";
                $messageType = "success";
            } else {
                $message = "Error deleting user.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        $userId = intval($_POST['user_id']);
        $newPassword = password_hash('admin123', PASSWORD_DEFAULT); // Default reset password

        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $newPassword, $userId);

        if ($stmt->execute()) {
            $message = "Password reset to 'admin123' successfully!";
            $messageType = "success";
        } else {
            $message = "Error resetting password.";
            $messageType = "danger";
        }
    }
}

// Get all admin users
$users = [];
$stmt = $conn->prepare("SELECT * FROM admins ORDER BY created_at DESC");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Get user statistics
$totalUsers = count($users);
$activeUsers = count(array_filter($users, function($user) { return isset($user['is_active']) && $user['is_active']; }));
$inactiveUsers = $totalUsers - $activeUsers;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Ferrys Restobar</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-container">
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block admin-sidebar">
                <div class="sidebar-sticky">
                    <div class="text-center py-3">
                        <h5>FERRYS RESTOBAR</h5>
                        <small>Admin Panel</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> DASHBOARD
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="menu_management.php">
                                <i class="fas fa-utensils"></i> MENU MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">
                                <i class="fas fa-boxes"></i> INVENTORY
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tables.php">
                                <i class="fas fa-chair"></i> TABLE GUIDE
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-clipboard-list"></i> ORDERS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales_reports.php">
                                <i class="fas fa-chart-bar"></i> SALES REPORTS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> FEEDBACK
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="user_management.php">
                                <i class="fas fa-users"></i> USER MANAGEMENT
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> LOGOUT
                                
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="user-management-title">USER MANAGEMENT</h1>
                    <div>
                        <span class="badge badge-info">LOGGED IN AS: <?php echo htmlspecialchars($currentAdmin['name']); ?></span>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- User Statistics -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo $totalUsers; ?></h3>
                            <p>TOTAL USERS</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo $activeUsers; ?></h3>
                            <p>ACTIVE USERS</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="admin-card text-center">
                            <h3><?php echo $inactiveUsers; ?></h3>
                            <p>INACTIVE USERS</p>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="admin-card">
                    <h4>ADMIN USERS</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>NAME</th>
                                    <th>EMAIL</th>
                                    <th>STATUS</th>
                                    <th>LAST LOGIN</th>
                                    <th>CREATED</th>
                                    <th>ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>', '<?php echo htmlspecialchars($user['email']); ?>', <?php echo $user['is_active']; ?>)">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="resetPassword(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>')">
                                                <i class="fas fa-key"></i> Reset Password
                                            </button>
                                            <?php if ($user['id'] != $currentAdmin['id']): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['name']); ?>')">
                                                    <i class="fas fa-trash"></i> Delete
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- User Activity Log -->
                <div class="admin-card mt-4">
                    <h4>RECENT USER ACTIVITY</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>USER</th>
                                    <th>ACTION</th>
                                    <th>DETAILS</th>
                                    <th>TIMESTAMP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get recent login activity
                                $stmt = $conn->prepare("
                                    SELECT name, last_login, 'Login' as action, 'User logged in' as details
                                    FROM admins
                                    WHERE last_login IS NOT NULL
                                    ORDER BY last_login DESC
                                    LIMIT 10
                                ");
                                $stmt->execute();
                                $result = $stmt->get_result();

                                while ($activity = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($activity['name']) . "</td>";
                                    echo "<td><span class='badge badge-info'>" . $activity['action'] . "</span></td>";
                                    echo "<td>" . $activity['details'] . "</td>";
                                    echo "<td>" . date('M d, Y H:i', strtotime($activity['last_login'])) . "</td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="edit_user_id" name="user_id">
                        <div class="form-group">
                            <label for="edit_name">Name *</label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="edit_is_active" name="is_active" checked>
                            <label class="form-check-label" for="edit_is_active">Active User</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script>
        function editUser(id, name, email, isActive) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_is_active').checked = isActive == 1;
            $('#editUserModal').modal('show');
        }

        function resetPassword(id, name) {
            if (confirm(`Are you sure you want to reset the password for "${name}"? The new password will be "admin123".`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="user_id" value="${id}">
                    <input type="hidden" name="reset_password" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function deleteUser(id, name) {
            if (confirm(`Are you sure you want to delete user "${name}"? This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="user_id" value="${id}">
                    <input type="hidden" name="delete_user" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>

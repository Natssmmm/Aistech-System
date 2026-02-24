<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle table status updates
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $tableId = intval($_POST['table_id']);
        $status = $_POST['status'];

        if (in_array($status, ['available', 'occupied', 'reserved', 'maintenance'])) {
            $stmt = $conn->prepare("UPDATE tables SET status = ? WHERE id = ?");
            $stmt->bind_param("si", $status, $tableId);

            if ($stmt->execute()) {
                $message = "Table status updated successfully!";
                $messageType = "success";
            } else {
                $message = "Error updating table status.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['add_table'])) {
        $tableNumber = intval($_POST['table_number']);
        $capacity = intval($_POST['capacity']);

        // Check if table number already exists
        $stmt = $conn->prepare("SELECT id FROM tables WHERE table_number = ?");
        $stmt->bind_param("i", $tableNumber);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $message = "Table number already exists.";
            $messageType = "danger";
        } else {
            $stmt = $conn->prepare("INSERT INTO tables (table_number, capacity, status) VALUES (?, ?, 'available')");
            $stmt->bind_param("ii", $tableNumber, $capacity);

            if ($stmt->execute()) {
                $message = "Table added successfully!";
                $messageType = "success";
            } else {
                $message = "Error adding table.";
                $messageType = "danger";
            }
        }
    } elseif (isset($_POST['remove_table'])) {
        $tableId = intval($_POST['table_id']);

        $stmt = $conn->prepare("DELETE FROM tables WHERE id = ?");
        $stmt->bind_param("i", $tableId);

        if ($stmt->execute()) {
            $message = "Table deleted successfully!";
            $messageType = "success";
        } else {
            $message = "Error deleting table.";
            $messageType = "danger";
        }
    }
}

// Get all tables
$tables = [];
$stmt = $conn->prepare("SELECT * FROM tables ORDER BY CAST(table_number AS UNSIGNED)");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $tables[] = $row;
}



// Get table statistics
$stats = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM tables GROUP BY status");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $stats[$row['status']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Table Management - Ferrys Restobar</title>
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
                            <a class="nav-link active" href="tables.php">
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
                            <a class="nav-link" href="user_management.php">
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
                    <h1 class="table-management-title">Table Management</h1>
                    <button class="btn btn-primary" data-toggle="modal" data-target="#addTableModal">
                        <i class="fas fa-plus"></i> Add Table
                    </button>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- Table Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['available'] ?? 0; ?></h3>
                            <p>Available Tables</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['occupied'] ?? 0; ?></h3>
                            <p>Occupied Tables</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['reserved'] ?? 0; ?></h3>
                            <p>Reserved Tables</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo count($tables); ?></h3>
                            <p>Total Tables</p>
                        </div>
                    </div>
                </div>

                <!-- Tables Grid -->
                <div class="admin-card">
                    <h4>Table Status Overview</h4>
                    <div class="row">
                        <?php foreach ($tables as $table): ?>
                            <div class="col-md-3 mb-3">
                                <div class="admin-card text-center table-card <?php echo 'table-' . $table['status']; ?>">
                                    <h5>Table <?php echo $table['table_number']; ?></h5>
                                    <p>Capacity: <?php echo $table['capacity']; ?> persons</p>
                                    <span class="badge badge-<?php echo getStatusBadgeClass($table['status']); ?>">
                                        <?php echo ucfirst($table['status']); ?>
                                    </span>
                                    <div class="mt-2">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="table_id" value="<?php echo $table['id']; ?>">
                                            <select name="status" class="form-control form-control-sm d-inline-block w-auto">
                                                <option value="available" <?php echo $table['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="occupied" <?php echo $table['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                                <option value="reserved" <?php echo $table['status'] == 'reserved' ? 'selected' : ''; ?>>Reserved</option>
                                                <option value="maintenance" <?php echo $table['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn btn-sm btn-primary ml-1">Update</button>
                                        </form>
                                        <form method="POST" class="d-inline ml-2" onsubmit="return confirm('Are you sure you want to delete this table?');">
                                            <input type="hidden" name="table_id" value="<?php echo $table['id']; ?>">
                                            <button type="submit" name="remove_table" class="btn btn-sm btn-danger">DELETE TABLE</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Table Modal -->
    <div class="modal fade" id="addTableModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Table</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="table_number">Table Number *</label>
                            <input type="number" class="form-control" id="table_number" name="table_number" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="capacity">Capacity (persons) *</label>
                            <input type="number" class="form-control" id="capacity" name="capacity" min="1" max="20" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_table" class="btn btn-primary">Add Table</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
</body>
</html>

<?php
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'available': return 'success';
        case 'occupied': return 'danger';
        case 'reserved': return 'warning';
        case 'maintenance': return 'secondary';
        default: return 'light';
    }
}
?>

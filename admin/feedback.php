<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Handle feedback management
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_feedback'])) {
        $feedbackId = intval($_POST['feedback_id']);

        $stmt = $conn->prepare("DELETE FROM feedback WHERE id = ?");
        $stmt->bind_param("i", $feedbackId);

        if ($stmt->execute()) {
            $message = "Feedback deleted successfully!";
            $messageType = "success";
        } else {
            $message = "Error deleting feedback.";
            $messageType = "danger";
        }
    } elseif (isset($_POST['mark_responded'])) {
        $feedbackId = intval($_POST['feedback_id']);

        $stmt = $conn->prepare("UPDATE feedback SET status = 'responded', responded_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->bind_param("i", $feedbackId);

        if ($stmt->execute()) {
            $message = "Feedback marked as responded!";
            $messageType = "success";
        } else {
            $message = "Error updating feedback status.";
            $messageType = "danger";
        }
    }
}

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$ratingFilter = isset($_GET['rating']) ? intval($_GET['rating']) : 0;

// Build query
$query = "SELECT * FROM feedback WHERE 1=1";
$params = [];
$types = '';

if ($statusFilter && $statusFilter !== 'all') {
    $query .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}

if ($ratingFilter > 0) {
    $query .= " AND rating >= ?";
    $params[] = $ratingFilter;
    $types .= 'i';
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$feedbacks = [];
while ($row = $result->fetch_assoc()) {
    $feedbacks[] = $row;
}

// Get feedback statistics
$stats = [];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM feedback GROUP BY status");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $stats[$row['status']] = $row['count'];
}

// Get average rating
$stmt = $conn->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM feedback");
$stmt->execute();
$result = $stmt->get_result();
$ratingStats = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Management - Ferrys Restobar</title>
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
                            <a class="nav-link active" href="feedback.php">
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
                    <h1 class="customer-feedback-title">Customer Feedback</h1>
                    <div>
                        <span class="badge badge-info">
                            Average Rating: <?php echo $ratingStats['avg_rating'] ? number_format($ratingStats['avg_rating'], 1) : '0.0'; ?>/5
                            (<?php echo $ratingStats['total_reviews']; ?> reviews)
                        </span>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <!-- Filters -->
                <div class="admin-card mb-4">
                    <form method="GET" class="form-inline">
                        <div class="form-group mr-3">
                            <label for="status" class="mr-2">Status:</label>
                            <select class="form-control" id="status" name="status">
                                <option value="all" <?php echo $statusFilter == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="responded" <?php echo $statusFilter == 'responded' ? 'selected' : ''; ?>>Responded</option>
                            </select>
                        </div>
                        <div class="form-group mr-3">
                            <label for="rating" class="mr-2">Min Rating:</label>
                            <select class="form-control" id="rating" name="rating">
                                <option value="0" <?php echo $ratingFilter == 0 ? 'selected' : ''; ?>>All Ratings</option>
                                <option value="5" <?php echo $ratingFilter == 5 ? 'selected' : ''; ?>>5 Stars</option>
                                <option value="4" <?php echo $ratingFilter == 4 ? 'selected' : ''; ?>>4+ Stars</option>
                                <option value="3" <?php echo $ratingFilter == 3 ? 'selected' : ''; ?>>3+ Stars</option>
                                <option value="2" <?php echo $ratingFilter == 2 ? 'selected' : ''; ?>>2+ Stars</option>
                                <option value="1" <?php echo $ratingFilter == 1 ? 'selected' : ''; ?>>1+ Stars</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </form>
                </div>

                <!-- Feedback Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['pending'] ?? 0; ?></h3>
                            <p>Pending Reviews</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $stats['responded'] ?? 0; ?></h3>
                            <p>Responded</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $ratingStats['avg_rating'] ? number_format($ratingStats['avg_rating'], 1) : '0.0'; ?></h3>
                            <p>Average Rating</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $ratingStats['total_reviews']; ?></h3>
                            <p>Total Reviews</p>
                        </div>
                    </div>
                </div>

                <!-- Feedback List -->
                <div class="admin-card">
                    <h4>Customer Reviews</h4>
                    <?php if (empty($feedbacks)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No feedback found matching your criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="feedback-list">
                            <?php foreach ($feedbacks as $feedback): ?>
                                <div class="feedback-item mb-4 p-3 border rounded">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h5 class="mb-1"><?php echo htmlspecialchars($feedback['customer_name']); ?></h5>
                                            <div class="rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $feedback['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                <?php endfor; ?>
                                                <small class="text-muted ml-2"><?php echo $feedback['rating']; ?>/5</small>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <span class="badge badge-<?php echo $feedback['status'] == 'responded' ? 'success' : 'warning'; ?>">
                                                <?php echo ucfirst($feedback['status']); ?>
                                            </span>
                                            <br>
                                            <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($feedback['created_at'])); ?></small>
                                        </div>
                                    </div>

                                    <?php if ($feedback['order_type']): ?>
                                        <p class="text-muted mb-2">
                                            <i class="fas fa-shopping-cart"></i>
                                            <?php echo ucfirst(str_replace('_', ' ', $feedback['order_type'])); ?> Order
                                        </p>
                                    <?php endif; ?>

                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($feedback['comments'])); ?></p>

                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <?php if ($feedback['status'] == 'pending'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                                    <button type="submit" name="mark_responded" class="btn btn-sm btn-success">
                                                        <i class="fas fa-check"></i> Mark as Responded
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="feedback_id" value="<?php echo $feedback['id']; ?>">
                                            <button type="submit" name="delete_feedback" class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete this feedback?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
</body>
</html>

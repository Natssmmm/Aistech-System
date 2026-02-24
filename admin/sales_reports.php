<?php
include '../includes/session.php';
requireAdminLogin();
include '../includes/connection.php';

$currentAdmin = getCurrentAdmin();

// Get date range for reports
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get sales data from sales_reports table for accurate tracking
$salesData = [];
$totalRevenue = 0;
$totalOrders = 0;
$cashPayments = 0;
$gcashPayments = 0;

// Daily sales breakdown from sales_reports table
$stmt = $conn->prepare("
    SELECT date,
           total_orders as orders_count,
           total_sales as daily_revenue,
           cash_payments as cash_total,
           gcash_payments as gcash_total
    FROM sales_reports
    WHERE date BETWEEN ? AND ?
    ORDER BY date DESC
");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $salesData[] = $row;
    $totalRevenue += $row['daily_revenue'];
    $totalOrders += $row['orders_count'];
    $cashPayments += $row['cash_total'];
    $gcashPayments += $row['gcash_total'];
}

// Top selling items from all orders (both paid and unpaid for inventory tracking)
$topItems = [];
$stmt = $conn->prepare("
    SELECT m.name, m.category, SUM(oi.quantity) as total_quantity, SUM(oi.subtotal) as total_revenue
    FROM order_items oi
    JOIN menus m ON oi.menu_id = m.id
    JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY m.id, m.name, m.category
    ORDER BY total_quantity DESC
    LIMIT 10
");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $topItems[] = $row;
}

// Order type breakdown from all orders
$orderTypes = [];
$stmt = $conn->prepare("
    SELECT order_type, COUNT(*) as count, SUM(total_amount) as revenue
    FROM orders
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY order_type
");
$stmt->bind_param("ss", $startDate, $endDate);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $orderTypes[$row['order_type']] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports - Ferrys Restobar</title>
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
                            <a class="nav-link active" href="sales_reports.php">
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
                    <h1 class="sales-reports-title">Sales Reports</h1>
                    <button class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>

                <!-- Date Range Filter -->
                <div class="admin-card mb-4">
                    <form method="GET" class="form-inline">
                        <div class="form-group mr-3">
                            <label for="start_date" class="mr-2">From:</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                        </div>
                        <div class="form-group mr-3">
                            <label for="end_date" class="mr-2">To:</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                    </form>
                </div>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3>₱<?php echo number_format($totalRevenue, 2); ?></h3>
                            <p>Total Revenue</p>
                            <small><?php echo $startDate; ?> to <?php echo $endDate; ?></small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3><?php echo $totalOrders; ?></h3>
                            <p>Total Orders</p>
                            <small>Average: ₱<?php echo $totalOrders > 0 ? number_format($totalRevenue / $totalOrders, 2) : '0.00'; ?>/order</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3>₱<?php echo number_format($cashPayments, 2); ?></h3>
                            <p>Cash Payments</p>
                            <small><?php echo $totalRevenue > 0 ? round(($cashPayments / $totalRevenue) * 100, 1) : 0; ?>% of total</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="admin-card text-center">
                            <h3>₱<?php echo number_format($gcashPayments, 2); ?></h3>
                            <p>GCash Payments</p>
                            <small><?php echo $totalRevenue > 0 ? round(($gcashPayments / $totalRevenue) * 100, 1) : 0; ?>% of total</small>
                        </div>
                    </div>
                </div>

                <!-- Order Types Breakdown -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="admin-card">
                            <h4>Order Types</h4>
                            <div class="table-responsive">
                                <table class="table admin-table">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Orders</th>
                                            <th>Revenue</th>
                                            <th>Average</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($orderTypes as $type => $data): ?>
                                            <tr>
                                                <td><?php echo ucfirst(str_replace('_', ' ', $type)); ?></td>
                                                <td><?php echo $data['count']; ?></td>
                                                <td>₱<?php echo number_format($data['revenue'], 2); ?></td>
                                                <td>₱<?php echo $data['count'] > 0 ? number_format($data['revenue'] / $data['count'], 2) : '0.00'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="admin-card">
                            <h4>Top Selling Items</h4>
                            <div class="table-responsive">
                                <table class="table admin-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Category</th>
                                            <th>Quantity Sold</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($topItems as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                                <td><?php echo ucfirst($item['category']); ?></td>
                                                <td><?php echo $item['total_quantity']; ?></td>
                                                <td>₱<?php echo number_format($item['total_revenue'], 2); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Daily Sales Chart -->
                <div class="admin-card">
                    <h4>Daily Sales Breakdown</h4>
                    <div class="table-responsive">
                        <table class="table admin-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Orders</th>
                                    <th>Total Revenue</th>
                                    <th>Cash</th>
                                    <th>GCash</th>
                                    <th>Average Order</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($salesData as $day): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($day['date'])); ?></td>
                                        <td><?php echo $day['orders_count']; ?></td>
                                        <td>₱<?php echo number_format($day['daily_revenue'], 2); ?></td>
                                        <td>₱<?php echo number_format($day['cash_total'], 2); ?></td>
                                        <td>₱<?php echo number_format($day['gcash_total'], 2); ?></td>
                                        <td>₱<?php echo $day['orders_count'] > 0 ? number_format($day['daily_revenue'] / $day['orders_count'], 2) : '0.00'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
</body>
</html>

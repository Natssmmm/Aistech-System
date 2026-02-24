<?php
include '../includes/connection.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Orders - Ferrys Restobar</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        body {
            background-color: #000000 !important;
            background: linear-gradient(135deg, #000000 0%, #1a1a1a 100%) !important;
            color: #ffffff;
            min-height: 100vh;
        }

        html {
            background-color: #000000 !important;
        }

        .kitchen-header {
            background: linear-gradient(135deg, #1a1a1a 0%, #000000 100%);
            border: 3px solid #ffd700;
            border-radius: 15px;
            margin: 20px 0;
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.3);
        }

        .kitchen-title {
            font-size: 2.5rem;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.7);
        }

        .time-display {
            font-size: 1.8rem;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
        }

        .section-header {
            font-size: 1.8rem;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 215, 0, 0.1);
            border-radius: 10px;
            border: 2px solid #ffd700;
        }

        .no-orders-message {
            font-size: 1.3rem;
            color: #ffd700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
            padding: 30px;
            background: rgba(255, 215, 0, 0.05);
            border-radius: 10px;
            border: 1px solid #ffd700;
        }

        .order-card {
            background: rgba(255, 215, 0, 0.1);
            border: 2px solid #ffd700;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            color: #ffffff;
            box-shadow: 0 4px 8px rgba(255, 215, 0, 0.2);
            transition: all 0.3s ease;
        }

        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(255, 215, 0, 0.3);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #ffd700;
        }

        .order-number {
            font-size: 1.8rem;
            font-weight: bold;
            color: #ffd700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
        }

        .order-time {
            font-size: 1.4rem;
            font-weight: bold;
            color: #ffffff;
        }

        .order-type {
            font-size: 1.3rem;
            font-weight: bold;
            color: #ffd700;
            background: rgba(255, 215, 0, 0.2);
            padding: 8px 15px;
            border-radius: 20px;
            border: 1px solid #ffd700;
        }

        .order-table {
            font-size: 1.3rem;
            font-weight: bold;
            color: #ffd700;
            margin-bottom: 15px;
            text-align: center;
            background: rgba(255, 215, 0, 0.1);
            padding: 8px;
            border-radius: 8px;
        }

        .order-items {
            margin-bottom: 15px;
        }

        .order-item {
            font-size: 1.4rem;
            color: #ffffff;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 215, 0, 0.3);
        }

        .order-total {
            font-size: 1.6rem;
            font-weight: bold;
            color: #ffd700;
            text-align: center;
            background: rgba(255, 215, 0, 0.2);
            padding: 12px;
            border-radius: 10px;
            border: 2px solid #ffd700;
            margin-top: 15px;
        }

        .btn-order-action {
            font-size: 1.2rem;
            font-weight: bold;
            padding: 12px 24px;
            border: 2px solid #ffd700;
            border-radius: 8px;
            margin: 0 5px;
            transition: all 0.3s ease;
            text-transform: uppercase;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
        }

        .btn-order-action.btn-primary {
            background: rgba(255, 215, 0, 0.1);
            border-color: #ffd700;
            color: #ffd700;
        }

        .btn-order-action.btn-primary:hover {
            background: #ffd700;
            color: #000000;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 215, 0, 0.3);
        }

        .btn-order-action.btn-success {
            background: rgba(40, 167, 69, 0.1);
            border-color: #28a745;
            color: #28a745;
        }

        .btn-order-action.btn-success:hover {
            background: #28a745;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }

        .btn-order-action.btn-secondary {
            background: rgba(108, 117, 125, 0.1);
            border-color: #6c757d;
            color: #6c757d;
        }

        .btn-order-action.btn-secondary:hover {
            background: #6c757d;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
        }

        .btn-admin {
            font-size: 1.2rem;
            font-weight: bold;
            padding: 12px 24px;
            border: 2px solid #ffd700;
            border-radius: 8px;
            background: rgba(255, 215, 0, 0.1);
            color: #ffd700;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.7);
            transition: all 0.3s ease;
        }

        .btn-admin:hover {
            background: #ffd700;
            color: #000000;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(255, 215, 0, 0.3);
        }
    </style>
</head>
<body class="kitchen-container">
    <div class="container-fluid">
        <div class="row">
            <!-- Header -->
            <div class="col-12 kitchen-header p-4">
                <div class="row align-items-center">
                    <div class="col-md-6 text-center">
                        <h1 class="kitchen-title mb-0">KITCHEN ORDERS - FERRYS RESTOBAR</h1>
                    </div>
                    <div class="col-md-6 text-right">
                        <div class="time-display mb-3" id="current-time"></div>
                        <a href="../admin/dashboard.php" class="btn btn-admin">BACK TO ADMIN</a>
                    </div>
                </div>
            </div>

            <!-- Orders Display -->
            <div class="col-12">
                <div class="row">
                    <!-- Pending Orders -->
                    <div class="col-md-4">
                        <div class="section-header text-center">🟡 PENDING ORDERS</div>
                        <div id="pending-orders">
                            <!-- Pending orders will be loaded here -->
                        </div>
                    </div>

                    <!-- Preparing Orders -->
                    <div class="col-md-4">
                        <div class="section-header text-center">🔵 PREPARING ORDERS</div>
                        <div id="preparing-orders">
                            <!-- Preparing orders will be loaded here -->
                        </div>
                    </div>

                    <!-- Ready Orders -->
                    <div class="col-md-4">
                        <div class="section-header text-center">🟢 READY TO SERVE</div>
                        <div id="ready-orders">
                            <!-- Ready orders will be loaded here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/jquery.min.js"></script>
    <script src="../assets/bootstrap.min.js"></script>
    <script>
        // Update current time
        function updateTime() {
            const now = new Date();
            document.getElementById('current-time').textContent = now.toLocaleTimeString();
        }
        setInterval(updateTime, 1000);
        updateTime();

        // Load orders
        async function loadOrders() {
            try {
                const response = await fetch('../api/get_orders.php');
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const orders = await response.json();

                displayOrders(orders);
            } catch (error) {
                console.error('Error loading orders:', error);
                // Show error message in the UI
                const pendingContainer = document.getElementById('pending-orders');
                const preparingContainer = document.getElementById('preparing-orders');
                const readyContainer = document.getElementById('ready-orders');

                const errorMsg = document.createElement('div');
                errorMsg.className = 'alert alert-danger text-center';
                errorMsg.innerHTML = '<h5>Error Loading Orders</h5><p>Please check your connection and try again.</p>';

                pendingContainer.innerHTML = '';
                preparingContainer.innerHTML = '';
                readyContainer.innerHTML = '';

                pendingContainer.appendChild(errorMsg.cloneNode(true));
                preparingContainer.appendChild(errorMsg.cloneNode(true));
                readyContainer.appendChild(errorMsg.cloneNode(true));
            }
        }

        function displayOrders(orders) {
            const pendingContainer = document.getElementById('pending-orders');
            const preparingContainer = document.getElementById('preparing-orders');
            const readyContainer = document.getElementById('ready-orders');

            // Clear containers
            pendingContainer.innerHTML = '';
            preparingContainer.innerHTML = '';
            readyContainer.innerHTML = '';

            orders.forEach(order => {
                const orderElement = createOrderElement(order);

                switch (order.order_status) {
                    case 'pending':
                        pendingContainer.appendChild(orderElement);
                        break;
                    case 'preparing':
                        preparingContainer.appendChild(orderElement);
                        break;
                    case 'ready':
                        readyContainer.appendChild(orderElement);
                        break;
                }
            });

            // Show message if no orders
            if (orders.length === 0) {
                const noOrdersMsg = document.createElement('div');
                noOrdersMsg.className = 'no-orders-message text-center';
                noOrdersMsg.innerHTML = '<h5>No orders at the moment</h5><p>New orders will appear here automatically</p>';
                pendingContainer.appendChild(noOrdersMsg.cloneNode(true));
                preparingContainer.appendChild(noOrdersMsg.cloneNode(true));
                readyContainer.appendChild(noOrdersMsg.cloneNode(true));
            }
        }

        function createOrderElement(order) {
            const div = document.createElement('div');
            div.className = `order-card ${order.order_status}`;

            let actionButtons = '';
            if (order.order_status === 'pending') {
                actionButtons = `<button class="btn-order-action btn-primary" onclick="updateOrderStatus(${order.id}, 'preparing')">START PREPARING</button>`;
            } else if (order.order_status === 'preparing') {
                actionButtons = `<button class="btn-order-action btn-success" onclick="updateOrderStatus(${order.id}, 'ready')">MARK READY</button>`;
            } else if (order.order_status === 'ready') {
                actionButtons = `<button class="btn-order-action btn-secondary" onclick="updateOrderStatus(${order.id}, 'served')">MARK SERVED</button>`;
            }

            div.innerHTML = `
                <div class="order-header">
                    <div class="order-number">ORDER #${order.id}</div>
                    <div class="order-time">${new Date(order.created_at).toLocaleTimeString()}</div>
                </div>
                <div class="order-type">${order.order_type === 'dine_in' ? 'DINE IN' : 'TAKE OUT'}</div>
                ${order.table_number ? `<div class="order-table">TABLE: ${order.table_number}</div>` : ''}
                <div class="order-items">
                    ${order.items.map(item => `
                        <div class="order-item">
                            <strong>${item.name.toUpperCase()}</strong> ${item.size !== 'regular' ? '(' + item.size.toUpperCase() + ')' : ''} x${item.quantity}
                        </div>
                    `).join('')}
                </div>
                <div class="order-total">TOTAL: ₱${parseFloat(order.total_amount).toFixed(2)}</div>
                <div class="text-center mt-3">
                    ${actionButtons}
                </div>
            `;

            return div;
        }

        async function updateOrderStatus(orderId, status) {
            try {
                const response = await fetch(`../api/update_order_status.php?order_id=${orderId}&status=${status}`, {
                    method: 'POST'
                });

                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        loadOrders(); // Refresh orders
                    } else {
                        throw new Error(result.message || 'Failed to update order status');
                    }
                } else {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
            } catch (error) {
                console.error('Error updating order status:', error);
            }
        }

        // Load orders on page load
        loadOrders();

        // Refresh orders every 30 seconds
        setInterval(loadOrders, 30000);

        // Add notification function
        function showNotification(message, type) {
            alert(message);
        }
    </script>
</body>
</html>

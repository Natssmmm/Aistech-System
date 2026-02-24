// Ferrys Restobar Kiosk System - Main JavaScript

// Cart functionality
class Cart {
    constructor() {
        this.items = JSON.parse(localStorage.getItem('cart')) || [];
        this.updateCartDisplay();
    }

    addItem(item) {
        // Check if item is in stock before adding
        if (!item.in_stock || item.stock_quantity <= 0) {
            this.showNotification('Sorry, this item is currently out of stock!', 'error');
            return;
        }

        // Check if adding this quantity would exceed available stock
        const existingItem = this.items.find(cartItem =>
            cartItem.id === item.id && cartItem.size === item.size
        );

        const currentQuantity = existingItem ? existingItem.quantity : 0;
        const totalQuantity = currentQuantity + item.quantity;

        if (totalQuantity > item.stock_quantity) {
            this.showNotification(`You have reached the stock limit! Only ${item.stock_quantity} items available in stock.`, 'warning');
            return;
        }

        if (existingItem) {
            existingItem.quantity += item.quantity;
        } else {
            this.items.push(item);
        }

        this.saveCart();
        this.updateCartDisplay();
        this.showNotification('Item added to cart!', 'success');
    }

    removeItem(itemId, size = 'regular') {
        this.items = this.items.filter(item =>
            !(item.id === itemId && item.size === size)
        );
        this.saveCart();
        this.updateCartDisplay();
    }

    removeItemByIndex(index) {
        if (index >= 0 && index < this.items.length) {
            this.items.splice(index, 1);
            this.saveCart();
            this.updateCartDisplay();
        }
    }

    updateQuantity(itemId, size, quantity) {
        const item = this.items.find(item =>
            item.id === itemId && item.size === size
        );

        if (item) {
            // Check if new quantity would exceed stock limit
            if (quantity > item.stock_quantity) {
                this.showNotification(`Cannot add more! Only ${item.stock_quantity} items available in stock.`, 'warning');
                return;
            }

            item.quantity = quantity;
            if (quantity <= 0) {
                this.removeItem(itemId, size);
            } else {
                this.saveCart();
                this.updateCartDisplay();
            }
        }
    }

    getTotal() {
        return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
    }

    getItemCount() {
        return this.items.reduce((count, item) => count + item.quantity, 0);
    }

    clearCart() {
        this.items = [];
        this.saveCart();
        this.updateCartDisplay();
    }

    saveCart() {
        localStorage.setItem('cart', JSON.stringify(this.items));
    }

    updateCartDisplay() {
        const cartCount = document.getElementById('cart-count');
        if (cartCount) {
            cartCount.textContent = this.getItemCount();
        }

        const cartItems = document.getElementById('cart-items');
        const cartTotal = document.getElementById('cart-total');

        if (cartItems) {
            cartItems.innerHTML = '';
            this.items.forEach((item, index) => {
                const itemElement = this.createCartItemElement(item, index);
                cartItems.appendChild(itemElement);
            });
        }

        if (cartTotal) {
            cartTotal.textContent = '₱' + this.getTotal().toFixed(2);
        }

        // Update plus buttons state based on stock limits
        this.updatePlusButtonsState();
    }

    updatePlusButtonsState() {
        // Update all plus buttons in cart items
        const plusButtons = document.querySelectorAll('.plus-btn');
        plusButtons.forEach(button => {
            const itemId = parseInt(button.getAttribute('onclick').match(/cart\.updateQuantity\((\d+)/)[1]);
            const size = button.getAttribute('onclick').match(/'([^']+)'/)[1];

            const item = this.items.find(item => item.id === itemId && item.size === size);
            if (item) {
                button.disabled = item.quantity >= item.stock_quantity;
                if (item.quantity >= item.stock_quantity) {
                    button.style.opacity = '0.5';
                    button.style.cursor = 'not-allowed';
                } else {
                    button.style.opacity = '1';
                    button.style.cursor = 'pointer';
                }
            }
        });
    }

    createCartItemElement(item, index) {
        const div = document.createElement('div');
        div.className = 'cart-item';
        div.innerHTML = `
            <img src="${item.image ? item.image : 'placeholder.jpg'}" alt="${item.name}" class="cart-item-image" onerror="this.src='placeholder.jpg'">
            <div class="cart-item-details">
                <div class="cart-item-title">${item.name} ${item.size !== 'regular' ? '(' + item.size + ')' : ''}</div>
                <div class="cart-item-price">₱${item.price.toFixed(2)}</div>
            </div>
            <div class="quantity-controls">
                <button class="quantity-btn" onclick="cart.updateQuantity(${item.id}, '${item.size}', ${item.quantity - 1})">-</button>
                <span class="quantity-display">${item.quantity}</span>
                <button class="quantity-btn plus-btn" onclick="cart.updateQuantity(${item.id}, '${item.size}', ${item.quantity + 1})" ${item.quantity >= item.stock_quantity ? 'disabled' : ''}>+</button>
            </div>
            <button class="btn btn-danger btn-sm remove-btn" data-index="${index}" style="cursor: pointer;">Remove</button>
        `;

        // Add event listener for remove button
        const removeBtn = div.querySelector('.remove-btn');
        removeBtn.addEventListener('click', function() {
            const itemIndex = parseInt(this.getAttribute('data-index'));
            cart.removeItemByIndex(itemIndex);
        });

        return div;
    }

    showNotification(message, type = 'info') {
        // Create overlay
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 10000;
            display: flex;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-out;
        `;

        // Create notification box
        const notificationBox = document.createElement('div');
        notificationBox.className = `professional-notification ${type}`;
        notificationBox.style.cssText = `
            background: white;
            border-radius: 12px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            text-align: center;
            position: relative;
            animation: slideDown 0.3s ease-out;
            border: 3px solid white;
        `;

        // Create icon based on type
        const icons = {
            'success': '✅',
            'error': '❌',
            'warning': '⚠️',
            'info': 'ℹ️'
        };

        const icon = icons[type] || 'ℹ️';

        notificationBox.innerHTML = `
            <div style="font-size: 48px; margin-bottom: 15px;">${icon}</div>
            <div style="font-size: 16px; color: #333; line-height: 1.5; margin-bottom: 20px;">${message}</div>
            <button onclick="this.closest('.professional-notification').parentElement.remove()" style="
                background-color: #007bff;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                font-size: 14px;
                min-width: 100px;
                font-weight: 500;
            ">OK</button>
        `;

        overlay.appendChild(notificationBox);
        document.body.appendChild(overlay);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (overlay.parentElement) {
                overlay.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(() => {
                    if (overlay.parentElement) {
                        document.body.removeChild(overlay);
                    }
                }, 300);
            }
        }, 5000);

        // Click overlay to close
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.style.animation = 'fadeOut 0.3s ease-out';
                setTimeout(() => {
                    if (overlay.parentElement) {
                        document.body.removeChild(overlay);
                    }
                }, 300);
            }
        });
    }
}

// Initialize cart
const cart = new Cart();

// AJAX helper functions
function makeRequest(url, method = 'GET', data = null) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');

        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    resolve(response);
                } catch (e) {
                    resolve(xhr.responseText);
                }
            } else {
                reject(new Error(`HTTP ${xhr.status}: ${xhr.statusText}`));
            }
        };

        xhr.onerror = function() {
            reject(new Error('Network error'));
        };

        if (data) {
            xhr.send(JSON.stringify(data));
        } else {
            xhr.send();
        }
    });
}

// Load menu items
async function loadMenuItems(category = null) {
    try {
        let url = '../api/get_menu.php';
        if (category) {
            url += `?category=${category}`;
        }

        const items = await makeRequest(url);

        // Process items to ensure images are loaded correctly
        const processedItems = items.map(item => {
            if (item.image) {
                // Ensure image path is correct for kiosk
                item.image = item.image.startsWith('../') ? item.image : '../' + item.image;
            }
            return item;
        });

        displayMenuItems(processedItems);
    } catch (error) {
        console.error('Error loading menu items:', error);
        showNotification('Error loading menu items', 'error');
    }
}

// Display menu items
function displayMenuItems(items) {
    const container = document.getElementById('menu-container');
    const outOfStockMessage = document.getElementById('out-of-stock-message');

    if (!container) return;

    container.innerHTML = '';

    if (items.length === 0) {
        // Show out of stock message when no items are available
        if (outOfStockMessage) {
            outOfStockMessage.style.display = 'block';
        }
        return;
    }

    // Hide out of stock message if there are items
    if (outOfStockMessage) {
        outOfStockMessage.style.display = 'none';
    }

    items.forEach(item => {
        const itemElement = createMenuItemElement(item);
        container.appendChild(itemElement);
    });
}

// Create menu item element
function createMenuItemElement(item) {
    const div = document.createElement('div');
    const isOutOfStock = !item.in_stock || item.stock_quantity <= 0;
    const stockText = isOutOfStock ? 'Out of Stock' : `${item.stock_quantity} ${item.stock_unit}`;

    div.className = `menu-item ${isOutOfStock ? 'out-of-stock' : ''}`;
    div.innerHTML = `
        <img src="${item.image ? item.image : 'placeholder.jpg'}" alt="${item.name}" class="menu-image" onerror="this.src='placeholder.jpg'">
        <div class="menu-content">
            <h5 class="menu-title">${item.name}</h5>
            <p class="menu-price">₱${parseFloat(item.price).toFixed(2)}</p>
            <p class="menu-description">${item.description || ''}</p>
            <p class="stock-info ${isOutOfStock ? 'text-danger' : 'text-success'}">
                <small>${stockText}</small>
            </p>
            ${item.category === 'drinks' ? `
                <div class="size-selection mb-3">
                    <button class="btn btn-outline-primary btn-sm size-btn active" data-size="regular">Regular</button>
                    <button class="btn btn-outline-primary btn-sm size-btn" data-size="large">Large (+₱20)</button>
                </div>
            ` : ''}
            <button class="btn ${isOutOfStock ? 'btn-secondary' : 'btn-success'} btn-block add-to-cart-btn"
                    data-id="${item.id}"
                    data-name="${item.name}"
                    data-price="${item.price}"
                    data-stock="${item.stock_quantity}"
                    data-unit="${item.stock_unit}"
                    data-in-stock="${item.in_stock ? 1 : 0}"
                    ${isOutOfStock ? 'disabled' : ''}>
                <i class="fas fa-shopping-cart"></i> ${isOutOfStock ? 'Out of Stock' : 'Add to Cart'}
            </button>
        </div>
    `;

    // Add event listeners
    const addToCartBtn = div.querySelector('.add-to-cart-btn');
    const sizeBtns = div.querySelectorAll('.size-btn');

    addToCartBtn.addEventListener('click', function() {
        const itemId = this.dataset.id;
        const itemName = this.dataset.name;
        const basePrice = parseFloat(this.dataset.price);
        const stockQuantity = parseInt(this.dataset.stock);
        const stockUnit = this.dataset.unit;
        const inStock = this.dataset.inStock === '1';
        let size = 'regular';
        let price = basePrice;

        if (item.category === 'drinks') {
            const activeSizeBtn = div.querySelector('.size-btn.active');
            size = activeSizeBtn ? activeSizeBtn.dataset.size : 'regular';
            price = size === 'large' ? basePrice + 20 : basePrice;
        }

        cart.addItem({
            id: parseInt(itemId),
            name: itemName,
            price: price,
            size: size,
            quantity: 1,
            image: item.image,
            stock_quantity: stockQuantity,
            stock_unit: stockUnit,
            in_stock: inStock
        });
    });

    sizeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            sizeBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const size = this.dataset.size;
            const basePrice = parseFloat(addToCartBtn.dataset.price);
            const newPrice = size === 'large' ? basePrice + 20 : basePrice;

            // Update button text to show current price
            addToCartBtn.innerHTML = `<i class="fas fa-shopping-cart"></i> Add to Cart - ₱${newPrice.toFixed(2)}`;
        });
    });

    return div;
}

// Load tables for dine-in
async function loadTables() {
    try {
        const tables = await makeRequest('../api/get_tables.php');
        displayTables(tables);
    } catch (error) {
        console.error('Error loading tables:', error);
    }
}

// Display tables
function displayTables(tables) {
    const container = document.getElementById('tables-container');
    if (!container) return;

    container.innerHTML = '';

    tables.forEach(table => {
        const tableElement = document.createElement('div');
        tableElement.className = `table-item ${table.status}`;
        tableElement.innerHTML = `
            <div class="table-number">Table ${table.table_number}</div>
            <div class="table-status">${table.status}</div>
            <div class="table-capacity">Capacity: ${table.capacity}</div>
        `;

        if (table.status === 'available') {
            const selectTableHandler = function() {
                selectTable(table.id, table.table_number, tableElement);
            };

            tableElement.addEventListener('click', selectTableHandler);
            tableElement.addEventListener('touchstart', selectTableHandler);
            tableElement.style.cursor = 'pointer';
            tableElement.style.userSelect = 'none';
            tableElement.style.webkitTapHighlightColor = 'transparent';
        }

        container.appendChild(tableElement);
    });
}

// Select table
function selectTable(tableId, tableNumber, element) {
    document.querySelectorAll('.table-item').forEach(item => {
        item.classList.remove('selected');
    });

    element.classList.add('selected');

    // Store selected table
    localStorage.setItem('selectedTable', JSON.stringify({ id: tableId, number: tableNumber }));

    // Enable checkout button
    const checkoutBtn = document.getElementById('checkout-btn');
    if (checkoutBtn) {
        checkoutBtn.disabled = false;
    }
}

// Submit order
async function submitOrder(orderData) {
    try {
        const response = await makeRequest('../api/submit_order.php', 'POST', orderData);
        return response;
    } catch (error) {
        console.error('Error submitting order:', error);
        throw error;
    }
}

// Generate QR Code for GCash
function generateGCashQR(amount) {
    // This is a placeholder - in real implementation, you'd integrate with GCash API
    const qrContainer = document.getElementById('qr-code');
    if (qrContainer) {
        qrContainer.innerHTML = `
            <div style="text-align: center; padding: 2rem;">
                <div style="font-size: 2rem; margin-bottom: 1rem;">📱</div>
                <p>Scan this QR code to pay ₱${amount.toFixed(2)} via GCash</p>
                <div style="background: #f0f0f0; padding: 2rem; border-radius: 10px; margin: 1rem 0;">
                    <div style="width: 150px; height: 150px; background: #000; margin: 0 auto; border-radius: 10px;"></div>
                    <p style="margin-top: 1rem; font-size: 0.9rem; color: #666;">QR Code Placeholder</p>
                </div>
                <p>After payment, please inform the counter staff.</p>
            </div>
        `;
    }
}

// Print receipt
function printReceipt(orderData) {
    // Calculate tax (12% VAT for Philippines)
    const subtotal = orderData.total / 1.12;
    const tax = orderData.total - subtotal;

    // Create a hidden iframe for printing
    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    document.body.appendChild(iframe);

    const printDocument = iframe.contentWindow.document;
    printDocument.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Receipt - Ferrys Restobar</title>
            <style>
                body {
                    font-family: 'Courier New', monospace;
                    max-width: 300px;
                    margin: 0 auto;
                    padding: 10px;
                    line-height: 1.4;
                }
                .header {
                    text-align: center;
                    margin-bottom: 15px;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                }
                .logo {
                    width: 80px;
                    height: auto;
                    margin-bottom: 10px;
                }
                .restaurant-name {
                    font-size: 18px;
                    font-weight: bold;
                    margin: 5px 0;
                }
                .order-info {
                    font-size: 12px;
                    margin: 3px 0;
                }
                .table-info {
                    text-align: center;
                    margin: 10px 0;
                    font-weight: bold;
                    font-size: 14px;
                }
                .items-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 15px 0;
                }
                .items-table th, .items-table td {
                    text-align: left;
                    padding: 3px 0;
                    font-size: 12px;
                }
                .items-table .qty {
                    text-align: center;
                    width: 30px;
                }
                .items-table .price {
                    text-align: right;
                    width: 60px;
                }
                .item-name {
                    font-weight: bold;
                }
                .totals-section {
                    border-top: 1px solid #000;
                    margin-top: 10px;
                    padding-top: 10px;
                }
                .total-row {
                    display: flex;
                    justify-content: space-between;
                    margin: 3px 0;
                    font-size: 12px;
                }
                .total-row.final {
                    font-weight: bold;
                    font-size: 14px;
                    border-top: 1px solid #000;
                    padding-top: 5px;
                    margin-top: 5px;
                }
                .footer {
                    text-align: center;
                    margin-top: 20px;
                    font-size: 11px;
                    border-top: 1px dashed #000;
                    padding-top: 10px;
                }
                .thank-you {
                    font-weight: bold;
                    margin-bottom: 5px;
                }
                .contact-info {
                    margin-top: 5px;
                }
            </style>
        </head>
        <body>
            <div class="header">
                <img src="../images/logoferrys.jpg" alt="Ferrys Restobar Logo" class="logo" onerror="this.style.display='none'">
                <div class="restaurant-name">FERRYS RESTOBAR</div>
                <div class="order-info">Order #${orderData.id}</div>
                <div class="order-info">${new Date().toLocaleDateString()} ${new Date().toLocaleTimeString()}</div>
                ${orderData.tableNumber ? `<div class="table-info">Table: ${orderData.tableNumber}</div>` : ''}
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="qty">Qty</th>
                        <th class="price">Price</th>
                    </tr>
                </thead>
                <tbody>
                    ${orderData.items.map(item => `
                        <tr>
                            <td class="item-name">${item.name}${item.size !== 'regular' ? ' (' + item.size + ')' : ''}</td>
                            <td class="qty">${item.quantity}</td>
                            <td class="price">₱${(item.price * item.quantity).toFixed(2)}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>

            <div class="totals-section">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>₱${subtotal.toFixed(2)}</span>
                </div>
                <div class="total-row">
                    <span>Tax (12%):</span>
                    <span>₱${tax.toFixed(2)}</span>
                </div>
                <div class="total-row final">
                    <span>TOTAL:</span>
                    <span>₱${orderData.total.toFixed(2)}</span>
                </div>
            </div>

            <div class="footer">
                <div class="thank-you">Thank you for dining with us!</div>
                <div class="contact-info">
                    Visit us again soon<br>
                    Phone: (123) 456-7890<br>
                    Email: info@ferrysrestobar.com
                </div>
            </div>
        </body>
        </html>
    `);
    printDocument.close();

    // Print directly without opening new tab
    iframe.contentWindow.print();

    // Clean up the iframe after printing
    setTimeout(() => {
        document.body.removeChild(iframe);
    }, 1000);
}

// Kitchen order management
async function loadKitchenOrders() {
    try {
        const orders = await makeRequest('../api/get_orders.php');
        displayKitchenOrders(orders);
    } catch (error) {
        console.error('Error loading orders:', error);
    }
}

function displayKitchenOrders(orders) {
    const container = document.getElementById('orders-container');
    if (!container) return;

    container.innerHTML = '';

    orders.forEach(order => {
        const orderElement = createOrderElement(order);
        container.appendChild(orderElement);
    });
}

function createOrderElement(order) {
    const div = document.createElement('div');
    div.className = `order-card ${order.status}`;
    div.innerHTML = `
        <div class="order-header">
            <div>
                <div class="order-number">Order #${order.id}</div>
                <div class="order-time">${order.created_at}</div>
            </div>
            <div class="order-type">${order.order_type === 'dine_in' ? 'Dine In' : 'Take Out'}</div>
        </div>
        ${order.table_id ? `<div class="order-table">Table: ${order.table_number}</div>` : ''}
        <div class="order-items">
            ${order.items.map(item => `
                <div class="order-item">
                    <span>${item.name} ${item.size !== 'regular' ? '(' + item.size + ')' : ''} x${item.quantity}</span>
                    <span>₱${(item.price * item.quantity).toFixed(2)}</span>
                </div>
            `).join('')}
        </div>
        <div class="order-total">Total: ₱${parseFloat(order.total_amount).toFixed(2)}</div>
        <div class="order-actions">
            ${order.status === 'pending' ? `<button class="btn btn-primary" onclick="updateOrderStatus(${order.id}, 'preparing')">Start Preparing</button>` : ''}
            ${order.status === 'preparing' ? `<button class="btn btn-success" onclick="updateOrderStatus(${order.id}, 'ready')">Mark Ready</button>` : ''}
            ${order.status === 'ready' ? `<button class="btn btn-secondary" onclick="updateOrderStatus(${order.id}, 'served')">Mark Served</button>` : ''}
        </div>
    `;
    return div;
}

async function updateOrderStatus(orderId, status) {
    try {
        await makeRequest(`../api/update_order_status.php?order_id=${orderId}&status=${status}`, 'POST');
        loadKitchenOrders(); // Refresh orders
        showNotification(`Order #${orderId} status updated to ${status}`, 'success');
    } catch (error) {
        console.error('Error updating order status:', error);
        showNotification('Error updating order status', 'error');
    }
}

// Admin functions
async function loadAdminData() {
    try {
        const [menus, inventory, orders, tables] = await Promise.all([
            makeRequest('api/get_menus.php'),
            makeRequest('api/get_inventory.php'),
            makeRequest('api/get_orders.php'),
            makeRequest('api/get_tables.php')
        ]);

        displayAdminMenus(menus);
        displayAdminInventory(inventory);
        displayAdminOrders(orders);
        displayAdminTables(tables);
    } catch (error) {
        console.error('Error loading admin data:', error);
    }
}

// Dashboard real-time update functions
async function loadDashboardStats() {
    try {
        const stats = await makeRequest('../api/get_dashboard_stats.php');
        updateDashboardStats(stats);
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
    }
}

function updateDashboardStats(stats) {
    // Update statistics cards
    const totalOrdersEl = document.getElementById('total-orders');
    const totalSalesEl = document.getElementById('total-sales');
    const pendingOrdersEl = document.getElementById('pending-orders');
    const availableTablesEl = document.getElementById('available-tables');

    if (totalOrdersEl) totalOrdersEl.textContent = stats.total_orders;
    if (totalSalesEl) totalSalesEl.textContent = '₱' + (stats.total_sales ? parseFloat(stats.total_sales).toFixed(2) : '0.00');
    if (pendingOrdersEl) pendingOrdersEl.textContent = stats.pending_orders;
    if (availableTablesEl) availableTablesEl.textContent = stats.available_tables;
}

async function loadRecentOrders() {
    try {
        const orders = await makeRequest('../api/get_recent_orders.php');
        updateRecentOrders(orders);
    } catch (error) {
        console.error('Error loading recent orders:', error);
    }
}

function updateRecentOrders(orders) {
    const tbody = document.querySelector('#recent-orders tbody');
    if (!tbody) return;

    tbody.innerHTML = '';

    orders.forEach(order => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>#${order.id}</td>
            <td>${order.order_type === 'dine_in' ? 'Dine In' : 'Take Out'}</td>
            <td><span class="badge badge-${getStatusColor(order.order_status)}">${ucfirst(order.order_status)}</span></td>
            <td>₱${parseFloat(order.total_amount).toFixed(2)}</td>
            <td>${formatTime(order.created_at)}</td>
        `;
        tbody.appendChild(row);
    });
}

async function loadTableStatus() {
    try {
        const tables = await makeRequest('../api/get_table_status.php');
        updateTableStatus(tables);
    } catch (error) {
        console.error('Error loading table status:', error);
    }
}

function updateTableStatus(tables) {
    const tableStatusDiv = document.getElementById('table-status');
    if (!tableStatusDiv) return;

    tableStatusDiv.innerHTML = '';

    tables.forEach(table => {
        const statusClass = table.status === 'available' ? 'success' : 'danger';
        const div = document.createElement('div');
        div.className = 'd-flex justify-content-between mb-2';
        div.innerHTML = `
            <span>Table ${table.table_number}</span>
            <span class="badge badge-${statusClass}">${ucfirst(table.status)}</span>
        `;
        tableStatusDiv.appendChild(div);
    });
}

// Utility functions for dashboard
function getStatusColor(status) {
    switch (status) {
        case 'pending': return 'warning';
        case 'preparing': return 'info';
        case 'ready': return 'success';
        case 'served': return 'secondary';
        case 'cancelled': return 'danger';
        default: return 'light';
    }
}

function ucfirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function formatTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

// Utility functions
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} notification`;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;
    notification.innerHTML = message;

    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    @keyframes fadeOut {
        from { opacity: 1; }
        to { opacity: 0; }
    }
    @keyframes slideDown {
        from { transform: translateY(-50px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .professional-notification.success {
        border-color: white !important;
    }
    .professional-notification.error {
        border-color: white !important;
    }
    .professional-notification.warning {
        border-color: white !important;
    }
    .professional-notification.info {
        border-color: white !important;
    }
`;
document.head.appendChild(style);

// Ads functionality
class AdsManager {
    constructor() {
        this.ads = ['../assets/ads/promo.jpg', '../assets/ads/promo 2.jpg']; // Add more ad images here
        this.currentAdIndex = 0;
        this.adsTimeout = null;
        this.cycleTimeout = null;
        this.isVisible = false;
    }

    startInactivityTimer() {
        this.clearTimers();
        this.adsTimeout = setTimeout(() => {
            this.showAds();
        }, 30000); // Show ads after 30 seconds of inactivity
    }

    showAds() {
        const overlay = document.getElementById('ads-overlay');
        const image = document.getElementById('ads-image');
        const closeBtn = document.querySelector('.ads-close-btn');

        if (overlay && image) {
            console.log('Showing ad:', this.ads[this.currentAdIndex]);
            image.src = this.ads[this.currentAdIndex];
            image.onload = () => console.log('Ad image loaded successfully');
            image.onerror = () => console.error('Failed to load ad image:', this.ads[this.currentAdIndex]);
            overlay.style.display = 'flex';
            this.isVisible = true;
            this.startAdCycle();

            // Add click listener to hide ads when touching anywhere (for welcome page)
            const isWelcomePage = document.querySelector('.welcome-section') !== null;
            if (isWelcomePage) {
                const dismissAds = (e) => {
                    console.log('Touch/click detected on ads overlay, hiding ads...');
                    // Don't hide if clicking the close button
                    if (e.target.classList.contains('ads-close-btn')) {
                        console.log('Click was on close button, not hiding');
                        return;
                    }
                    console.log('Hiding ads due to touch/click');
                    this.hideAds();
                };

                overlay.addEventListener('click', dismissAds);

                // Also add touch event for mobile devices
                overlay.addEventListener('touchstart', (e) => {
                    console.log('Touch detected on ads overlay');
                    if (!e.target.classList.contains('ads-close-btn')) {
                        console.log('Touch was not on close button, hiding ads');
                        e.preventDefault();
                        e.stopPropagation();
                        this.hideAds();
                    } else {
                        console.log('Touch was on close button');
                    }
                });

                // Add touchend to ensure proper handling
                overlay.addEventListener('touchend', (e) => {
                    if (!e.target.classList.contains('ads-close-btn')) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                });
            }
        } else {
            console.error('Ads overlay elements not found');
        }
    }

    hideAds() {
        console.log('Hiding ads...');
        const overlay = document.getElementById('ads-overlay');
        if (overlay) {
            overlay.style.display = 'none';
            overlay.style.pointerEvents = 'none';
            this.isVisible = false;
            this.clearTimers();
            console.log('Ads hidden successfully');

            // Ensure no event listeners interfere by setting pointer events to none
            // This prevents any interference with underlying elements

            // Don't restart inactivity timer on welcome page
            const isWelcomePage = document.querySelector('.welcome-section') !== null;
            if (!isWelcomePage) {
                this.startInactivityTimer();
            }
        } else {
            console.error('Ads overlay not found when trying to hide');
        }
    }

    startAdCycle() {
        this.clearCycleTimer();
        this.cycleTimeout = setTimeout(() => {
            this.nextAd();
        }, 5000); // Change ad every 5 seconds
    }

    nextAd() {
        this.currentAdIndex = (this.currentAdIndex + 1) % this.ads.length;
        const image = document.getElementById('ads-image');
        if (image && this.isVisible) {
            image.src = this.ads[this.currentAdIndex];
            this.startAdCycle();
        }
    }

    clearTimers() {
        if (this.adsTimeout) {
            clearTimeout(this.adsTimeout);
            this.adsTimeout = null;
        }
    }

    clearCycleTimer() {
        if (this.cycleTimeout) {
            clearTimeout(this.cycleTimeout);
            this.cycleTimeout = null;
        }
    }

    resetInactivity() {
        if (this.isVisible) {
            this.hideAds();
        } else {
            // Don't restart inactivity timer on welcome page or menu pages (no ads there)
            const isWelcomePage = document.querySelector('.welcome-section') !== null;
            const isMenuPage = document.getElementById('menu-container') !== null;
            if (!isWelcomePage && !isMenuPage) {
                this.startInactivityTimer();
            }
        }
    }
}

// Initialize ads manager
const adsManager = new AdsManager();

// Global function for ads close button
function hideAds() {
    adsManager.hideAds();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize cart count display
    cart.updateCartDisplay();

    // Initialize ads for menu page
    if (document.getElementById('ads-overlay')) {
        // Check if we're on the welcome page
        const isWelcomePage = document.querySelector('.welcome-section') !== null;

        if (isWelcomePage) {
            console.log('Welcome page detected - ads disabled for better user experience');
            // Don't show ads on welcome page to avoid interfering with ORDER NOW button
        } else if (document.getElementById('menu-container')) {
            console.log('Menu page detected - ads disabled for better order visibility');
            // Don't show ads on menu pages to avoid interfering with menu items
        } else {
            // Start inactivity timer for other pages
            adsManager.startInactivityTimer();

            // Reset ads timer on any interaction
            document.addEventListener('click', () => adsManager.resetInactivity());
            document.addEventListener('touchstart', () => adsManager.resetInactivity());
            document.addEventListener('keydown', () => adsManager.resetInactivity());
        }
    }

    // Auto-refresh for kitchen and admin pages
    if (document.getElementById('orders-container')) {
        loadKitchenOrders();
        setInterval(loadKitchenOrders, 30000); // Refresh every 30 seconds
    }

    if (document.querySelector('.admin-content')) {
        loadAdminData();
        setInterval(loadAdminData, 60000); // Refresh every minute
    }

    // Real-time dashboard updates
    if (document.querySelector('.dashboard-title')) {
        // Initial load
        loadDashboardStats();
        loadRecentOrders();
        loadTableStatus();

        // Set up real-time updates every 10 seconds
        setInterval(() => {
            loadDashboardStats();
            loadRecentOrders();
            loadTableStatus();
        }, 10000);

        // Manual refresh button
        const refreshBtn = document.getElementById('refresh-dashboard');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function() {
                // Add loading state
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
                this.disabled = true;

                // Refresh all data
                Promise.all([
                    loadDashboardStats(),
                    loadRecentOrders(),
                    loadTableStatus()
                ]).then(() => {
                    // Reset button state
                    this.innerHTML = originalText;
                    this.disabled = false;
                    showNotification('Dashboard refreshed successfully!', 'success');
                }).catch(() => {
                    // Reset button state on error
                    this.innerHTML = originalText;
                    this.disabled = false;
                    showNotification('Failed to refresh dashboard', 'error');
                });
            });
        }
    }
});

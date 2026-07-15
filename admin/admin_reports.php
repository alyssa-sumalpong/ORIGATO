<?php
// admin/admin_reports.php
session_start();

// Include database connection
require_once __DIR__ . '/../db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_info_id'];

// Check if user is admin
$check_admin = $conn->query("SELECT user_type FROM user_info WHERE user_info_id = $user_id AND user_type = 'A'");
if ($check_admin->num_rows === 0) {
    header("Location: ../user/home.php");
    exit();
}

// Fetch admin profile for header
$stmt = $conn->prepare("SELECT * FROM `user_info` WHERE user_info_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$fetch_profile = $result->fetch_assoc();
$stmt->close();

// Get real statistics
// Total customers
$total_customers = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_info WHERE user_type = 'U'");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $total_customers = (int)$row['total'];
}
$stmt->close();

// New customers this month
$new_customers = 0;
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM user_info 
                        WHERE user_type = 'U' AND date_registered > DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $new_customers = (int)$row['total'];
}
$stmt->close();

// Total orders
$total_orders = 0;
$stmt = $conn->prepare("SELECT COUNT(DISTINCT order_ref) as total FROM orders");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $total_orders = (int)$row['total'];
}
$stmt->close();

// Revenue this month
$monthly_revenue = 0;
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(o.order_qty * p.item_price), 0) as revenue 
    FROM orders o 
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    WHERE o.date_added > DATE_SUB(NOW(), INTERVAL 30 DAY)
");
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $monthly_revenue = (float)$row['revenue'];
}
$stmt->close();

// Monthly sales data
$monthly_labels = [];
$monthly_revenues = [];
$stmt = $conn->prepare("
    SELECT 
        DATE_FORMAT(o.date_added, '%b') as month,
        DATE_FORMAT(o.date_added, '%m') as month_num,
        COALESCE(SUM(o.order_qty * p.item_price), 0) as revenue
    FROM orders o
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    WHERE o.date_added > DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month, month_num
    ORDER BY month_num
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $monthly_labels[] = htmlspecialchars($row['month']);
    $monthly_revenues[] = (float)$row['revenue'];
}
$stmt->close();

// Order status distribution
$status_data = ['Pending' => 0, 'Processing' => 0, 'Shipping' => 0, 'Completed' => 0, 'Cancelled' => 0];
$stmt = $conn->prepare("SELECT order_phase, COUNT(*) as count FROM orders GROUP BY order_phase");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $phase = $row['order_phase'];
    if (isset($status_data[$phase])) {
        $status_data[$phase] = (int)$row['count'];
    }
}
$stmt->close();

// Recent orders
$recent_orders = [];
$stmt = $conn->prepare("
    SELECT 
        o.order_ref,
        o.date_added,
        u.user_name as customer,
        COALESCE(SUM(o.order_qty * p.item_price), 0) as total,
        o.order_phase
    FROM orders o
    JOIN user_info u ON o.user_info_id = u.user_info_id
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    GROUP BY o.order_ref
    ORDER BY o.date_added DESC
    LIMIT 10
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $recent_orders[] = [
        'order_ref' => htmlspecialchars($row['order_ref']),
        'date_added' => htmlspecialchars($row['date_added']),
        'customer' => htmlspecialchars($row['customer']),
        'total' => (float)$row['total'],
        'order_phase' => htmlspecialchars($row['order_phase'])
    ];
}
$stmt->close();

// Top products
$top_products = [];
$stmt = $conn->prepare("
    SELECT 
        p.item_name,
        p.item_photo,
        SUM(o.order_qty) as total_sold,
        SUM(o.order_qty * p.item_price) as total_revenue
    FROM orders o
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    GROUP BY p.prdct_dsgn_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $top_products[] = [
        'item_name' => htmlspecialchars($row['item_name']),
        'item_photo' => htmlspecialchars($row['item_photo']),
        'total_sold' => (int)$row['total_sold'],
        'total_revenue' => (float)$row['total_revenue']
    ];
}
$stmt->close();

// Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Reports - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #c6d6fc;
        }
        header {
            background-color: white;
            padding: 10px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            font-size: 24px;
            color: #1c1c1c;
            cursor: pointer;
        }
        .logo img { height: 40px; }
        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .user-icon {
            width: 35px;
            height: 35px;
            background-color: #e0e0e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: #666;
        }
        .sidebar {
            background-color: white;
            width: 200px;
            height: 100vh;
            position: fixed;
            padding: 30px 20px;
        }
        .sidebar .logo-text {
            font-weight: bold;
            font-size: 22px;
            margin-bottom: 30px;
        }
        .sidebar a {
            text-decoration: none;
            display: block;
            padding: 10px;
            margin-bottom: 10px;
            color: black;
            font-weight: 500;
            border-radius: 8px;
        }
        .sidebar a:hover {
            background: #f0f4ff;
        }
        .sidebar a.active {
            background-color: #5b7cff;
            color: white;
        }
        .sidebar a.logout-link {
            margin-top: 40px;
            color: #dc3545;
        }
        .sidebar a.logout-link:hover {
            background: #fff5f5;
        }
        .main {
            margin-left: 220px;
            padding: 30px;
        }
        .stat-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            text-align: center;
        }
        .stat-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a2e;
        }
        .stat-card .label {
            color: #6c757d;
            font-size: 14px;
        }
        .stat-card .icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .chart-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .chart-box h5 {
            font-weight: 600;
            margin-bottom: 15px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            background: white;
            border-bottom: 1px solid #f0f4ff;
            font-weight: 600;
            padding: 15px 20px;
            border-radius: 15px 15px 0 0 !important;
        }
        .card-body { padding: 20px; background: white; border-radius: 0 0 15px 15px; }
        .table th { background: #f8f9fa; font-weight: 600; }
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Processing { background: #dbeafe; color: #1e40af; }
        .status-Shipping { background: #e0e7ff; color: #3730a3; }
        .status-Completed { background: #d1fae5; color: #065f46; }
        .status-Cancelled { background: #fee2e2; color: #991b1b; }
        .product-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #f0f4ff;
        }
        .product-item:last-child { border-bottom: none; }
        .product-item img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }
        .product-item .info { flex: 1; }
        .product-item .info .name { font-weight: 600; }
        .product-item .info .detail { font-size: 13px; color: #6c757d; }
        .product-item .sales { font-weight: 700; color: #d90479; }
        @media (max-width: 768px) {
            .sidebar { width: 60px; padding: 20px 10px; }
            .sidebar .logo-text { display: none; }
            .sidebar a span { display: none; }
            .sidebar a { padding: 10px; text-align: center; }
            .main { margin-left: 70px; padding: 15px; }
            .charts-grid { grid-template-columns: 1fr; }
            .stat-cards { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>

<header>
    <div class="logo">
        <img src="../photos/logo.jpeg" alt="Origato Logo">
        <span>ORIGATO</span>
    </div>
    <div class="user-info">
        <div class="user-icon"><i class="bi bi-person-circle"></i></div>
        <div>
            <b><?php echo htmlspecialchars($fetch_profile['user_name'] ?? 'Admin'); ?></b>
            <br><small>Administrator</small>
        </div>
    </div>
</header>

<div class="sidebar">
    <div class="logo-text">ORIGATO</div>
    <a href="admin_homepage.php">
        <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
    </a>
    <a href="admin_products.php">
        <i class="bi bi-basket"></i> <span>Products</span>
    </a>
    <a href="admin_orders.php">
        <i class="bi bi-truck"></i> <span>Orders</span>
    </a>
    <a href="admin_reports.php" class="active">
        <i class="bi bi-clipboard-data"></i> <span>Reports</span>
    </a>
    <a href="?logout=true" class="logout-link" onclick="return confirm('Are you sure you want to logout?')">
        <i class="bi bi-box-arrow-left"></i> <span>Log Out</span>
    </a>
</div>

<div class="main">
    <h3>Reports Dashboard</h3>

    <!-- Stats Cards -->
    <div class="stat-cards">
        <div class="stat-card">
            <div class="icon">👥</div>
            <div class="number"><?php echo number_format($total_customers); ?></div>
            <div class="label">Total Customers</div>
        </div>
        <div class="stat-card">
            <div class="icon">🆕</div>
            <div class="number"><?php echo number_format($new_customers); ?></div>
            <div class="label">New Customers (30 days)</div>
        </div>
        <div class="stat-card">
            <div class="icon">📦</div>
            <div class="number"><?php echo number_format($total_orders); ?></div>
            <div class="label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="icon">💰</div>
            <div class="number">₱<?php echo number_format($monthly_revenue, 2); ?></div>
            <div class="label">Revenue (30 days)</div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-box">
            <h5>Monthly Revenue</h5>
            <canvas id="revenueChart"></canvas>
        </div>
        <div class="chart-box">
            <h5>Order Status Distribution</h5>
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <!-- Top Products -->
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-trophy"></i> Top Selling Products</div>
        <div class="card-body">
            <?php if (!empty($top_products)): ?>
                <?php foreach ($top_products as $product): ?>
                    <div class="product-item">
                        <img src="../photos/<?php echo htmlspecialchars($product['item_photo']); ?>" 
                             alt="<?php echo htmlspecialchars($product['item_name']); ?>">
                        <div class="info">
                            <div class="name"><?php echo htmlspecialchars($product['item_name']); ?></div>
                            <div class="detail"><?php echo $product['total_sold']; ?> units sold</div>
                        </div>
                        <div class="sales">₱<?php echo number_format($product['total_revenue'], 2); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted text-center py-3">No product sales data available.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="card">
        <div class="card-header"><i class="bi bi-clock-history"></i> Recent Orders</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_orders)): ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_ref']); ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($order['date_added'])); ?></td>
                                    <td><?php echo htmlspecialchars($order['customer']); ?></td>
                                    <td>₱<?php echo number_format($order['total'], 2); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo htmlspecialchars($order['order_phase']); ?>">
                                            <?php echo htmlspecialchars($order['order_phase']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">No orders found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    const monthlyLabels = <?php echo json_encode($monthly_labels); ?>;
    const monthlyRevenues = <?php echo json_encode($monthly_revenues); ?>;
    
    new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Revenue (₱)',
                data: monthlyRevenues,
                backgroundColor: 'rgba(217, 4, 121, 0.7)',
                borderColor: '#d90479',
                borderWidth: 2,
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    const statusData = <?php echo json_encode(array_values($status_data)); ?>;
    const statusLabels = <?php echo json_encode(array_keys($status_data)); ?>;
    const statusColors = ['#fef3c7', '#dbeafe', '#e0e7ff', '#d1fae5', '#fee2e2'];
    const statusBorders = ['#92400e', '#1e40af', '#3730a3', '#065f46', '#991b1b'];
    
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: statusColors,
                borderColor: statusBorders,
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
<?php
// admin/admin_homepage.php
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

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch admin profile
try {
    $select_profile = $conn->prepare("SELECT * FROM `user_info` WHERE user_info_id = ?");
    $select_profile->bind_param("i", $user_id);
    $select_profile->execute();
    $result = $select_profile->get_result();

    if ($fetch_profile = $result->fetch_assoc()) {
        // Profile fetched
    } else {
        echo "Profile not found.";
        exit();
    }
    $select_profile->close();
} catch (mysqli_sql_exception $e) {
    echo "Error: " . $e->getMessage();
    exit();
}

// Visits in last 30 days
$visits = 0;
$select_login = $conn->prepare("SELECT COUNT(*) AS total FROM `login_logs` WHERE `date_login` > NOW() - INTERVAL 30 DAY");
$select_login->execute();
$result = $select_login->get_result();
if ($row = $result->fetch_assoc()) {
    $visits = (int)$row['total'];
}
$select_login->close();

// Total items/products
$items = 0;
$select_items = $conn->prepare("SELECT COUNT(*) AS total FROM `product_design`");
$select_items->execute();
$items_result = $select_items->get_result();
if ($row = $items_result->fetch_assoc()) {
    $items = (int)$row['total'];
}
$select_items->close();

// Total orders and revenue
$total_orders = 0;
$total_revenue = 0.00;
$revenue_query = $conn->prepare("
    SELECT 
        COUNT(DISTINCT o.order_ref) AS total_orders, 
        COALESCE(SUM(o.order_qty * p.item_price), 0) AS total_revenue
    FROM orders o
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
");
$revenue_query->execute();
$revenue_result = $revenue_query->get_result();
if ($row = $revenue_result->fetch_assoc()) {
    $total_orders = (int)$row['total_orders'];
    $total_revenue = (float)$row['total_revenue'];
}
$revenue_query->close();

// Monthly sales for bar chart
$monthly_labels = [];
$monthly_totals = [];
$monthly_query = $conn->prepare("
    SELECT 
        DATE_FORMAT(o.date_added, '%b') AS month, 
        COALESCE(SUM(o.order_qty * p.item_price), 0) AS revenue
    FROM orders o
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    WHERE o.date_added > DATE_SUB(NOW(), INTERVAL 11 MONTH)
    GROUP BY MONTH(o.date_added), month
    ORDER BY MONTH(o.date_added)
");
$monthly_query->execute();
$monthly_result = $monthly_query->get_result();
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_labels[] = htmlspecialchars($row['month']);
    $monthly_totals[] = (float)$row['revenue'];
}
$monthly_query->close();

// Logout handling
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
    <title>Admin Dashboard - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #c6d6fc;
            padding-top: 70px; /* Space for fixed header */
        }

        /* ===== FIXED STICKY HEADER ===== */
        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1050;
            background-color: white;
            padding: 10px 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            height: 70px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            font-size: 24px;
            color: #1c1c1c;
            cursor: pointer;
            flex-shrink: 0;
        }
        .logo img { height: 40px; user-select: none; }

        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            flex-shrink: 0;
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

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: 70px; /* Below header */
            left: 0;
            bottom: 0;
            width: 200px;
            background-color: white;
            padding: 30px 20px;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
            z-index: 1040;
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
            transition: all 0.3s ease;
        }
        .sidebar a:hover { background: #f0f4ff; }
        .sidebar a.active {
            background-color: #5b7cff;
            color: white;
        }
        .sidebar a.logout-link {
            margin-top: 40px;
            color: #dc3545;
        }
        .sidebar a.logout-link:hover { background: #fff5f5; }

        /* ===== MAIN CONTENT ===== */
        .main {
            margin-left: 220px;
            padding: 30px;
            min-height: calc(100vh - 70px);
        }

        .stat-cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background-color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .stat-card h6 { margin: 0 0 5px 0; font-weight: 600; }
        .stat-card h3 { margin: 0; font-size: 28px; }

        .charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .chart-box {
            background-color: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 992px) {
            .stat-cards { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            header { padding: 10px 15px; height: 60px; }
            body { padding-top: 60px; }

            .sidebar {
                width: 60px;
                padding: 20px 10px;
                top: 60px;
            }
            .sidebar .logo-text { display: none; }
            .sidebar a span { display: none; }
            .sidebar a { padding: 10px; text-align: center; }
            .sidebar a i { font-size: 1.3rem; }

            .main {
                margin-left: 70px;
                padding: 15px;
            }
            .stat-cards { grid-template-columns: 1fr 1fr; gap: 10px; }
            .charts { grid-template-columns: 1fr; }
        }

        @media (max-width: 480px) {
            .stat-cards { grid-template-columns: 1fr; }
            .logo span { display: none; }
        }
    </style>
</head>
<body>

<!-- ===== FIXED HEADER ===== -->
<header>
    <div class="logo">
        <img src="../photos/logo.jpeg" alt="Origato Logo">
        <span>ORIGATO</span>
    </div>
    <div class="user-info">
        <div class="user-icon"><i class="bi bi-person-circle"></i></div>
        <div>
            <b><?php echo htmlspecialchars($fetch_profile['user_name'] ?? 'Admin'); ?></b>
            <br /><small>Administrator</small>
        </div>
    </div>
</header>

<!-- ===== FIXED SIDEBAR ===== -->
<div class="sidebar">
    <div class="logo-text">ORIGATO</div>
    <a href="admin_homepage.php" class="active">
        <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
    </a>
    <a href="admin_products.php">
        <i class="bi bi-basket"></i> <span>Products</span>
    </a>
    <a href="admin_orders.php">
        <i class="bi bi-truck"></i> <span>Orders</span>
    </a>
    <a href="admin_reports.php">
        <i class="bi bi-clipboard-data"></i> <span>Reports</span>
    </a>
    <a href="?logout=true" class="logout-link" onclick="return confirm('Logout?')">
        <i class="bi bi-box-arrow-left"></i> <span>Log Out</span>
    </a>
</div>

<!-- ===== MAIN CONTENT ===== -->
<div class="main">
    <h3>Welcome to Dashboard, <b><?php echo htmlspecialchars($fetch_profile['user_name'] ?? 'Admin'); ?></b>!</h3>

    <div class="stat-cards">
        <div class="stat-card">
            <h6 style="color: green;">Visits (30 days)</h6>
            <h3><?php echo number_format($visits); ?></h3>
        </div>
        <div class="stat-card">
            <h6 style="color: orange;">Revenue</h6>
            <h3>₱<?php echo number_format($total_revenue, 2); ?></h3>
        </div>
        <div class="stat-card">
            <h6 style="color: skyblue;">Orders</h6>
            <h3><?php echo number_format($total_orders); ?></h3>
        </div>
        <div class="stat-card">
            <h6 style="color: red;">Products</h6>
            <h3><?php echo number_format($items); ?></h3>
        </div>
    </div>

    <div class="charts">
        <div class="chart-box">
            <h5>Summary</h5>
            <canvas id="pieChart"></canvas>
        </div>
        <div class="chart-box">
            <h5>Monthly Sales</h5>
            <canvas id="barChart"></canvas>
        </div>
    </div>
</div>

<script>
    const visits = <?php echo (int)$visits; ?>;
    const totalOrders = <?php echo (int)$total_orders; ?>;
    const items = <?php echo (int)$items; ?>;
    
    const ctxPie = document.getElementById('pieChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: ['Visits', 'Orders', 'Products'],
            datasets: [{
                data: [visits, totalOrders, items],
                backgroundColor: ['#2ecc71', '#3498db', '#e74c3c'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    const ctxBar = document.getElementById('barChart').getContext('2d');
    const monthlyLabels = <?php echo json_encode($monthly_labels); ?>;
    const monthlyTotals = <?php echo json_encode($monthly_totals); ?>;
    
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: monthlyLabels,
            datasets: [{
                label: 'Revenue (₱)',
                data: monthlyTotals,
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
</script>

</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
<?php
// admin/admin_orders.php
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

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_ref'], $_POST['new_status'])) {
    $valid_statuses = ['Pending', 'Processing', 'Shipping', 'Completed', 'Cancelled'];
    $new_status = trim($_POST['new_status']);
    
    if (in_array($new_status, $valid_statuses)) {
        $order_ref = trim($_POST['order_ref']);
        $stmt = $conn->prepare("UPDATE orders SET order_phase = ?, date_updated = NOW() WHERE order_ref = ?");
        $stmt->bind_param("ss", $new_status, $order_ref);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success_message'] = "Order $order_ref updated to $new_status.";
    }
    header("Location: admin_orders.php");
    exit();
}

// Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit();
}

// Fetch orders grouped by reference
$grouped_orders = [];
$sql = "
    SELECT 
        o.order_ref,
        o.user_info_id,
        u.user_name,
        o.order_phase,
        o.date_added,
        p.prdct_dsgn_id,
        p.item_name,
        p.item_brand,
        p.item_type,
        p.item_price,
        p.item_description,
        p.item_photo,
        o.order_qty
    FROM orders o
    JOIN user_info u ON o.user_info_id = u.user_info_id
    JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
    ORDER BY o.date_added DESC
";

$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $ref = $row['order_ref'];
        if (!isset($grouped_orders[$ref])) {
            $grouped_orders[$ref] = [
                'user_info_id' => (int)$row['user_info_id'],
                'customer_name' => htmlspecialchars($row['user_name']),
                'order_phase' => htmlspecialchars($row['order_phase']),
                'date_added' => htmlspecialchars($row['date_added']),
                'products' => []
            ];
        }
        $grouped_orders[$ref]['products'][] = [
            'item_name' => htmlspecialchars($row['item_name']),
            'item_brand' => htmlspecialchars($row['item_brand']),
            'item_type' => htmlspecialchars($row['item_type']),
            'item_price' => (float)$row['item_price'],
            'item_description' => htmlspecialchars($row['item_description']),
            'item_photo' => htmlspecialchars($row['item_photo']),
            'quantity' => (int)$row['order_qty']
        ];
    }
    mysqli_free_result($result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Orders - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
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
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .card-header {
            background: #d90479;
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 12px 20px;
        }
        .card-body { padding: 20px; background: white; border-radius: 0 0 15px 15px; }
        .table th { background: #f8f9fa; font-weight: 600; text-align: center; }
        .table td { text-align: center; vertical-align: middle; }
        .table img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
        .alert { border-radius: 10px; }
        @media (max-width: 768px) {
            .sidebar { width: 60px; padding: 20px 10px; }
            .sidebar .logo-text { display: none; }
            .sidebar a span { display: none; }
            .sidebar a { padding: 10px; text-align: center; }
            .main { margin-left: 70px; padding: 15px; }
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
    <a href="admin_orders.php" class="active">
        <i class="bi bi-truck"></i> <span>Orders</span>
    </a>
    <a href="admin_reports.php">
        <i class="bi bi-clipboard-data"></i> <span>Reports</span>
    </a>
    <a href="?logout=true" class="logout-link" onclick="return confirm('Are you sure you want to logout?')">
        <i class="bi bi-box-arrow-left"></i> <span>Log Out</span>
    </a>
</div>

<div class="main">
    <h3>Orders</h3>

    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?></div>
    <?php endif; ?>

    <?php if (empty($grouped_orders)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #cbd5e0;"></i>
                <p class="mt-3 text-muted">No orders found.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($grouped_orders as $order_ref => $order_data): ?>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <strong>Order:</strong> <?php echo htmlspecialchars($order_ref); ?> |
                        <strong>Customer:</strong> <?php echo htmlspecialchars($order_data['customer_name']); ?> |
                        <strong>Date:</strong> <?php echo htmlspecialchars($order_data['date_added']); ?>
                        <span class="status-badge status-<?php echo htmlspecialchars($order_data['order_phase']); ?> ms-2">
                            <?php echo htmlspecialchars($order_data['order_phase']); ?>
                        </span>
                    </div>
                    <form method="POST" class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                        <input type="hidden" name="order_ref" value="<?php echo htmlspecialchars($order_ref); ?>">
                        <select name="new_status" class="form-select form-select-sm" style="width:auto; border-radius:20px;">
                            <option value="Pending" <?php echo $order_data['order_phase'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Processing" <?php echo $order_data['order_phase'] == 'Processing' ? 'selected' : ''; ?>>Processing</option>
                            <option value="Shipping" <?php echo $order_data['order_phase'] == 'Shipping' ? 'selected' : ''; ?>>Shipping</option>
                            <option value="Completed" <?php echo $order_data['order_phase'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="Cancelled" <?php echo $order_data['order_phase'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <button type="submit" class="btn btn-light btn-sm">Update</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Brand</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $order_total = 0; 
                                foreach ($order_data['products'] as $product): 
                                    $total = $product['item_price'] * $product['quantity'];
                                    $order_total += $total;
                                ?>
                                    <tr>
                                        <td>
                                            <img src="../photos/<?php echo htmlspecialchars($product['item_photo']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['item_name']); ?>">
                                        </td>
                                        <td><?php echo htmlspecialchars($product['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['item_type']); ?></td>
                                        <td><?php echo htmlspecialchars($product['item_brand']); ?></td>
                                        <td><?php echo (int)$product['quantity']; ?></td>
                                        <td>₱<?php echo number_format($product['item_price'], 2); ?></td>
                                        <td>₱<?php echo number_format($total, 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-end fw-bold">Order Total:</td>
                                    <td class="fw-bold">₱<?php echo number_format($order_total, 2); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
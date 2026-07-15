<?php
// user/order_details.php
session_start();

if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit;
}

$host = "localhost";
$username = "root";
$password = "";
$database = "origato_b2b";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Include db.php for image function
require_once '../db.php';

$user_id = (int)$_SESSION['user_info_id'];

// Get user details
$stmt = $pdo->prepare("SELECT user_name, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = htmlspecialchars($user['user_name'] ?? 'User');
$user_profile_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

// Function to get order image with fallback
function getOrderImageUrl($photoName, $productName, $category) {
    if (!empty($photoName) && file_exists('../photos/' . $photoName)) {
        return '../photos/' . $photoName;
    }
    return 'https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' . urlencode($productName);
}

// Get orders by status
function getOrdersByStatus($pdo, $user_id, $status) {
    $stmt = $pdo->prepare("
        SELECT o.order_ref, o.order_qty, o.date_added,
               p.item_name, p.item_photo, p.item_price, p.item_type
        FROM orders o
        JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
        WHERE o.user_info_id = ? AND o.order_phase = ?
        ORDER BY o.date_added DESC
    ");
    $stmt->execute([$user_id, $status]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pendingOrders = getOrdersByStatus($pdo, $user_id, 'Pending');
$shippingOrders = getOrdersByStatus($pdo, $user_id, 'Shipping');
$completedOrders = getOrdersByStatus($pdo, $user_id, 'Completed');
$cancelledOrders = getOrdersByStatus($pdo, $user_id, 'Cancelled');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Orders - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        :root {
            --primary-blue: #4a6ed1;
            --secondary-pink: #d90479;
            --secondary-dark: #b80364;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --radius: 25px;
            --radius-sm: 10px;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background-color: var(--primary-blue);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        header {
            background: var(--white);
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1.3rem;
            color: #1a1a2e;
            text-decoration: none;
        }

        .logo img { height: 40px; width: auto; }

        .header-icons {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-icons .btn-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            font-size: 1.2rem;
        }

        .header-icons .btn-icon:hover {
            transform: scale(1.1);
            background: var(--secondary-dark);
        }

        .user-dropdown {
            position: relative;
        }

        .user-dropdown .user-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            overflow: hidden;
        }

        .user-dropdown .user-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-dropdown .user-icon:hover {
            border-color: var(--secondary-pink);
        }

        .dropdown-menu-custom {
            position: absolute;
            top: 50px;
            right: 0;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            display: none;
            min-width: 200px;
            overflow: hidden;
            z-index: 1000;
        }

        .dropdown-menu-custom.show {
            display: block;
            animation: slideDown 0.2s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dropdown-menu-custom a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1.25rem;
            text-decoration: none;
            color: #1a1a2e;
            transition: var(--transition);
        }

        .dropdown-menu-custom a:hover {
            background: #f0f4ff;
            color: var(--primary-blue);
        }

        .dropdown-menu-custom .logout-link {
            color: #dc3545;
        }

        .dropdown-menu-custom .logout-link:hover {
            background: #fff5f5;
            color: #dc3545;
        }

        .profile-container {
            display: flex;
            gap: 2rem;
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            align-items: flex-start;
        }

        .sidebar {
            width: 250px;
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem 1.5rem;
            text-align: center;
            flex-shrink: 0;
            box-shadow: var(--shadow);
        }

        .sidebar .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 0.75rem;
            border: 3px solid var(--secondary-pink);
        }

        .sidebar h4 {
            margin: 0.5rem 0 0.25rem;
            font-weight: 600;
            word-break: break-all;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: #1a1a2e;
            padding: 0.75rem 1rem;
            border-radius: var(--radius-sm);
            margin-top: 0.5rem;
            transition: var(--transition);
        }

        .sidebar a:hover {
            background: #f0f4ff;
            color: var(--primary-blue);
        }

        .sidebar a.active {
            background: var(--secondary-pink);
            color: var(--white);
        }

        .sidebar a i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        .main-content {
            background: var(--white);
            flex: 1;
            border-radius: var(--radius);
            padding: 2rem 2.5rem;
            box-shadow: var(--shadow);
        }

        .main-content h3 {
            font-weight: 700;
            margin-bottom: 1rem;
            color: #1a1a2e;
        }

        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #f0f4ff;
            padding-bottom: 0.5rem;
            flex-wrap: wrap;
        }

        .tabs button {
            background: none;
            border: none;
            font-weight: 600;
            padding: 0.5rem 1.5rem;
            border-radius: 20px;
            color: var(--primary-blue);
            cursor: pointer;
            transition: var(--transition);
        }

        .tabs button:hover {
            background: #f0f4ff;
        }

        .tabs button.active {
            background: #f8bcdc;
            color: #1a1a2e;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .order-card {
            border: 1px solid #f0f4ff;
            border-radius: var(--radius-sm);
            padding: 1rem 1.25rem;
            margin-bottom: 0.75rem;
            transition: var(--transition);
            display: flex;
            gap: 1.5rem;
            align-items: flex-start;
        }

        .order-card:hover {
            box-shadow: var(--shadow);
        }

        .order-card img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--radius-sm);
        }

        .order-card .order-info {
            flex: 1;
        }

        .order-card .order-info .order-ref {
            font-weight: 600;
            color: #1a1a2e;
        }

        .order-card .order-info .order-meta {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .order-card .order-info .order-total {
            font-weight: 700;
            color: var(--secondary-pink);
        }

        .status-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-Pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-Shipping {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-Completed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-Cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .no-orders {
            text-align: center;
            padding: 3rem 1rem;
        }

        .no-orders i {
            font-size: 4rem;
            color: #d0d5dd;
            margin-bottom: 1rem;
            display: block;
        }

        .no-orders h4 {
            color: #1a1a2e;
            margin-bottom: 0.5rem;
        }

        .no-orders p {
            color: #6c757d;
        }

        @media (max-width: 992px) {
            .profile-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                padding: 1.5rem;
            }

            .sidebar .avatar {
                width: 70px;
                height: 70px;
            }

            .sidebar h4 {
                width: 100%;
                text-align: center;
            }

            .sidebar a {
                flex: 0 1 auto;
                margin-top: 0;
                padding: 0.5rem 1rem;
            }

            .main-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            header { padding: 0.5rem 1rem; flex-wrap: wrap; gap: 0.5rem; }
            .logo span { display: none; }
            .logo img { height: 35px; }

            .main-content { padding: 1rem; }

            .order-card {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .order-card img {
                width: 100%;
                max-width: 150px;
                height: auto;
                aspect-ratio: 1/1;
            }

            .tabs button {
                padding: 0.3rem 1rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>

<!-- Header -->
<header>
    <a href="home.php" class="logo">
        <img src="../photos/logo.jpeg" alt="ORIGATO Logo" onerror="this.src='https://via.placeholder.com/40x40/4a6ed1/ffffff?text=O'" />
        <span>ORIGATO</span>
    </a>

    <div class="header-icons">
        <a href="cart.php" class="btn-icon" title="Cart">
            <i class="bi bi-cart"></i>
        </a>
        <div class="user-dropdown">
            <div class="user-icon" id="userIcon" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">
                <img src="<?php echo $user_profile_pic; ?>" alt="Profile" />
            </div>
            <div class="dropdown-menu-custom" id="userDropdown" role="menu">
                <a href="profile.php"><i class="bi bi-person"></i> Hello, <?php echo $username; ?></a>
                <a href="order_details.php"><i class="bi bi-bag"></i> My Orders</a>
                <div class="dropdown-divider"></div>
                <a href="../logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<!-- Profile Container -->
<div class="profile-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <img src="<?php echo $user_profile_pic; ?>" alt="Profile" class="avatar" />
        <h4><?php echo $username; ?></h4>
        <hr />
        <a href="profile.php"><i class="bi bi-person"></i> Account</a>
        <a href="order_details.php" class="active"><i class="bi bi-bag"></i> My Purchase</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h3>My Orders</h3>

        <div class="tabs">
            <button class="tab-btn active" data-tab="pending">To Ship</button>
            <button class="tab-btn" data-tab="shipping">To Receive</button>
            <button class="tab-btn" data-tab="completed">Completed</button>
            <button class="tab-btn" data-tab="cancelled">Cancelled</button>
        </div>

        <!-- Pending Orders -->
        <div id="pending" class="tab-content active">
            <?php if (!empty($pendingOrders)): ?>
                <?php foreach ($pendingOrders as $order): 
                    $orderImage = getOrderImageUrl($order['item_photo'], $order['item_name'], $order['item_type']);
                ?>
                    <div class="order-card">
                        <img src="<?php echo $orderImage; ?>" 
                             alt="<?php echo htmlspecialchars($order['item_name']); ?>"
                             onerror="this.src='https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($order['item_name']); ?>')">
                        <div class="order-info">
                            <div class="order-ref"><?php echo htmlspecialchars($order['order_ref']); ?></div>
                            <div class="order-meta">
                                <?php echo htmlspecialchars($order['item_name']); ?> &bull;
                                Qty: <?php echo (int)$order['order_qty']; ?>
                            </div>
                            <div class="order-meta">
                                <?php echo date('M d, Y h:i A', strtotime($order['date_added'])); ?>
                            </div>
                            <div class="order-total">
                                ₱<?php echo number_format($order['item_price'] * $order['order_qty'], 2); ?>
                            </div>
                            <span class="status-badge status-Pending">Pending</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-orders">
                    <i class="bi bi-box-seam"></i>
                    <h4>No orders to ship</h4>
                    <p>You don't have any pending orders.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Shipping Orders -->
        <div id="shipping" class="tab-content">
            <?php if (!empty($shippingOrders)): ?>
                <?php foreach ($shippingOrders as $order): 
                    $orderImage = getOrderImageUrl($order['item_photo'], $order['item_name'], $order['item_type']);
                ?>
                    <div class="order-card">
                        <img src="<?php echo $orderImage; ?>" 
                             alt="<?php echo htmlspecialchars($order['item_name']); ?>"
                             onerror="this.src='https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($order['item_name']); ?>')">
                        <div class="order-info">
                            <div class="order-ref"><?php echo htmlspecialchars($order['order_ref']); ?></div>
                            <div class="order-meta">
                                <?php echo htmlspecialchars($order['item_name']); ?> &bull;
                                Qty: <?php echo (int)$order['order_qty']; ?>
                            </div>
                            <div class="order-meta">
                                <?php echo date('M d, Y h:i A', strtotime($order['date_added'])); ?>
                            </div>
                            <div class="order-total">
                                ₱<?php echo number_format($order['item_price'] * $order['order_qty'], 2); ?>
                            </div>
                            <span class="status-badge status-Shipping">Shipping</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-orders">
                    <i class="bi bi-truck"></i>
                    <h4>No orders in transit</h4>
                    <p>You don't have any orders being shipped.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Completed Orders -->
        <div id="completed" class="tab-content">
            <?php if (!empty($completedOrders)): ?>
                <?php foreach ($completedOrders as $order): 
                    $orderImage = getOrderImageUrl($order['item_photo'], $order['item_name'], $order['item_type']);
                ?>
                    <div class="order-card">
                        <img src="<?php echo $orderImage; ?>" 
                             alt="<?php echo htmlspecialchars($order['item_name']); ?>"
                             onerror="this.src='https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($order['item_name']); ?>')">
                        <div class="order-info">
                            <div class="order-ref"><?php echo htmlspecialchars($order['order_ref']); ?></div>
                            <div class="order-meta">
                                <?php echo htmlspecialchars($order['item_name']); ?> &bull;
                                Qty: <?php echo (int)$order['order_qty']; ?>
                            </div>
                            <div class="order-meta">
                                <?php echo date('M d, Y h:i A', strtotime($order['date_added'])); ?>
                            </div>
                            <div class="order-total">
                                ₱<?php echo number_format($order['item_price'] * $order['order_qty'], 2); ?>
                            </div>
                            <span class="status-badge status-Completed">Completed</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-orders">
                    <i class="bi bi-check-circle"></i>
                    <h4>No completed orders</h4>
                    <p>Your completed orders will appear here.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cancelled Orders -->
        <div id="cancelled" class="tab-content">
            <?php if (!empty($cancelledOrders)): ?>
                <?php foreach ($cancelledOrders as $order): 
                    $orderImage = getOrderImageUrl($order['item_photo'], $order['item_name'], $order['item_type']);
                ?>
                    <div class="order-card">
                        <img src="<?php echo $orderImage; ?>" 
                             alt="<?php echo htmlspecialchars($order['item_name']); ?>"
                             onerror="this.src='https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($order['item_name']); ?>')">
                        <div class="order-info">
                            <div class="order-ref"><?php echo htmlspecialchars($order['order_ref']); ?></div>
                            <div class="order-meta">
                                <?php echo htmlspecialchars($order['item_name']); ?> &bull;
                                Qty: <?php echo (int)$order['order_qty']; ?>
                            </div>
                            <div class="order-meta">
                                <?php echo date('M d, Y h:i A', strtotime($order['date_added'])); ?>
                            </div>
                            <div class="order-total">
                                ₱<?php echo number_format($order['item_price'] * $order['order_qty'], 2); ?>
                            </div>
                            <span class="status-badge status-Cancelled">Cancelled</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-orders">
                    <i class="bi bi-x-circle"></i>
                    <h4>No cancelled orders</h4>
                    <p>You don't have any cancelled orders.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // User dropdown toggle
    const userIcon = document.getElementById('userIcon');
    const userDropdown = document.getElementById('userDropdown');

    userIcon.addEventListener('click', function(e) {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
        this.setAttribute('aria-expanded', userDropdown.classList.contains('show'));
    });

    document.addEventListener('click', function(e) {
        if (!userIcon.contains(e.target) && !userDropdown.contains(e.target)) {
            userDropdown.classList.remove('show');
            userIcon.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            userDropdown.classList.remove('show');
            userIcon.setAttribute('aria-expanded', 'false');
        }
    });

    // Tab switching
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            tabButtons.forEach(b => b.classList.remove('active'));
            tabContents.forEach(tc => tc.classList.remove('active'));

            this.classList.add('active');
            document.getElementById(this.dataset.tab).classList.add('active');
        });
    });
</script>

</body>
</html>
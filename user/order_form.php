<?php
// user/order_form.php
session_start();

if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit;
}

$host = 'localhost';
$dbname = 'origato_b2b';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Include db.php for image function
require_once '../db.php';

$user_id = (int)$_SESSION['user_info_id'];

// Get user info
$stmt = $pdo->prepare("SELECT user_name, e_mail, add_ress, contact_no, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: ../login.php");
    exit;
}

$username = htmlspecialchars($user['user_name']);
$email = htmlspecialchars($user['e_mail']);
$address = htmlspecialchars($user['add_ress'] ?? '');
$contact = htmlspecialchars($user['contact_no'] ?? '');
$user_profile_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

// Generate order reference
function generateOrderReference($length = 6) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return 'ORD-' . $randomString;
}
$orderReference = generateOrderReference();

// Get cart items
$cartItems = [];
$total = 0;
$stmt = $pdo->prepare("
    SELECT c.cart_id, c.item_qty, p.prdct_dsgn_id, p.item_name, p.item_price, p.item_photo, p.item_type
    FROM cart c
    JOIN product_design p ON c.prdct_dsgn_id = p.prdct_dsgn_id
    WHERE c.user_info_id = ?
");
$stmt->execute([$user_id]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($cartItems as $item) {
    $total += (float)$item['item_price'] * (int)$item['item_qty'];
}

if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}

// Function to get form image with fallback
function getFormImageUrl($photoName, $productName, $category) {
    if (!empty($photoName) && file_exists('../photos/' . $photoName)) {
        return '../photos/' . $photoName;
    }
    return 'https://via.placeholder.com/50x50/4a6ed1/ffffff?text=' . urlencode($productName);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = htmlspecialchars(trim($_POST['uname'] ?? ''));
    $email = htmlspecialchars(trim($_POST['email'] ?? ''));
    $address = htmlspecialchars(trim($_POST['address'] ?? ''));
    $contact = htmlspecialchars(trim($_POST['contact'] ?? ''));
    $order_ref = htmlspecialchars(trim($_POST['order_ref'] ?? ''));
    $date_now = date('Y-m-d H:i:s');

    // Validate required fields
    if (empty($name) || empty($email) || empty($address) || empty($contact) || empty($order_ref)) {
        $_SESSION['error_message'] = "All fields are required.";
        header("Location: order_form.php");
        exit;
    }

    try {
        // Update user info
        $stmt = $pdo->prepare("UPDATE user_info SET user_name = ?, e_mail = ?, add_ress = ?, contact_no = ?, date_updated = NOW() WHERE user_info_id = ?");
        $stmt->execute([$name, $email, $address, $contact, $user_id]);

        // Insert orders
        foreach ($cartItems as $item) {
            $stmt = $pdo->prepare("INSERT INTO orders (order_ref, user_info_id, prdct_dsgn_id, order_qty, order_phase, date_added, date_updated) VALUES (?, ?, ?, ?, 'Pending', NOW(), NOW())");
            $stmt->execute([$order_ref, $user_id, $item['prdct_dsgn_id'], (int)$item['item_qty']]);
        }

        // Clear cart
        $stmt = $pdo->prepare("DELETE FROM cart WHERE user_info_id = ?");
        $stmt->execute([$user_id]);

        // Redirect to success
        header("Location: order_success.php?ref=" . urlencode($order_ref));
        exit;

    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Failed to place order: " . $e->getMessage();
        header("Location: order_form.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Order Form - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
    <style>
        :root {
            --primary-blue: #4a6ed1;
            --secondary-pink: #d90479;
            --secondary-dark: #b80364;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --radius: 20px;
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

        .order-container {
            display: flex;
            gap: 2rem;
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            align-items: flex-start;
        }

        .order-form {
            flex: 1.5;
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .order-form h3 {
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #1a1a2e;
        }

        .order-form .form-group {
            margin-bottom: 1rem;
        }

        .order-form label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #4a5568;
            display: block;
            margin-bottom: 0.25rem;
        }

        .order-form input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e8eeff;
            border-radius: var(--radius-sm);
            transition: var(--transition);
            font-size: 0.95rem;
        }

        .order-form input:focus {
            border-color: var(--secondary-pink);
            outline: none;
            box-shadow: 0 0 0 3px rgba(217, 4, 121, 0.15);
        }

        .order-form input:read-only {
            background: #f0f4ff;
        }

        .order-form .qr-section {
            text-align: center;
            margin: 1.5rem 0;
        }

        .order-form .qr-section img {
            max-width: 200px;
            border-radius: var(--radius-sm);
            border: 2px solid #e8eeff;
        }

        .order-form .btn-place {
            width: 100%;
            padding: 0.75rem;
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .order-form .btn-place:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 4, 121, 0.3);
        }

        .order-summary {
            flex: 1;
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            position: sticky;
            top: 90px;
        }

        .order-summary h4 {
            font-weight: 700;
            margin-bottom: 1rem;
            color: #1a1a2e;
        }

        .order-summary .summary-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #f0f4ff;
        }

        .order-summary .summary-item img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: var(--radius-sm);
        }

        .order-summary .summary-item .info {
            flex: 1;
        }

        .order-summary .summary-item .info .name {
            font-weight: 500;
        }

        .order-summary .summary-item .info .meta {
            font-size: 0.85rem;
            color: #6c757d;
        }

        .order-summary .summary-item .amount {
            font-weight: 600;
            color: var(--secondary-pink);
        }

        .order-summary .summary-total {
            display: flex;
            justify-content: space-between;
            padding: 1rem 0 0;
            border-top: 2px solid var(--secondary-pink);
            margin-top: 0.5rem;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .order-summary .summary-total .total-amount {
            color: var(--secondary-pink);
        }

        .alert {
            border-radius: var(--radius-sm);
            margin-bottom: 1rem;
        }

        @media (max-width: 992px) {
            .order-container {
                flex-direction: column;
            }

            .order-summary {
                position: static;
            }
        }

        @media (max-width: 768px) {
            header { padding: 0.5rem 1rem; flex-wrap: wrap; gap: 0.5rem; }
            .logo span { display: none; }
            .logo img { height: 35px; }

            .order-form,
            .order-summary {
                padding: 1.5rem;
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
        <a href="cart.php" class="btn-icon" style="width:40px;height:40px;border-radius:50%;background:var(--secondary-pink);color:white;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:var(--transition);text-decoration:none;">
            <i class="bi bi-arrow-left"></i>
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

<!-- Order Container -->
<div class="order-container">
    <!-- Order Form -->
    <div class="order-form">
        <h3><i class="bi bi-pencil-square"></i> Shipping Details</h3>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></div>
        <?php endif; ?>

        <form method="POST" action="order_form.php">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="uname" value="<?php echo $username; ?>" required>
            </div>

            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" value="<?php echo $email; ?>" required>
            </div>

            <div class="form-group">
                <label>Contact Number *</label>
                <input type="tel" name="contact" value="<?php echo $contact; ?>" required pattern="[0-9]{10,15}" title="Enter a valid phone number">
            </div>

            <div class="form-group">
                <label>Delivery Address *</label>
                <input type="text" name="address" value="<?php echo $address; ?>" required>
            </div>

            <div class="form-group">
                <label>Order Reference</label>
                <input type="text" name="order_ref" value="<?php echo $orderReference; ?>" readonly>
            </div>

            <div class="qr-section">
                <label>Scan to Pay</label>
                <img src="../photos/gcash.jpg" alt="GCash QR Code" onerror="this.src='https://via.placeholder.com/200x200/4a6ed1/ffffff?text=GCash'">
            </div>

            <button type="submit" class="btn-place">Place Order</button>
        </form>
    </div>

    <!-- Order Summary -->
    <div class="order-summary">
        <h4><i class="bi bi-receipt"></i> Order Summary</h4>

        <?php foreach ($cartItems as $item): 
            $formImage = getFormImageUrl($item['item_photo'], $item['item_name'], $item['item_type']);
        ?>
            <div class="summary-item">
                <img src="<?php echo $formImage; ?>" 
                     alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                     onerror="this.src='https://via.placeholder.com/50x50/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($item['item_name']); ?>')">
                <div class="info">
                    <div class="name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                    <div class="meta"><?php echo (int)$item['item_qty']; ?> x ₱<?php echo number_format($item['item_price'], 2); ?></div>
                </div>
                <div class="amount">₱<?php echo number_format($item['item_price'] * $item['item_qty'], 2); ?></div>
            </div>
        <?php endforeach; ?>

        <div class="summary-total">
            <span>Total</span>
            <span class="total-amount">₱<?php echo number_format($total, 2); ?></span>
        </div>
        <div style="text-align:right;font-size:0.85rem;color:#6c757d;margin-top:0.25rem;">
            Shipping: Free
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
</script>

</body>
</html>
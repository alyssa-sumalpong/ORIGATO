<?php
// user/cart.php
session_start();

if (!isset($_SESSION['user_info_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_info_id'];

// Database connection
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

// Get user details
$stmt = $pdo->prepare("SELECT user_name, e_mail, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$username = htmlspecialchars($user['user_name']);
$user_profile_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

// Get cart items with product details
$stmt = $pdo->prepare("
    SELECT c.cart_id, c.item_qty, c.date_added, 
           p.prdct_dsgn_id, p.item_name, p.item_price, p.item_photo
    FROM cart c
    JOIN product_design p ON c.prdct_dsgn_id = p.prdct_dsgn_id
    WHERE c.user_info_id = ?
    ORDER BY c.date_added DESC
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compute totals
$itemCount = 0;
$total = 0;
foreach ($cartItems as $item) {
    $itemCount += (int)$item['item_qty'];
    $total += (float)$item['item_price'] * (int)$item['item_qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Your Cart - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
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

        .logo img {
            height: 40px;
            width: auto;
        }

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

        .dropdown-menu-custom .dropdown-divider {
            height: 1px;
            background: #e8eeff;
            margin: 0.25rem 0;
        }

        .dropdown-menu-custom .logout-link {
            color: #dc3545;
        }

        .dropdown-menu-custom .logout-link:hover {
            background: #fff5f5;
            color: #dc3545;
        }

        .cart-container {
            background: var(--white);
            border-radius: var(--radius);
            margin: 2rem auto;
            padding: 2rem;
            max-width: 1200px;
        }

        .cart-container h2 {
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #1a1a2e;
        }

        .cart-item {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            background: #f8f9fa;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-sm);
            margin-bottom: 0.75rem;
            transition: var(--transition);
        }

        .cart-item:hover {
            background: #f0f4ff;
        }

        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: var(--radius-sm);
        }

        .cart-item .item-details {
            flex: 1;
        }

        .cart-item .item-details .item-name {
            font-weight: 600;
            font-size: 1.1rem;
        }

        .cart-item .item-details .item-meta {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .cart-item .item-details .item-price {
            font-weight: 700;
            color: var(--secondary-pink);
        }

        .cart-item .remove-btn {
            background: none;
            border: none;
            color: #dc3545;
            font-size: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
            padding: 0.25rem 0.5rem;
            border-radius: 50%;
        }

        .cart-item .remove-btn:hover {
            background: #fee2e2;
            transform: scale(1.1);
        }

        .cart-summary {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem 2rem;
            max-width: 1200px;
            margin: 0 auto 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            flex-wrap: wrap;
            gap: 1rem;
        }

        .cart-summary .total-label {
            font-size: 1.1rem;
        }

        .cart-summary .total-amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-pink);
        }

        .btn-checkout {
            background: var(--secondary-pink);
            color: var(--white);
            padding: 0.75rem 2rem;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-checkout:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 4, 121, 0.3);
        }

        .btn-checkout:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-cart i {
            font-size: 4rem;
            color: #d0d5dd;
            margin-bottom: 1rem;
            display: block;
        }

        .empty-cart h4 {
            color: #1a1a2e;
            margin-bottom: 0.5rem;
        }

        .empty-cart p {
            color: #6c757d;
        }

        .empty-cart .btn-shop {
            background: var(--secondary-pink);
            color: var(--white);
            padding: 0.6rem 2rem;
            border: none;
            border-radius: var(--radius-sm);
            text-decoration: none;
            display: inline-block;
            transition: var(--transition);
        }

        .empty-cart .btn-shop:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            header { padding: 0.5rem 1rem; flex-wrap: wrap; gap: 0.5rem; }
            .logo span { display: none; }
            .logo img { height: 35px; }

            .cart-container { padding: 1rem; margin: 1rem; }
            .cart-item { flex-wrap: wrap; gap: 0.75rem; padding: 0.75rem 1rem; }
            .cart-item img { width: 60px; height: 60px; }

            .cart-summary { padding: 1rem; margin: 0 1rem 1rem; flex-direction: column; text-align: center; }
            .btn-checkout { width: 100%; }
        }
    </style>
</head>
<body>

<!-- Header -->
<header>
    <a href="home.php" class="logo">
        <img src="../photos/logo.jpeg" alt="ORIGATO Logo" />
        <span>ORIGATO</span>
    </a>

    <div class="header-icons">
        <a href="home.php" class="btn-icon" style="width:40px;height:40px;border-radius:50%;background:var(--secondary-pink);color:white;border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:var(--transition);text-decoration:none;">
            <i class="bi bi-house"></i>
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

<!-- Cart Content -->
<div class="cart-container">
    <h2><i class="bi bi-cart"></i> Your Cart</h2>

    <?php if (!empty($cartItems)): ?>
        <?php foreach ($cartItems as $item): ?>
            <div class="cart-item">
                <?php 
            $cartImagePath = '../photos/' . $item['item_photo'];
            if (!empty($item['item_photo']) && file_exists($cartImagePath)) {
                $cartImageUrl = $cartImagePath;
            } else {
                $cartImageUrl = 'https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' . urlencode($item['item_name']);
            }
            ?>
<img src="<?php echo $cartImageUrl; ?>" 
     alt="<?php echo htmlspecialchars($item['item_name']); ?>"
     onerror="this.src='https://via.placeholder.com/80x80/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($item['item_name']); ?>')">
                <div class="item-details">
                    <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                    <div class="item-meta">
                        Quantity: <?php echo (int)$item['item_qty']; ?> &bull;
                        ₱<?php echo number_format($item['item_price'], 2); ?> each
                    </div>
                    <div class="item-price">
                        Subtotal: ₱<?php echo number_format($item['item_price'] * $item['item_qty'], 2); ?>
                    </div>
                </div>
                <form method="POST" action="remove_from_cart.php" style="margin:0;">
                    <input type="hidden" name="cart_id" value="<?php echo (int)$item['cart_id']; ?>">
                    <button type="submit" class="remove-btn" title="Remove item">&times;</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-cart">
            <i class="bi bi-cart-x"></i>
            <h4>Your cart is empty</h4>
            <p>Looks like you haven't added any items yet.</p>
            <a href="home.php" class="btn-shop">Start Shopping</a>
        </div>
    <?php endif; ?>
</div>

<!-- Summary -->
<div class="cart-summary">
    <div>
        <span class="total-label">Total (<?php echo $itemCount; ?> item<?php echo $itemCount !== 1 ? 's' : ''; ?>):</span>
        <span class="total-amount">₱<?php echo number_format($total, 2); ?></span>
    </div>
    <button class="btn-checkout" onclick="window.location.href='order_form.php'" <?php echo empty($cartItems) ? 'disabled' : ''; ?>>
        Check Out
    </button>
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
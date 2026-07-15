<?php
// user/product.php
session_start();

if (!isset($_SESSION['user_info_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int)$_SESSION['user_info_id'];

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

// Get user profile for header
$stmt = $pdo->prepare("SELECT user_name, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$username = htmlspecialchars($user['user_name'] ?? 'User');
$user_profile_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

// Get product details
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;

if ($productId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM product_design WHERE prdct_dsgn_id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$product) {
    header('Location: home.php');
    exit;
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $quantity = isset($_POST['selected_set']) ? (int)$_POST['selected_set'] : 1;
    $item_price = (float)$product['item_price'] * $quantity;

    if ($action === 'add') {
        // Check if product already in cart
        $stmt = $pdo->prepare("SELECT cart_id, item_qty FROM cart WHERE user_info_id = ? AND prdct_dsgn_id = ?");
        $stmt->execute([$userId, $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update quantity
            $newQty = (int)$existing['item_qty'] + $quantity;
            $stmt = $pdo->prepare("UPDATE cart SET item_qty = ?, item_price = ? WHERE cart_id = ?");
            $stmt->execute([$newQty, $item_price, $existing['cart_id']]);
        } else {
            // Insert new
            $stmt = $pdo->prepare("INSERT INTO cart (user_info_id, prdct_dsgn_id, item_qty, item_price, date_added) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$userId, $productId, $quantity, $item_price]);
        }
        header("Location: cart.php");
        exit;
    } elseif ($action === 'buy') {
        $_SESSION['checkout'] = [
            'prdct_dsgn_id' => $productId,
            'qty' => $quantity,
            'price' => $item_price
        ];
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
    <title><?php echo htmlspecialchars($product['item_name']); ?> - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
    <style>
        :root {
            --primary-blue: #4a6ed1;
            --secondary-pink: #d90479;
            --secondary-dark: #b80364;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 8px 25px rgba(0, 0, 0, 0.15);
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
            box-shadow: var(--shadow-hover);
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

        .product-detail {
            background: var(--white);
            border-radius: var(--radius);
            margin: 2rem auto;
            padding: 2.5rem;
            max-width: 1200px;
            display: flex;
            gap: 3rem;
            align-items: flex-start;
        }

        .product-images {
            flex: 0 0 350px;
        }

        .main-image {
            background-color: #f0f4ff;
            border-radius: var(--radius-sm);
            width: 100%;
            aspect-ratio: 1/1;
            background-size: cover;
            background-position: center;
            border: 1px solid #e8eeff;
        }

        .product-info {
            flex: 1;
        }

        .product-info h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 0.5rem;
        }

        .product-info .price {
            font-size: 2rem;
            font-weight: 700;
            color: var(--secondary-pink);
            background: #fdd6e4;
            padding: 0.5rem 1rem;
            display: inline-block;
            border-radius: var(--radius-sm);
            margin: 0.5rem 0;
        }

        .product-info .price-per-piece {
            font-size: 0.95rem;
            color: #6c757d;
        }

        .product-info .ratings {
            font-size: 0.95rem;
            color: #6c757d;
            margin: 0.5rem 0 1rem;
        }

        .product-info .description {
            color: #4a5568;
            line-height: 1.8;
            margin: 1rem 0;
        }

        .set-options {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin: 1rem 0;
        }

        .set-options .set-btn {
            border: 2px solid #d0d5dd;
            background: var(--white);
            padding: 0.5rem 1.25rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }

        .set-options .set-btn:hover {
            border-color: var(--secondary-pink);
            color: var(--secondary-pink);
        }

        .set-options .set-btn.selected {
            background: var(--secondary-pink);
            color: var(--white);
            border-color: var(--secondary-pink);
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .action-buttons .btn-add {
            background: var(--white);
            color: var(--secondary-pink);
            border: 2px solid var(--secondary-pink);
            padding: 0.75rem 2rem;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .action-buttons .btn-add:hover {
            background: var(--secondary-pink);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 4, 121, 0.3);
        }

        .action-buttons .btn-buy {
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .action-buttons .btn-buy:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217, 4, 121, 0.3);
        }

        @media (max-width: 992px) {
            .product-detail {
                flex-direction: column;
                padding: 1.5rem;
                margin: 1rem;
            }

            .product-images {
                flex: 0 0 auto;
                max-width: 300px;
                margin: 0 auto;
            }
        }

        @media (max-width: 768px) {
            header { padding: 0.5rem 1rem; flex-wrap: wrap; gap: 0.5rem; }
            .logo span { display: none; }
            .logo img { height: 35px; }

            .product-detail { padding: 1rem; }
            .product-images { max-width: 100%; }
            .product-info h2 { font-size: 1.5rem; }
            .product-info .price { font-size: 1.5rem; }

            .action-buttons .btn-add,
            .action-buttons .btn-buy {
                width: 100%;
                text-align: center;
            }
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
        <a href="cart.php" class="btn-icon" title="Cart">
            <i class="bi bi-cart"></i>
        </a>
        <a href="home.php" class="btn-icon" title="Home">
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

<!-- Product Detail -->
<div class="product-detail">
    <div class="product-images">
        <?php 
$mainImagePath = '../photos/' . $product['item_photo'];
if (!empty($product['item_photo']) && file_exists($mainImagePath)) {
    $mainImageUrl = $mainImagePath;
} else {
    // Category-based fallback for main image
    $cat = strtolower($product['item_type']);
    $name = strtolower($product['item_name']);
    
    if (strpos($cat, 'crayon') !== false || strpos($name, 'crayon') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/crayon.png';
    } elseif (strpos($cat, 'paint') !== false || strpos($name, 'paint') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/paint-palette.png';
    } elseif (strpos($cat, 'brush') !== false || strpos($name, 'brush') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/paint-brush.png';
    } elseif (strpos($cat, 'eraser') !== false || strpos($name, 'eraser') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/eraser.png';
    } elseif (strpos($cat, 'ruler') !== false || strpos($name, 'ruler') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/ruler.png';
    } elseif (strpos($cat, 'easel') !== false || strpos($name, 'easel') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/easel.png';
    } elseif (strpos($cat, 'palette') !== false || strpos($name, 'palette') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/paint-palette.png';
    } elseif (strpos($cat, 'scissors') !== false || strpos($name, 'scissors') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/scissors.png';
    } elseif (strpos($cat, 'sharpener') !== false || strpos($name, 'sharpener') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/pencil-sharpener.png';
    } elseif (strpos($cat, 'stapler') !== false || strpos($name, 'stapler') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/stapler.png';
    } elseif (strpos($cat, 'sticky') !== false || strpos($name, 'sticky') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/sticky-notes.png';
    } elseif (strpos($cat, 'pencil') !== false || strpos($name, 'pencil') !== false) {
        $mainImageUrl = 'https://img.icons8.com/fluency/400/colored-pencil.png';
    } else {
        $mainImageUrl = 'https://via.placeholder.com/400x400/4a6ed1/ffffff?text=' . urlencode($product['item_name']);
    }
}
?>
<div class="main-image" id="mainImage" 
     style="background-image: url('<?php echo $mainImageUrl; ?>');">
</div>
    </div>

    <div class="product-info">
        <h2><?php echo htmlspecialchars($product['item_name']); ?></h2>
        <div class="price">₱<?php echo number_format($product['item_price'], 2); ?></div>
        <div class="price-per-piece">₱<?php echo number_format($product['item_price'], 2); ?> per piece</div>
        <div class="ratings">★★★★★ (1.5K Reviews)</div>

        <div class="description">
            <?php echo nl2br(htmlspecialchars($product['item_description'])); ?>
        </div>

        <form method="POST" id="productForm">
            <input type="hidden" name="item_name" value="<?php echo htmlspecialchars($product['item_name']); ?>" />
            <input type="hidden" name="item_price" value="<?php echo (float)$product['item_price']; ?>" />
            <input type="hidden" name="selected_set" id="selectedSet" value="50" />

            <div class="set-options">
                <button type="button" class="set-btn selected" data-value="50">50PCS</button>
                <button type="button" class="set-btn" data-value="100">100PCS</button>
                <button type="button" class="set-btn" data-value="150">150PCS</button>
                <button type="button" class="set-btn" data-value="200">200PCS</button>
            </div>

            <div class="action-buttons">
                <button type="submit" name="action" value="add" class="btn-add">
                    <i class="bi bi-cart-plus"></i> Add to Cart
                </button>
                <button type="submit" name="action" value="buy" class="btn-buy">
                    <i class="bi bi-lightning"></i> Buy Now
                </button>
            </div>
        </form>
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

    // Set options
    const optionButtons = document.querySelectorAll('.set-btn');
    const selectedSetInput = document.getElementById('selectedSet');
    const priceDiv = document.querySelector('.price');
    const pricePerPieceDiv = document.querySelector('.price-per-piece');
    const basePrice = <?php echo json_encode((float)$product['item_price']); ?>;

    optionButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            optionButtons.forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            const qty = parseInt(this.getAttribute('data-value'));
            selectedSetInput.value = qty;
            priceDiv.textContent = '₱ ' + (basePrice * qty).toFixed(2);
            pricePerPieceDiv.textContent = '₱ ' + basePrice.toFixed(2) + ' per piece';
        });
    });
</script>

</body>
</html>
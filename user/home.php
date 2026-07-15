<?php
// user/home.php - User Homepage
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit;
}

$host = 'localhost';
$dbname = 'origato_b2b';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Include db.php for image function
require_once '../db.php';

// Fetch logged-in user details
$user_id = (int)$_SESSION['user_info_id'];
$stmt = $pdo->prepare("SELECT user_name, e_mail, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: ../login.php');
    exit;
}

$username = htmlspecialchars($user['user_name']);
$useremail = htmlspecialchars($user['e_mail']);
$user_profile_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';

// Fetch products with limit
function fetchProducts($pdo, $limit = 100) {
    $stmt = $pdo->prepare("SELECT * FROM product_design LIMIT :limit");
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$products = fetchProducts($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Home - ORIGATO</title>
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
            color: #1a1a2e;
            min-height: 100vh;
        }

        /* Header */
        header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1050;
            background: var(--white);
            padding: 0.75rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow);
            height: 70px;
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

        .search-bar {
            flex: 1;
            max-width: 600px;
            margin: 0 2rem;
        }

        .search-bar .input-group {
            display: flex;
            background: #f0f4ff;
            border-radius: 25px;
            overflow: hidden;
        }

        .search-bar .input-group:focus-within {
            box-shadow: 0 0 0 3px rgba(217, 4, 121, 0.15);
        }

        .search-bar input {
            border: none;
            background: transparent;
            padding: 0.6rem 1.5rem;
            flex: 1;
            outline: none;
            font-size: 0.95rem;
        }

        .search-bar .btn-search {
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            padding: 0.6rem 1.5rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-bar .btn-search:hover {
            background: var(--secondary-dark);
        }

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

        /* Main Content */
        .main-content {
            margin-top: 70px;
            padding: 2rem;
        }

        /* Banner */
        .banner {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            margin: 0 auto 2rem;
            max-width: 1400px;
            position: relative;
            aspect-ratio: 16/5;
        }

        .banner-content {
            width: 100%;
            height: 100%;
            position: relative;
        }

        .banner-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 0.8s ease;
        }

        .banner-img.active {
            opacity: 1;
        }

        .banner-control {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.9);
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            z-index: 2;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #1a1a2e;
        }

        .banner-control:hover {
            background: var(--white);
            box-shadow: var(--shadow);
        }

        .banner-control.prev { left: 1rem; }
        .banner-control.next { right: 1rem; }

        /* Categories */
        .categories {
            background: var(--white);
            padding: 1.5rem 2rem;
            margin: 0 auto 2rem;
            max-width: 1400px;
            border-radius: var(--radius);
        }

        .categories h3 {
            font-weight: 700;
            margin-bottom: 1rem;
            font-size: 1.25rem;
            letter-spacing: 1px;
        }

        .category-row {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 1rem;
        }

        .category-btn {
            background: rgba(74, 110, 209, 0.08);
            border: 2px solid transparent;
            border-radius: var(--radius);
            padding: 1rem 0.5rem;
            color: #1a1a2e;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .category-btn:hover {
            background: rgba(74, 110, 209, 0.15);
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .category-btn.active {
            background: var(--secondary-pink);
            color: var(--white);
            border-color: var(--secondary-pink);
        }

        .category-btn img {
            width: 45px;
            height: 45px;
            object-fit: contain;
            margin-bottom: 0.5rem;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }

        .category-btn.active img {
            filter: brightness(0) invert(1);
        }

        /* Products */
        .products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        .product-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            overflow: hidden;
            transition: var(--transition);
            text-decoration: none;
            color: var(--white);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .product-box:hover {
            transform: translateY(-8px);
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .product-box img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            transition: var(--transition);
        }

        .product-box:hover img {
            transform: scale(1.05);
        }

        .product-info {
            padding: 1rem;
        }

        .product-info h6 {
            margin: 0 0 0.25rem 0;
            font-weight: 600;
            font-size: 1rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .product-info .price {
            font-size: 1.1rem;
            font-weight: 700;
            color: #ffd700;
            margin: 0.25rem 0;
        }

        .product-info .brand {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(255, 255, 255, 0.7);
            max-width: 1400px;
            margin: 0 auto;
        }

        .no-products i {
            font-size: 4rem;
            margin-bottom: 1rem;
            display: block;
        }

        /* Responsive */
        @media (max-width: 768px) {
            header {
                flex-wrap: wrap;
                padding: 0.5rem 1rem;
                height: auto;
                gap: 0.5rem;
            }

            .logo span { display: none; }
            .logo img { height: 35px; }

            .search-bar {
                order: 3;
                flex: 0 0 100%;
                margin: 0.5rem 0 0 0;
            }

            .main-content { padding: 1rem; }

            .banner {
                aspect-ratio: 16/9;
                border-radius: var(--radius-sm);
            }

            .banner-control {
                width: 35px;
                height: 35px;
                font-size: 1rem;
            }

            .categories { padding: 1rem; }
            .category-row { grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); }
            .category-btn { padding: 0.5rem; font-size: 0.75rem; }
            .category-btn img { width: 35px; height: 35px; }

            .products { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 1rem; }
            .product-box img { height: 140px; }
            .product-info { padding: 0.75rem; }
            .product-info h6 { font-size: 0.9rem; }
        }

        @media (max-width: 480px) {
            .products { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.75rem; }
            .product-box img { height: 120px; }
            .header-icons .btn-icon { width: 35px; height: 35px; font-size: 1rem; }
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

    <div class="search-bar">
        <div class="input-group">
            <input type="text" id="searchInput" placeholder="Search by name, category, or brand..." />
            <button class="btn-search" id="clearBtn"><i class="bi bi-search"></i></button>
        </div>
    </div>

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

<!-- Main Content -->
<div class="main-content">
    <!-- Banner -->
    <div class="banner" id="banner">
        <div class="banner-content">
            <img src="../photos/banner1.png" alt="Banner 1" class="banner-img active" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=ORIGATO'">
            <img src="../photos/banner2.png" alt="Banner 2" class="banner-img" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=Art+Supplies'">
            <img src="../photos/banner3.png" alt="Banner 3" class="banner-img" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=Premium+Quality'">
            <button class="banner-control prev" onclick="prevBanner()"><i class="bi bi-chevron-left"></i></button>
            <button class="banner-control next" onclick="nextBanner()"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>

    <!-- Categories -->
    <div class="categories">
        <h3>CATEGORIES</h3>
        <div class="category-row" id="categoryRow">
            <button class="category-btn active" data-category="all">
                <img src="https://img.icons8.com/fluency/45/all.png" alt="All"><br>All
            </button>
            <button class="category-btn" data-category="crayons">
                <img src="https://img.icons8.com/fluency/45/crayon.png" alt="Crayons"><br>Crayons
            </button>
            <button class="category-btn" data-category="paint">
                <img src="https://img.icons8.com/fluency/45/paint-palette.png" alt="Paint"><br>Paint
            </button>
            <button class="category-btn" data-category="ruler">
                <img src="https://img.icons8.com/fluency/45/ruler.png" alt="Ruler"><br>Ruler
            </button>
            <button class="category-btn" data-category="easel">
                <img src="https://img.icons8.com/fluency/45/easel.png" alt="Easel"><br>Easel
            </button>
            <button class="category-btn" data-category="eraser">
                <img src="https://img.icons8.com/fluency/45/eraser.png" alt="Eraser"><br>Eraser
            </button>
            <button class="category-btn" data-category="paint brush">
                <img src="https://img.icons8.com/fluency/45/paint-brush.png" alt="Paint Brush"><br>Paint Brush
            </button>
            <button class="category-btn" data-category="palette">
                <img src="https://img.icons8.com/fluency/45/paint-palette.png" alt="Palette"><br>Palette
            </button>
            <button class="category-btn" data-category="colored pencil">
                <img src="https://img.icons8.com/fluency/45/colored-pencil.png" alt="Colored Pencil"><br>Colored Pencil
            </button>
            <button class="category-btn" data-category="sticky notes">
                <img src="https://img.icons8.com/fluency/45/sticky-notes.png" alt="Sticky Notes"><br>Sticky Notes
            </button>
            <button class="category-btn" data-category="sharpener">
                <img src="https://img.icons8.com/fluency/45/pencil-sharpener.png" alt="Sharpener"><br>Sharpener
            </button>
            <button class="category-btn" data-category="stapler">
                <img src="https://img.icons8.com/fluency/45/stapler.png" alt="Stapler"><br>Stapler
            </button>
            <button class="category-btn" data-category="scissors">
                <img src="https://img.icons8.com/fluency/45/scissors.png" alt="Scissors"><br>Scissors
            </button>
        </div>
    </div>

    <!-- Products -->
    <div class="products" id="productGrid">
        <?php if ($products): ?>
            <?php foreach ($products as $product): 
                // Get image with fallback
                $imagePath = '../photos/' . $product['item_photo'];
                if (!empty($product['item_photo']) && file_exists($imagePath)) {
                    $imageUrl = $imagePath;
                } else {
                    // Category-based fallback
                    $cat = strtolower($product['item_type']);
                    $name = strtolower($product['item_name']);
                    
                    if (strpos($cat, 'crayon') !== false || strpos($name, 'crayon') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/crayon.png';
                    } elseif (strpos($cat, 'paint') !== false || strpos($name, 'paint') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/paint-palette.png';
                    } elseif (strpos($cat, 'brush') !== false || strpos($name, 'brush') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/paint-brush.png';
                    } elseif (strpos($cat, 'eraser') !== false || strpos($name, 'eraser') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/eraser.png';
                    } elseif (strpos($cat, 'ruler') !== false || strpos($name, 'ruler') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/ruler.png';
                    } elseif (strpos($cat, 'easel') !== false || strpos($name, 'easel') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/easel.png';
                    } elseif (strpos($cat, 'palette') !== false || strpos($name, 'palette') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/paint-palette.png';
                    } elseif (strpos($cat, 'scissors') !== false || strpos($name, 'scissors') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/scissors.png';
                    } elseif (strpos($cat, 'sharpener') !== false || strpos($name, 'sharpener') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/pencil-sharpener.png';
                    } elseif (strpos($cat, 'stapler') !== false || strpos($name, 'stapler') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/stapler.png';
                    } elseif (strpos($cat, 'sticky') !== false || strpos($name, 'sticky') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/sticky-notes.png';
                    } elseif (strpos($cat, 'pencil') !== false || strpos($name, 'pencil') !== false) {
                        $imageUrl = 'https://img.icons8.com/fluency/200/colored-pencil.png';
                    } else {
                        $imageUrl = 'https://via.placeholder.com/200x200/4a6ed1/ffffff?text=' . urlencode($product['item_name']);
                    }
                }
            ?>
                <a href="product.php?id=<?php echo (int)$product['prdct_dsgn_id']; ?>" 
                   class="product-box"
                   data-name="<?php echo htmlspecialchars(strtolower($product['item_name'])); ?>"
                   data-brand="<?php echo htmlspecialchars(strtolower($product['item_brand'])); ?>"
                   data-category="<?php echo htmlspecialchars(strtolower($product['item_type'])); ?>">
                    <img src="<?php echo $imageUrl; ?>" 
                         alt="<?php echo htmlspecialchars($product['item_name']); ?>"
                         loading="lazy"
                         onerror="this.src='https://via.placeholder.com/200x200/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($product['item_name']); ?>')">
                    <div class="product-info">
                        <h6><?php echo htmlspecialchars($product['item_name']); ?></h6>
                        <div class="price">₱<?php echo number_format($product['item_price'], 2); ?></div>
                        <div class="brand"><?php echo htmlspecialchars($product['item_brand']); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-products">
                <i class="bi bi-box-seam"></i>
                <h3>No Products Found</h3>
                <p>Try adjusting your search or browse our categories.</p>
            </div>
        <?php endif; ?>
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

    // Banner slider
    let currentSlide = 0;
    const slides = document.querySelectorAll('.banner-img');

    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });
    }

    function nextBanner() {
        currentSlide = (currentSlide + 1) % slides.length;
        showSlide(currentSlide);
    }

    function prevBanner() {
        currentSlide = (currentSlide - 1 + slides.length) % slides.length;
        showSlide(currentSlide);
    }

    // Auto-rotate banner
    setInterval(nextBanner, 5000);

    // Search and filter
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearBtn');
    const productBoxes = document.querySelectorAll('.product-box');
    const categoryButtons = document.querySelectorAll('.category-btn');

    let activeCategory = 'all';

    function filterProducts() {
        const query = searchInput.value.trim().toLowerCase();

        productBoxes.forEach(product => {
            const name = product.getAttribute('data-name') || '';
            const brand = product.getAttribute('data-brand') || '';
            const category = product.getAttribute('data-category') || '';

            const matchesSearch = name.includes(query) || brand.includes(query) || category.includes(query);
            const matchesCategory = activeCategory === 'all' || category === activeCategory;

            product.style.display = matchesSearch && matchesCategory ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterProducts);

    clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        filterProducts();
    });

    categoryButtons.forEach(button => {
        button.addEventListener('click', function() {
            categoryButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            activeCategory = this.getAttribute('data-category');
            filterProducts();
        });
    });
</script>

</body>
</html>
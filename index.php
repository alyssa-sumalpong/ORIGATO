<?php
// index.php - Visitor Homepage with Smart Image Loading
session_start();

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
require_once 'db.php';

// Get search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';

function fetchProducts($pdo, $search = '', $category = '', $limit = 100) {
    $sql = "SELECT * FROM product_design WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (LOWER(item_name) LIKE LOWER(:search) 
                  OR LOWER(item_brand) LIKE LOWER(:search) 
                  OR LOWER(item_type) LIKE LOWER(:search)
                  OR LOWER(item_description) LIKE LOWER(:search))";
        $params[':search'] = "%{$search}%";
    }
    
    if (!empty($category) && $category !== 'all') {
        $sql .= " AND LOWER(item_type) = LOWER(:category)";
        $params[':category'] = $category;
    }
    
    $sql .= " ORDER BY item_name LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        if ($key === ':limit') {
            $stmt->bindValue($key, (int)$limit, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value);
        }
    }
    
    $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$products = fetchProducts($pdo, $search, $category);
$activeCategory = $category ?: 'all';

// Category names for display
$categoryNames = [
    'all' => 'All',
    'crayons' => 'Crayons',
    'paint' => 'Paint',
    'ruler' => 'Ruler',
    'easel' => 'Easel',
    'eraser' => 'Eraser',
    'paint brush' => 'Paint Brush',
    'palette' => 'Palette',
    'colored pencil' => 'Colored Pencil',
    'sticky notes' => 'Sticky Notes',
    'sharpener' => 'Sharpener',
    'stapler' => 'Stapler',
    'scissors' => 'Scissors'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>ORIGATO - Premium Art Supplies</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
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

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', 'Segoe UI', Arial, sans-serif;
            background-color: var(--primary-blue);
            min-height: 100vh;
            color: #1a1a2e;
        }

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
            flex-shrink: 0;
        }
        .logo img { height: 40px; width: auto; }

        .search-bar { 
            flex: 1; 
            max-width: 600px; 
            margin: 0 2rem; 
        }
        
        .search-bar form {
            display: flex;
            background: #f0f4ff;
            border-radius: 25px;
            overflow: hidden;
            transition: var(--transition);
        }
        .search-bar form:focus-within {
            box-shadow: 0 0 0 3px rgba(217, 4, 121, 0.15);
        }
        .search-bar input {
            border: none;
            background: transparent;
            padding: 0.6rem 1.5rem;
            flex: 1;
            outline: none;
            font-size: 0.95rem;
            font-family: inherit;
            min-width: 120px;
        }
        .search-bar .btn-search {
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            padding: 0.6rem 1.5rem;
            cursor: pointer;
            transition: var(--transition);
            flex-shrink: 0;
        }
        .search-bar .btn-search:hover { 
            background: var(--secondary-dark); 
        }
        .search-bar .btn-clear {
            background: transparent;
            color: #6c757d;
            border: none;
            padding: 0.6rem 1rem;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: flex;
            align-items: center;
            flex-shrink: 0;
        }
        .search-bar .btn-clear:hover { 
            color: var(--secondary-pink); 
        }

        .header-icons {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-shrink: 0;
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
        .header-icons .btn-login {
            background: transparent;
            color: var(--secondary-pink);
            border: 2px solid var(--secondary-pink);
            padding: 0.4rem 1.2rem;
            border-radius: 25px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.9rem;
        }
        .header-icons .btn-login:hover {
            background: var(--secondary-pink);
            color: var(--white);
            transform: translateY(-2px);
        }

        .main-content { 
            margin-top: 70px; 
            padding: 2rem; 
        }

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
        .banner-img.active { opacity: 1; }
        
        .banner-control {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.9);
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
            color: #1a1a2e;
        }
        .category-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            justify-content: center;
        }
        .category-btn {
            background: rgba(74,110,209,0.08);
            border: 2px solid transparent;
            border-radius: var(--radius-sm);
            padding: 0.5rem 1rem;
            color: #1a1a2e;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
            font-weight: 500;
            font-family: inherit;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .category-btn:hover {
            background: rgba(74,110,209,0.15);
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }
        .category-btn.active {
            background: var(--secondary-pink);
            color: var(--white);
            border-color: var(--secondary-pink);
        }
        .category-btn.active img { 
            filter: brightness(0) invert(1); 
        }
        .category-btn img {
            width: 30px;
            height: 30px;
            object-fit: contain;
        }
        .category-btn .cat-label {
            display: inline-block;
        }

        .products {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            max-width: 1400px;
            margin: 0 auto;
        }
        .product-box {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: var(--radius);
            overflow: hidden;
            transition: var(--transition);
            text-decoration: none;
            color: var(--white);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .product-box:hover {
            transform: translateY(-8px);
            background: rgba(255,255,255,0.2);
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .product-box img {
            width: 100%;
            height: 180px;
            object-fit: cover;
            transition: var(--transition);
            display: block;
            background: #3a5fbf;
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
        .product-info .login-to-buy {
            display: inline-block;
            margin-top: 0.5rem;
            background: var(--secondary-pink);
            color: var(--white);
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .results-info {
            color: rgba(255,255,255,0.8);
            text-align: center;
            max-width: 1400px;
            margin: 0 auto 1rem;
            font-size: 0.95rem;
        }
        .results-info strong { 
            color: var(--white); 
        }

        .no-products {
            text-align: center;
            padding: 4rem 2rem;
            color: rgba(255,255,255,0.7);
            max-width: 1400px;
            margin: 0 auto;
        }
        .no-products i { 
            font-size: 4rem; 
            margin-bottom: 1rem; 
            display: block; 
        }
        .no-products .btn-clear-filters {
            background: var(--secondary-pink);
            color: var(--white);
            border: none;
            padding: 0.6rem 2rem;
            border-radius: 25px;
            text-decoration: none;
            display: inline-block;
            margin-top: 1rem;
            transition: var(--transition);
        }
        .no-products .btn-clear-filters:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
        }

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
                max-width: 100%;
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
            .category-btn { 
                padding: 0.3rem 0.7rem; 
                font-size: 0.7rem; 
            }
            .category-btn img { width: 25px; height: 25px; }
            .products { 
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); 
                gap: 1rem; 
            }
            .product-box img { height: 140px; }
            .product-info { padding: 0.75rem; }
            .product-info h6 { font-size: 0.9rem; }
        }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo">
        <img src="photos/logo.jpeg" alt="ORIGATO Logo" onerror="this.src='https://via.placeholder.com/40x40/4a6ed1/ffffff?text=O'" />
        <span>ORIGATO</span>
    </a>

    <div class="search-bar">
        <form method="GET" action="index.php" id="searchForm">
            <input type="text" name="search" id="searchInput" 
                   placeholder="Search by name, category, or brand..." 
                   value="<?php echo htmlspecialchars($search); ?>" />
            <button type="submit" class="btn-search"><i class="bi bi-search"></i></button>
            <?php if (!empty($search) || !empty($category)): ?>
                <a href="index.php" class="btn-clear" title="Clear filters">
                    <i class="bi bi-x"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="header-icons">
        <a href="login.php" class="btn-icon" title="Login to Cart">
            <i class="bi bi-cart"></i>
        </a>
        <a href="login.php" class="btn-login">
            <i class="bi bi-box-arrow-in-right"></i> Login
        </a>
    </div>
</header>

<div class="main-content">
    <!-- Banner -->
    <div class="banner" id="banner">
        <div class="banner-content">
            <img src="photos/banner1.png" alt="Banner 1" class="banner-img active" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=ORIGATO'">
            <img src="photos/banner2.png" alt="Banner 2" class="banner-img" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=Art+Supplies'">
            <img src="photos/banner3.png" alt="Banner 3" class="banner-img" onerror="this.src='https://via.placeholder.com/1400x400/4a6ed1/ffffff?text=Premium+Quality'">
            <button class="banner-control prev" onclick="prevBanner()"><i class="bi bi-chevron-left"></i></button>
            <button class="banner-control next" onclick="nextBanner()"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>

    <!-- Categories -->
    <div class="categories">
        <h3>CATEGORIES</h3>
        <div class="category-row">
            <a href="index.php" class="category-btn <?php echo $activeCategory === 'all' ? 'active' : ''; ?>">
                <img src="https://img.icons8.com/fluency/30/all.png" alt="All">
                <span class="cat-label">All</span>
            </a>
            <?php 
            $categories = [
                'crayons' => 'Crayons',
                'paint' => 'Paint',
                'ruler' => 'Ruler',
                'easel' => 'Easel',
                'eraser' => 'Eraser',
                'paint brush' => 'Paint Brush',
                'palette' => 'Palette',
                'colored pencil' => 'Colored Pencil',
                'sticky notes' => 'Sticky Notes',
                'sharpener' => 'Sharpener',
                'stapler' => 'Stapler',
                'scissors' => 'Scissors'
            ];
            foreach ($categories as $key => $label): 
            ?>
                <a href="index.php?category=<?php echo urlencode($key); ?>&search=<?php echo urlencode($search); ?>" 
                   class="category-btn <?php echo $activeCategory === $key ? 'active' : ''; ?>">
                    <img src="https://img.icons8.com/fluency/30/<?php echo urlencode($label); ?>.png" alt="<?php echo $label; ?>">
                    <span class="cat-label"><?php echo $label; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Results Info -->
    <?php if (!empty($search) || !empty($category)): ?>
        <div class="results-info">
            Showing <strong><?php echo count($products); ?></strong> result(s) 
            <?php if (!empty($search)): ?>for "<strong><?php echo htmlspecialchars($search); ?></strong>"<?php endif; ?>
            <?php if (!empty($category) && $category !== 'all'): ?>
                in category "<strong><?php echo isset($categoryNames[$category]) ? $categoryNames[$category] : htmlspecialchars($category); ?></strong>"
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Products -->
    <div class="products" id="productGrid">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): 
                // Get image with fallback
                $imageUrl = getProductImageUrl($product['item_photo'], $product['item_name'], $product['item_type']);
            ?>
                <a href="login.php" class="product-box">
                    <img src="<?php echo $imageUrl; ?>" 
                         alt="<?php echo htmlspecialchars($product['item_name']); ?>"
                         loading="lazy"
                         onerror="this.src='https://via.placeholder.com/200x200/4a6ed1/ffffff?text=' + encodeURIComponent('<?php echo addslashes($product['item_name']); ?>')">
                    <div class="product-info">
                        <h6><?php echo htmlspecialchars($product['item_name']); ?></h6>
                        <div class="price">₱<?php echo number_format($product['item_price'], 2); ?></div>
                        <div class="brand"><?php echo htmlspecialchars($product['item_brand']); ?></div>
                        <span class="login-to-buy">Login to Buy</span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-products">
                <i class="bi bi-search"></i>
                <h3>No Products Found</h3>
                <p>
                    <?php if (!empty($search) || !empty($category)): ?>
                        Try adjusting your search or browse our categories below.
                    <?php else: ?>
                        Please check back later for new arrivals.
                    <?php endif; ?>
                </p>
                <?php if (!empty($search) || !empty($category)): ?>
                    <a href="index.php" class="btn-clear-filters">
                        <i class="bi bi-x"></i> Clear Filters
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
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

    setInterval(nextBanner, 5000);

    document.addEventListener('DOMContentLoaded', function() {
        const searchForm = document.getElementById('searchForm');
        const searchInput = document.getElementById('searchInput');
        
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchForm.submit();
            }
        });
    });
</script>

</body>
</html>
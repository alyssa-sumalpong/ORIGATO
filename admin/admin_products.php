<?php
// admin/admin_products.php
session_start();

require_once __DIR__ . '/../db.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_info_id'];

$check_admin = $conn->query("SELECT user_type FROM user_info WHERE user_info_id = $user_id AND user_type = 'A'");
if ($check_admin->num_rows === 0) {
    header("Location: ../user/home.php");
    exit();
}

// Fetch admin profile
$stmt = $conn->prepare("SELECT * FROM `user_info` WHERE user_info_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$fetch_profile = $result->fetch_assoc();
$stmt->close();

// Delete product
if (isset($_GET['delete_item'])) {
    $item_id = (int)$_GET['delete_item'];

    $stmt = $conn->prepare("SELECT item_photo FROM product_design WHERE prdct_dsgn_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM product_design WHERE prdct_dsgn_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $stmt->close();

    if (!empty($product['item_photo']) && file_exists("../photos/" . $product['item_photo'])) {
        unlink("../photos/" . $product['item_photo']);
    }

    header("Location: admin_products.php?deleted=1");
    exit;
}

// Get product to update if requested
$update_data = null;
if (isset($_GET['update_item'])) {
    $item_id = (int)$_GET['update_item'];
    $stmt = $conn->prepare("SELECT * FROM product_design WHERE prdct_dsgn_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $update_data = $result->fetch_assoc();
    $stmt->close();
}

// Get all products with pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim(htmlspecialchars($_GET['search'], ENT_QUOTES, 'UTF-8')) : '';

$sql = "SELECT * FROM product_design";
if (!empty($search)) {
    $sql .= " WHERE LOWER(item_name) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%' 
              OR LOWER(item_brand) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%' 
              OR LOWER(item_type) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%'";
}
$sql .= " ORDER BY prdct_dsgn_id DESC LIMIT $offset, $perPage";
$products_result = $conn->query($sql);
$products = [];
while ($row = $products_result->fetch_assoc()) {
    $products[] = $row;
}

$count_sql = "SELECT COUNT(*) as total FROM product_design";
if (!empty($search)) {
    $count_sql .= " WHERE LOWER(item_name) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%' 
                    OR LOWER(item_brand) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%' 
                    OR LOWER(item_type) LIKE '%" . $conn->real_escape_string(strtolower($search)) . "%'";
}
$count_result = $conn->query($count_sql);
$totalProducts = $count_result->fetch_assoc()['total'] ?? 0;
$totalPages = ceil($totalProducts / $perPage);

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
    <title>Admin Products - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #c6d6fc;
            padding-top: 70px;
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
        .logo img { height: 40px; }

        .search-bar {
            flex: 1;
            max-width: 500px;
            margin: 0 20px;
        }
        .search-bar form { display: flex; width: 100%; }
        .search-bar input {
            width: 100%;
            padding: 10px 15px;
            font-size: 14px;
            border-radius: 25px 0 0 25px;
            border: 2px solid #e8eeff;
            outline: none;
            transition: all 0.3s ease;
        }
        .search-bar input:focus {
            border-color: #d90479;
            box-shadow: 0 0 0 3px rgba(217, 4, 121, 0.15);
        }
        .search-bar button {
            background-color: #d90479;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 0 25px 25px 0;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .search-bar button:hover { background: #b80364; }
        .search-bar .btn-clear {
            background: transparent;
            color: #6c757d;
            border: none;
            padding: 10px 15px;
            border-radius: 25px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .search-bar .btn-clear:hover { color: #d90479; }

        .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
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
            top: 70px;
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

        .card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .card-header {
            font-weight: 600;
            font-size: 18px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f4ff;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 0.6rem 1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #5b7cff;
            box-shadow: 0 0 0 3px rgba(91, 124, 255, 0.1);
        }

        .btn-primary { background: #5b7cff; border: none; border-radius: 10px; padding: 0.6rem 1.5rem; }
        .btn-primary:hover { background: #4a6ad9; }

        .table th { background: #f8f9fa; font-weight: 600; }
        .table td { vertical-align: middle; }
        .table img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }

        .pagination .page-link { border-radius: 8px; margin: 0 3px; color: #5b7cff; }
        .pagination .page-item.active .page-link { background: #5b7cff; border-color: #5b7cff; color: white; }

        .modal-content { border-radius: 15px; border: none; }
        .alert { border-radius: 10px; }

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
            .search-bar { display: none; }
        }

        @media (max-width: 480px) {
            .logo span { display: none; }
        }
    </style>
</head>
<body>

<!-- ===== FIXED HEADER ===== -->
<header>
    <div class="logo">
        <img src="../photos/logo.jpeg" alt="Logo">
        <span>ORIGATO</span>
    </div>

    <div class="search-bar">
        <form method="GET" action="">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit"><i class="bi bi-search"></i></button>
            <?php if (!empty($search)): ?>
                <a href="admin_products.php" class="btn-clear"><i class="bi bi-x"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="user-info">
        <div class="user-icon"><i class="bi bi-person-circle"></i></div>
        <div>
            <b><?php echo htmlspecialchars($fetch_profile['user_name'] ?? 'Admin'); ?></b>
            <br><small>Administrator</small>
        </div>
    </div>
</header>

<!-- ===== FIXED SIDEBAR ===== -->
<div class="sidebar">
    <div class="logo-text">ORIGATO</div>
    <a href="admin_homepage.php">
        <i class="bi bi-grid-1x2-fill"></i> <span>Dashboard</span>
    </a>
    <a href="admin_products.php" class="active">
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
    <h1 class="mb-4">Manage Products</h1>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Product updated successfully!</div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger">Product deleted.</div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-warning">An error occurred.</div>
    <?php endif; ?>

    <!-- ADD PRODUCT FORM -->
    <div class="card">
        <div class="card-header"><i class="bi bi-plus-circle"></i> Add New Product</div>
        <div class="card-body">
            <form action="admin_product_process.php" method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label>Product Name</label>
                        <input type="text" name="product_name" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Category</label>
                        <input type="text" name="category" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label>Brand</label>
                        <input type="text" name="brand" class="form-control" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label>Quantity</label>
                        <input type="number" name="pieces" class="form-control" required min="0">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label>Price (₱)</label>
                        <input type="number" step="0.01" name="price" class="form-control" required min="0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Product Photo</label>
                        <input type="file" name="i_photo" class="form-control" accept="image/*" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label>Description</label>
                    <textarea name="i_description" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" name="upload" class="btn btn-primary">
                    <i class="bi bi-plus"></i> Add Product
                </button>
            </form>
        </div>
    </div>

    <!-- UPDATE PRODUCT MODAL -->
    <?php if ($update_data): ?>
    <div class="modal show fade" id="updateModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Update Product</h5>
                    <a href="admin_products.php" class="btn-close"></a>
                </div>
                <form action="admin_product_update.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="product_id" value="<?php echo (int)$update_data['prdct_dsgn_id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Name</label>
                                <input type="text" name="u_name" class="form-control" value="<?php echo htmlspecialchars($update_data['item_name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Category</label>
                                <input type="text" name="u_category" class="form-control" value="<?php echo htmlspecialchars($update_data['item_type']); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Brand</label>
                                <input type="text" name="u_brand" class="form-control" value="<?php echo htmlspecialchars($update_data['item_brand']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label>Quantity</label>
                                <input type="number" name="u_qty" class="form-control" value="<?php echo (int)$update_data['item_qty']; ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label>Price (₱)</label>
                                <input type="number" step="0.01" name="u_price" class="form-control" value="<?php echo (float)$update_data['item_price']; ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>New Photo (optional)</label>
                            <input type="file" name="u_photo" class="form-control" accept="image/*">
                            <small class="text-muted">Leave empty to keep current photo</small>
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea name="u_description" class="form-control" rows="3" required><?php echo htmlspecialchars($update_data['item_description']); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" name="update" class="btn btn-warning">
                            <i class="bi bi-save"></i> Update Product
                        </button>
                        <a href="admin_products.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- PRODUCT LIST -->
    <div class="card">
        <div class="card-header">
            <i class="bi bi-list"></i> Product List
            <span class="badge bg-primary float-end"><?php echo $totalProducts; ?> products</span>
        </div>
        <div class="card-body">
            <?php if (!empty($products)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Photo</th>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($product['item_photo'])): ?>
                                            <img src="../photos/<?php echo htmlspecialchars($product['item_photo']); ?>" alt="Product">
                                        <?php else: ?>
                                            <span class="text-muted">No image</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo (int)$product['prdct_dsgn_id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['item_name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['item_type']); ?></td>
                                    <td><?php echo htmlspecialchars($product['item_brand']); ?></td>
                                    <td><?php echo (int)$product['item_qty']; ?></td>
                                    <td>₱<?php echo number_format($product['item_price'], 2); ?></td>
                                    <td>
                                        <a href="admin_products.php?update_item=<?php echo (int)$product['prdct_dsgn_id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="admin_products.php?delete_item=<?php echo (int)$product['prdct_dsgn_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($totalPages > 1): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted text-center py-4">No products found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($update_data): ?>
<script>document.body.style.overflow = 'hidden';</script>
<?php endif; ?>

</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
<?php
// admin/search.php
session_start();
include '../db.php';

// Security: Check if user is logged in and is admin
if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit();
}

// Sanitize input
$searchString = isset($_GET['q']) ? trim($_GET['q']) : '';
$searchType = isset($_GET['type']) ? $_GET['type'] : 'items';

if (empty($searchString)) {
    $_SESSION['error_message'] = "Please enter a search term.";
    header("Location: admin_products.php");
    exit();
}

// Escape for LIKE query
$searchEscaped = $conn->real_escape_string($searchString);
$searchParam = "%" . $searchEscaped . "%";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php
    if ($searchType === 'items') {
        // Use prepared statement to prevent SQL injection
        $query = "SELECT * FROM product_design 
                  WHERE item_name LIKE ? 
                  OR item_description LIKE ? 
                  OR item_brand LIKE ? 
                  OR item_type LIKE ?";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssss", $searchParam, $searchParam, $searchParam, $searchParam);
        $stmt->execute();
        $item_result = $stmt->get_result();

        if ($item_result->num_rows > 0) {
            echo '<div class="container mt-4">';
            echo "<a href='admin_products.php' class='btn btn-secondary mb-3'><i class='bi bi-arrow-left'></i> Go Back</a>";
            echo "<h2>Inventory Search Results: " . htmlspecialchars($searchString) . "</h2>";
            echo '<div class="table-responsive">';
            echo "<table class='table table-bordered table-hover'>";
            echo "<thead class='table-light'>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>";

            while ($row = $item_result->fetch_assoc()) {
                echo "<tr>
                        <td>";
                        if (!empty($row['item_photo'])) {
                            echo "<img src='../photos/" . htmlspecialchars($row['item_photo']) . "' alt='' class='img-fluid' width='50' style='border-radius:5px;'>";
                        } else {
                            echo "<span class='text-muted'>No image</span>";
                        }
                echo "</td>
                        <td>" . htmlspecialchars($row['item_name']) . "</td>
                        <td>" . htmlspecialchars($row['item_description']) . "</td>
                        <td>₱" . number_format($row['item_price'], 2) . "</td>
                        <td>" . (int)$row['item_qty'] . "</td>
                        <td>" . htmlspecialchars($row['item_type']) . "</td>
                        <td>" . htmlspecialchars($row['item_brand']) . "</td>
                        <td>
                            <a href='admin_products.php?update_item=" . (int)$row['prdct_dsgn_id'] . "' class='btn btn-sm btn-success'>Update</a>
                            <a href='admin_products.php?delete_item=" . (int)$row['prdct_dsgn_id'] . "' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete this product?\")'>Delete</a>
                        </td>
                    </tr>";
            }
            echo "</tbody></table></div></div>";
        } else {
            echo '<div class="container mt-4">';
            echo "<a href='admin_products.php' class='btn btn-secondary mb-3'><i class='bi bi-arrow-left'></i> Go Back</a>";
            echo "<h2>Search Results: " . htmlspecialchars($searchString) . "</h2>";
            echo '<div class="alert alert-info">No results found for "' . htmlspecialchars($searchString) . '"</div>';
            echo '</div>';
        }
        $stmt->close();
    }

    if ($searchType === 'orders') {
        // Search orders by order_ref using prepared statement
        $sql = "SELECT DISTINCT 
                    o.order_ref, 
                    o.date_added, 
                    u.user_name as customer,
                    o.order_phase,
                    SUM(o.order_qty * p.item_price) as total
                FROM orders o
                JOIN user_info u ON o.user_info_id = u.user_info_id
                JOIN product_design p ON o.prdct_dsgn_id = p.prdct_dsgn_id
                WHERE o.order_ref LIKE ?
                GROUP BY o.order_ref
                ORDER BY o.date_added DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $searchParam);
        $stmt->execute();
        $order_result = $stmt->get_result();

        echo '<div class="container mt-4">';
        echo "<a href='admin_products.php' class='btn btn-secondary mb-3'><i class='bi bi-arrow-left'></i> Go Back</a>";
        echo "<h2>Order Search Results: " . htmlspecialchars($searchString) . "</h2>";

        if ($order_result->num_rows > 0) {
            echo '<div class="table-responsive">';
            echo "<table class='table table-bordered table-hover'>
                    <thead class='table-light'>
                        <tr>
                            <th>Order Ref</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>";

            while ($row = $order_result->fetch_assoc()) {
                $statusClass = match($row['order_phase']) {
                    'Pending' => 'warning',
                    'Processing' => 'info',
                    'Shipping' => 'primary',
                    'Completed' => 'success',
                    'Cancelled' => 'danger',
                    default => 'secondary'
                };
                
                echo "<tr>
                        <td>" . htmlspecialchars($row['order_ref']) . "</td>
                        <td>" . htmlspecialchars($row['date_added']) . "</td>
                        <td>" . htmlspecialchars($row['customer']) . "</td>
                        <td>₱" . number_format($row['total'], 2) . "</td>
                        <td><span class='badge bg-" . $statusClass . "'>" . htmlspecialchars($row['order_phase']) . "</span></td>
                    </tr>";
            }
            echo "</tbody></table></div>";
        } else {
            echo '<div class="alert alert-info">No orders found for "' . htmlspecialchars($searchString) . '"</div>';
        }
        echo '</div>';
        $stmt->close();
    }
    ?>
    <style>
        body { background: #f0f4ff; font-family: 'Segoe UI', sans-serif; }
        .container { background: white; padding: 30px; border-radius: 15px; margin-top: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .table img { width: 50px; height: 50px; object-fit: cover; }
    </style>
</body>
</html>
<?php 
if (isset($conn)) {
    $conn->close(); 
}
?>
<?php
// admin/admin_product_process.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session for admin check
session_start();
include_once "../db.php";

// Security: Check if user is logged in and is admin
if (!isset($_SESSION['user_info_id'])) {
    die("Access denied. Please log in.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['upload'])) {

    // Sanitize and validate inputs
    $product_name  = trim(htmlspecialchars($_POST['product_name'] ?? '', ENT_QUOTES, 'UTF-8'));
    $category      = trim(htmlspecialchars($_POST['category'] ?? '', ENT_QUOTES, 'UTF-8'));
    $brand         = trim(htmlspecialchars($_POST['brand'] ?? '', ENT_QUOTES, 'UTF-8'));
    $pieces        = (int)($_POST['pieces'] ?? 0);
    $price         = (float)($_POST['price'] ?? 0);
    $description   = trim(htmlspecialchars($_POST['i_description'] ?? '', ENT_QUOTES, 'UTF-8'));

    // Validate required fields
    if (empty($product_name) || empty($category) || empty($brand) || empty($description)) {
        $_SESSION['error_message'] = "All fields are required.";
        header("Location: admin_products.php?error=missing_fields");
        exit();
    }

    if ($pieces < 0) {
        $_SESSION['error_message'] = "Quantity cannot be negative.";
        header("Location: admin_products.php?error=invalid_qty");
        exit();
    }

    if ($price < 0) {
        $_SESSION['error_message'] = "Price cannot be negative.";
        header("Location: admin_products.php?error=invalid_price");
        exit();
    }

    // File upload validation
    $photo_name = '';
    $upload_error = '';

    if (isset($_FILES['i_photo']) && $_FILES['i_photo']['error'] === UPLOAD_ERR_OK) {
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($_FILES['i_photo']['tmp_name']);
        
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['error_message'] = "Invalid file type. Please upload JPEG, PNG, GIF, or WEBP.";
            header("Location: admin_products.php?error=invalid_type");
            exit();
        }
        
        // Validate file size (max 2MB)
        $max_size = 2 * 1024 * 1024; // 2MB
        if ($_FILES['i_photo']['size'] > $max_size) {
            $_SESSION['error_message'] = "File too large. Maximum size is 2MB.";
            header("Location: admin_products.php?error=file_too_large");
            exit();
        }
        
        // Generate secure filename
        $extension = strtolower(pathinfo($_FILES['i_photo']['name'], PATHINFO_EXTENSION));
        $photo_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $upload_path = '../photos/' . $photo_name;

        // Ensure directory exists
        if (!is_dir('../photos')) {
            mkdir('../photos', 0755, true);
        }

        // Move uploaded file
        if (!move_uploaded_file($_FILES['i_photo']['tmp_name'], $upload_path)) {
            $_SESSION['error_message'] = "Failed to upload image.";
            header("Location: admin_products.php?error=upload_failed");
            exit();
        }
    } else {
        $_SESSION['error_message'] = "Product photo is required.";
        header("Location: admin_products.php?error=no_photo");
        exit();
    }

    // Prepare and execute the insert query with proper error handling
    $sql = "INSERT INTO product_design 
        (item_name, item_type, item_brand, item_qty, item_price, item_description, item_photo)
        VALUES (?, ?, ?, ?, ?, ?, ?)";
        
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Product insert prepare failed: " . $conn->error);
        $_SESSION['error_message'] = "Database error. Please try again.";
        header("Location: admin_products.php?error=db_error");
        exit();
    }

    $stmt->bind_param("ssssdss",  
        $product_name, 
        $category, 
        $brand, 
        $pieces, 
        $price, 
        $description, 
        $photo_name
    );

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Product added successfully!";
        header("Location: admin_products.php?success=1");
        exit();
    } else {
        error_log("Product insert failed: " . $stmt->error);
        // Delete uploaded file if database insert fails
        if (file_exists($upload_path)) {
            unlink($upload_path);
        }
        $_SESSION['error_message'] = "Failed to add product. Please try again.";
        header("Location: admin_products.php?error=insert_failed");
        exit();
    }

    $stmt->close();
} else {
    $_SESSION['error_message'] = "Invalid form submission.";
    header("Location: admin_products.php");
    exit();
}
?>
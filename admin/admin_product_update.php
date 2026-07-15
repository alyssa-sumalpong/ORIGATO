<?php
// admin/admin_product_update.php
session_start();
include "../db.php";

// Security: Check if user is logged in and is admin
if (!isset($_SESSION['user_info_id'])) {
    die("Access denied. Please log in.");
}

if (isset($_POST['update'])) {
    // Sanitize inputs
    $item_id = (int)$_POST['product_id'];
    $item_name = trim(htmlspecialchars($_POST['u_name'] ?? '', ENT_QUOTES, 'UTF-8'));
    $item_desc = trim(htmlspecialchars($_POST['u_description'] ?? '', ENT_QUOTES, 'UTF-8'));
    $item_price = (float)($_POST['u_price'] ?? 0);
    $item_qty = (int)($_POST['u_qty'] ?? 0);
    $item_cat = trim(htmlspecialchars($_POST['u_category'] ?? '', ENT_QUOTES, 'UTF-8'));
    $item_brand = trim(htmlspecialchars($_POST['u_brand'] ?? '', ENT_QUOTES, 'UTF-8'));

    // Validate required fields
    if ($item_id <= 0 || empty($item_name) || empty($item_cat) || empty($item_brand) || empty($item_desc)) {
        $_SESSION['error_message'] = "All fields are required.";
        header("Location: admin_products.php?error=missing_fields");
        exit();
    }

    if ($item_qty < 0) {
        $_SESSION['error_message'] = "Quantity cannot be negative.";
        header("Location: admin_products.php?error=invalid_qty");
        exit();
    }

    if ($item_price < 0) {
        $_SESSION['error_message'] = "Price cannot be negative.";
        header("Location: admin_products.php?error=invalid_price");
        exit();
    }

    // Get current photo
    $current_photo = '';
    $stmt = $conn->prepare("SELECT item_photo FROM product_design WHERE prdct_dsgn_id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $current_photo = $row['item_photo'];
    }
    $stmt->close();

    $photo_sql = "";
    $params = [$item_name, $item_desc, $item_price, $item_qty, $item_cat, $item_brand];
    $types = "ssdiss";

    // Check for optional image upload
    if (!empty($_FILES['u_photo']['name']) && is_uploaded_file($_FILES["u_photo"]["tmp_name"])) {
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($_FILES['u_photo']['tmp_name']);
        
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['error_message'] = "Invalid file type. Please upload JPEG, PNG, GIF, or WEBP.";
            header("Location: admin_products.php?error=invalid_type");
            exit();
        }
        
        // Validate file size (max 2MB)
        $max_size = 2 * 1024 * 1024;
        if ($_FILES['u_photo']['size'] > $max_size) {
            $_SESSION['error_message'] = "File too large. Maximum size is 2MB.";
            header("Location: admin_products.php?error=file_too_large");
            exit();
        }
        
        // Generate secure filename
        $extension = strtolower(pathinfo($_FILES["u_photo"]["name"], PATHINFO_EXTENSION));
        $photo_name = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $photo_path = "../photos/" . $photo_name;

        // Ensure directory exists
        if (!is_dir('../photos')) {
            mkdir('../photos', 0755, true);
        }

        if (move_uploaded_file($_FILES["u_photo"]["tmp_name"], $photo_path)) {
            $photo_sql = ", item_photo = ?";
            $params[] = $photo_name;
            $types .= "s";
            
            // Delete old photo if it exists and is not default
            if (!empty($current_photo) && file_exists("../photos/" . $current_photo)) {
                unlink("../photos/" . $current_photo);
            }
        } else {
            $_SESSION['error_message'] = "Failed to upload image.";
            header("Location: admin_products.php?error=upload_failed");
            exit();
        }
    }

    // Final SQL with conditional photo update
    $sql = "UPDATE product_design SET 
        item_name = ?, 
        item_description = ?, 
        item_price = ?, 
        item_qty = ?, 
        item_type = ?, 
        item_brand = ? $photo_sql 
        WHERE prdct_dsgn_id = ?";

    $params[] = $item_id;
    $types .= "i";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Product update prepare failed: " . $conn->error);
        $_SESSION['error_message'] = "Database error. Please try again.";
        header("Location: admin_products.php?error=db_error");
        exit();
    }

    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Product updated successfully!";
        header("Location: admin_products.php?updated=1");
    } else {
        error_log("Product update failed: " . $stmt->error);
        $_SESSION['error_message'] = "Failed to update product. Please try again.";
        header("Location: admin_products.php?error=db_error");
    }

    $stmt->close();
} else {
    $_SESSION['error_message'] = "Invalid form submission.";
    header("Location: admin_products.php?error=invalid_form");
    exit();
}
?>
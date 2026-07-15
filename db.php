<?php
// db.php - Database Connection
$host = "localhost";
$user = "root";
$password = "";
$database = "origato_b2b";

// Create connection
$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// ============================================================
// PRODUCT IMAGE FALLBACK FUNCTION - USE IN ALL FILES
// ============================================================
function getProductImageUrl($photoName, $productName, $category) {
    // Check if local photo exists
    if (!empty($photoName) && file_exists('photos/' . $photoName)) {
        return 'photos/' . $photoName;
    }
    
    // Category-based fallback images
    $cat = strtolower($category);
    $name = strtolower($productName);
    
    $fallbacks = [
        ['crayon', 'https://img.icons8.com/fluency/200/crayon.png'],
        ['paint', 'https://img.icons8.com/fluency/200/paint-palette.png'],
        ['brush', 'https://img.icons8.com/fluency/200/paint-brush.png'],
        ['eraser', 'https://img.icons8.com/fluency/200/eraser.png'],
        ['ruler', 'https://img.icons8.com/fluency/200/ruler.png'],
        ['easel', 'https://img.icons8.com/fluency/200/easel.png'],
        ['palette', 'https://img.icons8.com/fluency/200/paint-palette.png'],
        ['scissors', 'https://img.icons8.com/fluency/200/scissors.png'],
        ['sharpener', 'https://img.icons8.com/fluency/200/pencil-sharpener.png'],
        ['stapler', 'https://img.icons8.com/fluency/200/stapler.png'],
        ['sticky', 'https://img.icons8.com/fluency/200/sticky-notes.png'],
        ['pencil', 'https://img.icons8.com/fluency/200/colored-pencil.png']
    ];
    
    foreach ($fallbacks as $fb) {
        if (strpos($cat, $fb[0]) !== false || strpos($name, $fb[0]) !== false) {
            return $fb[1];
        }
    }
    
    // Default fallback
    return 'https://via.placeholder.com/200x200/4a6ed1/ffffff?text=' . urlencode($productName);
}

// For admin panel (uses ../photos/)
function getAdminProductImageUrl($photoName, $productName, $category) {
    if (!empty($photoName) && file_exists('../photos/' . $photoName)) {
        return '../photos/' . $photoName;
    }
    
    $cat = strtolower($category);
    $name = strtolower($productName);
    
    $fallbacks = [
        ['crayon', 'https://img.icons8.com/fluency/200/crayon.png'],
        ['paint', 'https://img.icons8.com/fluency/200/paint-palette.png'],
        ['brush', 'https://img.icons8.com/fluency/200/paint-brush.png'],
        ['eraser', 'https://img.icons8.com/fluency/200/eraser.png'],
        ['ruler', 'https://img.icons8.com/fluency/200/ruler.png'],
        ['easel', 'https://img.icons8.com/fluency/200/easel.png'],
        ['palette', 'https://img.icons8.com/fluency/200/paint-palette.png'],
        ['scissors', 'https://img.icons8.com/fluency/200/scissors.png'],
        ['sharpener', 'https://img.icons8.com/fluency/200/pencil-sharpener.png'],
        ['stapler', 'https://img.icons8.com/fluency/200/stapler.png'],
        ['sticky', 'https://img.icons8.com/fluency/200/sticky-notes.png'],
        ['pencil', 'https://img.icons8.com/fluency/200/colored-pencil.png']
    ];
    
    foreach ($fallbacks as $fb) {
        if (strpos($cat, $fb[0]) !== false || strpos($name, $fb[0]) !== false) {
            return $fb[1];
        }
    }
    
    return 'https://via.placeholder.com/200x200/4a6ed1/ffffff?text=' . urlencode($productName);
}
?>
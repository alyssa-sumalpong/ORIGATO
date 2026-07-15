<?php
// user/profile.php - With Delete Profile Photo
session_start();

if (!isset($_SESSION['user_info_id'])) {
    header("Location: ../login.php");
    exit;
}

$host = "localhost";
$username = "root";
$password = "";
$database = "origato_b2b";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$user_id = (int)$_SESSION['user_info_id'];
$update_success = false;
$error_message = '';
$delete_success = false;

// Handle profile picture deletion
if (isset($_GET['delete_photo']) && $_GET['delete_photo'] === '1') {
    try {
        // Get current profile picture
        $stmt = $pdo->prepare("SELECT profile_picture FROM user_info WHERE user_info_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && !empty($user['profile_picture'])) {
            // Delete the file
            $file_path = '../' . $user['profile_picture'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Update database to remove profile picture
            $stmt = $pdo->prepare("UPDATE user_info SET profile_picture = NULL, date_updated = NOW() WHERE user_info_id = ?");
            $stmt->execute([$user_id]);
            
            $delete_success = true;
            $_SESSION['success_message'] = "Profile photo deleted successfully.";
        }
    } catch (Exception $e) {
        error_log("Delete photo error: " . $e->getMessage());
        $_SESSION['error_message'] = "Failed to delete profile photo.";
    }
    header("Location: profile.php");
    exit;
}

// Fetch current user data
$stmt = $pdo->prepare("SELECT user_name, e_mail, contact_no, add_ress, profile_picture FROM user_info WHERE user_info_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$current_username = htmlspecialchars($user['user_name']);
$current_email = htmlspecialchars($user['e_mail']);
$current_phone = htmlspecialchars($user['contact_no'] ?? '');
$current_address = htmlspecialchars($user['add_ress'] ?? '');
$current_pic = !empty($user['profile_picture']) ? '../' . $user['profile_picture'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
$has_profile_pic = !empty($user['profile_picture']);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = htmlspecialchars(trim($_POST['username'] ?? ''));
    $new_email = htmlspecialchars(trim($_POST['email'] ?? ''));
    $new_phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
    $new_address = htmlspecialchars(trim($_POST['address'] ?? ''));
    $profile_pic_path = $user['profile_picture'];

    // Validate inputs
    if (empty($new_username) || empty($new_email)) {
        $error_message = "Username and email are required.";
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        // Handle profile picture upload
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == UPLOAD_ERR_OK) {
            $allowed_ext = ['png', 'jpeg', 'jpg', 'gif', 'webp'];
            $file_name = $_FILES['profile_pic']['name'];
            $file_tmp = $_FILES['profile_pic']['tmp_name'];
            $file_size = $_FILES['profile_pic']['size'];
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowed_ext)) {
                $error_message = "Invalid file type. Allowed: PNG, JPEG, JPG, GIF, WEBP.";
            } elseif ($file_size > 2 * 1024 * 1024) {
                $error_message = "File too large. Maximum 2MB.";
            } else {
                $new_file_name = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                $upload_path = '../photos/' . $new_file_name;

                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // Delete old profile picture if exists
                    if (!empty($user['profile_picture']) && file_exists('../' . $user['profile_picture'])) {
                        unlink('../' . $user['profile_picture']);
                    }
                    $profile_pic_path = 'photos/' . $new_file_name;
                } else {
                    $error_message = "Failed to upload image.";
                }
            }
        }

        if (empty($error_message)) {
            try {
                $stmt = $pdo->prepare("UPDATE user_info SET user_name = ?, e_mail = ?, contact_no = ?, add_ress = ?, profile_picture = ?, date_updated = NOW() WHERE user_info_id = ?");
                $stmt->execute([$new_username, $new_email, $new_phone, $new_address, $profile_pic_path, $user_id]);

                $update_success = true;
                $current_username = $new_username;
                $current_email = $new_email;
                $current_phone = $new_phone;
                $current_address = $new_address;
                $current_pic = !empty($profile_pic_path) ? '../' . $profile_pic_path : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
                $has_profile_pic = !empty($profile_pic_path);

                $_SESSION['user_info_username'] = $new_username;
                $_SESSION['success_message'] = "Profile updated successfully!";

            } catch (PDOException $e) {
                $error_message = "Update failed: " . $e->getMessage();
            }
        }
    }
}

// Check for session messages
if (isset($_SESSION['success_message'])) {
    $update_success = true;
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>My Profile - ORIGATO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        /* ... (styles same as before) ... */
        :root {
            --primary-blue: #4a6ed1;
            --secondary-pink: #d90479;
            --secondary-dark: #b80364;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            --radius: 25px;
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
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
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

        .profile-container {
            display: flex;
            gap: 2rem;
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
            align-items: flex-start;
        }

        .sidebar {
            width: 250px;
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem 1.5rem;
            text-align: center;
            flex-shrink: 0;
            box-shadow: var(--shadow);
        }
        .sidebar .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 0.75rem;
            border: 3px solid var(--secondary-pink);
        }
        .sidebar h4 {
            margin: 0.5rem 0 0.25rem;
            font-weight: 600;
            word-break: break-all;
        }
        .sidebar .user-email {
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
            word-break: break-all;
        }
        .sidebar a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: #1a1a2e;
            padding: 0.75rem 1rem;
            border-radius: var(--radius-sm);
            margin-top: 0.5rem;
            transition: var(--transition);
        }
        .sidebar a:hover {
            background: #f0f4ff;
            color: var(--primary-blue);
        }
        .sidebar a.active {
            background: var(--secondary-pink);
            color: var(--white);
        }
        .sidebar a i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        .main-content {
            background: var(--white);
            flex: 1;
            border-radius: var(--radius);
            padding: 2rem 3rem;
            box-shadow: var(--shadow);
        }
        .main-content h2 {
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #1a1a2e;
        }

        .profile-pic-section {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #f0f4ff;
            flex-wrap: wrap;
        }
        .profile-pic-section img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary-pink);
        }
        .profile-pic-section .upload-info {
            font-size: 0.85rem;
            color: #6c757d;
        }
        .profile-pic-section .upload-info .file-input {
            display: block;
            margin-top: 0.5rem;
        }
        .profile-pic-section .photo-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
            flex-wrap: wrap;
        }
        .profile-pic-section .photo-actions .btn-delete-photo {
            background: #dc3545;
            color: var(--white);
            border: none;
            padding: 0.3rem 1rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        .profile-pic-section .photo-actions .btn-delete-photo:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .form-group {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        .form-group label {
            width: 150px;
            font-weight: 500;
            flex-shrink: 0;
            color: #1a1a2e;
        }
        .form-group input {
            flex: 1;
            padding: 0.6rem 1rem;
            background: #f0f4ff;
            border: 2px solid transparent;
            border-radius: var(--radius-sm);
            transition: var(--transition);
            font-size: 0.95rem;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--secondary-pink);
            box-shadow: 0 0 0 3px rgba(217,4,121,0.15);
            background: var(--white);
        }

        .save-btn {
            background: var(--secondary-pink);
            color: var(--white);
            padding: 0.6rem 2rem;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 1rem;
        }
        .save-btn:hover {
            background: var(--secondary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(217,4,121,0.3);
        }

        .alert {
            border-radius: var(--radius-sm);
            margin-bottom: 1rem;
        }

        @media (max-width: 992px) {
            .profile-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                padding: 1.5rem;
            }
            .sidebar .avatar {
                width: 70px;
                height: 70px;
            }
            .sidebar h4, .sidebar .user-email {
                width: 100%;
                text-align: center;
            }
            .sidebar a {
                flex: 0 1 auto;
                margin-top: 0;
                padding: 0.5rem 1rem;
            }
            .main-content {
                padding: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            header {
                padding: 0.5rem 1rem;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .logo span { display: none; }
            .logo img { height: 35px; }
            .main-content { padding: 1rem; }
            .profile-pic-section {
                flex-direction: column;
                text-align: center;
            }
            .form-group {
                flex-direction: column;
                align-items: flex-start;
            }
            .form-group label {
                width: 100%;
                margin-bottom: 0.25rem;
            }
            .form-group input {
                width: 100%;
            }
            .profile-pic-section .photo-actions {
                justify-content: center;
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
        <div class="user-dropdown">
            <div class="user-icon" id="userIcon" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">
                <img src="<?php echo $current_pic; ?>" alt="Profile" />
            </div>
            <div class="dropdown-menu-custom" id="userDropdown" role="menu">
                <a href="profile.php"><i class="bi bi-person"></i> Hello, <?php echo $current_username; ?></a>
                <a href="order_details.php"><i class="bi bi-bag"></i> My Orders</a>
                <div class="dropdown-divider"></div>
                <a href="../logout.php" class="logout-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </div>
</header>

<!-- Profile Container -->
<div class="profile-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <img src="<?php echo $current_pic; ?>" alt="Profile" class="avatar" />
        <h4><?php echo $current_username; ?></h4>
        <div class="user-email"><?php echo $current_email; ?></div>
        <hr />
        <a href="profile.php" class="active"><i class="bi bi-person"></i> Account</a>
        <a href="order_details.php"><i class="bi bi-bag"></i> My Purchase</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2>My Profile</h2>

        <?php if ($update_success && isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <?php if ($delete_success): ?>
            <div class="alert alert-success">Profile photo deleted successfully!</div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <div class="profile-pic-section">
                <img src="<?php echo $current_pic; ?>" alt="Avatar" />
                <div class="upload-info">
                    <label>Change Profile Picture</label>
                    <input type="file" name="profile_pic" class="file-input" accept=".png,.jpeg,.jpg,.gif,.webp" />
                    <small>Max 2MB &bull; PNG, JPEG, JPG, GIF, WEBP</small>
                    
                    <?php if ($has_profile_pic): ?>
                        <div class="photo-actions">
                            <a href="?delete_photo=1" class="btn-delete-photo" 
                               onclick="return confirm('Are you sure you want to delete your profile photo?')">
                                <i class="bi bi-trash"></i> Delete Photo
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo $current_username; ?>" required />
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo $current_email; ?>" required />
            </div>

            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" value="<?php echo $current_phone; ?>" pattern="[0-9]{10,15}" title="Enter a valid phone number" />
            </div>

            <div class="form-group">
                <label>Address</label>
                <input type="text" name="address" value="<?php echo $current_address; ?>" />
            </div>

            <button class="save-btn" type="submit">Save Changes</button>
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
    })
</script>

</body>
</html>
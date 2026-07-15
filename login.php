<?php
// login.php - Fixed with proper error handling and redirects
session_start();

// Disable error display in production
ini_set('display_errors', 0);
error_reporting(0);

// Include database connections
include_once "db.php";

// Initialize error variable
$error = '';
$email_value = '';

// Check if user is already logged in
if (isset($_SESSION['user_info_id']) && !empty($_SESSION['user_info_id'])) {
    if (isset($_SESSION['user_info_user_type']) && $_SESSION['user_info_user_type'] === 'A') {
        header("Location: admin/admin_homepage.php");
        exit();
    } else {
        header("Location: user/home.php");
        exit();
    }
}

// Check DB connection
if (!$conn || $conn->connect_error) {
    die("Database connection failed. Please try again later.");
}

// Process login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $email_value = htmlspecialchars($email);
    $login_time = date('Y-m-d H:i:s');

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 8) {
        $error = "Invalid credentials.";
    } else {
        // Query user
        $stmt = $conn->prepare("SELECT user_info_id, user_type, user_status, add_ress, 
                                user_name, contact_no, pass_word, e_mail 
                                FROM user_info WHERE e_mail = ? AND user_status = 'A'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();

            // Verify password
            if (password_verify($password, $row['pass_word'])) {
                // Regenerate session ID for security
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_info_id'] = (int)$row['user_info_id'];
                $_SESSION['user_info_username'] = htmlspecialchars($row['user_name']);
                $_SESSION['user_info_email'] = htmlspecialchars($row['e_mail']);
                $_SESSION['user_info_address'] = htmlspecialchars($row['add_ress'] ?? '');
                $_SESSION['user_info_contact_no'] = htmlspecialchars($row['contact_no'] ?? '');
                $_SESSION['user_info_user_type'] = $row['user_type'];
                $_SESSION['last_activity'] = time();

                // Log successful login (try to log, but don't fail if log fails)
                try {
                    // Use the same connection for logging
                    $log_stmt = $conn->prepare("INSERT INTO login_logs 
                        (user_info_id, e_mail, date_login) 
                        VALUES (?, ?, ?)");
                    $log_stmt->bind_param("iss", $row['user_info_id'], $row['e_mail'], $login_time);
                    $log_stmt->execute();
                    $log_stmt->close();
                } catch (Exception $e) {
                    // Log error but continue with login
                    error_log("Login log error: " . $e->getMessage());
                }

                // Redirect based on user type
                if ($row['user_type'] === 'A') {
                    header("Location: admin/admin_homepage.php");
                    exit();
                } else {
                    header("Location: user/home.php");
                    exit();
                }
            }
        }

        // Login failed - no need to increment attempts for simplicity
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login - ORIGATO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        /* Reset and base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', 'Segoe UI', sans-serif;
        }

        body {
            background-color: #4a6ed1;
            color: #333;
            min-height: 100vh;
        }

        /* Header */
        .header {
            background-color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
            height: 60px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .header .logo {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 700;
            font-size: 1.25rem;
            color: #1c1c1c;
            text-decoration: none;
        }

        .header .logo img {
            height: 40px;
        }

        .header .help-link {
            color: #476cdf;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
        }

        .header .help-link:hover {
            text-decoration: underline;
        }

        /* Container for panels */
        .container {
            display: flex;
            min-height: calc(100vh - 60px);
        }

        /* Left panel with birds and text */
        .left-panel {
            flex: 1;
            background-color: #4a6ed1;
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 50px;
            text-align: center;
        }

        .birds-wrapper {
            position: relative;
            width: 240px;
            height: 150px;
            margin-bottom: 2rem;
        }

        .bird {
            position: absolute;
            fill: white;
            opacity: 0.9;
            filter: drop-shadow(1px 1px 2px rgba(0,0,0,0.15));
        }

        .bird1 { top: 10px; left: 30px; animation: float 4s ease-in-out infinite, flap 1.5s ease-in-out infinite; }
        .bird2 { top: 100px; left: 10px; animation: float 5s ease-in-out infinite, driftLeft 6s ease-in-out infinite; }
        .bird3 { top: -10px; left: 100px; animation: float 6s ease-in-out infinite, flap 2s ease-in-out infinite; }

        .left-panel h2 {
            font-size: 28px;
            font-weight: 700;
            margin-top: 100px;
        }

        .left-panel p {
            opacity: 0.8;
            margin-top: 0.5rem;
        }

        /* Right panel container */
        .right-wrapper {
            flex: 1;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding-right: 50px;
        }

        /* Right login panel */
        .right-panel {
            background-color: white;
            padding: 80px 30px;
            border-top-left-radius: 50px;
            border-bottom-left-radius: 50px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            max-width: 400px;
            width: 100%;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .right-panel h1 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 30px;
            color: #000;
        }

        /* Error messages */
        .error-msg {
            color: #dc3545;
            background: #f8d7da;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            width: 100%;
        }

        /* Form styles */
        form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 18px;
            align-items: center;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 15px;
            font-size: 14px;
            border-radius: 6px;
            border: none;
            background-color: #cdd9fd;
            color: #000;
            font-weight: 500;
            outline: none;
            transition: box-shadow 0.3s ease;
        }

        input:focus {
            box-shadow: 0 0 0 3px rgba(74, 110, 209, 0.2);
            background-color: #c0ceff;
        }

        input::placeholder {
            color: #000;
            opacity: 0.6;
        }

        .password-wrapper {
            position: relative;
            width: 100%;
        }

        .password-wrapper input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            color: #4a6ed1;
            cursor: pointer;
            user-select: none;
            transition: color 0.3s ease;
            background: none;
            border: none;
            padding: 5px;
            line-height: 1;
        }

        .toggle-password:hover {
            color: #d50061;
        }

        /* Submit button */
        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: #c80064;
            color: white;
            font-weight: 700;
            font-size: 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            letter-spacing: 0.05em;
            margin-top: 10px;
            transition: background-color 0.3s ease, transform 0.2s ease;
        }

        button[type="submit"]:hover {
            background-color: #b40060;
            transform: translateY(-2px);
        }

        .options {
            font-size: 12px;
            margin-top: 12px;
            color: #555;
        }

        .options a {
            color: #4a6ed1;
            text-decoration: none;
        }

        .options a:hover {
            text-decoration: underline;
        }

        .bottom-text {
            font-size: 12px;
            margin-top: 12px;
            color: #555;
        }

        .bottom-text a {
            color: #d4006f;
            text-decoration: none;
            font-weight: 700;
        }

        .bottom-text a:hover {
            text-decoration: underline;
        }

        /* Animations */
        @keyframes float {
            0%   { transform: translateY(0px) rotate(0deg); }
            50%  { transform: translateY(-10px) rotate(2deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }

        @keyframes flap {
            0%, 100% { transform: scaleY(1); }
            50%      { transform: scaleY(0.9); }
        }

        @keyframes driftLeft {
            0%   { transform: translateX(0) translateY(0); }
            50%  { transform: translateX(-10px) translateY(-5px); }
            100% { transform: translateX(0) translateY(0); }
        }

        /* Responsive */
        @media screen and (max-width: 768px) {
            .container {
                flex-direction: column;
            }

            .right-wrapper {
                justify-content: center;
                padding: 0 20px 30px;
            }

            .right-panel {
                border-radius: 20px;
                margin-top: 20px;
                padding: 40px 20px;
                max-width: 100%;
            }

            .left-panel {
                padding: 30px;
                min-height: 200px;
            }

            .left-panel h2 {
                margin-top: 30px;
                font-size: 22px;
            }

            .birds-wrapper {
                width: 180px;
                height: 120px;
            }

            .bird1 { width: 70px; height: 70px; }
            .bird2 { width: 100px; height: 100px; }
            .bird3 { width: 130px; height: 130px; }

            .right-panel h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <a href="index.php" class="logo">
            <img src="photos/logo.jpeg" alt="Origato Logo" />
            <span>ORIGATO</span>
        </a>
        <a href="index.php" class="help-link">Back to Shop</a>
    </header>

    <div class="container">
        <div class="left-panel">
            <div class="birds-wrapper">
                <svg class="bird bird1" viewBox="0 0 64 64" width="100" height="100">
                    <polygon points="10,10 32,4 30,20" />
                    <polygon points="32,4 40,12 30,20" />
                    <polygon points="30,20 40,12 44,32" />
                    <polygon points="10,10 30,20 20,28" />
                    <polygon points="20,28 44,32 30,40" />
                </svg>
                <svg class="bird bird2" viewBox="0 0 64 64" width="200" height="200">
                    <polygon points="10,15 32,10 30,26" />
                    <polygon points="32,10 40,18 30,26" />
                    <polygon points="30,26 40,18 44,38" />
                    <polygon points="10,15 30,26 20,34" />
                    <polygon points="20,34 44,38 30,46" />
                </svg>
                <svg class="bird bird3" viewBox="0 0 64 64" width="300" height="300">
                    <polygon points="10,5 32,0 30,16" />
                    <polygon points="32,0 40,8 30,16" />
                    <polygon points="30,16 40,8 44,28" />
                    <polygon points="10,5 30,16 20,24" />
                    <polygon points="20,24 44,28 30,36" />
                </svg>
            </div>
            <h2>Hello there!</h2>
            <p>Sign in to continue your creative journey</p>
        </div>

        <div class="right-wrapper">
            <div class="right-panel">
                <h1>Log In</h1>

                <?php if (!empty($error)): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="email" name="email" placeholder="Enter Email" 
                           value="<?php echo $email_value; ?>" 
                           required autocomplete="email" />

                    <div class="password-wrapper">
                        <input type="password" name="password" id="password" 
                               placeholder="Enter Password" 
                               required autocomplete="current-password" />
                        <button type="button" class="toggle-password" id="togglePasswordBtn" 
                                aria-label="Toggle password visibility">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>

                    <button type="submit">LOG IN</button>

                    <div class="options">
                        <a href="#">Forgot Password?</a>
                    </div>

                    <div class="bottom-text">
                        New to ORIGATO? <a href="signup.php">Sign Up</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passwordField = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (toggleBtn && passwordField && eyeIcon) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (passwordField.type === 'password') {
                        passwordField.type = 'text';
                        eyeIcon.className = 'bi bi-eye-slash';
                    } else {
                        passwordField.type = 'password';
                        eyeIcon.className = 'bi bi-eye';
                    }
                });
            }
        });
    </script>

</body>
</html>
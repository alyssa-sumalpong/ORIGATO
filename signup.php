<?php
// signup.php - Fixed with identical layout to login
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_info_id']) && !empty($_SESSION['user_info_id'])) {
    if (isset($_SESSION['user_info_user_type']) && $_SESSION['user_info_user_type'] === 'A') {
        header("Location: admin/admin_homepage.php");
        exit();
    } else {
        header("Location: user/home.php");
        exit();
    }
}

// Include database connection
include_once "db.php";

// Initialize variables
$error = '';
$success = '';
$email_value = '';
$username_value = '';

// Check database connection
if (!$conn || $conn->connect_error) {
    die("Database connection failed. Please try again later.");
}

// Process signup
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get and trim input
    $email = trim($_POST['email'] ?? '');
    $uname = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Store values for form repopulation
    $email_value = htmlspecialchars($email);
    $username_value = htmlspecialchars($uname);

    // Validation
    if (empty($email) || empty($uname) || empty($password) || empty($confirm_password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($uname) < 3 || strlen($uname) > 55) {
        $error = "Username must be between 3 and 55 characters.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        // Validate password strength
        $password_errors = [];
        if (strlen($password) < 8) {
            $password_errors[] = "at least 8 characters";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $password_errors[] = "one uppercase letter";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $password_errors[] = "one lowercase letter";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $password_errors[] = "one number";
        }
        if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $password_errors[] = "one special character";
        }

        if (!empty($password_errors)) {
            $error = "Password must contain: " . implode(", ", $password_errors);
        } else {
            try {
                // Check if email exists
                $stmt = $conn->prepare("SELECT user_info_id FROM user_info WHERE e_mail = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $error = "Email is already registered.";
                } else {
                    $stmt->close();

                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $default_user_type = 'U';
                    $default_status = 'A';
                    $date_now = date('Y-m-d H:i:s');

                    // Insert into user_info
                    $stmt = $conn->prepare("INSERT INTO user_info 
                        (e_mail, user_name, pass_word, user_type, user_status, date_registered, date_updated) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssssss", $email, $uname, $hashed_password, $default_user_type, $default_status, $date_now, $date_now);
                    
                    if ($stmt->execute()) {
                        $new_user_id = $conn->insert_id;
                        $stmt->close();

                        // Log signup (optional)
                        try {
                            $log_stmt = $conn->prepare("INSERT INTO login_logs 
                                (user_info_id, e_mail, date_login) 
                                VALUES (?, ?, ?)");
                            $log_stmt->bind_param("iss", $new_user_id, $email, $date_now);
                            $log_stmt->execute();
                            $log_stmt->close();
                        } catch (Exception $e) {
                            error_log("Signup log error: " . $e->getMessage());
                        }

                        $success = "Account created successfully! Redirecting to login...";
                        
                        // Clear form values
                        $email_value = '';
                        $username_value = '';
                    } else {
                        $error = "Failed to create account. Please try again.";
                    }
                }
            } catch (mysqli_sql_exception $e) {
                error_log("Signup error: " . $e->getMessage());
                $error = "An error occurred. Please try again later.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Sign Up - ORIGATO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        /* Reset and base styles - IDENTICAL TO LOGIN */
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

        /* Header - IDENTICAL TO LOGIN */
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

        /* Container - IDENTICAL TO LOGIN */
        .container {
            display: flex;
            min-height: calc(100vh - 60px);
        }

        /* Left panel - IDENTICAL TO LOGIN */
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

        /* Right panel container - IDENTICAL TO LOGIN */
        .right-wrapper {
            flex: 1;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding-right: 50px;
        }

        /* Right signup panel - MATCHES LOGIN EXACTLY */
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

        /* Error/Success messages */
        .error-msg {
            color: #dc3545;
            background: #f8d7da;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            width: 100%;
        }

        .success-msg {
            color: #28a745;
            background: #d4edda;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            width: 100%;
        }

        /* Form styles - MATCHES LOGIN */
        form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 18px;
            align-items: center;
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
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

        /* Password requirements - Additional for signup */
        .password-requirements {
            font-size: 0.72rem;
            color: #6c757d;
            text-align: left;
            width: 100%;
            padding-left: 0.5rem;
            margin-top: -6px;
        }

        .password-requirements ul {
            margin: 0.25rem 0 0 1.2rem;
            list-style: none;
            padding: 0;
        }

        .password-requirements li {
            padding: 1px 0;
            font-size: 0.7rem;
        }

        .password-requirements li.valid {
            color: #28a745;
        }

        .password-requirements li.valid::before {
            content: '✅ ';
        }

        .password-requirements li.invalid {
            color: #dc3545;
        }

        .password-requirements li.invalid::before {
            content: '❌ ';
        }

        /* Submit button - MATCHES LOGIN */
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

        /* Disclaimer - MATCHES LOGIN STYLE */
        .disclaimer {
            font-size: 11px;
            color: #3b4fbb;
            margin-top: 12px;
            max-width: 280px;
        }

        .disclaimer a {
            color: #d50061;
            font-weight: 600;
            text-decoration: none;
        }

        .disclaimer a:hover {
            text-decoration: underline;
        }

        .login-prompt {
            margin-top: 18px;
            font-size: 13px;
            color: #8ca1e1;
        }

        .login-prompt a {
            color: #d50061;
            font-weight: 600;
            text-decoration: none;
            margin-left: 6px;
        }

        .login-prompt a:hover {
            text-decoration: underline;
        }

        /* Animations - IDENTICAL TO LOGIN */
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

        /* Responsive - IDENTICAL TO LOGIN */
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

            .password-requirements {
                font-size: 0.65rem;
            }
            
            .password-requirements li {
                font-size: 0.6rem;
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
        <!-- Left Panel - IDENTICAL TO LOGIN -->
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
            <h2>Start Your Creative Journey!</h2>
            <p>Join ORIGATO and explore premium art supplies</p>
        </div>

        <!-- Right Panel - MATCHES LOGIN EXACTLY -->
        <div class="right-wrapper">
            <div class="right-panel">
                <h1>Sign Up</h1>

                <?php if (!empty($error)): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
                    <script>
                        setTimeout(function() {
                            window.location.href = 'login.php';
                        }, 2500);
                    </script>
                <?php endif; ?>

                <?php if (empty($success)): ?>
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                    <input type="email" name="email" placeholder="Enter Email" 
                           value="<?php echo $email_value; ?>" 
                           required autocomplete="email" />

                    <input type="text" name="username" placeholder="Enter Username" 
                           value="<?php echo $username_value; ?>" 
                           required autocomplete="username" />

                    <div class="password-wrapper">
                        <input type="password" name="password" id="password1" 
                               placeholder="Enter Password" 
                               required autocomplete="new-password" />
                        <button type="button" class="toggle-password" onclick="togglePassword('password1')">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <div class="password-requirements">
                        <small>Password must contain:</small>
                        <ul>
                            <li id="req-length" class="invalid">At least 8 characters</li>
                            <li id="req-upper" class="invalid">One uppercase letter</li>
                            <li id="req-lower" class="invalid">One lowercase letter</li>
                            <li id="req-number" class="invalid">One number</li>
                            <li id="req-special" class="invalid">One special character</li>
                        </ul>
                    </div>

                    <div class="password-wrapper">
                        <input type="password" name="confirm_password" id="password2" 
                               placeholder="Re-Enter Password" required />
                        <button type="button" class="toggle-password" onclick="togglePassword('password2')">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <button type="submit">SIGN UP</button>

                    <p class="disclaimer">
                        By signing up, you agree to ORIGATO's <a href="#">Terms of Service</a> &amp; <a href="#">Privacy Policy</a>
                    </p>

                    <p class="login-prompt">
                        Have an account? <a href="login.php">Log In</a>
                    </p>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.parentElement.querySelector('.toggle-password i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }

        // Real-time password validation
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password1');
            const confirmInput = document.getElementById('password2');
            
            const reqLength = document.getElementById('req-length');
            const reqUpper = document.getElementById('req-upper');
            const reqLower = document.getElementById('req-lower');
            const reqNumber = document.getElementById('req-number');
            const reqSpecial = document.getElementById('req-special');

            function validatePassword() {
                const password = passwordInput.value || '';

                const hasLength = password.length >= 8;
                const hasUpper = /[A-Z]/.test(password);
                const hasLower = /[a-z]/.test(password);
                const hasNumber = /[0-9]/.test(password);
                const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);

                updateRequirement(reqLength, hasLength);
                updateRequirement(reqUpper, hasUpper);
                updateRequirement(reqLower, hasLower);
                updateRequirement(reqNumber, hasNumber);
                updateRequirement(reqSpecial, hasSpecial);

                return hasLength && hasUpper && hasLower && hasNumber && hasSpecial;
            }

            function updateRequirement(element, isValid) {
                element.className = isValid ? 'valid' : 'invalid';
            }

            passwordInput.addEventListener('input', validatePassword);

            // Confirm password match
            confirmInput.addEventListener('input', function() {
                if (this.value && this.value !== passwordInput.value) {
                    this.style.borderColor = '#dc3545';
                    this.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.2)';
                } else if (this.value) {
                    this.style.borderColor = '#28a745';
                    this.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.2)';
                } else {
                    this.style.borderColor = '';
                    this.style.boxShadow = '';
                }
            });

            // Form validation
            document.querySelector('form').addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;

                if (!validatePassword()) {
                    e.preventDefault();
                    alert('Please make sure your password meets all requirements.');
                    return false;
                }

                if (password !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match.');
                    confirmInput.focus();
                    return false;
                }

                return true;
            });
        });
    </script>

</body>
</html>
<?php
session_start();
require 'includes/db.php';

$allowed_next = [
    'subjects.php'      => 'subjects.php',
    'calculator.php'    => 'calculator.php',
    'exam-structure'    => 'index.php#exam-structure',
    'rules-regulations' => 'index.php#rules-regulations',
    'reading-resources' => 'index.php#reading-resources',
];

$raw_next = $_POST['next'] ?? $_GET['next'] ?? '';
$next_key = array_key_exists($raw_next, $allowed_next) ? $raw_next : '';
$redirect_target = $next_key !== '' ? $allowed_next[$next_key] : 'subjects.php';

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: " . $redirect_target);
    exit;
}

$error = "";
$auth_notice = (isset($_GET['auth_required']) && $_SERVER["REQUEST_METHOD"] !== "POST")
    ? "Sign in or create a free account to access CSS Exam Details, Subject Planner, and Study Resources."
    : "";
$reset_notice = (isset($_GET['reset_success']) && $_SERVER["REQUEST_METHOD"] !== "POST")
    ? "Password updated successfully! Please log in with your new password."
    : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $email_pattern = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/';

    if (empty($email) || empty($password)) {
        $error = "Please enter both your email address and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match($email_pattern, $email)) {
        $error = "Please enter a valid email address matching the standard format (e.g., user@example.com).";
    } elseif (preg_match('/\s/', $password) || strlen($password) < 6) {
        $error = "Password must be at least 6 characters with no spaces.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $username, $hashed_password, $role);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION['user_id'] = $id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;

                header("Location: " . $redirect_target);
                exit;
            } else {
                $error = "Incorrect password. Please try again.";
            }
        } else {
            $error = "No candidate account found with that email address.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Login - CSS Academy for All</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .auth-wrapper {
            max-width: 440px;
            margin: 40px auto;
            padding: 0 15px;
        }
        .alert-error {
            background-color: #fce8e6;
            color: #c5221f;
            border: 1px solid #f28b82;
            border-left: 4px solid #c5221f;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        .alert-info {
            background-color: #eef5f0;
            color: #0d5c31;
            border: 1px solid #b7dfc5;
            border-left: 4px solid #0d5c31;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: bold;
        }
        .alert-success {
            background-color: #e6f4ea;
            color: #0d5c31;
            border: 1px solid #0d5c31;
            border-left: 4px solid #0d5c31;
            padding: 10px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        .forgot-row {
            text-align: right;
            margin-top: 8px;
        }
        .forgot-row a {
            color: #0d5c31;
            font-size: 0.85rem;
            font-weight: bold;
        }
        .forgot-row a:hover {
            text-decoration: underline;
        }
        .password-wrap {
            position: relative;
        }
        .toggle-pass {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #0d5c31;
            font-weight: bold;
            font-size: 0.8rem;
            cursor: pointer;
        }
        .pattern-hint {
            font-size: 0.8rem;
            margin-top: 5px;
            color: #555;
        }
        .rule-ok {
            color: #0d5c31;
            font-weight: bold;
        }
        .rule-fail {
            color: #c5221f;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>Candidate & Admin Authentication Portal</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a class="active" href="login.php">Login</a>
            <a href="register.php">Sign Up Free</a>
        </div>
    </nav>

    <div class="auth-wrapper">
        <div class="form-box">
            <h2>Candidate Login</h2>

            <?php if ($error != ""): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php elseif ($reset_notice != ""): ?>
                <div class="alert-success"><?php echo htmlspecialchars($reset_notice); ?></div>
            <?php elseif ($auth_notice != ""): ?>
                <div class="alert-info"><?php echo htmlspecialchars($auth_notice); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($next_key); ?>">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required
                       pattern="[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}"
                       title="Enter a valid email address (e.g., user@example.com)"
                       placeholder="Enter your registered email"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                <div id="emailHint" class="pattern-hint">Format: name@domain.com (no spaces)</div>

                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required minlength="6"
                           pattern="\S{6,}"
                           title="Password must be at least 6 characters with no spaces."
                           placeholder="Enter your password">
                    <button type="button" class="toggle-pass" onclick="togglePassword('password', this)">Show</button>
                </div>

                <div class="forgot-row">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>

                <button type="submit" class="btn">Login to Portal</button>
            </form>

            <div class="form-footer">
                New aspirant? <a href="register.php">Create a Free Account</a>
            </div>
        </div>
    </div>

    <div class="footer">
        &copy; <?php echo date("Y"); ?> CSS Academy for All | Educational Preparation Portal
    </div>

    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            if (input.type === "password") {
                input.type = "text";
                btn.textContent = "Hide";
            } else {
                input.type = "password";
                btn.textContent = "Show";
            }
        }

        const emailRegex = /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/;
        const emailInput = document.getElementById('email');
        const emailHint = document.getElementById('emailHint');

        function validateEmailLive() {
            const val = emailInput.value.trim();
            if (!val) {
                emailHint.textContent = "Format: name@domain.com (no spaces)";
                emailHint.className = "pattern-hint";
                return false;
            }
            if (emailRegex.test(val)) {
                emailHint.textContent = "✓ Valid email format";
                emailHint.className = "pattern-hint rule-ok";
                return true;
            }
            emailHint.textContent = "✕ Enter a valid email (e.g., user@example.com)";
            emailHint.className = "pattern-hint rule-fail";
            return false;
        }

        emailInput.addEventListener('input', validateEmailLive);
        document.getElementById('loginForm').addEventListener('submit', function (e) {
            if (!validateEmailLive()) {
                e.preventDefault();
            }
        });
    </script>

</body>
</html>
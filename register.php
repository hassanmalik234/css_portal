<?php
session_start();
require 'includes/db.php';

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: subjects.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $email_pattern = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/';
        $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}$/';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match($email_pattern, $email)) {
            $error = "Please enter a valid email address (e.g., aspirant@example.com).";
        } elseif (!preg_match($password_pattern, $password)) {
            $error = "Password must be at least 8 characters and include uppercase, lowercase, a number, and a special character (no spaces).";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            // Check if email or username already exists
            $check = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $check->bind_param("ss", $email, $username);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = "An account with this username or email already exists.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $role = "student";

                $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);

                if ($stmt->execute()) {
                    $success = "Registration successful! You can now log in to access notes and past papers.";
                } else {
                    $error = "Something went wrong. Please try again.";
                }
                $stmt->close();
            }
            $check->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Sign Up - CSS Academy for All</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .auth-wrapper {
            max-width: 460px;
            margin: 35px auto;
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
        .alert-success {
            background-color: #e6f4ea;
            color: #0d5c31;
            border: 1px solid #0d5c31;
            border-left: 4px solid #0d5c31;
            padding: 12px 14px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 0.92rem;
            font-weight: bold;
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
        .pattern-list {
            list-style: none;
            margin: 6px 0 0 0;
            padding: 8px 10px;
            background: #f8faf9;
            border: 1px solid #d5dce2;
            border-radius: 4px;
            font-size: 0.8rem;
        }
        .pattern-list li {
            margin: 3px 0;
            color: #555;
        }
        .rule-ok {
            color: #0d5c31 !important;
            font-weight: bold;
        }
        .rule-fail {
            color: #c5221f !important;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>Free Candidate Registration — Unlock All CSS Notes & Past Papers</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a href="login.php">Login</a>
            <a class="active" href="register.php">Sign Up Free</a>
        </div>
    </nav>

    <div class="auth-wrapper">
        <div class="form-box">
            <h2>Create Candidate Account</h2>

            <?php if ($error != ""): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success != ""): ?>
                <div class="alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <div style="margin-top: 8px;"><a href="login.php" style="color: #0d5c31; text-decoration: underline;">Click here to Login →</a></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php" id="registerForm">
                <label for="username">Full Name / Username</label>
                <input type="text" id="username" name="username" required placeholder="e.g., Ali Raza" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">

                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required
                       pattern="[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}"
                       title="Enter a valid email address (e.g., aspirant@example.com)"
                       placeholder="e.g., aspirant@example.com"
                       value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                <div id="emailHint" class="pattern-hint">Format: name@domain.com (no spaces)</div>

                <label for="password">Password (Strong Pattern Required)</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required minlength="8"
                           pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}"
                           title="At least 8 characters with 1 uppercase, 1 lowercase, 1 number, 1 special character, and no spaces"
                           placeholder="Create a strong password">
                    <button type="button" class="toggle-pass" onclick="togglePassword('password', this)">Show</button>
                </div>
                <ul id="pwRules" class="pattern-list">
                    <li id="rLen">○ Minimum 8 characters</li>
                    <li id="rUpper">○ At least 1 uppercase letter (A–Z)</li>
                    <li id="rLower">○ At least 1 lowercase letter (a–z)</li>
                    <li id="rNum">○ At least 1 number (0–9)</li>
                    <li id="rSpec">○ At least 1 special character (no spaces)</li>
                </ul>

                <label for="confirm_password">Confirm Password</label>
                <div class="password-wrap">
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Re-enter your password">
                    <button type="button" class="toggle-pass" onclick="togglePassword('confirm_password', this)">Show</button>
                </div>
                <div id="matchHint" class="pattern-hint"></div>

                <button type="submit" class="btn">Register Free</button>
            </form>

            <div class="form-footer">
                Already registered? <a href="login.php">Candidate Login</a>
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
        const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}$/;

        const emailInput = document.getElementById('email');
        const emailHint = document.getElementById('emailHint');
        const pwInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const matchHint = document.getElementById('matchHint');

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
            emailHint.textContent = "✕ Enter a valid email (e.g., aspirant@example.com)";
            emailHint.className = "pattern-hint rule-fail";
            return false;
        }

        function setRule(id, ok, label) {
            const el = document.getElementById(id);
            el.textContent = (ok ? "✓ " : "○ ") + label;
            el.className = ok ? "rule-ok" : "";
        }

        function validatePasswordLive() {
            const val = pwInput.value;
            setRule('rLen', val.length >= 8, "Minimum 8 characters");
            setRule('rUpper', /[A-Z]/.test(val), "At least 1 uppercase letter (A–Z)");
            setRule('rLower', /[a-z]/.test(val), "At least 1 lowercase letter (a–z)");
            setRule('rNum', /\d/.test(val), "At least 1 number (0–9)");
            setRule('rSpec', /[^A-Za-z0-9\s]/.test(val) && !/\s/.test(val), "At least 1 special character (no spaces)");
            return passwordRegex.test(val);
        }

        function validateMatchLive() {
            const p1 = pwInput.value;
            const p2 = confirmInput.value;
            if (!p2) {
                matchHint.textContent = "";
                matchHint.className = "pattern-hint";
                return false;
            }
            if (p1 === p2) {
                matchHint.textContent = "✓ Passwords match";
                matchHint.className = "pattern-hint rule-ok";
                return true;
            }
            matchHint.textContent = "✕ Passwords do not match";
            matchHint.className = "pattern-hint rule-fail";
            return false;
        }

        emailInput.addEventListener('input', validateEmailLive);
        pwInput.addEventListener('input', function () {
            validatePasswordLive();
            validateMatchLive();
        });
        confirmInput.addEventListener('input', validateMatchLive);

        document.getElementById('registerForm').addEventListener('submit', function (e) {
            const okEmail = validateEmailLive();
            const okPw = validatePasswordLive();
            const okMatch = validateMatchLive();
            if (!okEmail || !okPw || !okMatch) {
                e.preventDefault();
            }
        });
    </script>

</body>
</html>
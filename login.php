<?php
session_start();
require 'includes/db.php';

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: subjects.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter both your email address and password.";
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

                header("Location: subjects.php");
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
            <a href="calculator.php">Subject Planner</a>
            <a class="active" href="login.php">Login</a>
            <a href="register.php">Sign Up Free</a>
        </div>
    </nav>

    <div class="auth-wrapper">
        <div class="form-box">
            <h2>Candidate Login</h2>

            <?php if ($error != ""): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your registered email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">

                <label for="password">Password</label>
                <div class="password-wrap">
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                    <button type="button" class="toggle-pass" onclick="togglePassword('password', this)">Show</button>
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
    </script>

</body>
</html>
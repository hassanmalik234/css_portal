<?php
session_start();
require 'includes/db.php';

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: subjects.php");
    exit;
}

// Ensure password_resets table exists in css_academy
$create_table_sql = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT(11) NOT NULL AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    email VARCHAR(100) NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    attempts INT(11) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_email (email),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
$conn->query($create_table_sql);

/**
 * Reads an SMTP multi-line server response and validates the expected 3-digit code.
 */
function smtp_expect($fp, array $expected_codes): array {
    $response = '';
    while (($line = fgets($fp, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] !== '-') {
            break;
        }
    }
    $code = (int)substr($response, 0, 3);
    return [in_array($code, $expected_codes, true), trim($response)];
}

/**
 * Sends a 6-digit password reset verification email via configured SMTP (SSL, STARTTLS, or plain local SMTP).
 * Fails closed if SMTP is not configured or delivery fails — never leaks the code to the browser.
 */
function send_reset_code_email(string $to_email, string $username, string $code): array {
    $config_file = __DIR__ . '/includes/smtp_config.php';
    if (!file_exists($config_file)) {
        return [
            'sent'  => false,
            'error' => 'Email service is not configured yet. Please configure includes/smtp_config.php with your Gmail App Password.',
        ];
    }

    $cfg = include $config_file;
    $raw_pass = is_array($cfg) ? (string)($cfg['password'] ?? '') : '';
    $clean_pass = preg_replace('/\s+/', '', $raw_pass);
    $placeholders = ['PASTE_YOUR_16_CHAR_GMAIL_APP_PASSWORD_HERE', 'your-16-char-app-password'];

    if (
        !is_array($cfg) ||
        empty($cfg['enabled']) ||
        empty($cfg['host']) ||
        empty($cfg['username']) ||
        empty($clean_pass) ||
        in_array($raw_pass, $placeholders, true)
    ) {
        return [
            'sent'  => false,
            'error' => 'Email delivery is not enabled. Set your Gmail App Password and \'enabled\' => true in includes/smtp_config.php.',
        ];
    }

    $host = (string)$cfg['host'];
    $port = (int)($cfg['port'] ?? 587);
    $enc  = strtolower((string)($cfg['encryption'] ?? 'tls'));
    $user = (string)$cfg['username'];
    $pass = $clean_pass;
    $from_email = (string)($cfg['from_email'] ?? $user);
    $from_name  = (string)($cfg['from_name'] ?? 'CSS Academy for All');

    $ssl_opts = ['verify_peer' => true, 'verify_peer_name' => true];
    $ca_bundle = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
    if (file_exists($ca_bundle)) {
        $ssl_opts['cafile'] = $ca_bundle;
    }
    $ctx = stream_context_create(['ssl' => $ssl_opts]);

    $transport = ($enc === 'ssl') ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $fp = @stream_socket_client($transport, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        return ['sent' => false, 'error' => "Could not connect to mail server ({$host}:{$port}): {$errstr}"];
    }

    stream_set_timeout($fp, 15);

    try {
        [$ok, $resp] = smtp_expect($fp, [220]);
        if (!$ok) {
            throw new RuntimeException("SMTP greeting error: {$resp}");
        }

        fwrite($fp, "EHLO localhost\r\n");
        [$ok, $resp] = smtp_expect($fp, [250]);
        if (!$ok) {
            throw new RuntimeException("EHLO failed: {$resp}");
        }

        if ($enc === 'tls') {
            fwrite($fp, "STARTTLS\r\n");
            [$ok, $resp] = smtp_expect($fp, [220]);
            if (!$ok) {
                throw new RuntimeException("STARTTLS failed: {$resp}");
            }
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException("Could not enable TLS encryption.");
            }
            fwrite($fp, "EHLO localhost\r\n");
            [$ok, $resp] = smtp_expect($fp, [250]);
            if (!$ok) {
                throw new RuntimeException("Post-TLS EHLO failed: {$resp}");
            }
        }

        fwrite($fp, "AUTH LOGIN\r\n");
        [$ok, $resp] = smtp_expect($fp, [334]);
        if (!$ok) {
            throw new RuntimeException("AUTH LOGIN rejected: {$resp}");
        }

        fwrite($fp, base64_encode($user) . "\r\n");
        [$ok, $resp] = smtp_expect($fp, [334]);
        if (!$ok) {
            throw new RuntimeException("SMTP username rejected: {$resp}");
        }

        fwrite($fp, base64_encode($pass) . "\r\n");
        [$ok, $resp] = smtp_expect($fp, [235]);
        if (!$ok) {
            throw new RuntimeException("SMTP authentication failed. Check your Gmail App Password.");
        }

        fwrite($fp, "MAIL FROM:<{$from_email}>\r\n");
        [$ok, $resp] = smtp_expect($fp, [250]);
        if (!$ok) {
            throw new RuntimeException("MAIL FROM failed: {$resp}");
        }

        fwrite($fp, "RCPT TO:<{$to_email}>\r\n");
        [$ok, $resp] = smtp_expect($fp, [250, 251]);
        if (!$ok) {
            throw new RuntimeException("RCPT TO failed: {$resp}");
        }

        fwrite($fp, "DATA\r\n");
        [$ok, $resp] = smtp_expect($fp, [354]);
        if (!$ok) {
            throw new RuntimeException("DATA command failed: {$resp}");
        }

        $safe_name = str_replace(["\r", "\n"], '', $from_name);
        $safe_user = htmlspecialchars(str_replace(["\r", "\n"], '', $username), ENT_QUOTES, 'UTF-8');
        $safe_code = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $subject   = "CSS Academy for All - Password Reset Code";

        $html_body = "<!DOCTYPE html><html><body style='font-family:Arial,sans-serif;background:#f4f6f8;padding:24px;color:#333;'>"
            . "<div style='max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #d5dce2;border-top:4px solid #0d5c31;border-radius:6px;padding:24px;'>"
            . "<h2 style='color:#0d5c31;margin-top:0;'>CSS ACADEMY FOR ALL</h2>"
            . "<p>Assalam-o-Alaikum <strong>{$safe_user}</strong>,</p>"
            . "<p>We received a request to reset your CSS Academy portal password. Use the 6-digit verification code below:</p>"
            . "<div style='text-align:center;margin:22px 0;'>"
            . "<span style='display:inline-block;background:#0d5c31;color:#ffffff;font-size:28px;font-weight:bold;letter-spacing:6px;padding:12px 24px;border-radius:6px;'>{$safe_code}</span>"
            . "</div>"
            . "<p style='font-size:14px;color:#555;'>This code expires in <strong>15 minutes</strong> and can only be used once.</p>"
            . "<p style='font-size:13px;color:#777;border-top:1px solid #eee;padding-top:12px;margin-top:18px;'>If you did not request a password reset, please ignore this email.</p>"
            . "</div></body></html>";

        $headers = "From: {$safe_name} <{$from_email}>\r\n"
                 . "To: <{$to_email}>\r\n"
                 . "Subject: {$subject}\r\n"
                 . "MIME-Version: 1.0\r\n"
                 . "Content-Type: text/html; charset=UTF-8\r\n"
                 . "Date: " . date('r') . "\r\n\r\n";

        fwrite($fp, $headers . $html_body . "\r\n.\r\n");
        [$ok, $resp] = smtp_expect($fp, [250]);
        if (!$ok) {
            throw new RuntimeException("Email delivery failed: {$resp}");
        }

        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return ['sent' => true, 'error' => ''];
    } catch (Throwable $e) {
        if (is_resource($fp)) {
            fclose($fp);
        }
        return ['sent' => false, 'error' => $e->getMessage()];
    }
}

if (isset($_GET['reset_step']) && $_GET['reset_step'] === '1') {
    unset($_SESSION['reset_email']);
    header("Location: forgot_password.php");
    exit;
}

$email_pattern    = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/';
$password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}$/';

$error        = "";
$success      = "";
$step         = isset($_SESSION['reset_email']) ? 2 : 1;
$active_email = $_SESSION['reset_email'] ?? "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'request_code') {
        $email = trim($_POST['email'] ?? '');
        $active_email = $email;

        if (empty($email)) {
            $error = "Please enter your registered email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match($email_pattern, $email)) {
            $error = "Please enter a valid email address (e.g., aspirant@example.com).";
        } else {
            $stmt = $conn->prepare("SELECT id, username FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($user_id, $username);
                $stmt->fetch();
                $stmt->close();

                // Invalidate any previous unused reset codes for this user
                $inv = $conn->prepare("UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0");
                $inv->bind_param("i", $user_id);
                $inv->execute();
                $inv->close();

                $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $code_hash = password_hash($code, PASSWORD_DEFAULT);

                $ins = $conn->prepare("INSERT INTO password_resets (user_id, email, code_hash, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
                $ins->bind_param("iss", $user_id, $email, $code_hash);

                if ($ins->execute()) {
                    $new_reset_id = $conn->insert_id;
                    $ins->close();
                    $mail_result = send_reset_code_email($email, $username, $code);

                    if ($mail_result['sent']) {
                        $_SESSION['reset_email'] = $email;
                        $step = 2;
                        $success = "A 6-digit verification code has been sent to {$email}. Please check your inbox (and Spam folder). The code expires in 15 minutes.";
                    } else {
                        // Fail closed: remove unused reset row if email could not be delivered
                        $del = $conn->prepare("DELETE FROM password_resets WHERE id = ?");
                        $del->bind_param("i", $new_reset_id);
                        $del->execute();
                        $del->close();
                        $error = $mail_result['error'];
                    }
                } else {
                    $ins->close();
                    $error = "Could not generate a reset code. Please try again.";
                }
            } else {
                $stmt->close();
                $error = "No candidate account found with that email address.";
            }
        }
    } elseif ($action === 'reset_password') {
        $step             = 2;
        $email            = trim($_POST['email'] ?? ($_SESSION['reset_email'] ?? ''));
        $code             = trim($_POST['code'] ?? '');
        $new_password     = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $active_email     = $email;

        if (empty($email) || empty($code) || empty($new_password) || empty($confirm_password)) {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match($email_pattern, $email)) {
            $error = "Invalid email address format.";
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $error = "Verification code must be exactly 6 digits.";
        } elseif (!preg_match($password_pattern, $new_password)) {
            $error = "New password must be at least 8 characters and include uppercase, lowercase, a number, and a special character (no spaces).";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $sel = $conn->prepare("SELECT id, user_id, code_hash, attempts FROM password_resets WHERE email = ? AND used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
            $sel->bind_param("s", $email);
            $sel->execute();
            $sel->store_result();

            if ($sel->num_rows === 0) {
                $sel->close();
                $error = "Verification code has expired or is invalid. Please request a new code.";
            } else {
                $sel->bind_result($reset_id, $user_id, $code_hash, $attempts);
                $sel->fetch();
                $sel->close();

                if ((int)$attempts >= 5) {
                    $lock = $conn->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
                    $lock->bind_param("i", $reset_id);
                    $lock->execute();
                    $lock->close();
                    $error = "Too many incorrect attempts. Please request a new 6-digit code.";
                } elseif (!password_verify($code, $code_hash)) {
                    $new_attempts = (int)$attempts + 1;
                    $mark_used = ($new_attempts >= 5) ? 1 : 0;
                    $upd_att = $conn->prepare("UPDATE password_resets SET attempts = ?, used = ? WHERE id = ?");
                    $upd_att->bind_param("iii", $new_attempts, $mark_used, $reset_id);
                    $upd_att->execute();
                    $upd_att->close();

                    if ($mark_used === 1) {
                        $error = "Invalid verification code. Maximum attempts reached — please request a new code.";
                    } else {
                        $remaining = 5 - $new_attempts;
                        $error = "Invalid verification code. {$remaining} attempt(s) remaining.";
                    }
                } else {
                    $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $upd_pw = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $upd_pw->bind_param("si", $new_hashed, $user_id);

                    if ($upd_pw->execute()) {
                        $upd_pw->close();
                        $done = $conn->prepare("UPDATE password_resets SET used = 1 WHERE user_id = ?");
                        $done->bind_param("i", $user_id);
                        $done->execute();
                        $done->close();

                        unset($_SESSION['reset_email']);
                        header("Location: login.php?reset_success=1");
                        exit;
                    } else {
                        $upd_pw->close();
                        $error = "Could not update your password. Please try again.";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recover Password - CSS Academy for All</title>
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
        .step-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 12px;
            font-size: 0.85rem;
        }
        .step-actions a,
        .resend-btn {
            color: #0d5c31;
            font-weight: bold;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            font-size: 0.85rem;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="top-header">
        <h2>CSS ACADEMY FOR ALL</h2>
        <p>Password Recovery — Email Verification</p>
    </div>

    <nav class="navbar">
        <a class="brand" href="index.php">Home</a>
        <div class="links">
            <a href="login.php">Login</a>
            <a href="register.php">Sign Up Free</a>
        </div>
    </nav>

    <div class="auth-wrapper">
        <div class="form-box">
            <h2><?php echo $step === 1 ? 'Forgot Password' : 'Verify Code & Reset Password'; ?></h2>

            <?php if ($error !== ""): ?>
                <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($success !== ""): ?>
                <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <p style="font-size: 0.9rem; color: #555; margin-bottom: 10px;">
                    Enter your registered email address and we will email you a 6-digit verification code to reset your password.
                </p>

                <form method="POST" action="forgot_password.php" id="requestCodeForm">
                    <input type="hidden" name="action" value="request_code">

                    <label for="email">Registered Email Address</label>
                    <input type="email" id="email" name="email" required
                           pattern="[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}"
                           title="Enter a valid email address (e.g., aspirant@example.com)"
                           placeholder="Enter your registered email"
                           value="<?php echo htmlspecialchars($active_email); ?>">
                    <div id="emailHint" class="pattern-hint">Format: name@domain.com (no spaces)</div>

                    <button type="submit" class="btn">Send Verification Code</button>
                </form>
            <?php else: ?>
                <form method="POST" action="forgot_password.php" id="resetPasswordForm">
                    <input type="hidden" name="action" value="reset_password">

                    <label for="email">Registered Email Address</label>
                    <input type="email" id="email" name="email" required readonly
                           pattern="[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}"
                           value="<?php echo htmlspecialchars($active_email); ?>"
                           style="background-color: #eef5f0; color: #0d5c31; font-weight: bold;">

                    <label for="code">6-Digit Verification Code (Check Your Email)</label>
                    <input type="text" id="code" name="code" required maxlength="6"
                           inputmode="numeric" pattern="\d{6}"
                           title="Enter the 6-digit numeric code sent to your email"
                           placeholder="Enter 6-digit code from email"
                           style="letter-spacing: 3px; font-weight: bold;">

                    <label for="new_password">New Password (Strong Pattern Required)</label>
                    <div class="password-wrap">
                        <input type="password" id="new_password" name="new_password" required minlength="8"
                               pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}"
                               title="At least 8 characters with 1 uppercase, 1 lowercase, 1 number, 1 special character, and no spaces"
                               placeholder="Create a strong new password">
                        <button type="button" class="toggle-pass" onclick="togglePassword('new_password', this)">Show</button>
                    </div>
                    <ul id="pwRules" class="pattern-list">
                        <li id="rLen">○ Minimum 8 characters</li>
                        <li id="rUpper">○ At least 1 uppercase letter (A–Z)</li>
                        <li id="rLower">○ At least 1 lowercase letter (a–z)</li>
                        <li id="rNum">○ At least 1 number (0–9)</li>
                        <li id="rSpec">○ At least 1 special character (no spaces)</li>
                    </ul>

                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-wrap">
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Re-enter your new password">
                        <button type="button" class="toggle-pass" onclick="togglePassword('confirm_password', this)">Show</button>
                    </div>
                    <div id="matchHint" class="pattern-hint"></div>

                    <button type="submit" class="btn">Reset Password</button>
                </form>

                <div class="step-actions">
                    <a href="forgot_password.php?reset_step=1">← Use a different email</a>
                    <form method="POST" action="forgot_password.php" style="display: inline;">
                        <input type="hidden" name="action" value="request_code">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($active_email); ?>">
                        <button type="submit" class="resend-btn">Resend Code</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="form-footer">
                Remembered your password? <a href="login.php">Back to Login</a>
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

        const reqForm = document.getElementById('requestCodeForm');
        if (reqForm) {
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
                emailHint.textContent = "✕ Enter a valid email (e.g., aspirant@example.com)";
                emailHint.className = "pattern-hint rule-fail";
                return false;
            }
            emailInput.addEventListener('input', validateEmailLive);
            reqForm.addEventListener('submit', function (e) {
                if (!validateEmailLive()) {
                    e.preventDefault();
                }
            });
        }

        const resetForm = document.getElementById('resetPasswordForm');
        if (resetForm) {
            const pwInput = document.getElementById('new_password');
            const confirmInput = document.getElementById('confirm_password');
            const matchHint = document.getElementById('matchHint');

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

            pwInput.addEventListener('input', function () {
                validatePasswordLive();
                validateMatchLive();
            });
            confirmInput.addEventListener('input', validateMatchLive);

            resetForm.addEventListener('submit', function (e) {
                const codeVal = document.getElementById('code').value.trim();
                const okCode = /^\d{6}$/.test(codeVal);
                const okPw = validatePasswordLive();
                const okMatch = validateMatchLive();
                if (!okCode || !okPw || !okMatch) {
                    e.preventDefault();
                }
            });
        }
    </script>

</body>
</html>

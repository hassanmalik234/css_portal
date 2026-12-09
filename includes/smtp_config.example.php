<?php
// Copy this file to includes/smtp_config.php (gitignored) and enter your SMTP credentials
// to send real 6-digit verification emails (e.g., via Gmail App Password).
return [
    'enabled'    => false,
    'host'       => 'smtp.gmail.com',
    'port'       => 587,               // 587 for STARTTLS or 465 for SSL
    'encryption' => 'tls',             // 'tls' or 'ssl'
    'username'   => 'your-email@gmail.com',
    'password'   => 'your-16-char-app-password',
    'from_email' => 'your-email@gmail.com',
    'from_name'  => 'CSS Academy for All',
];

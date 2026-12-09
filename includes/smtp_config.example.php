<?php
// Copy this file to includes/smtp_config.php (gitignored) to send real verification emails via Gmail SMTP.
// How to get a Gmail App Password:
// 1. Go to https://myaccount.google.com/security and enable 2-Step Verification.
// 2. Search "App passwords" in Google Account settings and create a new app password (e.g., "CSS Portal").
// 3. Paste the 16-character App Password below and set 'enabled' => true.
return [
    'enabled'    => false,
    'host'       => 'smtp.gmail.com',
    'port'       => 587,               // 587 for STARTTLS ('tls') or 465 for SSL ('ssl')
    'encryption' => 'tls',             // 'tls', 'ssl', or 'none'
    'username'   => 'your-email@gmail.com',
    'password'   => 'PASTE_YOUR_16_CHAR_GMAIL_APP_PASSWORD_HERE',
    'from_email' => 'your-email@gmail.com',
    'from_name'  => 'CSS Academy for All',
];

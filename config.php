<?php
/**
 * ---------------------------------------------------------------
 *  Application configuration
 *  Edit the values below for LOCAL (XAMPP / phpMyAdmin) and for
 *  your LIVE server. Never commit real passwords to a public repo.
 * ---------------------------------------------------------------
 *
 *  On Vercel (or any host) you can override values with environment
 *  variables, e.g. DB_HOST, DB_NAME, DB_USER, DB_PASS, APP_URL.
 */
$env = static function (string $key, $default) {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
};

return [

    'app' => [
        'name'     => 'Ionique Access',
        // Full URL to this folder, no trailing slash (used in e-mails)
        'url'      => $env('APP_URL', 'https://ioniqueauth.vercel.app'),
        'env'      => $env('APP_ENV', 'production'),          // 'local' or 'production'
        'timezone' => 'Asia/Kolkata',
    ],

    // ---------------- Database (MySQL / MariaDB) ----------------
    'db' => [
        'host'    => $env('DB_HOST', '10.169.0.9'),
        'port'    => (int) $env('DB_PORT', 3306),
        'name'    => $env('DB_NAME', 'ionique_1_auth'),
        'user'    => $env('DB_USER', 'ionique_1_auth'),
        'pass'    => $env('DB_PASS', '@@1Itraa0107'),
        'charset' => 'utf8mb4',
    ],

    // ---------------- Mail (PHPMailer / SMTP) -------------------
    'mail' => [
        // true  = do NOT send, write OTP e-mails to storage/mail.log (handy for local testing)
        // false = send through the SMTP server below
        'log_only'   => filter_var($env('MAIL_LOG_ONLY', true), FILTER_VALIDATE_BOOLEAN),

        'host'       => 'smtp.gmail.com', // e.g. smtp.gmail.com, smtp.hostinger.com, mail.yourdomain.com
        'port'       => 587,              // 587 for TLS, 465 for SSL
        'encryption' => 'tls',            // 'tls' or 'ssl'
        'username'   => 'amitpandey0107@gmail.com',
        'password'   => $env('MAIL_PASSWORD', 'vhrvnfxggkipvvzh'),
        'from_email' => 'no-reply@example.com',
        'from_name'  => 'Ionique Access',
        'debug'      => 0,                // 0 = off, 2 = verbose SMTP output (troubleshooting only)
    ],

    // ---------------- OTP rules ---------------------------------
    'otp' => [
        'length'          => 6,
        'ttl_minutes'     => 10,  // code validity
        'max_attempts'    => 5,   // wrong guesses allowed per code
        'resend_cooldown' => 60,  // seconds between sends
        'max_per_hour'    => 5,   // codes per user per hour
    ],

    // ---------------- Password login lockout --------------------
    'security' => [
        'max_failed_logins' => 5,
        'lockout_minutes'   => 15,
    ],

    // ---------------- Admin dashboard (/admin) ------------------
    'admin' => [
        'username' => 'admin',
        'password' => $env('ADMIN_PASSWORD', 'ChangeMe@123'),   // CHANGE THIS before going live
    ],
];

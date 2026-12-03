<?php
/**
 * ---------------------------------------------------------------
 *  Application configuration
 *  Edit the values below for LOCAL (XAMPP / phpMyAdmin) and for
 *  your LIVE server. Never commit real passwords to a public repo.
 * ---------------------------------------------------------------
 */
return [

    'app' => [
        'name'     => 'Ionique Access',
        // Full URL to this folder, no trailing slash (used in e-mails)
        'url'      => 'http://localhost/access-page',
        'env'      => 'local',          // 'local' or 'production'
        'timezone' => 'Asia/Kolkata',
    ],

    // ---------------- Database (MySQL / MariaDB) ----------------
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'access_page',     // create this DB in phpMyAdmin
        'user'    => 'root',            // XAMPP default
        'pass'    => '',                // XAMPP default is empty
        'charset' => 'utf8mb4',
    ],

    // ---------------- Mail (PHPMailer / SMTP) -------------------
    'mail' => [
        // true  = do NOT send, write OTP e-mails to storage/mail.log (handy for local testing)
        // false = send through the SMTP server below
        'log_only'   => true,

        'host'       => 'smtp.gmail.com', // e.g. smtp.gmail.com, smtp.hostinger.com, mail.yourdomain.com
        'port'       => 587,              // 587 for TLS, 465 for SSL
        'encryption' => 'tls',            // 'tls' or 'ssl'
        'username'   => 'you@example.com',
        'password'   => 'your-smtp-or-app-password',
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
        'password' => 'ChangeMe@123',   // CHANGE THIS before going live
    ],
];

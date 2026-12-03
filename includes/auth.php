<?php
/**
 * Users, OTP and session/login logic.
 */

/* ---------------- Users ---------------- */

function find_user_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function find_user_by_email(string $email): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([normalize_email($email)]);
    return $st->fetch() ?: null;
}

function find_user_by_mobile(string $mobile): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE mobile = ?');
    $st->execute([normalize_mobile($mobile)]);
    return $st->fetch() ?: null;
}

/** Accepts an e-mail or a mobile number. */
function find_user_by_identifier(string $identifier): ?array
{
    $identifier = trim($identifier);
    if (strpos($identifier, '@') !== false) {
        return find_user_by_email($identifier);
    }
    $mobile = normalize_mobile($identifier);
    $user   = find_user_by_mobile($mobile);
    // Allow login with or without the country code, e.g. 9876543210 vs +919876543210
    if (!$user && strlen($mobile) >= 8) {
        $st = db()->prepare('SELECT * FROM users WHERE mobile LIKE ? LIMIT 2');
        $st->execute(['%' . ltrim($mobile, '+')]);
        $rows = $st->fetchAll();
        if (count($rows) === 1) {
            $user = $rows[0];
        }
    }
    return $user;
}

function create_user(string $name, string $email, string $mobile): array
{
    $st = db()->prepare('INSERT INTO users (name, email, mobile, last_ip) VALUES (?, ?, ?, ?)');
    $st->execute([$name, normalize_email($email), normalize_mobile($mobile), client_ip()]);
    return find_user_by_id((int) db()->lastInsertId());
}

/* ---------------- OTP ---------------- */

/**
 * Generates, stores and e-mails a new OTP.
 * Returns null on success or an error message.
 */
function issue_otp(array $user, string $purpose): ?string
{
    $cooldown = (int) config('otp.resend_cooldown', 60);
    $perHour  = (int) config('otp.max_per_hour', 5);

    $st = db()->prepare('SELECT created_at FROM otp_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$user['id']]);
    $last = $st->fetchColumn();
    if ($last && (time() - strtotime($last)) < $cooldown) {
        $wait = $cooldown - (time() - strtotime($last));
        return "Please wait {$wait} seconds before requesting a new code.";
    }

    $st = db()->prepare('SELECT COUNT(*) FROM otp_codes WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([$user['id']]);
    if ((int) $st->fetchColumn() >= $perHour) {
        return 'Too many codes requested. Please try again in an hour.';
    }

    $length = (int) config('otp.length', 6);
    $code   = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

    // Invalidate older unused codes
    db()->prepare('UPDATE otp_codes SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')
        ->execute([$user['id']]);

    $st = db()->prepare(
        'INSERT INTO otp_codes (user_id, code_hash, purpose, expires_at, ip)
         VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE, ?)'
    );
    $st->execute([
        $user['id'],
        password_hash($code, PASSWORD_DEFAULT),
        $purpose,
        (int) config('otp.ttl_minutes', 10),
        client_ip(),
    ]);

    if (!send_otp_mail($user['email'], $user['name'], $code)) {
        return 'We could not send the e-mail right now. Please try again shortly.';
    }

    $_SESSION['otp_user_id'] = (int) $user['id'];
    $_SESSION['otp_purpose'] = $purpose;
    $_SESSION['otp_sent_at'] = time();
    return null;
}

/**
 * Returns null when the code is valid, otherwise an error message.
 */
function verify_otp(int $userId, string $code): ?string
{
    $st = db()->prepare(
        'SELECT * FROM otp_codes WHERE user_id = ? AND used_at IS NULL ORDER BY id DESC LIMIT 1'
    );
    $st->execute([$userId]);
    $otp = $st->fetch();

    if (!$otp || strtotime($otp['expires_at']) < time()) {
        return 'This code has expired. Please request a new one.';
    }
    if ((int) $otp['attempts'] >= (int) config('otp.max_attempts', 5)) {
        return 'Too many wrong attempts. Please request a new code.';
    }

    db()->prepare('UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$otp['id']]);

    if (!password_verify($code, $otp['code_hash'])) {
        $left = (int) config('otp.max_attempts', 5) - ((int) $otp['attempts'] + 1);
        return $left > 0
            ? "Incorrect code. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.'
            : 'Too many wrong attempts. Please request a new code.';
    }

    db()->prepare('UPDATE otp_codes SET used_at = NOW() WHERE id = ?')->execute([$otp['id']]);
    db()->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?')
        ->execute([$userId]);
    return null;
}

/* ---------------- Password login ---------------- */

/** Returns [user|null, error|null] */
function attempt_password_login(array $user, string $password): array
{
    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $mins = (int) ceil((strtotime($user['locked_until']) - time()) / 60);
        return [null, "Too many failed attempts. Try again in {$mins} minute(s) or sign in with OTP."];
    }
    if (empty($user['password_hash'])) {
        return [null, 'You have not set a password yet. Please sign in with OTP.'];
    }
    if (!password_verify($password, $user['password_hash'])) {
        $max = (int) config('security.max_failed_logins', 5);
        $failed = (int) $user['failed_logins'] + 1;
        if ($failed >= $max) {
            db()->prepare('UPDATE users SET failed_logins = 0, locked_until = NOW() + INTERVAL ? MINUTE WHERE id = ?')
                ->execute([(int) config('security.lockout_minutes', 15), $user['id']]);
        } else {
            db()->prepare('UPDATE users SET failed_logins = ? WHERE id = ?')->execute([$failed, $user['id']]);
        }
        return [null, 'Incorrect email/mobile or password.'];
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    return [$user, null];
}

/* ---------------- Session ---------------- */

/** Signs the user in and records the visit. */
function login_user(array $user, string $method): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['otp_user_id'], $_SESSION['otp_purpose'], $_SESSION['otp_sent_at']);

    db()->prepare('INSERT INTO visits (user_id, method, ip, user_agent) VALUES (?, ?, ?, ?)')
        ->execute([$user['id'], $method, client_ip(), user_agent()]);

    db()->prepare(
        'UPDATE users SET visit_count = visit_count + 1,
                          first_visit_at = COALESCE(first_visit_at, NOW()),
                          last_visit_at = NOW(),
                          last_ip = ?,
                          failed_logins = 0,
                          locked_until = NULL
         WHERE id = ?'
    )->execute([client_ip(), $user['id']]);
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = !empty($_SESSION['user_id']) ? find_user_by_id((int) $_SESSION['user_id']) : null;
        if (!$user) {
            unset($_SESSION['user_id']);
        }
    }
    return $user;
}

/** Put this at the top of every protected page. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please verify your details to access the website.');
        redirect('index.php');
    }
    return $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

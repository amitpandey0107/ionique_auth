<?php
/**
 * PDO database connection (singleton).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        config('db.host'),
        (int) config('db.port', 3306),
        config('db.name'),
        config('db.charset', 'utf8mb4')
    );

    try {
        $pdo = new PDO($dsn, config('db.user'), config('db.pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Keep MySQL time in sync with PHP time
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        http_response_code(500);
        if (config('app.env') === 'production') {
            error_log('DB connection failed: ' . $e->getMessage());
            exit('Service temporarily unavailable. Please try again later.');
        }
        exit('<h3>Database connection failed</h3><p>' . htmlspecialchars($e->getMessage())
            . '</p><p>Check the <code>db</code> settings in <code>config.php</code> and make sure you imported <code>database.sql</code>.</p>');
    }

    return $pdo;
}

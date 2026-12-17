<?php

// Deteksi otomatis: Railway (environment variables) -> localhost
$railHost = getenv('MYSQLHOST') ?: ($_ENV['MYSQLHOST'] ?? '');
$railUrl  = getenv('MYSQL_URL') ?: ($_ENV['MYSQL_URL'] ?? (getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '')));

if ($railHost !== '') {
    define('DB_HOST', $railHost);
    define('DB_PORT', getenv('MYSQLPORT') ?: ($_ENV['MYSQLPORT'] ?? '3306'));
    define('DB_NAME', getenv('MYSQLDATABASE') ?: ($_ENV['MYSQLDATABASE'] ?? 'railway'));
    define('DB_USER', getenv('MYSQLUSER') ?: ($_ENV['MYSQLUSER'] ?? 'root'));
    define('DB_PASS', getenv('MYSQLPASSWORD') ?: ($_ENV['MYSQLPASSWORD'] ?? ''));
} elseif ($railUrl !== '' && ($parsed = parse_url($railUrl))) {
    define('DB_HOST', $parsed['host'] ?? 'localhost');
    define('DB_PORT', (string)($parsed['port'] ?? '3306'));
    define('DB_NAME', ltrim($parsed['path'] ?? 'railway', '/'));
    define('DB_USER', urldecode($parsed['user'] ?? 'root'));
    define('DB_PASS', urldecode($parsed['pass'] ?? ''));
} else {
    define('DB_HOST', 'localhost');
    define('DB_PORT', '3306');
    define('DB_NAME', 'kos_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem">'
        . '<h3>Koneksi database gagal</h3><p>' . htmlspecialchars($e->getMessage()) . '</p>'
        . '<p>Pastikan MySQL berjalan dan database <b>kos_db</b> sudah diimpor dari <b>database/kos_db.sql</b>.</p></div>');
}

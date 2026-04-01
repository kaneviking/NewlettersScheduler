<?php

// Load .env file for local development when environment variables are not set.
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2) + [1 => '']);
        if ($key === '' || $value === '') {
            continue;
        }

        if (getenv($key) === false) {
            putenv("$key=$value");
        }

        if (!array_key_exists($key, $_ENV) || $_ENV[$key] === '') {
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, $default = null)
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return $_ENV[$key] ?? $default;
}

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'om3g4t3c_devtest'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', 'root'));
define('DB_PORT', env('DB_PORT', '3306'));

// optional override for hard-coded connections (uncomment for quick tests)
// define('DB_HOST', '148.251.140.250');
// define('DB_NAME', 'om3g4t3c_devtest');
// define('DB_USER', 'om3g4t3c_user0ne');
// define('DB_PASS', 'z4F4fyTz4F4rUT8Lmu');
// define('DB_PORT', '3306');

function getConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST, DB_PORT, DB_NAME
        );

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Ensure MySQL session timezone is Cambodia (UTC+07:00)
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), (int)$e->getCode(), $e);
        }
    }

    return $pdo;
}

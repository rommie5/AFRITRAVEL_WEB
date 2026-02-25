<?php

/**
 * AFRITRAVEL - Database Configuration
 * Using PDO with XAMPP MySQL
 */

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'afritravel');
define('DB_USER', 'root');
define('DB_PASS', ''); // XAMPP default: empty password
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO connection.
 *
 * @return PDO
 * @throws RuntimeException if connection fails
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
        catch (PDOException $e) {
            // Never expose credentials in production
            $message = (defined('APP_DEBUG') && APP_DEBUG)
                ? 'Database connection failed: ' . $e->getMessage()
                : 'Database connection error. Please try again later.';

            throw new RuntimeException($message, (int)$e->getCode(), $e);
        }
    }

    return $pdo;
}
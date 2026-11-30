<?php
// Creates the $pdo database connection. Include this file in any page that needs the database.
require_once __DIR__ . '/../config/config.php';

$dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name']
     . ';charset=' . $config['db_charset'];

try {
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // errors become exceptions
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // rows come back as arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ]);
    $pdo->exec("SET time_zone = '+08:00'");   // Philippine Time, so dates match PHP
} catch (PDOException $e) {
    error_log('StudyHub DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    if ($config['debug']) {
        exit('Database connection failed: ' . htmlspecialchars($e->getMessage()));
    }
    exit('The site is having a problem right now. Please try again later.');
}

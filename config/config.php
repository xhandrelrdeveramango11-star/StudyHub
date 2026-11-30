<?php
// Picks local or production settings automatically, then loads the constants.
date_default_timezone_set('Asia/Manila');

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$is_local = ($host === 'localhost' || $host === '127.0.0.1'
          || strpos($host, 'localhost:') === 0 || strpos($host, '127.0.0.1:') === 0);

$config = require __DIR__ . ($is_local ? '/config.local.php' : '/config.production.php');
require_once __DIR__ . '/constants.php';

error_reporting(E_ALL);
if ($config['debug']) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

define('BASE_URL', $config['base_url']);
define('ROOT_PATH', dirname(__DIR__));   // folder that contains index.php

<?php

declare(strict_types=1);

// Define the root path of the project.
define('ROOT_PATH', realpath(__DIR__ . '/../../'));

// Set the default timezone to Coordinated Universal Time.
date_default_timezone_set('UTC');

// Set the default character encoding to UTF-8.
mb_internal_encoding('UTF-8');

// Load Composer's autoloader - also provides the App\* classes via PSR-4.
require_once __DIR__ . '/../../vendor/autoload.php';

// Load environment variables from .env file
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

// Include the helper functions.
require_once __DIR__ . '/functions.php';

// Fetch the global configuration array.
$config = require __DIR__ . '/config.php';

// Set up the database connection. App\Database centralises connection
// creation and error handling (previously duplicated by every script that
// needed its own `new PDO(...)`), and hands back a plain PDO instance so
// existing code (views, functions.php) keeps working unchanged.
$database = (new \App\Database($config['database_path']))->getConnection();

<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * Wraps PDO connection setup so every entry point shares one place for
 * connecting and handling connection failures, instead of each script
 * (autoload.php, test_db.php, delate_tables.php, ...) creating its own
 * `new PDO(...)` with slightly different error handling.
 */
class Database
{
    private PDO $connection;

    public function __construct(string $dsn)
    {
        try {
            $this->connection = new PDO($dsn);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Verify the connection actually works before handing it out.
            $this->connection->query('SELECT 1');
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            die('Database connection error. Please check the database configuration.');
        }
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}

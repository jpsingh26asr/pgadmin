<?php

/**
 * Singleton class to manage the single PDO connection instance.
 * Uses session-based credentials from login - no permanent connection configuration.
 * PHP 8.x compatible with typed properties
 */
class Database {
    private static ?Database $instance = null;
    private PDO $conn;

    private string $host;
    private string $db_name;
    private string $username;
    private string $password;
    private int $port;
    private string $driver = 'pgsql';

    /**
     * Private constructor to prevent direct instantiation.
     * Requires credentials to be set in $_SESSION from login.
     */
    private function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Get credentials from session (set during login)
        if (empty($_SESSION['pgadmin_host'] ?? '') || empty($_SESSION['pgadmin_user'] ?? '')) {
            throw new Exception("Database credentials not found in session. Please login first.");
        }

        $this->host = (string)$_SESSION['pgadmin_host'];
        $this->port = (int)$_SESSION['pgadmin_port'];
        $this->db_name = (string)$_SESSION['pgadmin_db'];
        $this->username = (string)$_SESSION['pgadmin_user'];
        $this->password = (string)$_SESSION['pgadmin_pass'];
        
        // Build DSN with session credentials
        $dsn = "{$this->driver}:host={$this->host};port={$this->port};dbname={$this->db_name}";
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->conn = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage(), 500);
        }
    }

    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    /**
     * Gets the active PDO connection object.
     */
    public function getConnection(): PDO {
        return $this->conn;
    }

    // Prevent cloning the instance
    private function __clone(): void { }

    // Prevent unserializing the instance
    public function __wakeup(): void { }
}

/**
 * Convenience function to easily get the PDO connection instance.
 */
function get_db_connection(): ?PDO {
    try {
        return Database::getInstance()->getConnection();
    } catch (Exception $e) {
        return null;
    }
}
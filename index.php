<?php
/**
 * pgadmin/index.php
 * 
 * Main entry point. Handles view routing.
 */

session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/services/Postgres.php';

// Auth check
// Auth check
if (!isset($_SESSION['pgadmin_logged_in']) || $_SESSION['pgadmin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Handle Database Switch
if (isset($_GET['switch_db'])) {
    $_SESSION['pgadmin_db'] = $_GET['switch_db'];
    // Redirect to remove query param and refresh connection
    header("Location: index.php");
    exit;
}

$pdo = get_db_connection();

if ($pdo === null) {
    // Debugging logic for null connection
    echo "<div style='color: red; padding: 20px; border: 1px solid red; background: #fee;'>";
    echo "<h2>Fatal Error: Database Connection Failed</h2>";
    echo "<p>The application could not establish a connection to the database.</p>";
    
    // Check Singleton
    if (class_exists('Database')) {
        try {
            $db = Database::getInstance();
            echo "<p>Database class exists. Instance type: " . gettype($db) . "</p>";
            if ($db) {
                $conn = $db->getConnection();
                echo "<p>getConnection() returned: " . gettype($conn) . "</p>";
                if ($conn === null) {
                    echo "<p><strong>Root Cause:</strong> The Database object exists, but the internal PDO connection is null. This usually means the constructor failed silently or the connection was closed.</p>";
                }
            }
        } catch (Exception $e) {
            echo "<p>Error getting Database instance: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p><strong>Root Cause:</strong> Database class not found.</p>";
    }
    echo "</div>";
    die();
}

$postgres = new Postgres($pdo);
$view = $_GET['view'] ?? 'dashboard';

// Layout wrapper
require __DIR__ . '/views/layout.php';
?>

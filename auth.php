<?php
session_start();
// require_once __DIR__ . '/includes/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?? '127.0.0.1';
    $port = $_POST['port'] ?? '5432';
    $dbname = $_POST['dbname'] ?? 'postgres';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username)) {
        header("Location: login.php?error=Please enter a username");
        exit;
    }

    try {
        $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        $pdo = new PDO($dsn, $username, $password, $options);
        
        // If connection successful, store credentials in namespaced session
        $_SESSION['pgadmin_logged_in'] = true;
        $_SESSION['pgadmin_host'] = $host;
        $_SESSION['pgadmin_port'] = $port;
        $_SESSION['pgadmin_db'] = $dbname;
        $_SESSION['pgadmin_user'] = $username;
        $_SESSION['pgadmin_pass'] = $password;
        
        // Determine role (simplified for now, all valid DB users are treated mainly as admins for this tool)
        // You might want to check for superuser status here if needed
        $_SESSION['pgadmin_user_role'] = 'admin'; 

        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $error = urlencode("Connection failed: " . $e->getMessage());
        header("Location: login.php?error=$error");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}

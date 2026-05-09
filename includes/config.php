<?php
/**
 * config.php
 *
 * Main configuration file for the web portal.
 * Defines application-wide constants for paths, URLs, and other settings.
 *
 * This file should be included at the beginning of all primary scripts.
 * Place this file in: main_app_folder/includes/config.php
 */

// --- Error Reporting (Development vs. Production) ---
// For development:
error_reporting(E_ALL);
ini_set('display_errors', 1);
// For production, you should typically log errors instead of displaying them:
// error_reporting(E_ALL);
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);
// ini_set('error_log', APP_ROOT . '/logs/php_error.log'); // Ensure 'logs' directory exists and is writable

// --- Timezone Setting ---
// Set your default timezone to ensure date/time functions work as expected.
// Example: 'Asia/Kuwait'
date_default_timezone_set('Asia/Kuwait'); // Replace with your server's or application's timezone


// --- Define Application Root Path (Filesystem Path) ---
// This constant provides the absolute path to your main application folder.
if (!defined('APP_ROOT')) {
    // dirname(__DIR__) gets the parent directory of the current file's directory.
    // Since config.php is in 'main_app_folder/includes/', dirname(__DIR__) will be 'main_app_folder/'.
    define('APP_ROOT', dirname(__DIR__));
}

// --- Define Base URL (Web Accessible Path) ---
// This constant provides the base URL for your application, useful for links, redirects, and assets.
if (!defined('BASE_URL')) {
    // Determine protocol (http or https)
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";

    // Determine host
    // Use HTTP_HOST if available, otherwise fallback to SERVER_NAME or a default for CLI.
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';

    // Calculate the path from the server's document root to your application's root directory.
    // This is important if your application is not in the web server's document root directly.
    $script_name = $_SERVER['SCRIPT_NAME'] ?? ''; // Path of the currently executing script
    
    // Assuming APP_ROOT is correctly defined as the filesystem path to your application's main folder.
    // We need to find how APP_ROOT relates to DOCUMENT_ROOT to construct the base path.
    
    $document_root = $_SERVER['DOCUMENT_ROOT'] ?? APP_ROOT; // Fallback if DOCUMENT_ROOT is not set
    
    // Remove document_root from APP_ROOT to get the base path.
    // Ensure consistent directory separators for str_replace.
    $app_path_from_doc_root = str_replace(str_replace('\\', '/', $document_root), '', str_replace('\\', '/', APP_ROOT));

    // Ensure the base path starts with a slash if it's not empty, and remove trailing slashes.
    if (!empty($app_path_from_doc_root) && $app_path_from_doc_root[0] !== '/') {
        $app_path_from_doc_root = '/' . $app_path_from_doc_root;
    }
    $app_path_from_doc_root = rtrim($app_path_from_doc_root, '/');

    define('BASE_URL', $protocol . $host . $app_path_from_doc_root);
}

define('TINYMCE_API_KEY','mu86cijpuzfqsuqyb630r1phdo96slamxxtqcl75nl78o7fh');
define('WEEKEND','Friday');

// --- Define Uploads Directory Path (Server Filesystem Path) ---
// This is where your application will save uploaded files.
if (!defined('UPLOADS_ROOT')) {
    define('UPLOADS_ROOT', APP_ROOT . '/uploads'); // Assumes 'uploads' folder is in 'main_app_folder/'
}

// --- Define Uploads Base URL (Web Accessible Path for Uploaded Files) ---
// This is the URL prefix to access uploaded files via a web browser.
if (!defined('UPLOADS_URL')) {
    define('UPLOADS_URL', BASE_URL . '/uploads');
}

// --- Database Credentials ---
// It's a good practice to keep these in a config file.
// However, your current setup has them in database.php.
// If you decide to centralize them here, uncomment and use these.
// Make sure to remove or adjust them in database.php if you define them here.

/*
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', 'biaedu_webportal');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'biaedu_webportal');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', 'MyWebportal@2025'); // Replace with your actual password
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}
*/

// --- Other Global Settings ---

// Example: Default items per page for pagination
// if (!defined('ITEMS_PER_PAGE')) {
//     define('ITEMS_PER_PAGE', 10);
// }

// Example: Application Name (can be fetched from company_profile table later if needed)
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Institute Management Portal'); // Replace with your application's name
}

// --- Security Settings ---
// Example: Salt for hashing, though it's better to use PHP's password_hash() which handles salts internally.
// if (!defined('PASSWORD_SALT')) {
//     define('PASSWORD_SALT', 'your_very_secret_random_string_here');
// }

// Ensure the uploads directory exists and is writable (optional check here, or handle in upload scripts)
// if (!is_dir(UPLOADS_ROOT)) {
//     mkdir(UPLOADS_ROOT, 0775, true); // Adjust permissions as needed
// }
// if (!is_writable(UPLOADS_ROOT)) {
//     // Log an error or display a warning, as file uploads will fail.
//     error_log("Uploads directory is not writable: " . UPLOADS_ROOT);
//     // die("Configuration Error: Uploads directory is not writable. Please check permissions.");
// }
// --- MyFatoorah Payment Gateway Settings ---
if (!defined('MYFATOORAH_API_KEY')) {
    // Replace with your actual MyFatoorah API Token (Test or Live)
    define('MYFATOORAH_API_KEY', 'rLtt6JWvbUHDDhsZnfpAhpYk4dxYDQkbcPTyGaKp2TYqQgG7FGZ5Th_WD53Oq8Ebz6A53njUoo1w3pjU1D4vs_ZMqFiz_j0urb_BH9Oq9VZoKFoJEDAbRZepGcQanImyYrry7Kt6MnMdgfG5jn4HngWoRdKduNNyP4kzcp3mRv7x00ahkm9LAK7ZRieg7k1PDAnBIOG3EyVSJ5kK4WLMvYr7sCwHbHcu4A5WwelxYK0GMJy37bNAarSJDFQsJ2ZvJjvMDmfWwDVFEVe_5tOomfVNt6bOg9mexbGjMrnHBnKnZR1vQbBtQieDlQepzTZMuQrSuKn-t5XZM7V6fCW7oP-uXGX-sMOajeX65JOf6XVpk29DP6ro8WTAflCDANC193yof8-f5_EYY-3hXhJj7RBXmizDpneEQDSaSz5sFk0sV5qPcARJ9zGG73vuGFyenjPPmtDtXtpx35A-BVcOSBYVIWe9kndG3nclfefjKEuZ3m4jL9Gg1h2JBvmXSMYiZtp9MR5I6pvbvylU_PP5xJFSjVTIz7IQSjcVGO41npnwIxRXNRxFOdIUHn0tjQ-7LwvEcTXyPsHXcMD8WtgBh-wxR8aKX7WPSsT1O8d8reb2aR7K3rkV3K82K_0OgawImEpwSvp9MNKynEAJQS6ZHe_J_l77652xwPNxMRTMASk1ZsJL');
}
if (!defined('MYFATOORAH_IS_TEST_MODE')) {
    define('MYFATOORAH_IS_TEST_MODE', true); // Set to false for Live mode
}
if (!defined('MYFATOORAH_API_BASE_URL')) {
    define('MYFATOORAH_API_BASE_URL', MYFATOORAH_IS_TEST_MODE ? 'https://apitest.myfatoorah.com' : 'https://api.myfatoorah.com');
}

// Define your callback URL. This is where MyFatoorah will send payment status.
// Ensure this path corresponds to an actual script you will create (e.g., payment_callback.php)
if (!defined('MYFATOORAH_CALLBACK_URL')) {
    define('MYFATOORAH_CALLBACK_URL', rtrim(BASE_URL, '/') . '/payment_callback.php');
}
if (!defined('MYFATOORAH_ERROR_URL')) {
    define('MYFATOORAH_ERROR_URL', rtrim(BASE_URL, '/') . '/payment_error.php'); // A page to redirect on error
}

// --- Google Gemini AI Settings ---
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', 'AIzaSyCKJxP6K85DUcOpRHXwxptLdKNAEGfbOZA');
}

// --- OPENAI API Settings ---
if (!defined('OPENAI_API_KEY')) {
    define('OPENAI_API_KEY', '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');
}


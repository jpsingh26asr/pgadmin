<?php
/**
 * pgadmin/api/router.php
 * 
 * Handles all AJAX requests for the pgAdmin module.
 */

session_start();
ini_set('display_errors', 0);
ini_set('log_errors', 1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../services/Postgres.php';

// Force disable display_errors for API responses to prevent invalid JSON
ini_set('display_errors', 0);

header('Content-Type: application/json');

// Auth check
if (!isset($_SESSION['pgadmin_logged_in']) || $_SESSION['pgadmin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$pdo = get_db_connection();
$action = trim($_REQUEST['action'] ?? $_POST['action'] ?? '');

// Debug: Log the action if empty
if (empty($action)) {
    // Try to get from multipart form data
    if (isset($_POST) && count($_POST) > 0) {
        // Action should be in POST
        foreach ($_POST as $key => $value) {
            if ($key === 'action') {
                $action = trim($value);
                break;
            }
        }
    }
}

$postgres = new Postgres($pdo);

try {
    switch ($action) {
        case 'execute_sql':
            $sql = $_POST['sql'] ?? '';
            echo json_encode($postgres->executeSql($sql));
            break;

        case 'get_table_data':
            $schema = $_GET['schema'] ?? 'public';
            $table = $_GET['table'] ?? '';
            $page = (int)($_GET['page'] ?? 1);
            echo json_encode($postgres->getTableData($schema, $table, $page));
            break;

        case 'export':
            $type = $_GET['type'] ?? 'table';
            $schema = $_GET['schema'] ?? 'public';
            $table = $_GET['table'] ?? '';
            $format = $_GET['format'] ?? 'sql';
            $includeData = isset($_GET['include_data']) && $_GET['include_data'] === 'true';
            
            if ($format === 'sql') {
                $content = '';
                $filename = 'export.sql';

                if ($type === 'database') {
                    $content = $postgres->exportDatabaseSql($includeData);
                    $filename = 'database_full_' . date('Y-m-d') . '.sql';
                } elseif ($type === 'schema') {
                    $content = $postgres->exportSchemaSql($schema, $includeData);
                    $filename = 'schema_' . $schema . '_' . date('Y-m-d') . '.sql';
                } else {
                    $content = $postgres->exportTableSql($schema, $table, $includeData);
                    $filename = $table . '_' . date('Y-m-d') . '.sql';
                }

                header('Content-Type: application/sql');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $content;
                exit;
            } elseif ($format === 'csv' && $type === 'table') {
                $content = $postgres->exportTableCsv($schema, $table);
                $filename = $table . '_' . date('Y-m-d') . '.csv';
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $content;
                exit;
            } elseif ($format === 'json' && $type === 'table') {
                $content = $postgres->exportTableJson($schema, $table);
                $filename = $table . '_' . date('Y-m-d') . '.json';
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $content;
                exit;
            } elseif ($format === 'xml' && $type === 'table') {
                $content = $postgres->exportTableXml($schema, $table);
                $filename = $table . '_' . date('Y-m-d') . '.xml';
                header('Content-Type: application/xml');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                echo $content;
                exit;
            } else {
                throw new Exception("Unsupported format or type combination. Note: CSV/JSON/XML only supported for single table export.");
            }
            // Add other formats if needed
            break;

        case 'import':
            if (!isset($_FILES['file'])) {
                throw new Exception("No file uploaded");
            }
            
            $file = $_FILES['file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            
            if ($ext === 'sql') {
                $content = file_get_contents($file['tmp_name']);
                echo json_encode($postgres->importSql($content));
            } elseif ($ext === 'csv') {
                if (empty($table)) throw new Exception("Table name required for CSV import");
                echo json_encode($postgres->importTableCsv($schema, $table, $file['tmp_name']));
            } elseif ($ext === 'json') {
                if (empty($table)) throw new Exception("Table name required for JSON import");
                $content = file_get_contents($file['tmp_name']);
                echo json_encode($postgres->importTableJson($schema, $table, $content));
            } else {
                throw new Exception("Unsupported file extension: $ext");
            }
            break;

        case 'insert_row':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $data = json_decode($_POST['data'] ?? '[]', true);
            echo json_encode($postgres->insertRow($schema, $table, $data));
            break;

        case 'update_row':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $data = json_decode($_POST['data'] ?? '[]', true);
            $pk = json_decode($_POST['pk'] ?? '[]', true);
            echo json_encode($postgres->updateRow($schema, $table, $data, $pk));
            break;

        case 'delete_row':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $pk = json_decode($_POST['pk'] ?? '[]', true);
            echo json_encode($postgres->deleteRow($schema, $table, $pk));
            break;

        case 'add_column':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $column = $_POST['column'] ?? '';
            $type = $_POST['type'] ?? 'VARCHAR(255)';
            echo json_encode($postgres->addColumn($schema, $table, $column, $type));
            break;

        case 'drop_column':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $column = $_POST['column'] ?? '';
            echo json_encode($postgres->dropColumn($schema, $table, $column));
            break;

        case 'drop_schema':
            $schema = $_POST['schema'] ?? '';
            $cascade = isset($_POST['cascade']) && $_POST['cascade'] === 'true';
            echo json_encode($postgres->dropSchema($schema, $cascade));
            break;

        case 'drop_table':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $cascade = isset($_POST['cascade']) && $_POST['cascade'] === 'true';
            echo json_encode($postgres->dropTable($schema, $table, $cascade));
            break;

        case 'change_password':
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $userId = $_SESSION['user_id'];
            
            $stmt = $pdo->prepare("SELECT password FROM pgadmin_users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($current, $user['password'])) {
                throw new Exception("Incorrect current password");
            }
            
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE pgadmin_users SET password = ? WHERE id = ?");
            $update->execute([$newHash, $userId]);
            
            echo json_encode(['success' => true]);
            break;

        // --- Database Management ---
        case 'create_database':
            $name = $_POST['name'] ?? '';
            $owner = $_POST['owner'] ?? 'postgres';
            $encoding = $_POST['encoding'] ?? 'UTF8';
            echo json_encode($postgres->createDatabase($name, $owner, $encoding));
            break;

        case 'drop_database':
            $name = $_POST['name'] ?? '';
            echo json_encode($postgres->dropDatabase($name));
            break;
            
        case 'get_databases_list':
            echo json_encode($postgres->getDatabasesWithStats());
            break;

        case 'alter_database_owner':
            $database = $_POST['database'] ?? '';
            $owner = $_POST['owner'] ?? '';
            echo json_encode($postgres->alterDatabaseOwner($database, $owner));
            break;

        // --- User Management ---
        case 'get_users':
            echo json_encode($postgres->getUsers());
            break;

        case 'create_user':
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? '';
            $options = json_decode($_POST['options'] ?? '[]', true);
            echo json_encode($postgres->createUser($username, $password, $options));
            break;

        case 'update_user':
            $username = $_POST['username'] ?? '';
            $password = $_POST['password'] ?? null;
            if ($password === '') $password = null; // Don't update if empty
            $options = json_decode($_POST['options'] ?? '[]', true);
            echo json_encode($postgres->alterUser($username, $password, $options));
            break;

        case 'delete_user':
            $username = $_POST['username'] ?? '';
            echo json_encode($postgres->deleteUser($username));
            break;

        case 'grant_privileges':
            $username = $_POST['username'] ?? '';
            $database = $_POST['database'] ?? '';
            $privileges = $_POST['privileges'] ?? 'ALL';
            echo json_encode($postgres->grantPrivileges($username, $database, $privileges));
            break;

        case 'grant_all_privileges':
            $username = $_POST['username'] ?? '';
            $database = $_POST['database'] ?? '';
            $schema = $_POST['schema'] ?? 'public';
            $includeFuture = isset($_POST['include_future']) && $_POST['include_future'] === 'true';
            
            echo json_encode($postgres->grantAllPrivileges($username, $database, $schema, $includeFuture));
            break;

        case 'create_table':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $columns = json_decode($_POST['columns'] ?? '[]', true);
            $pks = json_decode($_POST['pks'] ?? '[]', true);
            echo json_encode($postgres->createTable($schema, $table, $columns, $pks));
            break;

        case 'alter_column':
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $column = $_POST['column'] ?? '';
            $newName = $_POST['new_name'] ?? $column;
            $type = $_POST['type'] ?? 'TEXT';
            $nullable = $_POST['is_nullable'] ?? 'YES'; // YES or NO
            $default = $_POST['default'] ?? null;
            
            echo json_encode($postgres->alterColumn($schema, $table, $column, $newName, $type, $nullable, $default));
            break;

        case 'hash_string':
            $string = $_POST['string'] ?? '';
            $algo = $_POST['algo'] ?? 'bcrypt';
            
            $hash = '';
            if ($algo === 'bcrypt') {
                $hash = password_hash($string, PASSWORD_DEFAULT);
            } elseif ($algo === 'md5') {
                $hash = md5($string);
            } elseif ($algo === 'sha256') {
                $hash = hash('sha256', $string);
            } else {
                echo json_encode(['success' => false, 'error' => 'Unknown algorithm']);
                exit;
            }
            
            echo json_encode(['success' => true, 'hash' => $hash]);
            break;

        case 'export_pgdump':
            $scope = $_POST['scope'] ?? 'database';
            $schema = $_POST['schema'] ?? 'public';
            $table = $_POST['table'] ?? '';
            $includeData = isset($_POST['include_data']) && $_POST['include_data'] === '1';
            
            $result = $postgres->exportWithPgDump(
                $scope === 'database' ? '' : $schema,
                $scope === 'table' ? $table : '',
                $includeData
            );
            
            if ($result['success']) {
                // Return as JSON with encoded data for JavaScript to download
                echo json_encode([
                    'success' => true,
                    'data' => $result['data'],
                    'filename' => match($scope) {
                        'database' => 'database_full_' . date('Y-m-d_His') . '.sql',
                        'schema' => 'schema_' . $schema . '_' . date('Y-m-d_His') . '.sql',
                        'table' => $table . '_' . date('Y-m-d_His') . '.sql',
                        default => 'export_' . date('Y-m-d_His') . '.sql'
                    }
                ]);
            } else {
                http_response_code(400);
                echo json_encode($result);
            }
            break;

        case 'import_psql':
            $sqlContent = '';
            
            // Get SQL from file if uploaded
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $sqlContent = file_get_contents($_FILES['file']['tmp_name']);
            } elseif (isset($_POST['sql_text']) && !empty($_POST['sql_text'])) {
                // Or get SQL from text input
                $sqlContent = $_POST['sql_text'];
            } else {
                echo json_encode(['success' => false, 'error' => 'No SQL file or text provided']);
                exit;
            }
            
            if (empty($sqlContent)) {
                echo json_encode(['success' => false, 'error' => 'SQL content is empty']);
                exit;
            }
            
            $result = $postgres->importWithPsql($sqlContent);
            echo json_encode($result);
            break;

        default:
            throw new Exception("Invalid action: $action");

    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}


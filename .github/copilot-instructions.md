# pgAdmin Workspace Instructions

A lightweight PHP-based PostgreSQL administration panel with a phpMyAdmin-like interface.

## Code Style

- **PHP Version**: **8.x+** (strict types, typed properties, return type declarations)
- **Type Hints**: All methods use strict parameter and return type declarations for PHP 8.x compatibility
- **Namespacing**: Not currently used; classes are in global scope (e.g., `Postgres`, `Database`).
- **PDO Usage**: Always use parameterized queries with prepared statements to prevent SQL injection.
  - Good: `$stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?"); $stmt->execute([$id]);`
  - Reference: [services/Postgres.php](services/Postgres.php) for SQL patterns
- **Error Handling**: Use try-catch for database operations; render user-friendly error messages.
- **Indentation**: 4 spaces (observed in existing files)

## Architecture

Three-layer structure:
- **Entry Points** ([index.php](index.php), [login.php](login.php), [api/router.php](api/router.php)): Route requests and handle authentication
- **Services Layer** ([services/Postgres.php](services/Postgres.php)): Core database operations (CRUD, export/import, SQL execution)
- **Views** ([views/](views/)): HTML templates (dashboard, databases, console, users, tools, etc.)

**Database Connection**: Uses **session-based credentials only** from the login page. After login, credentials are stored in `$_SESSION['pgadmin_*']` variables and retrieved via [get_db_connection()](includes/database.php) using the `Database` singleton pattern. 
- **No permanent connection config**: Server, database, username, and password are provided at login time
- **Multi-server support**: Users can login to different PostgreSQL servers by entering connection details on the login form
- **Session-based only**: Credentials are not stored permanently and are cleared on logout
- Credentials are retrieved from session: `$_SESSION['pgadmin_host']`, `$_SESSION['pgadmin_port']`, `$_SESSION['pgadmin_db']`, `$_SESSION['pgadmin_user']`, `$_SESSION['pgadmin_pass']`

**Request Routing**: [index.php](index.php) handles view routing via `$_GET['view']` parameter. AJAX calls route through [api/router.php](api/router.php) using `$_REQUEST['action']`.

**Sorting & Pagination**: Pagination across pages now persists sort order and search criteria via URL parameters in [browser.php](views/browser.php).

## Build and Test

### Requirements
- **PHP**: 8.x+ with strict types and `pdo_pgsql` extension enabled
- **PostgreSQL**: 15+ (full compatibility with modern SQL features)
- **pg_dump & psql**: Command-line tools must be available on server for advanced export/import

### Setup
1. Ensure PHP 8.x with `pdo_pgsql` extension enabled
2. PostgreSQL 15+ running on your system
3. Place project in XAMPP `htdocs` or web server root
4. Access via `http://localhost/pgadmin` and log in with PostgreSQL credentials

### Local Development
- Development mode enabled by default in [includes/config.php](includes/config.php) (display_errors = 1)
- Set timezone in config: `date_default_timezone_set('Asia/Kuwait')`
- API responses force `display_errors = 0` to maintain valid JSON output ([api/router.php](api/router.php))
- Type hints enabled for strict mode validation

### No build/test framework currently implemented
- Manually test views by navigating to: `http://localhost/pgadmin?view=dashboard|console|databases|users|browser|tools`
- Test API endpoints via browser console or curl

## Project Conventions

- **Session-Based Credentials**: All connection details (host, port, database, username, password) come from the login form. No hardcoded connection configuration.
- **Dynamic Server Support**: Users can connect to different PostgreSQL servers/databases by providing credentials on login
- **Multiple Users**: Different users can login with different credentials simultaneously (each uses their own session)
- **Session Variables**: All auth state stored in `$_SESSION['pgadmin_*']` variables:
  - `pgadmin_logged_in`: Boolean flag for authentication check
  - `pgadmin_host`, `pgadmin_port`, `pgadmin_db`: Server connection details
  - `pgadmin_user`, `pgadmin_pass`: Authentication credentials
  - `pgadmin_user_role`: User role (admin, readonly, etc.)
- **Database Switch**: Supported via `?switch_db=<dbname>` query parameter with automatic reconnection
- **Pagination**: Server-side via [getTableData()](services/Postgres.php) with configurable page size; sort/search persists across pages
- **Exports**: Support SQL, CSV, JSON, XML formats via standard methods; also support native pg_dump via [exportWithPgDump()](services/Postgres.php)
- **SQL Execution**: User queries executed via [executeSql()](services/Postgres.php) with result formatting
- **Two-level Admin**: Setup users in [setup_users.php](setup_users.php); password reset via [reset_admin_password.php](reset_admin_password.php)
- **Advanced Import/Export**: 
  - Use pg_dump for high-performance database/schema exports
  - Use psql for high-performance imports with transaction control
  - Located in Tools view with dedicated UI sections

## Integration Points

- **AJAX → API Router**: All dynamic operations use fetch() to [api/router.php?action=<action>](api/router.php)
  - `export_pgdump`: Export using native pg_dump (action added in tools section)
  - `import_psql`: Import using native psql (action added in tools section)
- **Views → Services**: Each view requires `$postgres` object (Postgres service instance) injected via [layout.php](views/layout.php)
- **Authentication**: [auth.php](auth.php) validates credentials against PostgreSQL directly; [logout.php](logout.php) destroys session
- **Database Class**: Singleton pattern in [includes/database.php](includes/database.php); credentials from session, not config
- **Tools Integration**: [tools.php](views/tools.php) provides standard and advanced export/import options

## Recent Enhancements (2026)

### 1. Sorting Persistence Across Pages
- Fixed pagination links to include sort column, order direction, and search parameters
- Users can now navigate pages while maintaining applied sorting on any column
- Affected: [views/browser.php](views/browser.php#L147)

### 2. PHP 8.x Upgrade
- Updated all classes with strict typed properties and return type declarations
- Added parameter type hints to all public methods
- Database class now uses typed properties: `private PDO $conn;`, `private string $username;`, etc.
- All service methods return explicit types: `array`, `string`, `bool`, etc.
- Replaced compatibility checks with nullable types: `string|null`
- Affected: [services/Postgres.php](services/Postgres.php), [includes/database.php](includes/database.php), [api/router.php](api/router.php)

### 3. Advanced Export/Import with pg_dump & psql
- **pg_dump Export** ([Postgres::exportWithPgDump()](services/Postgres.php)): 
  - Native PostgreSQL export tool for better performance on large databases
  - Supports database-wide, schema, or table-level exports
  - Options to include/exclude data
  - UI in Tools section with scope selection
  
- **psql Import** ([Postgres::importWithPsql()](services/Postgres.php)):
  - Native PostgreSQL import tool with transaction control
  - Supports file upload or direct SQL text input
  - "Stop on first error" option for safer batch operations
  - UI in Tools section with dual input methods

- Router Actions: [api/router.php](api/router.php)
  - `export_pgdump`: Server-side execution of pg_dump with credential passing
  - `import_psql`: Server-side execution of psql with SQL streaming

## Security

⚠️ **Critical**: This tool has powerful admin-level database access.

- **Credential Storage**: PostgreSQL credentials stored in session only (not disk). Transmitted via HTTPS in production.
- **SQL Injection Prevention**: All queries use PDO prepared statements. Never concatenate user input into SQL.
  - Reference [services/Postgres.php](services/Postgres.php) lines showing `?` placeholders with bound parameters
- **Command Execution**: pg_dump and psql use proper escaping via `escapeshellarg()` to prevent injection
- **Auth Checks**: Required at entry of [index.php](index.php#L14) and [api/router.php](api/router.php#L20) — deny with 403 if not logged in
- **Access Control**: Protect application directory via `.htaccess` (HTTP Basic Auth) or restrict to VPN/Intranet only
- **Password Security**: Never commit database credentials; use environment variables or external config in production
- **HTTPS Only**: Enforce HTTPS to prevent credential interception over network
- **Process Security**: Long-running pg_dump/psql processes are properly closed; no zombie processes



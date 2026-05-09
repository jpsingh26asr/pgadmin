# pgAdmin - Custom PostgreSQL Administration Tool

A lightweight, secure, and modular PHP-based administration panel for PostgreSQL databases. Designed to offer a familiar "phpMyAdmin-like" interface for managing PostgreSQL environments.

## Features

- **Schema Browser:** Navigate through databases, schemas, tables, views, and sequences.
- **Table Management:** Create, rename, and drop tables. Manage columns (add, drop, edit types).
- **Data Viewer:** Browse table data with server-side pagination, sorting, and filtering.
- **Data Querying:** Execute raw SQL queries with a built-in console.
- **Data Manipulation:** Insert, update, and delete rows with a user-friendly interface.
- **Import/Export:**
  - Export tables/schemas to SQL, CSV, JSON, and XML.
  - Import data from CSV and JSON files.
- **Security:** Uses parameterized queries (PDO) to prevent SQL injection.

## Requirements

- **PHP**: 7.4 or higher.
- **Extensions**: `pdo_pgsql` enabled in `php.ini`.
- **Database**: PostgreSQL 9.6+.

## Installation

1. **Download**: Clone this repository or download the source to your web server's document root (e.g., `htdocs` or `/var/www/html`).
2. **Access**: Open your browser and navigate to the project folder (e.g., `http://localhost/pgadmin`).
3. **Login**: Use your existing **PostgreSQL Database Credentials** (Host, Port, Database, Username, Password) to log in.

> **Note**: This tool connects directly to your PostgreSQL server. No additional user setup is required within the tool itself.

## Configuration

Core configuration files are located in `includes/`:

- `includes/config.php`: General application settings (Timezone, Base URL, Error Reporting).
- `includes/database.php`: Database connection helper (uses session credentials by default).

## Security Warning

This tool provides powerful administrative access to your database.
- **Restrict Access**: Ensure this directory is password-protected (e.g., `.htaccess`) or accessible only via VPN/Intranet.
- **HTTPS**: Always use HTTPS to prevent sending database credentials in plain text.
- **Production Use**: Exercise caution when using this tool in production environments.

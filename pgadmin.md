Here’s a detailed, ready-to-use prompt you can copy-paste into ChatGPT (or any AI) and then just fill in your own project details (stack, folder names, etc.):

---

**Prompt:**

You are a senior full-stack developer and PostgreSQL expert.
I want you to help me design and generate a *phpMyAdmin-like* web utility for **PostgreSQL** inside my existing project.

---

### 1. Context of my project

* Tech stack:

  * Backend: `[e.g., PHP (Laravel) / Node.js (Express) / Python (Django/FastAPI) / etc.]`
  * Frontend: `[e.g., plain HTML/JS, Bootstrap, Vue, React, etc.]`
* Current project structure:

  * Main entry point (backend): `[e.g., index.php, app.js, main.py]`
  * Existing authentication system: `[describe briefly: session-based login, JWT, etc.]`
* Database:

  * DBMS: **PostgreSQL**
  * Connection: `[DSN / connection method, e.g., PDO in PHP or pg library in Node]`
  * Environment variables for DB access: `[e.g., DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS]`

Please make sure your solution *fits naturally* into this existing structure (routes, controllers, view templates/components, etc.).

---

### 2. Overall goal of the utility

Create a secure, modular, internal **PostgreSQL admin panel** (like a simplified phpMyAdmin) with:

1. **Schema browser & metadata**

   * List databases (if relevant) and schemas.
   * List tables, views, materialized views, sequences, indexes per schema.
   * Use PostgreSQL system catalogs (`pg_catalog`, `information_schema`) to fetch:

     * Columns, data types, defaults, nullability.
     * Primary keys, foreign keys, unique constraints, check constraints.
     * Indexes and their columns.
   * Ability to switch schema and table easily via sidebar.

2. **Table data viewer**

   * Paginated table data view (server-side pagination).
   * Sortable columns.
   * Simple filtering and searching (WHERE conditions) safely.
   * Optional limit/offset controls and row count info.
   * Ability to toggle between:

     * “Data view”
     * “Structure view”
     * “Relations (ER) view” for the selected table.

3. **Table structure management**

   * Show full table definition:

     * Columns, types, default values, constraints, indexes.
   * Allow safe structural changes:

     * Add column (with type, default, nullability).
     * Modify column (rename, type change, default change).
     * Drop column (with confirmation).
     * Rename table.
   * Generate and show the **exact SQL** that will run before executing (user can review).

4. **Data editing (CRUD)**

   * Insert new rows via a form (one row at a time).
   * Edit existing rows inline or via an edit form (identified by primary key).
   * Delete rows with confirmation.
   * All operations should use parameterized queries / prepared statements.
   * Support transactions for multi-row operations.

5. **Table relationships / ER-style view**

   * For a selected table:

     * Show incoming and outgoing foreign keys.
     * Display a simple diagram or list of related tables (parents / children).
   * Optionally render a small ER diagram (even textual / tabular is fine) showing:

     * Table → referenced tables.
     * Table ← referencing tables.

6. **SQL query console**

   * A page where admins can write **custom SQL** queries.
   * Safety requirements:

     * Warn and require additional confirmation for `DROP`, `TRUNCATE`, `ALTER`, `DELETE` without WHERE, etc.
     * Allow toggling between read-only mode and full admin mode.
   * Features:

     * Syntax highlighting (if using a modern frontend).
     * Option to run queries in a transaction and rollback if needed.
     * Display result grid for SELECT queries with pagination.
     * Show execution errors clearly.
     * Optionally show `EXPLAIN`/`EXPLAIN ANALYZE` for SELECT queries.

7. **Import / Export**

   * **Export:**

     * Export a single table as:

       * SQL (CREATE TABLE + INSERT statements).
       * CSV.
       * Optional JSON.
     * Optionally export an entire schema or database using:

       * Native PostgreSQL utilities concepts (`pg_dump`) but implemented via application code where direct shell access is not possible.
     * For large data, use streaming / chunking to avoid memory issues.
   * **Import:**

     * Import CSV into:

       * Existing table (mapping columns).
       * Option to create a new table from CSV headers.
     * Use PostgreSQL features like `COPY` or batched INSERTs where appropriate.
     * Validate columns, data types, and show preview before final import.
     * Log imports (who imported, when, into which table, row counts).

8. **Database-level backup options (if feasible)**

   * UI actions to:

     * Trigger backup of a single schema or entire database to a dump file.
     * Download backup file.
   * If direct integration with `pg_dump` is not feasible inside the app, then:

     * Provide SQL-only export for all tables in the selected schema.
   * Show progress or at least a status message for long-running operations.

9. **Search & utilities**

   * Global search:

     * Search table names, column names across schemas.
     * Search in **data** for a specific value across selected tables.
   * Metadata inspection:

     * Show table size, index size, row estimates, last vacuum / analyze timestamps if possible (`pg_stat_user_tables`, `pg_class`, etc.).
   * Index suggestions:

     * Simple heuristic: when user runs expensive queries, suggest possible indexes based on WHERE and JOIN conditions (basic level).

---

### 3. Security & access control

This module must be **restricted to authenticated admin users** only.

* Integrate with my existing authentication system:

  * Only users with a specific role/permission (e.g., `is_db_admin`) can access.
* Security requirements:

  * Use parameterized queries everywhere.
  * Prevent SQL injection in filters/search.
  * Never expose DB password or connection string on frontend.
  * Option to set **read-only mode** (no schema or data modifications).
  * Log all destructive operations (ALTER, DROP, TRUNCATE, mass DELETE) with:

    * User ID
    * Timestamp
    * Operation type & target
    * SQL statement (or a safe summary)

Also mention any **best practices or warnings** (e.g., avoid exposing this in a public environment, recommend IP whitelisting, etc.).

---

### 4. Architecture & code requirements

I want you to:

1. **Propose the architecture first**, then generate code:

   * List backend routes/endpoints (e.g., `/db/schemas`, `/db/tables`, `/db/table/:name/data`, `/db/sql`, `/db/import`, `/db/export`, etc.).
   * List frontend components/pages (e.g., `SchemaSidebar`, `TableDataView`, `TableStructureView`, `SqlConsole`, `ImportExportModal`, etc.).
   * Show how you will organize code modules (services, controllers, helpers, UI components).

2. **Explain how you will query PostgreSQL system catalogs**, including:

   * Examples of queries against `information_schema.columns`, `pg_constraint`, `pg_index`, `pg_class`, `pg_namespace`, etc., to get:

     * Columns & types
     * Constraints
     * Indexes
     * Relations (FKs).

3. **Generate actual code** for:

   * Backend:

     * Database service for PostgreSQL (connection handling, query execution, transactions).
     * Routes/controllers for each feature (schema list, table list, structure, data, import/export, SQL console).
     * Utilities for building safe dynamic WHERE/ORDER BY clauses.
     * A simple logging mechanism for admin actions.
   * Frontend:

     * Pages and components for:

       * Schema & table navigation.
       * Data grid with pagination, sorting, filtering.
       * Table structure view and edit UI.
       * Relations/ER view (can be simple, but structured).
       * SQL console UI.
       * Import/export modals.
     * Proper error handling and loading states.

4. **Handle large tables and performance:**

   * Use server-side pagination and limit/offset or keyset pagination.
   * Make sure export/import operations are efficient and do not load everything into memory at once.

5. **Make the code easily pluggable** into my project:

   * Put backend code in `[e.g., /admin/db/ or /modules/db_admin/]`.
   * Place frontend components in `[e.g., /resources/views/db_admin or /src/components/db_admin/]`.
   * Provide any necessary config flags (e.g., `ENABLE_DB_ADMIN_MODULE`, `DB_ADMIN_READ_ONLY`) and how to set them.

---

### 5. Step-by-step workflow

Please follow this workflow in your answer:

1. Ask me only **minimal essential questions** about my stack and file structure if something is absolutely required.
2. Propose the **high-level architecture and feature breakdown** based on the requirements above.
3. Then, generate the **backend code** first (organized, modular).
4. Next, generate the **frontend code/UI** for the main screens and components.
5. Finally, give me:

   * A short **setup guide** (where to place files, any migrations, how to register routes).
   * A summary of **security precautions** and **how to enable/disable** this module per environment (development vs production).

Make the answer detailed and practical, with ready-to-use code snippets that I can paste into my project and run with minimal changes.

---

You can now produce the full plan and code starting from step 2.

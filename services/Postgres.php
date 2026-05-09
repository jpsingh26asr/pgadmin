<?php
/**
 * pgadmin/services/Postgres.php
 * 
 * Core service for PostgreSQL operations.
 * Handles metadata, data retrieval, SQL execution, and export/import.
 * PHP 8.x compatible with type hints and strict typing
 */

class Postgres {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Get database statistics
     */
    public function getStats(): array {
        $stats = [
            'schemas' => 0,
            'tables' => 0,
            'views' => 0,
            'size' => 'Unknown'
        ];

        try {
            // Count schemas (excluding system ones for user count, but we show all)
            $stmt = $this->pdo->query("SELECT count(*) FROM information_schema.schemata");
            $stats['schemas'] = $stmt->fetchColumn();

            // Count tables
            $stmt = $this->pdo->query("SELECT count(*) FROM information_schema.tables WHERE table_type = 'BASE TABLE'");
            $stats['tables'] = $stmt->fetchColumn();

            // Count views
            $stmt = $this->pdo->query("SELECT count(*) FROM information_schema.views");
            $stats['views'] = $stmt->fetchColumn();

            // DB Size
            $stmt = $this->pdo->query("SELECT pg_size_pretty(pg_database_size(current_database()))");
            $stats['size'] = $stmt->fetchColumn();
        } catch (Exception $e) {
            // Ignore errors for stats
        }

        return $stats;
    }

    /**
     * Get all schemas
     */
    public function getDatabases(): array {
        $stmt = $this->pdo->prepare("SELECT datname FROM pg_database WHERE datallowconn = true ORDER BY datname");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get all databases with stats (owner, encoding, size)
     */
    public function getDatabasesWithStats(): array {
        $stmt = $this->pdo->query("
            SELECT 
                d.datname as name, 
                pg_catalog.pg_get_userbyid(d.datdba) as owner, 
                pg_encoding_to_char(d.encoding) as encoding, 
                pg_size_pretty(pg_database_size(d.datname)) as size 
            FROM pg_database d 
            WHERE datallowconn = true 
            ORDER BY d.datname
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Alter database owner
     */
    public function alterDatabaseOwner(string $database, string $newOwner): array {
        try {
            // Validate inputs to prevent injection
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
                throw new Exception("Invalid database name");
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $newOwner)) {
                throw new Exception("Invalid username");
            }

            // Check if current user is superuser or owner? DB handles permission checks.
            $sql = "ALTER DATABASE \"$database\" OWNER TO \"$newOwner\"";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getSchemas(): array {
        $stmt = $this->pdo->query("
            SELECT schema_name 
            FROM information_schema.schemata 
            ORDER BY schema_name
        ");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get tables in a schema
     */
    public function getTables(string $schema): array {
        $stmt = $this->pdo->prepare("
            SELECT table_name 
            FROM information_schema.tables 
            WHERE table_schema = ? 
            AND table_type = 'BASE TABLE'
            ORDER BY table_name
        ");
        $stmt->execute([$schema]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get unique custom types (ENUMs) in a schema
     */
    public function getTypes(string $schema): array {
        $stmt = $this->pdo->prepare("
            SELECT t.typname, string_agg(e.enumlabel, '|' ORDER BY e.enumsortorder) as values
            FROM pg_type t
            JOIN pg_enum e ON t.oid = e.enumtypid
            JOIN pg_catalog.pg_namespace n ON n.oid = t.typnamespace
            WHERE n.nspname = ?
            GROUP BY t.typname
        ");
        $stmt->execute([$schema]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get table columns
     */
    public function getColumns(string $schema, string $table): array {
        $stmt = $this->pdo->prepare("
            SELECT column_name, data_type, udt_name, is_nullable, column_default
            FROM information_schema.columns 
            WHERE table_schema = ? AND table_name = ?
            ORDER BY ordinal_position
        ");
        $stmt->execute([$schema, $table]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get table data with pagination, search, and sorting
     */
    public function getTableData(string $schema, string $table, int $page = 1, int $limit = 25, string $search = '', string $sort = '', string $order = 'ASC'): array {
        $offset = ($page - 1) * $limit;
        
        // Build Search Clause
        $whereSql = "";
        $params = [];
        
        if (!empty($search)) {
            // Get columns to search across text representations
            $cols = $this->getColumns($schema, $table);
            $conditions = [];
            foreach ($cols as $col) {
                // Cast to text for searching
                $conditions[] = "\"{$col['column_name']}\"::text ILIKE ?";
                $params[] = "%$search%";
            }
            if (!empty($conditions)) {
                $whereSql = "WHERE (" . implode(' OR ', $conditions) . ")";
            }
        }
        
        // Build Sort Clause
        $orderSql = "";
        if (!empty($sort)) {
            // Validate sort column (basic regex)
            if (preg_match('/^[a-zA-Z0-9_]+$/', $sort)) {
                $direction = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
                $orderSql = "ORDER BY \"$sort\" $direction";
            }
        } else {
            // Default sort (optional, maybe primary key?)
            // For now, let DB decide or keep default
        }

        // Count total
        // Note: count must respect the search query!
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM \"$schema\".\"$table\" $whereSql");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Get data
        $sql = "SELECT * FROM \"$schema\".\"$table\" $whereSql $orderSql LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => (int)ceil($total / $limit)
        ];
    }

    /**
     * Execute raw SQL (supports multiple statements via manual splitting)
     */
    public function executeSql(string $sql): array {
        $queries = $this->splitSql($sql);
        $results = [];
        
        foreach ($queries as $query) {
            $result = [];
            try {
                $stmt = $this->pdo->prepare($query);
                $stmt->execute();
                
                // Check if it's a SELECT statement (returns columns)
                if ($stmt->columnCount() > 0) {
                    $result['type'] = 'select';
                    $result['rows'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $result['count'] = count($result['rows']);
                } else {
                    $result['type'] = 'command';
                    $result['affected'] = $stmt->rowCount();
                }
            } catch (Exception $e) {
                $result['type'] = 'error';
                $result['error'] = $e->getMessage();
                $results[] = $result;
                // Stop execution on first error
                break;
            }
            
            $results[] = $result;
        }

        // Always return success=true because we return the results array (which may contain errors)
        // This matches the frontend expectation where it iterates over results.
        return [
            'success' => true,
            'results' => $results
        ];
    }

    /**
     * Helper to Split SQL statements by semicolon, ignoring those in quotes/comments.
     */
    private function splitSql(string $sql): array {
        $queries = [];
        $strlen = strlen($sql);
        $query = '';
        
        $inString = false;
        $quoteChar = '';
        $inComment = false;
        $commentType = ''; // '--' or '/*'
        
        for ($i = 0; $i < $strlen; $i++) {
            $char = $sql[$i];
            $nextChar = ($i + 1 < $strlen) ? $sql[$i + 1] : '';
            
            // Handle comments
            if (!$inString && !$inComment) {
                if ($char === '-' && $nextChar === '-') {
                    $inComment = true;
                    $commentType = '--';
                    $query .= $char . $nextChar;
                    $i++;
                    continue;
                }
                if ($char === '/' && $nextChar === '*') {
                    $inComment = true;
                    $commentType = '/*';
                    $query .= $char . $nextChar;
                    $i++;
                    continue;
                }
            } elseif ($inComment) {
                $query .= $char;
                if ($commentType === '--' && $char === "\n") {
                    $inComment = false;
                } elseif ($commentType === '/*' && $char === '*' && $nextChar === '/') {
                    $inComment = false;
                    $query .= $nextChar;
                    $i++;
                }
                continue;
            }
            
            // Handle quotes
            if (!$inComment) {
                if (!$inString && ($char === "'" || $char === '"')) {
                    $inString = true;
                    $quoteChar = $char;
                } elseif ($inString && $char === $quoteChar) {
                    // Check for escaped quote (e.g. 'Tom''s')
                    if ($nextChar === $quoteChar) {
                        $query .= $char . $nextChar;
                        $i++;
                        continue;
                    }
                    $inString = false;
                }
            }
            
            // Handle split
            if (!$inString && !$inComment && $char === ';') {
                if (trim($query) !== '') {
                    $queries[] = trim($query);
                }
                $query = '';
            } else {
                $query .= $char;
            }
        }
        
        if (trim($query) !== '') {
            $queries[] = trim($query);
        }
        
        return $queries;
    }

    /**
     * Get sequences in a schema
     */
    public function getSequences(string $schema): array {
        $stmt = $this->pdo->prepare("
            SELECT sequence_name 
            FROM information_schema.sequences 
            WHERE sequence_schema = ?
        ");
        $stmt->execute([$schema]);
        $sequences = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $result = [];
        foreach ($sequences as $seq) {
            // Get current value detailed info
            // Note: information_schema doesn't have last_value easily for all perms, 
            // but we can query the sequence directly if we own it.
            try {
                $s = $this->pdo->query("SELECT * FROM \"$schema\".\"$seq\"");
                $info = $s->fetch(PDO::FETCH_ASSOC);
                $result[] = [
                    'name' => $seq,
                    'last_value' => $info['last_value'],
                    'is_called' => $info['is_called'] // true if nextval was called, false if not (so next will be start)
                ];
            } catch (Exception $e) {
                // Warning: might fail if permissions are bad, just skip or log
                continue;
            }
        }
        return $result;
    }

    /**
     * Export sequences
     */
    public function exportSequencesSql(string $schema): string {
        $sql = "";
        $seqs = $this->getSequences($schema);
        
        foreach ($seqs as $seq) {
            $name = $seq['name'];
            $sql .= "CREATE SEQUENCE IF NOT EXISTS \"$schema\".\"$name\";\n";
            
            // Restore value
            // setval('sequence_name', value, is_called)
            $val = $seq['last_value'];
            $isCalled = $seq['is_called'] ? 'true' : 'false';
            $sql .= "SELECT setval('\"$schema\".\"$name\"', $val, $isCalled);\n\n";
        }
        return $sql;
    }

    /**
     * Export custom types (Enums)
     */
    public function exportTypesSql(string $schema): string {
        $sql = "";
        $types = $this->getTypes($schema);
        foreach ($types as $type) {
            $name = $type['typname'];
            $values = explode('|', $type['values']);
            $valStr = implode(", ", array_map(function($v) { return "'" . addslashes($v) . "'"; }, $values));
            
            $sql .= "DO $$ BEGIN\n";
            $sql .= "    CREATE TYPE \"$schema\".\"$name\" AS ENUM ($valStr);\n";
            $sql .= "EXCEPTION\n";
            $sql .= "    WHEN duplicate_object THEN null;\n";
            $sql .= "END $$;\n\n";
        }
        return $sql;
    }

    /**
     * Export table as SQL
     */
    public function exportTableSql(string $schema, string $table, bool $includeData = true): string {
        $sql = "-- Export: $schema.$table\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        // Structure
        $sql .= "DROP TABLE IF EXISTS \"$schema\".\"$table\";\n";
        $sql .= "CREATE TABLE \"$schema\".\"$table\" (\n";
        $cols = $this->getColumns($schema, $table);
        $colDefs = [];
        foreach ($cols as $col) {
            // Fix for USER-DEFINED types (like Enums)
            $type = $col['data_type'];
            if ($type === 'USER-DEFINED' || $type === 'ARRAY') {
                $type = $col['udt_name'];
            }
            
            if ($col['data_type'] === 'USER-DEFINED') {
                 $def = "  \"{$col['column_name']}\" \"$schema\".\"$type\"";
            } else {
                 $def = "  \"{$col['column_name']}\" $type";
            }
            
            if ($col['is_nullable'] === 'NO') $def .= " NOT NULL";
            if ($col['column_default']) $def .= " DEFAULT {$col['column_default']}";
            $colDefs[] = $def;
        }
        $sql .= implode(",\n", $colDefs);
        $sql .= "\n);\n\n";

        // Data
        if ($includeData) {
            $stmt = $this->pdo->prepare("SELECT * FROM \"$schema\".\"$table\"");
            $stmt->execute();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $cols = array_keys($row);
                $vals = array_map(function($v) {
                    return $v === null ? 'NULL' : $this->pdo->quote($v);
                }, array_values($row));
                
                $sql .= "INSERT INTO \"$schema\".\"$table\" (\"" . implode('", "', $cols) . "\") VALUES (" . implode(', ', $vals) . ");\n";
            }
        }
        
        // Re-sync sequence if this table uses it?
        // Actually exportSequencesSql handles the state at time of export. 
        // But if we insert manual IDs with INSERT statements, the sequence might need update?
        // Yes, usually setval should be called AFTER data insert to ensure it's higher than max(id).
        // But since we export setval() based on current state, and we dump current data, it should match.

        return $sql;
    }

    /**
     * Export entire schema as SQL
     */
    public function exportSchemaSql(string $schema, bool $includeData = true): string {
        $sql = "-- Export Schema: $schema\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        // 1. Types
        $sql .= $this->exportTypesSql($schema);

        // 2. Sequences (Must be before tables that use them in DEFAULT)
        $sql .= $this->exportSequencesSql($schema);
        
        // 3. Tables
        $tables = $this->getTables($schema);
        foreach ($tables as $table) {
            $sql .= $this->exportTableSql($schema, $table, $includeData);
            $sql .= "\n";
        }
        
        return $sql;
    }

    /**
     * Export entire database as SQL
     */
    public function exportDatabaseSql(bool $includeData = true): string {
        $sql = "-- Export Database\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        $schemas = $this->getSchemas();
        foreach ($schemas as $schema) {
            // Skip system schemas if desired, but user asked for full database.
            // Usually we skip information_schema and pg_catalog.
            if (in_array($schema, ['information_schema', 'pg_catalog', 'pg_toast'])) continue;
            
            $sql .= "-- Schema: $schema\n";
            $sql .= "CREATE SCHEMA IF NOT EXISTS \"$schema\";\n\n";
            $sql .= $this->exportSchemaSql($schema, $includeData);
            $sql .= "\n";
        }
        
        return $sql;
    }

    /**
     * Import SQL
     */
    public function importSql(string $sql): array {
        // Increase memory and time limits for large imports
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        try {
            $this->pdo->beginTransaction();

            // Try to disable FK checks / triggers (requires permissions)
            // Use SAVEPOINT to prevent transaction abort if this fails (e.g. non-superuser)
            $this->pdo->exec("SAVEPOINT set_role");
            try {
                $this->pdo->exec("SET session_replication_role = 'replica';");
                $this->pdo->exec("RELEASE SAVEPOINT set_role");
            } catch (Exception $e) {
                $this->pdo->exec("ROLLBACK TO SAVEPOINT set_role");
            }

            // Normalize line endings to \n to handle Windows/Mac/Linux consistently
            $sql = str_replace(["\r\n", "\r"], "\n", $sql);
            
            // Check for COPY statements
            if (stripos($sql, 'COPY') !== false && stripos($sql, 'FROM stdin') !== false) {
                $lines = explode("\n", $sql);
                $newSql = "";
                $inCopy = false;
                $copyTable = "";
                $copyCols = null;
                $rows = [];
                
                foreach ($lines as $lineNum => $line) {
                    // rtrim only newlines/nulls, preserve trailing spaces in data
                    // But since we normalized to \n and exploded by \n, $line shouldn't have \r or \n.
                    // However, we want to be safe.
                    
                    $trimLine = trim($line);
                    
                    if ($inCopy) {
                        if ($trimLine === '\.' || $trimLine === '\\.') {
                            // End of COPY
                            if (!empty($rows)) {
                                if ($copyCols) {
                                    $colsStr = implode('", "', $copyCols);
                                    $insertBase = "INSERT INTO $copyTable (\"$colsStr\") VALUES ";
                                } else {
                                    $insertBase = "INSERT INTO $copyTable VALUES ";
                                }
                                
                                $chunkSize = 100;
                                $chunks = array_chunk($rows, $chunkSize);
                                
                                foreach ($chunks as $chunk) {
                                    $valuesList = [];
                                    foreach ($chunk as $rowVals) {
                                        $safeVals = array_map(function($v) {
                                            if ($v === '\N') return 'NULL';
                                            return $this->pdo->quote($v);
                                        }, $rowVals);
                                        $valuesList[] = "(" . implode(", ", $safeVals) . ")";
                                    }
                                    if (!empty($valuesList)) {
                                        $stmt = $insertBase . implode(", ", $valuesList) . ";";
                                        $this->pdo->exec($stmt);
                                    }
                                }
                            }
                            $inCopy = false;
                            $rows = [];
                            $copyCols = null;
                            $copyTable = "";
                        } else {
                            if ($line !== '') {
                                $rows[] = explode("\t", $line);
                            }
                        }
                    } else {
                        // Check for start of COPY
                        if (preg_match('/^COPY\s+(.*?)\s+(?:\((.*?)\)\s+)?FROM\s+stdin;/i', $trimLine, $matches)) {
                            $inCopy = true;
                            $copyTable = $matches[1];
                            
                            if (isset($matches[2]) && $matches[2] !== '') {
                                $rawCols = array_map('trim', explode(',', $matches[2]));
                                $copyCols = array_map(function($c) { return trim($c, '"'); }, $rawCols);
                            } else {
                                $copyCols = null;
                            }
                            $rows = [];
                        } else {
                            $newSql .= $line . "\n";
                        }
                    }
                }
                
                // Execute remaining SQL (DDL, etc)
                // We execute lines that are NOT Copy instructions. 
                // However, splitting arbitrary SQL by newline is dangerous if a statement spans lines.
                // Better strategy: We ran the INSERTS. Now we basically need to run the REST of the file.
                // But $newSql now contains all non-COPY lines.
                // We can try executing it. If it's huge, splitting by ";" is better but hard with quotes.
                // Let's assume non-copy SQL is manageable or use strict splitting.
                
                if (trim($newSql) !== '') {
                    $this->pdo->exec($newSql);
                }
                
            } else {
                // No COPY found, just execute
                $this->pdo->exec($sql);
            }
            
            // Restore replication role
            try {
                $this->pdo->exec("SET session_replication_role = 'origin';");
            } catch (Exception $e) {}

            $this->pdo->commit();
            return ['success' => true];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['success' => false, 'error' => "Import line error: " . $e->getMessage()];
        }
    }
    /**
     * Get primary key columns for a table
     */
    public function getPrimaryKey(string $schema, string $table): array {
        $stmt = $this->pdo->prepare("
            SELECT kcu.column_name
            FROM information_schema.table_constraints tc
            JOIN information_schema.key_column_usage kcu
              ON tc.constraint_name = kcu.constraint_name
              AND tc.table_schema = kcu.table_schema
            WHERE tc.constraint_type = 'PRIMARY KEY'
              AND tc.table_schema = ?
              AND tc.table_name = ?
        ");
        $stmt->execute([$schema, $table]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Insert a row
     */
    public function insertRow(string $schema, string $table, array $data): array {
        try {
            $cols = array_keys($data);
            $placeholders = array_fill(0, count($cols), '?');
            
            $sql = "INSERT INTO \"$schema\".\"$table\" (\"" . implode('", "', $cols) . "\") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($data));
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update a row
     */
    public function updateRow(string $schema, string $table, array $data, array $pkValues): array {
        try {
            $setParts = [];
            $values = [];
            
            foreach ($data as $col => $val) {
                $setParts[] = "\"$col\" = ?";
                $values[] = $val;
            }
            
            $whereParts = [];
            foreach ($pkValues as $col => $val) {
                $whereParts[] = "\"$col\" = ?";
                $values[] = $val;
            }
            
            if (empty($whereParts)) {
                throw new Exception("No primary key provided for update.");
            }
            
            $sql = "UPDATE \"$schema\".\"$table\" SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($values);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a row
     */
    public function deleteRow(string $schema, string $table, array $pkValues): array {
        try {
            $whereParts = [];
            $values = [];
            
            foreach ($pkValues as $col => $val) {
                $whereParts[] = "\"$col\" = ?";
                $values[] = $val;
            }
            
            if (empty($whereParts)) {
                throw new Exception("No primary key provided for delete.");
            }
            
            $sql = "DELETE FROM \"$schema\".\"$table\" WHERE " . implode(' AND ', $whereParts);
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($values);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Add a column
     */
    public function addColumn(string $schema, string $table, string $column, string $type): array {
        try {
            // Basic validation to prevent SQL injection on identifiers
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new Exception("Invalid column name");
            
            $sql = "ALTER TABLE \"$schema\".\"$table\" ADD COLUMN \"$column\" $type";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Drop a column
     */
    public function dropColumn(string $schema, string $table, string $column): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new Exception("Invalid column name");
            
            $sql = "ALTER TABLE \"$schema\".\"$table\" DROP COLUMN \"$column\"";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Alter a column
     */
    public function alterColumn(string $schema, string $table, string $column, string $newName, string $type, string $isNullable, string|null $default): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) throw new Exception("Invalid column name");
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $newName)) throw new Exception("Invalid new column name");
            
            $this->pdo->beginTransaction();

            // 1. Rename if changed
            if ($column !== $newName) {
                $sql = "ALTER TABLE \"$schema\".\"$table\" RENAME COLUMN \"$column\" TO \"$newName\"";
                $this->pdo->exec($sql);
            }
            
            // 2. Change Type
            // Note: explicit casting using USING current_name::new_type might be needed if types are incompatible.
            // For now, we assume implicit or rely on user to be careful.
            $colArg = ($column !== $newName) ? $newName : $column;
            
            // Note: Postgres ALTER COLUMN TYPE syntax
            $sql = "ALTER TABLE \"$schema\".\"$table\" ALTER COLUMN \"$colArg\" TYPE $type USING \"$colArg\"::$type";
            $this->pdo->exec($sql);
            
            // 3. Nullable
            $nullSql = $isNullable === 'YES' ? "DROP NOT NULL" : "SET NOT NULL";
            $sql = "ALTER TABLE \"$schema\".\"$table\" ALTER COLUMN \"$colArg\" $nullSql";
            $this->pdo->exec($sql);
            
            // 4. Default
            if ($default === '' || $default === null) {
                $sql = "ALTER TABLE \"$schema\".\"$table\" ALTER COLUMN \"$colArg\" DROP DEFAULT";
            } else {
                // Heuristic: if default looks like a function or number, don't quote, otherwise quote?
                // Or just assume user passed raw default string (e.g. 'nextval(...)')
                $sql = "ALTER TABLE \"$schema\".\"$table\" ALTER COLUMN \"$colArg\" SET DEFAULT $default";
            }
            $this->pdo->exec($sql);
            
            $this->pdo->commit();
            return ['success' => true];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Drop a schema
     */
    public function dropSchema(string $schema, bool $cascade = false): array {
        try {
            $sql = "DROP SCHEMA \"$schema\"" . ($cascade ? " CASCADE" : "");
            $this->pdo->exec($sql);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Drop a table
     */
    public function dropTable(string $schema, string $table, bool $cascade = false): array {
        try {
            $sql = "DROP TABLE \"$schema\".\"$table\"" . ($cascade ? " CASCADE" : "");
            $this->pdo->exec($sql);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    /**
     * Export table as CSV
     */
    public function exportTableCsv(string $schema, string $table): string {
        $stmt = $this->pdo->prepare("SELECT * FROM \"$schema\".\"$table\"");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($rows)) return "";
        
        $output = fopen('php://temp', 'r+');
        
        // Headers
        fputcsv($output, array_keys($rows[0]));
        
        // Rows
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }

    /**
     * Export table as JSON
     */
    public function exportTableJson(string $schema, string $table): string {
        $stmt = $this->pdo->prepare("SELECT * FROM \"$schema\".\"$table\"");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode($rows, JSON_PRETTY_PRINT);
    }

    /**
     * Export table as XML
     */
    public function exportTableXml(string $schema, string $table): string {
        $stmt = $this->pdo->prepare("SELECT * FROM \"$schema\".\"$table\"");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $xml = new SimpleXMLElement('<table name="' . $table . '"/>');
        
        foreach ($rows as $row) {
            $item = $xml->addChild('row');
            foreach ($row as $key => $val) {
                // XML tags cannot start with numbers or contain spaces, simple sanitization might be needed
                // For now assuming valid column names
                $item->addChild($key, htmlspecialchars($val ?? ''));
            }
        }
        
        return $xml->asXML();
    }

    /**
     * Import CSV to table
     */
    public function importTableCsv(string $schema, string $table, string $filePath): array {
        try {
            if (!file_exists($filePath)) throw new Exception("File not found");
            
            $handle = fopen($filePath, "r");
            if ($handle === false) throw new Exception("Cannot open file");
            
            // Read headers
            $headers = fgetcsv($handle);
            if (empty($headers)) throw new Exception("Empty CSV file");
            
            // Prepare insert
            $placeholders = array_fill(0, count($headers), '?');
            $cols = array_map(function($h) { return trim($h); }, $headers);
            
            $sql = "INSERT INTO \"$schema\".\"$table\" (\"" . implode('", "', $cols) . "\") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            
            $count = 0;
            $this->pdo->beginTransaction();
            
            while (($data = fgetcsv($handle)) !== false) {
                // Skip empty lines
                if (count($data) === 1 && $data[0] === null) continue;
                
                if (count($data) !== count($headers)) {
                    // Handle mismatch? For now, skip or throw.
                    throw new Exception("Column count mismatch on row " . ($count + 2));
                }
                
                $stmt->execute($data);
                $count++;
            }
            
            $this->pdo->commit();
            fclose($handle);
            
            return ['success' => true, 'count' => $count];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Import JSON to table
     */
    public function importTableJson(string $schema, string $table, string $jsonContent): array {
        try {
            $data = json_decode($jsonContent, true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("Invalid JSON");
            
            if (!is_array($data)) throw new Exception("JSON must be an array of objects");
            
            if (empty($data)) return ['success' => true, 'count' => 0];
            
            // Assume first item has all keys
            $headers = array_keys($data[0]);
            $placeholders = array_fill(0, count($headers), '?');
            
            $sql = "INSERT INTO \"$schema\".\"$table\" (\"" . implode('", "', $headers) . "\") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            
            $count = 0;
            $this->pdo->beginTransaction();
            
            foreach ($data as $row) {
                $values = [];
                foreach ($headers as $col) {
                    $values[] = $row[$col] ?? null;
                }
                $stmt->execute($values);
                $count++;
            }
            
            $this->pdo->commit();
            
            return ['success' => true, 'count' => $count];
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    /**
     * Create a new database
     */
    public function createDatabase(string $name, string $owner = 'postgres', string $encoding = 'UTF8'): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) throw new Exception("Invalid database name");
            
            $sql = "CREATE DATABASE \"$name\" WITH OWNER \"$owner\" ENCODING '$encoding'";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Drop a database
     */
    public function dropDatabase(string $name): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) throw new Exception("Invalid database name");
            
            // We cannot drop the currently open database, so this might fail if we are connected to it.
            // But usually this action will come from a different context or we just try.
            $sql = "DROP DATABASE \"$name\"";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Get all users (roles)
     */
    public function getUsers(): array {
        $stmt = $this->pdo->query("
            SELECT r.rolname as username, r.rolsuper, r.rolcreaterole, r.rolcreatedb, r.rolcanlogin
            FROM pg_roles r
            ORDER BY r.rolname
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a new user
     */
    public function createUser(string $username, string $password, array $options = []): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) throw new Exception("Invalid username");
            
            $sql = "CREATE USER \"$username\" WITH PASSWORD '$password'";
            
            if (!empty($options['superuser'])) $sql .= " SUPERUSER";
            if (!empty($options['createdb'])) $sql .= " CREATEDB";
            if (!empty($options['createrole'])) $sql .= " CREATEROLE";
            if (!empty($options['replication'])) $sql .= " REPLICATION";
            
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update user password/options
     */
    public function alterUser(string $username, string|null $password = null, array $options = []): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) throw new Exception("Invalid username");
            
            $sql = "ALTER USER \"$username\"";
            $parts = [];
            
            if ($password) {
                $parts[] = "PASSWORD '$password'";
            }
            
            if (isset($options['superuser'])) $parts[] = ($options['superuser'] ? "SUPERUSER" : "NOSUPERUSER");
            if (isset($options['createdb'])) $parts[] = ($options['createdb'] ? "CREATEDB" : "NOCREATEDB");
            if (isset($options['createrole'])) $parts[] = ($options['createrole'] ? "CREATEROLE" : "NOCREATEROLE");
            if (isset($options['replication'])) $parts[] = ($options['replication'] ? "REPLICATION" : "NOREPLICATION");
            
            if (empty($parts)) return ['success' => true]; // Nothing to do
            
            $sql .= " WITH " . implode(' ', $parts);
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a user
     */
    public function deleteUser(string $username): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) throw new Exception("Invalid username");
            
            $sql = "DROP USER \"$username\"";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Grant privileges on database
     */
    public function grantPrivileges(string $username, string $database, string $privileges = 'ALL'): array {
        try {
            // Note: In Postgres you GRANT ON DATABASE
            $sql = "GRANT $privileges ON DATABASE \"$database\" TO \"$username\"";
            $this->pdo->exec($sql);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    /**
     * Create a new table
     */
    public function createTable(string $schema, string $table, array $columns, array $primaryKeys = []): array {
        try {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) throw new Exception("Invalid table name");
            
            $defs = [];
            foreach ($columns as $col) {
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $col['name'])) throw new Exception("Invalid column name: " . $col['name']);
                
                $def = "\"{$col['name']}\" {$col['type']}";
                
                // Handle length/precision if provided (e.g. VARCHAR(255))
                if (!empty($col['length'])) {
                    $def .= "({$col['length']})";
                }
                
                if (isset($col['nullable']) && !$col['nullable']) {
                    $def .= " NOT NULL";
                }
                
                if (!empty($col['default'])) {
                    $def .= " DEFAULT " . $col['default'];
                }
                
                $defs[] = $def;
            }
            
            if (!empty($primaryKeys)) {
                $pkCols = implode('", "', $primaryKeys);
                $defs[] = "PRIMARY KEY (\"$pkCols\")";
            }
            
            $sql = "CREATE TABLE \"$schema\".\"$table\" (\n" . implode(",\n", $defs) . "\n)";
            $this->pdo->exec($sql);
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    /**
     * Grant ALL privileges on a database, schema, and all its objects to a user.
     */
    public function grantAllPrivileges(string $username, string $database, string $schema = 'public', bool $includeFuture = false): array {
        try {
            // 1. Grant CONNECT on Database
            $sql = "GRANT CONNECT ON DATABASE \"$database\" TO \"$username\"";
            $this->pdo->exec($sql);

            // 2. Grant USAGE on Schema
            $sql = "GRANT ALL PRIVILEGES ON SCHEMA \"$schema\" TO \"$username\"";
            $this->pdo->exec($sql);

            // 3. Grant Tables
            $sql = "GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA \"$schema\" TO \"$username\"";
            $this->pdo->exec($sql);

            // 4. Grant Sequences
            $sql = "GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA \"$schema\" TO \"$username\"";
            $this->pdo->exec($sql);

            // 5. Grant Functions
            $sql = "GRANT ALL PRIVILEGES ON ALL FUNCTIONS IN SCHEMA \"$schema\" TO \"$username\"";
            $this->pdo->exec($sql);

            // 6. Future Tables (Default Privileges)
            if ($includeFuture) {
                // ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO username;
                $sql = "ALTER DEFAULT PRIVILEGES IN SCHEMA \"$schema\" GRANT ALL ON TABLES TO \"$username\"";
                $this->pdo->exec($sql);
                
                $sql = "ALTER DEFAULT PRIVILEGES IN SCHEMA \"$schema\" GRANT ALL ON SEQUENCES TO \"$username\"";
                $this->pdo->exec($sql);
            }

            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Export database using pg_dump command-line tool
     * Returns file content or error message
     */
    public function exportWithPgDump(string $schema = '', string $table = '', bool $includeData = true): array {
        try {
            // Get connection details from environment or session
            $host = $_SESSION['pgadmin_host'] ?? 'localhost';
            $port = $_SESSION['pgadmin_port'] ?? 5432;
            $database = $_SESSION['pgadmin_db'] ?? 'postgres';
            $username = $_SESSION['pgadmin_user'] ?? '';
            $password = $_SESSION['pgadmin_pass'] ?? '';

            if (empty($username)) {
                return ['success' => false, 'error' => 'Database credentials not found in session'];
            }

            // Check if pg_dump exists
            exec('which pg_dump', $output, $returnCode);
            if ($returnCode !== 0) {
                // Try Windows path
                $checkCmd = PHP_OS_FAMILY === 'Windows' ? 'where pg_dump' : 'which pg_dump';
                exec($checkCmd . ' 2>&1', $out, $code);
                if ($code !== 0) {
                    return ['success' => false, 'error' => 'pg_dump command not found. Please ensure PostgreSQL client tools are installed on the server.'];
                }
            }

            // Build pg_dump command
            $cmd = "pg_dump";
            $cmd .= " --host=" . escapeshellarg($host);
            $cmd .= " --port=" . (int)$port;
            $cmd .= " --username=" . escapeshellarg($username);
            $cmd .= " --dbname=" . escapeshellarg($database);
            $cmd .= " --no-password"; // Don't prompt for password

            // Add filters
            if (!empty($schema)) {
                $cmd .= " --schema=" . escapeshellarg($schema);
            }

            if (!empty($table)) {
                $cmd .= " --table=" . escapeshellarg($table);
            }

            if (!$includeData) {
                $cmd .= " --schema-only";
            }

            // Additional useful options
            $cmd .= " --format=plain"; // Human-readable SQL
            $cmd .= " --encoding=UTF8";
            $cmd .= " --create"; // Include CREATE DATABASE statement

            // Execute command with password via environment
            $env = ['PGPASSWORD' => $password];
            
            $process = proc_open(
                $cmd,
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                null,
                $env
            );

            if (!is_resource($process)) {
                return ['success' => false, 'error' => 'Failed to execute pg_dump command'];
            }

            // Set non-blocking mode to avoid hangs
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $output = '';
            $error = '';
            $timeout = 300; // 5 minutes
            $start = time();

            while ((time() - $start) < $timeout) {
                $output .= stream_get_contents($pipes[1]);
                $error .= stream_get_contents($pipes[2]);
                
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                
                usleep(100000); // 0.1 second
            }

            // Get any remaining output
            stream_set_blocking($pipes[1], true);
            stream_set_blocking($pipes[2], true);
            $output .= stream_get_contents($pipes[1]);
            $error .= stream_get_contents($pipes[2]);

            fclose($pipes[1]);
            fclose($pipes[2]);

            $returnCode = proc_close($process);

            if ($returnCode !== 0) {
                $errorMsg = trim($error) ?: 'Unknown error (exit code: ' . $returnCode . ')';
                return ['success' => false, 'error' => "pg_dump failed: $errorMsg"];
            }

            if (empty($output)) {
                return ['success' => false, 'error' => 'pg_dump returned empty output'];
            }

            return ['success' => true, 'data' => $output];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'pg_dump error: ' . $e->getMessage()];
        }
    }

    /**
     * Import database using psql command-line tool
     * Accepts SQL content from upload or text
     */
    public function importWithPsql(string $sqlContent): array {
        try {
            $host = $_SESSION['pgadmin_host'] ?? 'localhost';
            $port = $_SESSION['pgadmin_port'] ?? 5432;
            $database = $_SESSION['pgadmin_db'] ?? 'postgres';
            $username = $_SESSION['pgadmin_user'] ?? '';
            $password = $_SESSION['pgadmin_pass'] ?? '';

            if (empty($username)) {
                return ['success' => false, 'error' => 'Database credentials not found in session'];
            }

            // Check if psql exists
            exec('which psql 2>&1', $output, $returnCode);
            if ($returnCode !== 0) {
                // Try Windows path
                $checkCmd = PHP_OS_FAMILY === 'Windows' ? 'where psql' : 'which psql';
                exec($checkCmd . ' 2>&1', $out, $code);
                if ($code !== 0) {
                    return ['success' => false, 'error' => 'psql command not found. Please ensure PostgreSQL client tools are installed on the server.'];
                }
            }

            // Build psql command
            $cmd = "psql";
            $cmd .= " --host=" . escapeshellarg($host);
            $cmd .= " --port=" . (int)$port;
            $cmd .= " --username=" . escapeshellarg($username);
            $cmd .= " --dbname=" . escapeshellarg($database);
            $cmd .= " --no-password"; // Don't prompt for password
            $cmd .= " --set ON_ERROR_STOP=on"; // Stop on first error
            $cmd .= " --no-psqlrc"; // Ignore .psqlrc file

            // Pass SQL via stdin
            $env = ['PGPASSWORD' => $password];
            
            $process = proc_open(
                $cmd,
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                null,
                $env
            );

            if (!is_resource($process)) {
                return ['success' => false, 'error' => 'Failed to execute psql command'];
            }

            // Write SQL to stdin
            fwrite($pipes[0], $sqlContent);
            fclose($pipes[0]);

            // Set non-blocking mode to avoid hangs
            stream_set_blocking($pipes[1], false);
            stream_set_blocking($pipes[2], false);

            $output = '';
            $error = '';
            $timeout = 300; // 5 minutes
            $start = time();

            while ((time() - $start) < $timeout) {
                $output .= stream_get_contents($pipes[1]);
                $error .= stream_get_contents($pipes[2]);
                
                $status = proc_get_status($process);
                if (!$status['running']) {
                    break;
                }
                
                usleep(100000); // 0.1 second
            }

            // Get any remaining output
            stream_set_blocking($pipes[1], true);
            stream_set_blocking($pipes[2], true);
            $output .= stream_get_contents($pipes[1]);
            $error .= stream_get_contents($pipes[2]);

            fclose($pipes[1]);
            fclose($pipes[2]);

            $returnCode = proc_close($process);

            if ($returnCode !== 0) {
                $errorMsg = trim($error) ?: 'Unknown error (exit code: ' . $returnCode . ')';
                return ['success' => false, 'error' => "psql failed: $errorMsg"];
            }

            return ['success' => true, 'output' => $output];
        } catch (Exception $e) {
            return ['success' => false, 'error' => 'psql error: ' . $e->getMessage()];
        }
    }
}


<h1 class="text-2xl font-bold mb-6">Tools</h1>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Export -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">Export Data</h2>
        <form action="api/router.php" method="GET" target="_blank">
            <input type="hidden" name="action" value="export">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Export Scope</label>
                <select name="type" id="exportType" class="w-full p-2 border rounded" onchange="toggleExportFields()">
                    <option value="table">Single Table</option>
                    <option value="schema">Full Schema</option>
                    <option value="database">Full Database</option>
                </select>
            </div>

            <div class="mb-4" id="schemaField">
                <label class="block text-sm font-medium text-gray-700 mb-1">Schema</label>
                <select name="schema" class="w-full p-2 border rounded">
                    <?php foreach ($postgres->getSchemas() as $schema): ?>
                        <option value="<?php echo $schema; ?>"><?php echo $schema; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4" id="tableField">
                <label class="block text-sm font-medium text-gray-700 mb-1">Table</label>
                <input type="text" name="table" placeholder="Table name" class="w-full p-2 border rounded">
            </div>

            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" name="include_data" value="true" checked class="mr-2 h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <span class="text-sm font-medium text-gray-700">Include Data (INSERT statements)</span>
                </label>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Format</label>
                <select name="format" id="exportFormat" class="w-full p-2 border rounded">
                    <option value="sql">SQL</option>
                    <option value="csv">CSV (Table only)</option>
                    <option value="json">JSON (Table only)</option>
                    <option value="xml">XML (Table only)</option>
                </select>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                <i class="bi bi-download mr-2"></i>Download
            </button>
        </form>
    </div>

    <script>
    function toggleExportFields() {
        const type = document.getElementById('exportType').value;
        const schemaField = document.getElementById('schemaField');
        const tableField = document.getElementById('tableField');
        const formatSelect = document.getElementById('exportFormat');

        // Show/Hide fields
        if (type === 'database') {
            schemaField.style.display = 'none';
            tableField.style.display = 'none';
        } else if (type === 'schema') {
            schemaField.style.display = 'block';
            tableField.style.display = 'none';
        } else {
            schemaField.style.display = 'block';
            tableField.style.display = 'block';
        }

        // Disable non-SQL formats if not table
        const options = formatSelect.options;
        for (let i = 0; i < options.length; i++) {
            if (options[i].value !== 'sql') {
                options[i].disabled = (type !== 'table');
            }
        }
        if (type !== 'table' && formatSelect.value !== 'sql') {
            formatSelect.value = 'sql';
        }
    }
    // Init
    toggleExportFields();
    </script>

    <!-- Import -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">Import Data</h2>
        <form id="importForm">
            <input type="hidden" name="action" value="import">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">File (SQL, CSV, JSON)</label>
                <input type="file" name="file" id="importFile" accept=".sql,.csv,.json" required class="w-full p-2 border rounded" onchange="toggleImportFields()">
            </div>

            <div id="importTargetFields" style="display:none;">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Target Schema</label>
                    <select name="schema" class="w-full p-2 border rounded">
                        <?php foreach ($postgres->getSchemas() as $schema): ?>
                            <option value="<?php echo $schema; ?>"><?php echo $schema; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Target Table</label>
                    <input type="text" name="table" placeholder="Table name" class="w-full p-2 border rounded">
                    <p class="text-xs text-gray-500 mt-1">Required for CSV/JSON import</p>
                </div>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                <i class="bi bi-upload mr-2"></i>Import
            </button>
        </form>
    </div>
</div>

<script>
function toggleImportFields() {
    const fileInput = document.getElementById('importFile');
    const targetFields = document.getElementById('importTargetFields');
    
    if (fileInput.files.length > 0) {
        const fileName = fileInput.files[0].name.toLowerCase();
        if (fileName.endsWith('.csv') || fileName.endsWith('.json')) {
            targetFields.style.display = 'block';
        } else {
            targetFields.style.display = 'none';
        }
    } else {
        targetFields.style.display = 'none';
    }
}

document.getElementById('importForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    if (!confirm('Are you sure you want to import this file? It may modify your database.')) return;

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            let msg = 'Import successful!';
            if (data.count !== undefined) msg += ' Imported ' + data.count + ' rows.';
            alert(msg);
            this.reset();
            toggleImportFields();
        } else {
            alert('Error: ' + data.error);
<h1 class="text-2xl font-bold mb-6">Tools</h1>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Export -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">Export Data</h2>
        <form action="api/router.php" method="GET" target="_blank">
            <input type="hidden" name="action" value="export">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Export Scope</label>
                <select name="type" id="exportType" class="w-full p-2 border rounded" onchange="toggleExportFields()">
                    <option value="table">Single Table</option>
                    <option value="schema">Full Schema</option>
                    <option value="database">Full Database</option>
                </select>
            </div>

            <div class="mb-4" id="schemaField">
                <label class="block text-sm font-medium text-gray-700 mb-1">Schema</label>
                <select name="schema" class="w-full p-2 border rounded">
                    <?php foreach ($postgres->getSchemas() as $schema): ?>
                        <option value="<?php echo $schema; ?>"><?php echo $schema; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4" id="tableField">
                <label class="block text-sm font-medium text-gray-700 mb-1">Table</label>
                <input type="text" name="table" placeholder="Table name" class="w-full p-2 border rounded">
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Format</label>
                <select name="format" id="exportFormat" class="w-full p-2 border rounded">
                    <option value="sql">SQL</option>
                    <option value="csv">CSV (Table only)</option>
                    <option value="json">JSON (Table only)</option>
                    <option value="xml">XML (Table only)</option>
                </select>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                <i class="bi bi-download mr-2"></i>Download
            </button>
        </form>
    </div>

    <script>
    function toggleExportFields() {
        const type = document.getElementById('exportType').value;
        const schemaField = document.getElementById('schemaField');
        const tableField = document.getElementById('tableField');
        const formatSelect = document.getElementById('exportFormat');

        // Show/Hide fields
        if (type === 'database') {
            schemaField.style.display = 'none';
            tableField.style.display = 'none';
        } else if (type === 'schema') {
            schemaField.style.display = 'block';
            tableField.style.display = 'none';
        } else {
            schemaField.style.display = 'block';
            tableField.style.display = 'block';
        }

        // Disable non-SQL formats if not table
        const options = formatSelect.options;
        for (let i = 0; i < options.length; i++) {
            if (options[i].value !== 'sql') {
                options[i].disabled = (type !== 'table');
            }
        }
        if (type !== 'table' && formatSelect.value !== 'sql') {
            formatSelect.value = 'sql';
        }
    }
    // Init
    toggleExportFields();
    </script>

    <!-- Import -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">Import Data</h2>
        <form id="importForm">
            <input type="hidden" name="action" value="import">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">File (SQL, CSV, JSON)</label>
                <input type="file" name="file" id="importFile" accept=".sql,.csv,.json" required class="w-full p-2 border rounded" onchange="toggleImportFields()">
            </div>

            <div id="importTargetFields" style="display:none;">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Target Schema</label>
                    <select name="schema" class="w-full p-2 border rounded">
                        <?php foreach ($postgres->getSchemas() as $schema): ?>
                            <option value="<?php echo $schema; ?>"><?php echo $schema; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Target Table</label>
                    <input type="text" name="table" placeholder="Table name" class="w-full p-2 border rounded">
                    <p class="text-xs text-gray-500 mt-1">Required for CSV/JSON import</p>
                </div>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                <i class="bi bi-upload mr-2"></i>Import
            </button>
        </form>
    </div>
</div>

<script>
function toggleImportFields() {
    const fileInput = document.getElementById('importFile');
    const targetFields = document.getElementById('importTargetFields');
    
    if (fileInput.files.length > 0) {
        const fileName = fileInput.files[0].name.toLowerCase();
        if (fileName.endsWith('.csv') || fileName.endsWith('.json')) {
            targetFields.style.display = 'block';
        } else {
            targetFields.style.display = 'none';
        }
    } else {
        targetFields.style.display = 'none';
    }
}

document.getElementById('importForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    if (!confirm('Are you sure you want to import this file? It may modify your database.')) return;

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            let msg = 'Import successful!';
            if (data.count !== undefined) msg += ' Imported ' + data.count + ' rows.';
            alert(msg);
            this.reset();
            toggleImportFields();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(err => alert('Error: ' + err));
});
</script>
<!-- Advanced Tools: pg_dump and psql -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
    <!-- pg_dump Export -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">
            <i class="bi bi-database-gear"></i> Advanced Export (pg_dump)
        </h2>
        <p class="text-xs text-gray-600 mb-4">High-performance export using PostgreSQL's native pg_dump tool</p>
        <form id="pgDumpForm">
            <input type="hidden" name="action" value="export_pgdump">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">Export Scope</label>
                <select name="scope" id="pgDumpScope" class="w-full p-2 border rounded">
                    <option value="database">Full Database</option>
                    <option value="schema">Schema Only</option>
                    <option value="table">Table Only</option>
                </select>
            </div>

            <div class="mb-4" id="pgDumpSchemaField" style="display: none;">
                <label class="block text-sm font-medium text-gray-700 mb-1">Schema</label>
                <select name="schema" class="w-full p-2 border rounded">
                    <?php foreach ($postgres->getSchemas() as $schema): ?>
                        <option value="<?php echo $schema; ?>"><?php echo $schema; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4" id="pgDumpTableField" style="display: none;">
                <label class="block text-sm font-medium text-gray-700 mb-1">Table Name</label>
                <input type="text" name="table" placeholder="Table name" class="w-full p-2 border rounded">
            </div>

            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" name="include_data" value="1" checked class="mr-2 h-4 w-4 text-blue-600 border-gray-300 rounded">
                    <span class="text-sm font-medium text-gray-700">Include Data</span>
                </label>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                <i class="bi bi-terminal mr-2"></i>Export with pg_dump
            </button>
        </form>
    </div>

    <!-- psql Import -->
    <div class="bg-white p-6 rounded shadow">
        <h2 class="text-xl font-bold mb-4 border-b pb-2">
            <i class="bi bi-database-add"></i> Advanced Import (psql)
        </h2>
        <p class="text-xs text-gray-600 mb-4">High-performance import using PostgreSQL's native psql tool</p>
        <form id="psqlForm">
            <input type="hidden" name="action" value="import_psql">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-1">SQL File or Text</label>
                <div class="mb-2">
                    <input type="file" name="file" id="psqlFile" accept=".sql" class="w-full p-2 border rounded">
                    <p class="text-xs text-gray-500 mt-1">Or paste SQL below</p>
                </div>
                <textarea name="sql_text" id="psqlText" rows="6" placeholder="Paste SQL here..." class="w-full p-2 border rounded font-mono text-sm"></textarea>
            </div>

            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" name="stop_on_error" value="1" checked class="mr-2 h-4 w-4 text-blue-600 border-gray-300 rounded">
                    <span class="text-sm font-medium text-gray-700">Stop on First Error</span>
                </label>
            </div>

            <button type="submit" class="w-full px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                <i class="bi bi-terminal mr-2"></i>Import with psql
            </button>
        </form>
    </div>
</div>

<script>
// pg_dump scope toggle
document.getElementById('pgDumpScope').addEventListener('change', function() {
    const scope = this.value;
    document.getElementById('pgDumpSchemaField').style.display = (scope === 'schema' || scope === 'table') ? 'block' : 'none';
    document.getElementById('pgDumpTableField').style.display = (scope === 'table') ? 'block' : 'none';
});

// pg_dump export
document.getElementById('pgDumpForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (!confirm('Export database using pg_dump? This may take a while for large databases.')) return;

    const formData = new FormData(this);
    // Ensure action is set
    formData.set('action', 'export_pgdump');
    
    // Show loading message
    const btn = this.querySelector('button');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass"></i> Exporting...';
    btn.disabled = true;

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(text => {
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Invalid server response (not JSON): ' + text.substring(0, 200));
        }
    })
    .then(data => {
        if (data.success) {
            // Trigger download with proper filename
            const blob = new Blob([data.data], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = data.filename || 'export.sql';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
            alert('Export successful!');
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(err => alert('Export Error: ' + err.message))
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
});

// psql import
document.getElementById('psqlForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const fileInput = document.getElementById('psqlFile');
    const textInput = document.getElementById('psqlText');
    
    if (fileInput.files.length === 0 && !textInput.value.trim()) {
        alert('Please select a file or paste SQL text');
        return;
    }

    if (!confirm('Import using psql? This may modify your database.')) return;

    const formData = new FormData(this);
    // Ensure action is set
    formData.set('action', 'import_psql');
    
    const btn = this.querySelector('button');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass"></i> Importing...';
    btn.disabled = true;

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.text())
    .then(text => {
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Invalid server response (not JSON): ' + text.substring(0, 200));
        }
    })
    .then(data => {
        if (data.success) {
            alert('Import successful!');
            this.reset();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(err => alert('Import Error: ' + err.message))
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
});
</script>
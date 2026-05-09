<h1 class="text-2xl font-bold mb-6">Schema Browser</h1>

<div class="flex gap-6">
    <!-- Table List -->
    <!-- Table List -->
    <div class="w-1/4 bg-white rounded shadow h-[calc(100vh-150px)] flex flex-col">
        <div class="p-4 border-b">
            <input type="text" id="sidebarSearch" placeholder="Search tables..." class="w-full p-2 border rounded text-sm">
        </div>
        <div class="flex-1 overflow-y-auto p-4">
            <?php 
            $activeSchema = $_GET['schema'] ?? 'public';
            foreach ($postgres->getSchemas() as $schema): 
                // Auto-expand if it's the active schema or if searching (handled by JS usually, but here default state)
                $isOpen = $schema === $activeSchema || (isset($_GET['schema']) && $_GET['schema'] === $schema);
                $display = $isOpen ? 'block' : 'none';
                $caret = $isOpen ? 'bi-chevron-down' : 'bi-chevron-right';
            ?>
                <div class="mb-2 schema-container group">
                    <!-- Header -->
                    <div class="flex justify-between items-center p-1 rounded hover:bg-gray-100 cursor-pointer" onclick="toggleSchema('<?php echo $schema; ?>')">
                        <div class="font-bold text-gray-700 flex items-center gap-2 select-none">
                            <i id="icon_<?php echo $schema; ?>" class="bi <?php echo $caret; ?> text-xs text-gray-500"></i>
                            <span class="flex items-center gap-1"><i class="bi bi-folder text-yellow-500"></i> <?php echo $schema; ?></span>
                        </div>
                        <button onclick="event.stopPropagation(); deleteSchema('<?php echo $schema; ?>')" class="text-red-500 hover:text-red-700 opacity-0 group-hover:opacity-100 p-1" title="Delete Schema">
                            <i class="bi bi-trash text-xs"></i>
                        </button>
                    </div>

                    <!-- Body -->
                    <div id="group_<?php echo $schema; ?>" class="schema-body ml-5 border-l border-gray-200 pl-2 mt-1" style="display: <?php echo $display; ?>;">
                        <!-- Actions -->
                        <div class="mb-2">
                             <button onclick="openCreateTableModal('<?php echo $schema; ?>')" class="text-xs text-green-600 hover:text-green-800 flex items-center gap-1">
                                <i class="bi bi-plus-lg"></i> New Table
                            </button>
                        </div>

                        <!-- Tables -->
                        <div class="space-y-0.5">
                            <?php 
                            $tables = $postgres->getTables($schema);
                            if (empty($tables)): ?>
                                <div class="text-xs text-gray-400 italic">No tables</div>
                            <?php else:
                                foreach ($tables as $table): ?>
                                <div class="flex justify-between items-center table-item group/item hover:bg-blue-50 rounded px-1">
                                    <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>" 
                                       class="block text-sm text-gray-600 hover:text-blue-600 flex-1 truncate py-1 <?php echo ($_GET['table'] ?? '') === $table ? 'text-blue-600 font-bold' : ''; ?>">
                                        <i class="bi bi-table mr-1 text-gray-400"></i><span class="table-name"><?php echo $table; ?></span>
                                    </a>
                                    <button onclick="deleteTable('<?php echo $schema; ?>', '<?php echo $table; ?>')" class="text-red-400 hover:text-red-600 opacity-0 group-hover/item:opacity-100" title="Delete Table">
                                        <i class="bi bi-trash text-xs"></i>
                                    </button>
                                </div>
                            <?php endforeach; 
                            endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Main Content -->
    <div class="w-3/4 bg-white p-4 rounded shadow h-[calc(100vh-150px)] overflow-y-auto">
        <?php
        $schema = $_GET['schema'] ?? 'public';
        $table = $_GET['table'] ?? null;
        $mode = $_GET['mode'] ?? 'data'; // data or structure

        if ($table):
            $pk = $postgres->getPrimaryKey($schema, $table);
            $pkJson = json_encode($pk);
        ?>
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold"><?php echo "$schema.$table"; ?></h2>
                <div class="flex gap-2">
                    <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>&mode=data" 
                       class="px-3 py-1 rounded <?php echo $mode === 'data' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">Data</a>
                    <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>&mode=structure" 
                       class="px-3 py-1 rounded <?php echo $mode === 'structure' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?>">Structure</a>
                </div>
            </div>

            <?php if ($mode === 'data'): 
                $page = $_GET['page'] ?? 1;
                $search = $_GET['search'] ?? '';
                $sort = $_GET['sort'] ?? '';
                $order = $_GET['order'] ?? 'ASC';
                
                $data = $postgres->getTableData($schema, $table, $page, 25, $search, $sort, $order);
                $columns = $postgres->getColumns($schema, $table);
            ?>
                <div class="mb-4 flex justify-between items-center">
                    <button onclick="openAddRowModal()" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 text-sm">
                        <i class="bi bi-plus-lg mr-1"></i>Add Row
                    </button>
                    <!-- Search Form -->
                    <form method="GET" class="flex gap-2">
                        <input type="hidden" name="view" value="browser">
                        <input type="hidden" name="schema" value="<?php echo htmlspecialchars($schema); ?>">
                        <input type="hidden" name="table" value="<?php echo htmlspecialchars($table); ?>">
                        <input type="hidden" name="mode" value="data">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search..." class="border rounded px-3 py-2 text-sm">
                        <button type="submit" class="px-3 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 text-sm">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if ($search): ?>
                            <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>&mode=data" class="px-3 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 text-sm">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full border-collapse border border-gray-200">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="border p-2 w-20">Actions</th>
                                <?php foreach ($columns as $col): 
                                    $colName = $col['column_name'];
                                    $nextOrder = ($sort === $colName && $order === 'ASC') ? 'DESC' : 'ASC';
                                    $sortIcon = '';
                                    if ($sort === $colName) {
                                        $sortIcon = $order === 'ASC' ? '<i class="bi bi-arrow-up"></i>' : '<i class="bi bi-arrow-down"></i>';
                                    }
                                ?>
                                    <th class="border p-2 text-left text-xs font-medium text-gray-500 uppercase">
                                        <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>&mode=data&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($colName); ?>&order=<?php echo $nextOrder; ?>" class="hover:text-blue-600 flex items-center gap-1">
                                            <?php echo $colName; ?> <?php echo $sortIcon; ?>
                                        </a>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data['rows'] as $row): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="border p-2 flex gap-2">
                                        <button onclick='editRow(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)' class="text-blue-600 hover:text-blue-800" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button onclick='deleteRow(<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>)' class="text-red-600 hover:text-red-800" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                    <?php foreach ($columns as $col): ?>
                                        <td class="border p-2 text-sm text-gray-700 max-w-xs truncate">
                                            <?php echo htmlspecialchars($row[$col['column_name']] ?? 'NULL'); ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4 flex justify-center gap-2">
                    <?php for ($i = 1; $i <= min(10, $data['pages']); $i++): ?>
                        <a href="?view=browser&schema=<?php echo $schema; ?>&table=<?php echo $table; ?>&page=<?php echo $i; ?>&mode=data&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>&order=<?php echo $order; ?>"
                           class="px-3 py-1 border rounded <?php echo $data['page'] == $i ? 'bg-blue-600 text-white' : 'hover:bg-gray-100'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>

                <!-- Add/Edit Modal -->
                <div id="rowModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
                    <div class="bg-white p-6 rounded shadow-lg w-1/2 max-h-[90vh] overflow-y-auto">
                        <h3 id="modalTitle" class="text-lg font-bold mb-4">Add Row</h3>
                        <form id="rowForm">
                            <input type="hidden" name="action" id="formAction" value="insert_row">
                            <input type="hidden" name="schema" value="<?php echo $schema; ?>">
                            <input type="hidden" name="table" value="<?php echo $table; ?>">
                            <input type="hidden" name="pk" id="pkData" value="">
                            
                            <div class="space-y-4">
                                <?php foreach ($columns as $col): 
                                    $type = 'text';
                                    $step = '';
                                    $placeholder = '';
                                    $pgType = strtolower($col['data_type']);

                                    // Map Postgres types to HTML5 input types
                                    if (strpos($pgType, 'int') !== false || strpos($pgType, 'serial') !== false || strpos($pgType, 'numeric') !== false || strpos($pgType, 'double') !== false) {
                                        $type = 'number';
                                        if (strpos($pgType, 'int') === false) $step = 'step="any"';
                                    } elseif (strpos($pgType, 'date') !== false && strpos($pgType, 'time') === false) {
                                        $type = 'date';
                                    } elseif (strpos($pgType, 'timestamp') !== false) {
                                        $type = 'datetime-local'; // Needs YYYY-MM-DDTHH:MM format
                                    } elseif (strpos($pgType, 'bool') !== false) {
                                        $type = 'checkbox'; // Special handling needed for checkbox value
                                    }

                                    // Placeholder
                                    if ($col['column_default']) {
                                        $placeholder = "Default: " . $col['column_default'];
                                    }
                                    if ($col['is_nullable'] === 'NO') {
                                        $placeholder .= " (Required)";
                                    }
                                ?>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700"><?php echo $col['column_name']; ?> <span class="text-gray-400 text-xs">(<?php echo $col['data_type']; ?>)</span></label>
                                        
                                        <?php if ($pgType === 'boolean'): ?>
                                            <select name="data[<?php echo $col['column_name']; ?>]" id="field_<?php echo $col['column_name']; ?>" class="w-full p-2 border rounded bg-white">
                                                <option value="">(NULL)</option>
                                                <option value="true">TRUE</option>
                                                <option value="false">FALSE</option>
                                            </select>
                                        <?php elseif (strpos($pgType, 'text') !== false || strpos($pgType, 'char') !== false && ($col['character_maximum_length'] ?? 100) > 200): ?>
                                            <div class="relative group">
                                                <textarea name="data[<?php echo $col['column_name']; ?>]" id="field_<?php echo $col['column_name']; ?>" 
                                                    class="w-full p-2 border rounded" rows="3" placeholder="<?php echo htmlspecialchars($placeholder); ?>"></textarea>
                                            </div>
                                        <?php else: ?>
                                            <div class="flex gap-1">
                                                <input type="<?php echo $type; ?>" <?php echo $step; ?> 
                                                       name="data[<?php echo $col['column_name']; ?>]" 
                                                       id="field_<?php echo $col['column_name']; ?>" 
                                                       class="w-full p-2 border rounded" 
                                                       placeholder="<?php echo htmlspecialchars($placeholder); ?>">
                                                
                                                <?php if ($type === 'text' || $type === 'password'): // Show encrypt option for text fields ?>
                                                    <div class="relative">
                                                        <button type="button" onclick="toggleHashMenu('<?php echo $col['column_name']; ?>')" class="px-2 py-2 bg-gray-100 border rounded hover:bg-gray-200 text-gray-600" title="Encrypt/Hash">
                                                            <i class="bi bi-shield-lock"></i>
                                                        </button>
                                                        <div id="hash_menu_<?php echo $col['column_name']; ?>" class="hidden absolute right-0 mt-1 w-32 bg-white border rounded shadow-lg z-10">
                                                            <button type="button" onclick="applyHash('<?php echo $col['column_name']; ?>', 'bcrypt')" class="block w-full text-left px-4 py-2 hover:bg-gray-100 text-xs">Bcrypt</button>
                                                            <button type="button" onclick="applyHash('<?php echo $col['column_name']; ?>', 'md5')" class="block w-full text-left px-4 py-2 hover:bg-gray-100 text-xs">MD5</button>
                                                            <button type="button" onclick="applyHash('<?php echo $col['column_name']; ?>', 'sha256')" class="block w-full text-left px-4 py-2 hover:bg-gray-100 text-xs">SHA256</button>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="mt-6 flex justify-end gap-2">
                                <button type="button" onclick="closeRowModal()" class="px-4 py-2 bg-gray-200 rounded">Cancel</button>
                                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Create Table Modal moved to bottom of file -->


            <?php else: // Structure Mode ?>
                <div class="mb-4">
                    <form id="addColumnForm" class="flex gap-2 items-end">
                        <input type="hidden" name="action" value="add_column">
                        <input type="hidden" name="schema" value="<?php echo $schema; ?>">
                        <input type="hidden" name="table" value="<?php echo $table; ?>">
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-700">Column Name</label>
                            <input type="text" name="column" required class="p-2 border rounded">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700">Type</label>
                            <select name="type" class="p-2 border rounded w-40">
                                <option value="VARCHAR(255)">VARCHAR(255)</option>
                                <option value="INTEGER">INTEGER</option>
                                <option value="TEXT">TEXT</option>
                                <option value="BOOLEAN">BOOLEAN</option>
                                <option value="DATE">DATE</option>
                                <option value="TIMESTAMP">TIMESTAMP</option>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Add Column</button>
                    </form>
                </div>

                <table class="min-w-full border-collapse border border-gray-200">
                    <thead>
                        <tr class="bg-gray-50">
                            <th class="border p-2 text-left">Column</th>
                            <th class="border p-2 text-left">Type</th>
                            <th class="border p-2 text-left">Nullable</th>
                            <th class="border p-2 text-left">Default</th>
                            <th class="border p-2 w-20">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($postgres->getColumns($schema, $table) as $col): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="border p-2 font-mono"><?php echo $col['column_name']; ?></td>
                                <td class="border p-2 text-sm"><?php echo $col['data_type']; ?></td>
                                <td class="border p-2 text-sm"><?php echo $col['is_nullable']; ?></td>
                                <td class="border p-2 text-sm"><?php echo $col['column_default']; ?></td>
                                <td class="border p-2 flex gap-1">
                                    <button onclick='openEditColumnModal(<?php echo json_encode($col); ?>)' class="text-blue-600 hover:text-blue-800" title="Edit Column">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button onclick="dropColumn('<?php echo $col['column_name']; ?>')" class="text-red-600 hover:text-red-800" title="Drop Column">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <script>
            const pkColumns = <?php echo $pkJson; ?>;

            function openAddRowModal() {
                document.getElementById('modalTitle').innerText = 'Add Row';
                document.getElementById('formAction').value = 'insert_row';
                document.getElementById('rowForm').reset();
                document.getElementById('rowModal').classList.remove('hidden');
            }

            function closeRowModal() {
                document.getElementById('rowModal').classList.add('hidden');
            }

            function editRow(row) {
                document.getElementById('modalTitle').innerText = 'Edit Row';
                document.getElementById('formAction').value = 'update_row';
                
                // Set PK for update
                const pkData = {};
                pkColumns.forEach(col => pkData[col] = row[col]);
                document.getElementById('pkData').value = JSON.stringify(pkData);

                // Fill fields
                for (const [key, value] of Object.entries(row)) {
                    const field = document.getElementById('field_' + key);
                    if (field) {
                        // Handle datetime-local format: YYYY-MM-DDTHH:MM:SS
                        if (field.type === 'datetime-local' && value) {
                            // Postgres timestamp: "2023-01-01 12:00:00" -> "2023-01-01T12:00:00"
                            field.value = value.replace(' ', 'T');
                        } else {
                            field.value = value;
                        }
                    }
                }
                
                document.getElementById('rowModal').classList.remove('hidden');
            }

            function deleteRow(row) {
                if (!confirm('Are you sure you want to delete this row?')) return;
                
                const pkData = {};
                pkColumns.forEach(col => pkData[col] = row[col]);

                const formData = new FormData();
                formData.append('action', 'delete_row');
                formData.append('schema', '<?php echo $schema; ?>');
                formData.append('table', '<?php echo $table; ?>');
                formData.append('pk', JSON.stringify(pkData));

                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            }

            function dropColumn(col) {
                if (!confirm('Are you sure you want to drop column ' + col + '? This is irreversible.')) return;

                const formData = new FormData();
                formData.append('action', 'drop_column');
                formData.append('schema', '<?php echo $schema; ?>');
                formData.append('table', '<?php echo $table; ?>');
                formData.append('column', col);

                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            }

            // Form Submissions
            document.getElementById('rowForm')?.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                
                // Convert form data to JSON object for the 'data' field
                const dataObj = {};
                for (const [key, value] of formData.entries()) {
                    if (key.startsWith('data[')) {
                        const fieldName = key.match(/\[(.*?)\]/)[1];
                        if (value !== '') dataObj[fieldName] = value;
                    }
                }
                formData.set('data', JSON.stringify(dataObj));

                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            });

            document.getElementById('addColumnForm')?.addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            });

            </script>
            <script>
            function deleteSchema(schema) {
                if (!confirm('Are you sure you want to delete schema "' + schema + '"? This will delete all tables within it.')) return;
                
                const cascade = confirm('Do you want to CASCADE delete? (Required if schema is not empty)');
                
                const formData = new FormData();
                formData.append('action', 'drop_schema');
                formData.append('schema', schema);
                formData.append('cascade', cascade);

                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) location.reload();
                    else alert('Error: ' + data.error);
                });
            }

            function deleteTable(schema, table) {
                if (!confirm('Are you sure you want to delete table "' + schema + '.' + table + '"?')) return;
                
                const cascade = confirm('Do you want to CASCADE delete? (Required if other objects depend on this table)');

                const formData = new FormData();
                formData.append('action', 'drop_table');
                formData.append('schema', schema);
                formData.append('table', table);
                formData.append('cascade', cascade);

                fetch('api/router.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        // If we deleted the current table, redirect to schema view or home
                        const urlParams = new URLSearchParams(window.location.search);
                        if (urlParams.get('table') === table && urlParams.get('schema') === schema) {
                            window.location.href = '?view=browser';
                        } else {
                            location.reload();
                        }
                    }
                    else alert('Error: ' + data.error);
                });
            }
            </script>

        <?php else: ?>
            <div class="text-center text-gray-500 mt-20">
                <i class="bi bi-arrow-left text-4xl mb-2"></i>
                <p>Select a table to view data</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<!-- Create Table Modal -->
<div id="createTableModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded shadow-lg w-3/4 max-h-[90vh] overflow-y-auto">
        <h3 class="text-lg font-bold mb-4">Create New Table</h3>
        <form id="createTableForm">
            <input type="hidden" name="action" value="create_table">
            <input type="hidden" id="newTableSchema" name="schema">
            
            <div class="mb-4">
                <label class="block text-sm font-bold mb-1">Table Name</label>
                <input type="text" name="table" required class="w-full p-2 border rounded" placeholder="e.g. users">
            </div>

            <table class="w-full text-left border-collapse mb-4">
                <thead>
                    <tr class="bg-gray-100 border-b">
                        <th class="p-2 text-xs">Name</th>
                        <th class="p-2 text-xs">Type</th>
                        <th class="p-2 text-xs">Length</th>
                        <th class="p-2 text-xs">Default</th>
                        <th class="p-2 text-xs w-16">Null</th>
                        <th class="p-2 text-xs w-16">PK</th>
                        <th class="p-2 text-xs w-10"></th>
                    </tr>
                </thead>
                <tbody id="newColumnsBody">
                    <!-- Rows added by JS -->
                </tbody>
            </table>
            
            <button type="button" onclick="addNewColumnRow()" class="text-sm text-blue-600 hover:underline mb-4">
                <i class="bi bi-plus"></i> Add Column
            </button>

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCreateTableModal()" class="px-4 py-2 bg-gray-200 rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Create Table</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateTableModal(schema) {
    document.getElementById('newTableSchema').value = schema;
    document.getElementById('newColumnsBody').innerHTML = '';
    addNewColumnRow(); // Add first row
    document.getElementById('createTableModal').classList.remove('hidden');
}

function closeCreateTableModal() {
    document.getElementById('createTableModal').classList.add('hidden');
}

function addNewColumnRow() {
    const tbody = document.getElementById('newColumnsBody');
    const tr = document.createElement('tr');
    tr.className = 'border-b';
    tr.innerHTML = `
        <td class="p-2"><input type="text" name="cols_name[]" required class="w-full p-1 border rounded text-sm" placeholder="col_name"></td>
        <td class="p-2">
            <select name="cols_type[]" class="w-full p-1 border rounded text-sm">
                <option value="SERIAL">SERIAL</option>
                <option value="INTEGER">INTEGER</option>
                <option value="VARCHAR">VARCHAR</option>
                <option value="TEXT">TEXT</option>
                <option value="BOOLEAN">BOOLEAN</option>
                <option value="TIMESTAMP">TIMESTAMP</option>
                <option value="DATE">DATE</option>
                <option value="JSONB">JSONB</option>
            </select>
        </td>
        <td class="p-2"><input type="text" name="cols_len[]" class="w-full p-1 border rounded text-sm" placeholder=""></td>
        <td class="p-2"><input type="text" name="cols_def[]" class="w-full p-1 border rounded text-sm" placeholder=""></td>
        <td class="p-2 text-center"><input type="checkbox" name="cols_null[]" checked></td>
        <td class="p-2 text-center"><input type="checkbox" name="cols_pk[]"></td>
        <td class="p-2 text-center">
            <button type="button" onclick="this.closest('tr').remove()" class="text-red-500 hover:text-red-700">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
}

document.getElementById('createTableForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const pks = [];
    const columns = [];
    const rows = document.querySelectorAll('#newColumnsBody tr');
    
    rows.forEach((row, index) => {
        const name = row.querySelector('[name="cols_name[]"]').value;
        const type = row.querySelector('[name="cols_type[]"]').value;
        const len = row.querySelector('[name="cols_len[]"]').value;
        const def = row.querySelector('[name="cols_def[]"]').value;
        const isNull = row.querySelector('[name="cols_null[]"]').checked;
        const isPk = row.querySelector('[name="cols_pk[]"]').checked;
        
        columns.push({
            name: name,
            type: type,
            length: len,
            default: def,
            nullable: isNull
        });
        
        if (isPk) pks.push(name);
    });
    
    const formData = new FormData();
    formData.append('action', 'create_table');
    formData.append('schema', document.getElementById('newTableSchema').value);
    formData.append('table', this.querySelector('[name="table"]').value);
    formData.append('columns', JSON.stringify(columns));
    formData.append('pks', JSON.stringify(pks));

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Table created successfully');
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
});
</script>


<!-- Edit Column Modal -->
<div id="editColumnModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded shadow-lg w-1/2">
        <h3 class="text-lg font-bold mb-4">Edit Column</h3>
        <form id="editColumnForm">
            <input type="hidden" name="action" value="alter_column">
            <input type="hidden" name="schema" value="<?php echo $schema; ?>">
            <input type="hidden" name="table" value="<?php echo $table; ?>">
            <input type="hidden" name="column" id="edit_orig_name">
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-bold mb-1">Name</label>
                    <input type="text" name="new_name" id="edit_col_name" required class="w-full p-2 border rounded">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">Type</label>
                    <input type="text" name="type" id="edit_col_type" required class="w-full p-2 border rounded" list="type_options">
                    <datalist id="type_options">
                        <option value="integer">
                        <option value="bigint">
                        <option value="character varying">
                        <option value="text">
                        <option value="boolean">
                        <option value="timestamp without time zone">
                        <option value="date">
                        <option value="jsonb">
                    </datalist>
                </div>
                 <div class="flex items-center gap-2">
                    <label class="block text-sm font-bold mb-1">Nullable</label>
                    <select name="is_nullable" id="edit_col_nullable" class="p-2 border rounded">
                        <option value="YES">Yes</option>
                        <option value="NO">No</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-1">Default</label>
                    <input type="text" name="default" id="edit_col_default" class="w-full p-2 border rounded" placeholder="e.g. nextval(...) or 'value'">
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('editColumnModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 rounded">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditColumnModal(col) {
    document.getElementById('edit_orig_name').value = col.column_name;
    document.getElementById('edit_col_name').value = col.column_name;
    
    // Type handling: DDL usually puts length in parens, but information_schema might separate them.
    // Here we just use what we printed so far (data_type).
    document.getElementById('edit_col_type').value = col.data_type;
    document.getElementById('edit_col_nullable').value = col.is_nullable;
    
    // Default: could be null
    document.getElementById('edit_col_default').value = col.column_default || '';
    
    document.getElementById('editColumnModal').classList.remove('hidden');
}

document.getElementById('editColumnForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) location.reload();
        else alert('Error: ' + data.error);
    });
});
</script>

<script>
// Toggle Schema Accordion
function toggleSchema(schema) {
    const group = document.getElementById('group_' + schema);
    const icon = document.getElementById('icon_' + schema);
    
    if (group.style.display === 'none') {
        group.style.display = 'block';
        icon.classList.remove('bi-chevron-right');
        icon.classList.add('bi-chevron-down');
    } else {
        group.style.display = 'none';
        icon.classList.remove('bi-chevron-down');
        icon.classList.add('bi-chevron-right');
    }
}


// Hash Functions
function toggleHashMenu(colName) {
    const menu = document.getElementById('hash_menu_' + colName);
    const isHidden = menu.classList.contains('hidden');
    
    // Close all other menus
    document.querySelectorAll('[id^="hash_menu_"]').forEach(el => el.classList.add('hidden'));
    
    if (isHidden) {
        menu.classList.remove('hidden');
    } else {
        menu.classList.add('hidden');
    }
}

function applyHash(colName, algo) {
    const input = document.getElementById('field_' + colName);
    const val = input.value;
    
    if (!val) {
        alert('Please enter a value first');
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'hash_string');
    formData.append('string', val);
    formData.append('algo', algo);
    
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            input.value = data.hash;
            document.getElementById('hash_menu_' + colName).classList.add('hidden');
        } else {
            alert('Error: ' + data.error);
        }
    });
}

// Close hash menus when clicking outside
window.addEventListener('click', function(e) {
    if (!e.target.closest('[onclick^="toggleHashMenu"]') && !e.target.closest('[id^="hash_menu_"]')) {
        document.querySelectorAll('[id^="hash_menu_"]').forEach(el => el.classList.add('hidden'));
    }
});

// Sidebar Search - Global
document.getElementById('sidebarSearch').addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    const schemas = document.querySelectorAll('.schema-container');

    schemas.forEach(schema => {
        const body = schema.querySelector('.schema-body');
        const tables = body.querySelectorAll('.table-item');
        let hasVisibleTables = false;

        tables.forEach(table => {
            const name = table.querySelector('.table-name').innerText.toLowerCase();
            if (name.includes(term)) {
                table.classList.remove('hidden');
                hasVisibleTables = true;
            } else {
                table.classList.add('hidden');
            }
        });

        if (hasVisibleTables || term === '') {
            schema.classList.remove('hidden');
            // Auto expand if searching and found matches
            if (term !== '' && hasVisibleTables) {
                body.style.display = 'block';
                // Adjust icon
                const icon = schema.querySelector('.bi-chevron-right');
                if (icon) {
                    icon.classList.remove('bi-chevron-right');
                    icon.classList.add('bi-chevron-down');
                }
            }
        } else {
            schema.classList.add('hidden');
        }
    });
});
</script>

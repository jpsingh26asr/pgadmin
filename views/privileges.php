<h1 class="text-2xl font-bold mb-6">Database Privileges</h1>
<p class="text-gray-600 mb-6">Grant comprehensive privileges to users for specific databases and schemas.</p>

<div class="bg-white p-6 rounded shadow max-w-2xl">
    <form id="grantPrivilegesForm" class="space-y-6">
        <input type="hidden" name="action" value="grant_all_privileges">
        
        <!-- User Selection -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Select User</label>
            <select name="username" required class="w-full p-2 border rounded focus:ring-blue-500 focus:border-blue-500 bg-white">
                <option value="">-- Select User --</option>
                <?php 
                try {
                    $users = $postgres->getUsers();
                    foreach ($users as $u):
                        // Skip postgres superuser usually, but allow if really needed
                        if ($u['username'] === 'postgres') continue; 
                ?>
                    <option value="<?php echo htmlspecialchars($u['username']); ?>"><?php echo htmlspecialchars($u['username']); ?></option>
                <?php 
                    endforeach; 
                } catch (Exception $e) {
                    echo "<option disabled>Error loading users</option>";
                }
                ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">The user who will receive the privileges.</p>
        </div>

        <!-- Database Selection -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Target Database</label>
            <select name="database" id="targetDb" required class="w-full p-2 border rounded focus:ring-blue-500 focus:border-blue-500 bg-white">
                <?php 
                $dbs = $postgres->getDatabases();
                $currentDb = $_SESSION['pgadmin_db'] ?? '';
                foreach ($dbs as $db): 
                ?>
                    <option value="<?php echo $db; ?>" <?php echo $db === $currentDb ? 'selected' : ''; ?>>
                        <?php echo $db; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">The database on which privileges will be granted.</p>
        </div>

        <!-- Schema Selection -->
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Schema Name</label>
            <input type="text" name="schema" value="public" required class="w-full p-2 border rounded focus:ring-blue-500 focus:border-blue-500">
            <p class="text-xs text-gray-500 mt-1">Usually 'public'. Changes will apply to all tables/sequences/functions in this schema.</p>
        </div>

        <!-- Options -->
        <div class="bg-gray-50 p-4 rounded border border-gray-200">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">Additional Options</h3>
            <label class="flex items-start gap-2 cursor-pointer">
                <input type="checkbox" name="include_future" value="true" checked class="mt-1">
                <div>
                    <span class="block text-sm font-medium text-gray-800">Include Future Tables (Alter Default Privileges)</span>
                    <span class="block text-xs text-gray-500">Automatically grant privileges on any tables/sequences created in the future. Highly recommended.</span>
                </div>
            </label>
        </div>

        <!-- Submit -->
        <div class="pt-4">
            <button type="submit" id="submitBtn" class="w-full bg-blue-600 text-white p-3 rounded hover:bg-blue-700 font-medium flex justify-center items-center gap-2">
                <i class="bi bi-shield-check"></i> Grant All Privileges
            </button>
        </div>
    </form>
</div>

<!-- Output Log -->
<div id="outputLog" class="mt-6 hidden">
    <div class="bg-gray-800 text-green-400 p-4 rounded font-mono text-sm whitespace-pre-wrap"></div>
</div>

<script>
document.getElementById('grantPrivilegesForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const logDiv = document.getElementById('outputLog');
    const logContent = logDiv.querySelector('div');
    
    // UI State
    btn.disabled = true;
    btn.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-current border-t-transparent rounded-full mr-2"></span> Processing...';
    logDiv.classList.add('hidden');

    const formData = new FormData(this);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            logContent.innerText = `SUCCESS: Privileges granted successfully.\n\nCommands Executed:\n- CONNECT ON DATABASE\n- USAGE/CREATE ON SCHEMA\n- ALL ON TABLES\n- ALL ON SEQUENCES\n- ALL ON FUNCTIONS\n${formData.get('include_future') ? '- ALTER DEFAULT PRIVILEGES (Future Tables & Sequences)' : ''}`;
            logContent.classList.remove('text-red-400');
            logContent.classList.add('text-green-400');
        } else {
            logContent.innerText = 'ERROR: ' + data.error;
            logContent.classList.remove('text-green-400');
            logContent.classList.add('text-red-400');
        }
        logDiv.classList.remove('hidden');
    })
    .catch(err => {
        logContent.innerText = 'Network Error: ' + err;
        logContent.classList.remove('text-green-400');
        logContent.classList.add('text-red-400');
        logDiv.classList.remove('hidden');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-shield-check"></i> Grant All Privileges';
    });
});
</script>

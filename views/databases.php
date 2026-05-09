
<?php
// Ensure this view is loaded via layout
if (!isset($postgres)) {
    die("Access denied");
}
?>

<div class="bg-white p-6 rounded shadow mb-6">
    <div class="flex justify-between items-center mb-4">
        <h1 class="text-2xl font-bold">Databases</h1>
        <button onclick="document.getElementById('createDbModal').classList.remove('hidden')" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
            <i class="bi bi-plus-lg mr-1"></i>New Database
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-100 border-b">
                    <th class="p-3 font-semibold">Name</th>
                    <th class="p-3 font-semibold">Owner</th>
                    <th class="p-3 font-semibold">Encoding</th>
                    <th class="p-3 font-semibold">Size</th>
                    <th class="p-3 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $dbs = $postgres->getDatabasesWithStats();
                foreach ($dbs as $db): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-3 font-medium">
                            <i class="bi bi-database text-blue-500 mr-2"></i>
                            <?php echo htmlspecialchars($db['name']); ?>
                            <?php if ($db['name'] === $_SESSION['pgadmin_db']): ?>
                                <span class="ml-2 text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full">Current</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-sm text-gray-700"><?php echo htmlspecialchars($db['owner']); ?></td>
                        <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($db['encoding']); ?></td>
                        <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($db['size']); ?></td>
                        <td class="p-3 text-right">
                             <button onclick="openChangeOwnerModal('<?php echo $db['name']; ?>', '<?php echo $db['owner']; ?>')" class="text-blue-600 hover:text-blue-800 mr-2 text-sm" title="Change Owner">
                                <i class="bi bi-person-badge"></i> Owner
                            </button>
                            <?php if ($db['name'] !== $_SESSION['pgadmin_db'] && $db['name'] !== 'postgres'): ?>
                            <button onclick="deleteDatabase('<?php echo $db['name']; ?>')" class="text-red-500 hover:text-red-700 text-sm" title="Delete Database">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create DB Modal -->
<div id="createDbModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded shadow-lg w-full max-w-md">
        <h3 class="text-xl font-bold mb-4">Create Database</h3>
        <form id="createDbForm">
            <input type="hidden" name="action" value="create_database">
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Database Name</label>
                <input type="text" name="name" required class="w-full p-2 border rounded mt-1 focus:ring-blue-500 focus:border-blue-500">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Owner</label>
                <select name="owner" class="w-full p-2 border rounded mt-1">
                    <?php foreach ($postgres->getUsers() as $user): ?>
                        <option value="<?php echo $user['username']; ?>" <?php echo $user['username'] === 'postgres' ? 'selected' : ''; ?>>
                            <?php echo $user['username']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
             <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">Encoding</label>
                <select name="encoding" class="w-full p-2 border rounded mt-1">
                    <option value="UTF8" selected>UTF8</option>
                    <option value="LATIN1">LATIN1</option>
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('createDbModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 rounded text-gray-700">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Owner Modal -->
<div id="changeOwnerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded shadow-lg w-full max-w-sm">
        <h3 class="text-lg font-bold mb-4">Change Owner</h3>
        <p class="text-sm text-gray-600 mb-4">Select new owner for <strong id="coDbName"></strong>:</p>
        
        <form id="changeOwnerForm">
            <input type="hidden" name="action" value="alter_database_owner">
            <input type="hidden" name="database" id="coDbInput">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700">New Owner</label>
                <select name="owner" id="coOwnerSelect" class="w-full p-2 border rounded mt-1">
                     <?php foreach ($postgres->getUsers() as $user): ?>
                        <option value="<?php echo $user['username']; ?>">
                            <?php echo $user['username']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('changeOwnerModal').classList.add('hidden')" class="px-4 py-2 bg-gray-200 rounded text-gray-700">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('createDbForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
});

function deleteDatabase(name) {
    if (!confirm('Are you sure you want to DELETE database "' + name + '"? This cannot be undone.')) return;
    
    const formData = new FormData();
    formData.append('action', 'drop_database');
    formData.append('name', name);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
}

function openChangeOwnerModal(dbName, currentOwner) {
    document.getElementById('coDbName').innerText = dbName;
    document.getElementById('coDbInput').value = dbName;
    
    // Select current owner
    const select = document.getElementById('coOwnerSelect');
    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].value === currentOwner) {
            select.selectedIndex = i;
            break;
        }
    }
    
    document.getElementById('changeOwnerModal').classList.remove('hidden');
}

document.getElementById('changeOwnerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Owner updated successfully');
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
});
</script>

<h1 class="text-2xl font-bold mb-6">User Accounts & Privileges</h1>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- User List -->
    <div class="lg:col-span-2 bg-white p-6 rounded shadow">
        <h2 class="text-lg font-bold mb-4">User Overview</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-100 border-b">
                        <th class="p-2 text-sm font-semibold">Username</th>
                        <th class="p-2 text-sm font-semibold">Superuser</th>
                        <th class="p-2 text-sm font-semibold">Create DB</th>
                        <th class="p-2 text-sm font-semibold">Create Role</th>
                        <th class="p-2 text-sm font-semibold">Can Login</th>
                        <th class="p-2 text-sm font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $users = $postgres->getUsers(); 
                    foreach ($users as $u):
                        $uJson = htmlspecialchars(json_encode($u), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="p-2 font-medium"><?php echo htmlspecialchars($u['username']); ?></td>
                        <td class="p-2 text-sm"><?php echo $u['rolsuper'] === 't' ? '✅' : '❌'; ?></td>
                        <td class="p-2 text-sm"><?php echo $u['rolcreatedb'] === 't' ? '✅' : '❌'; ?></td>
                        <td class="p-2 text-sm"><?php echo $u['rolcreaterole'] === 't' ? '✅' : '❌'; ?></td>
                        <td class="p-2 text-sm"><?php echo $u['rolcanlogin'] === 't' ? '✅' : '❌'; ?></td>
                        <td class="p-2 text-right flex justify-end gap-2">
                            <button onclick='editUser(<?php echo $uJson; ?>)' class="px-2 py-1 text-sm bg-blue-100 text-blue-600 rounded hover:bg-blue-200" title="Edit Privileges">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button onclick="openChangePasswordModal('<?php echo $u['username']; ?>')" class="px-2 py-1 text-sm bg-yellow-100 text-yellow-600 rounded hover:bg-yellow-200" title="Change Password">
                                <i class="bi bi-key"></i>
                            </button>
                            <?php if ($u['username'] !== 'postgres' && $u['username'] !== $_SESSION['pgadmin_user']): ?>
                            <button onclick="deleteUser('<?php echo $u['username']; ?>')" class="text-red-500 hover:text-red-700" title="Delete User">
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

    <!-- Add User Form -->
    <div class="bg-white p-6 rounded shadow h-fit">
        <h2 class="text-lg font-bold mb-4">Add New User</h2>
        <form id="createUserForm" class="space-y-4">
            <input type="hidden" name="action" value="create_user">
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Username</label>
                <input type="text" name="username" required class="w-full p-2 border rounded mt-1 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required class="w-full p-2 border rounded mt-1 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-medium text-gray-700">Global Privileges</label>
                <div class="flex items-center">
                    <input type="checkbox" name="options[superuser]" id="new_super" class="mr-2">
                    <label for="new_super" class="text-sm">Superuser</label>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="options[createdb]" id="new_createdb" class="mr-2">
                    <label for="new_createdb" class="text-sm">Create Databases</label>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="options[createrole]" id="new_createrole" class="mr-2">
                    <label for="new_createrole" class="text-sm">Create Roles</label>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="options[replication]" id="new_replication" class="mr-2">
                    <label for="new_replication" class="text-sm">Replication</label>
                </div>
            </div>

            <button type="submit" class="w-full bg-green-600 text-white p-2 rounded hover:bg-green-700 font-medium">Create User</button>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
    <div class="bg-white p-6 rounded shadow-lg w-full max-w-md">
        <h3 class="text-xl font-bold mb-4">Edit User: <span id="editUsernameDisplay"></span></h3>
        
        <div class="mb-4 border-b pb-2">
            <h4 class="font-semibold text-gray-700 mb-2">Change Password</h4>
            <input type="password" id="editPassword" placeholder="New Password (leave empty to keep current)" class="w-full p-2 border rounded text-sm">
        </div>

        <div class="mb-4 border-b pb-2">
            <h4 class="font-semibold text-gray-700 mb-2">Global Privileges</h4>
            <div class="grid grid-cols-2 gap-2">
                <label class="flex items-center text-sm"><input type="checkbox" id="editSuper" class="mr-2"> Superuser</label>
                <label class="flex items-center text-sm"><input type="checkbox" id="editCreateDb" class="mr-2"> Create DB</label>
                <label class="flex items-center text-sm"><input type="checkbox" id="editCreateRole" class="mr-2"> Create Role</label>
                <label class="flex items-center text-sm"><input type="checkbox" id="editReplication" class="mr-2"> Replication</label>
            </div>
        </div>

        <div class="mb-4">
            <h4 class="font-semibold text-gray-700 mb-2">Database Access</h4>
            <p class="text-xs text-gray-500 mb-2">Grant ALL privileges on specific database</p>
            <div class="flex gap-2">
                <select id="grantDbSelect" class="flex-1 p-2 border rounded text-sm">
                    <option value="">Select Database...</option>
                    <?php foreach ($postgres->getDatabases() as $db): ?>
                        <option value="<?php echo $db; ?>"><?php echo $db; ?></option>
                    <?php endforeach; ?>
                </select>
                <button onclick="grantPrivilege()" class="px-3 py-1 bg-blue-100 text-blue-600 rounded text-sm hover:bg-blue-200">
                    Grant
                </button>
            </div>
        </div>

        <div class="flex justify-end gap-2 mt-6">
            <button onclick="closeEditModal()" class="px-4 py-2 bg-gray-200 rounded text-gray-700">Cancel</button>
            <button onclick="saveUserChanges()" class="px-4 py-2 bg-blue-600 text-white rounded">Save Changes</button>
        </div>
    </div>
</div>

<script>
let currentEditUser = null;

document.getElementById('createUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // Handle checkboxes for array
    const options = {};
    if(formData.get('options[superuser]')) options.superuser = true;
    if(formData.get('options[createdb]')) options.createdb = true;
    if(formData.get('options[createrole]')) options.createrole = true;
    if(formData.get('options[replication]')) options.replication = true;
    
    formData.delete('options[superuser]');
    formData.delete('options[createdb]');
    formData.delete('options[createrole]');
    formData.delete('options[replication]');
    formData.append('options', JSON.stringify(options));

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('User created successfully');
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    })
    .catch(err => {
        console.error(err);
        alert('Network or Server Error: ' + err);
    });
});

function deleteUser(username) {
    if (!confirm('Are you sure you want to DELETE user "' + username + '"?')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete_user');
    formData.append('username', username);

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

function editUser(user) {
    currentEditUser = user.username;
    document.getElementById('editUsernameDisplay').innerText = user.username;
    
    document.getElementById('editSuper').checked = user.rolsuper === 't';
    document.getElementById('editCreateDb').checked = user.rolcreatedb === 't';
    document.getElementById('editCreateRole').checked = user.rolcreaterole === 't';
    document.getElementById('editReplication').checked = false; // We don't get this easily from simple view but can default to false
    
    document.getElementById('editUserModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editUserModal').classList.add('hidden');
    currentEditUser = null;
}

function saveUserChanges() {
    if (!currentEditUser) return;

    const password = document.getElementById('editPassword').value;
    const options = {
        superuser: document.getElementById('editSuper').checked,
        createdb: document.getElementById('editCreateDb').checked,
        createrole: document.getElementById('editCreateRole').checked,
        replication: document.getElementById('editReplication').checked
    };

    const formData = new FormData();
    formData.append('action', 'update_user');
    formData.append('username', currentEditUser);
    formData.append('password', password);
    formData.append('options', JSON.stringify(options));

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('User updated successfully');
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    });
}

function grantPrivilege() {
    if (!currentEditUser) return;
    const db = document.getElementById('grantDbSelect').value;
    if (!db) return alert('Please select a database');

    const formData = new FormData();
    formData.append('action', 'grant_privileges');
    formData.append('username', currentEditUser);
    formData.append('database', db);
    formData.append('privileges', 'ALL');

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Privileges granted successfully');
        } else {
            alert('Error: ' + data.error);
        }
    });
}

// Change Password Modal
function openChangePasswordModal(username) {
    document.getElementById('cpUsername').innerText = username;
    document.getElementById('cpUserVal').value = username;
    document.getElementById('changePasswordForm').reset();
    document.getElementById('changePasswordModal').classList.remove('hidden');
}

document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    // We only need username and password. update_user also checks for options, so pass empty options to NOT change privileges.
    // However, existing backend code might reset privileges if options is empty?
    // Let's check api/router.php -> update_user calls postgres->alterUser
    // alterUser in Postgres.php: 
    // public function alterUser($user, $password, $options) {
    //    if ($password) $sql = "ALTER USER \"$user\" WITH PASSWORD '$password'";
    //    if (!empty($options)) ... 
    // }
    // So if options is empty/null, it only changes password. That is SAFE.
    
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Password updated successfully');
            document.getElementById('changePasswordModal').classList.add('hidden');
        } else {
            alert('Error: ' + data.error);
        }
    });
});
</script>

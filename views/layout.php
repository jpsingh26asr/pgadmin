<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>pgAdmin - <?php echo ucfirst($view); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body class="bg-gray-100">

<div class="flex h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-800 text-white flex flex-col">
        <div class="p-4 text-xl font-bold border-b border-gray-700">
            <i class="bi bi-database mr-2"></i>pgAdmin
        </div>
        
        <!-- Database Selector -->
        <div class="p-4 border-b border-gray-700">
            <label class="block text-xs text-gray-400 mb-1">Database</label>
            <select onchange="window.location.href='?switch_db='+this.value" class="w-full bg-gray-700 text-white text-sm p-1 rounded border-none focus:ring-1 focus:ring-blue-500">
                <?php 
                try {
                    $dbs = $postgres->getDatabases();
                    $currentDb = $_SESSION['pgadmin_db'] ?? '';
                    foreach ($dbs as $db): 
                ?>
                    <option value="<?php echo $db; ?>" <?php echo $db === $currentDb ? 'selected' : ''; ?>>
                        <?php echo $db; ?>
                    </option>
                <?php 
                    endforeach; 
                } catch (Exception $e) {
                    echo "<option>Error loading DBs</option>";
                }
                ?>
            </select>
            <div class="text-xs text-gray-500 mt-1 truncate" title="<?php echo $_SESSION['pgadmin_user'] . '@' . $_SESSION['pgadmin_host']; ?>">
                <?php echo $_SESSION['pgadmin_user'] . '@' . $_SESSION['pgadmin_host']; ?>
            </div>
        </div>

        <nav class="flex-1 p-4 space-y-2">
            <a href="?view=dashboard" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'dashboard' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-speedometer2 mr-2"></i>Dashboard
            </a>
            <a href="?view=browser" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'browser' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-table mr-2"></i>Browser
            </a>
            <a href="?view=console" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'console' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-terminal mr-2"></i>SQL Console
            </a>
            <a href="?view=tools" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'tools' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-tools mr-2"></i>Tools
            </a>
            <a href="?view=databases" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'databases' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-hdd-stack mr-2"></i>Databases
            </a>
            <a href="?view=users" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'users' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-people mr-2"></i>Users
            </a>
            <a href="?view=privileges" class="block p-2 rounded hover:bg-gray-700 <?php echo $view === 'privileges' ? 'bg-gray-700' : ''; ?>">
                <i class="bi bi-shield-lock mr-2"></i>Privileges
            </a>

        </nav>
        <div class="p-4 border-t border-gray-700">
            <a href="logout.php" class="text-gray-400 hover:text-white block">
                <i class="bi bi-box-arrow-right mr-2"></i>Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 overflow-auto p-8">
        <?php
        $file = __DIR__ . "/{$view}.php";
        if (file_exists($file)) {
            include $file;
        } else {
            echo "<div class='text-red-500'>View not found: $view</div>";
        }
        ?>
    </div>
</div>

</body>
</html>

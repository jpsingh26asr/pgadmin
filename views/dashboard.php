<h1 class="text-2xl font-bold mb-6">Dashboard</h1>

<?php $stats = $postgres->getStats(); ?>

<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
    <div class="bg-white p-6 rounded shadow">
        <div class="text-gray-500 text-sm">Schemas</div>
        <div class="text-3xl font-bold text-blue-600"><?php echo $stats['schemas']; ?></div>
    </div>
    <div class="bg-white p-6 rounded shadow">
        <div class="text-gray-500 text-sm">Tables</div>
        <div class="text-3xl font-bold text-green-600"><?php echo $stats['tables']; ?></div>
    </div>
    <div class="bg-white p-6 rounded shadow">
        <div class="text-gray-500 text-sm">Views</div>
        <div class="text-3xl font-bold text-purple-600"><?php echo $stats['views']; ?></div>
    </div>
    <div class="bg-white p-6 rounded shadow">
        <div class="text-gray-500 text-sm">Database Size</div>
        <div class="text-3xl font-bold text-orange-600"><?php echo $stats['size']; ?></div>
    </div>
</div>

<div class="mt-8">
    <h2 class="text-xl font-bold mb-4">Quick Actions</h2>
    <div class="flex gap-4">
        <a href="?view=console" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
            Run Query
        </a>
        <a href="?view=tools" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
            Import / Export
        </a>
    </div>
</div>

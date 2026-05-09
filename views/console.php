<h1 class="text-2xl font-bold mb-6">SQL Console</h1>

<div class="grid grid-cols-1 gap-6">
    <!-- Editor -->
    <div class="bg-white p-4 rounded shadow">
        <form id="sqlForm">
            <input type="hidden" name="action" value="execute_sql">
            <textarea name="sql" rows="6" class="w-full p-4 border border-gray-300 rounded font-mono text-sm" placeholder="SELECT * FROM ..."></textarea>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="bi bi-play-fill mr-1"></i>Execute
                </button>
            </div>
        </form>
    </div>

    <!-- Results -->
    <div id="results" class="bg-white p-4 rounded shadow hidden">
        <h3 class="font-bold mb-4">Results</h3>
        <div id="resultsContent" class="overflow-x-auto"></div>
    </div>
</div>

<script>
document.getElementById('sqlForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        const resultsDiv = document.getElementById('results');
        const contentDiv = document.getElementById('resultsContent');
        resultsDiv.classList.remove('hidden');
        
        if (!data.success) {
            contentDiv.innerHTML = `<div class="text-red-600 p-4 bg-red-50 rounded">${data.error}</div>`;
            return;
        }

        if (data.results) {
            let html = '';
            data.results.forEach((result, index) => {
                html += `<div class="mb-6 border-b pb-4 last:border-0">`;
                html += `<h4 class="font-bold text-gray-700 mb-2">Result #${index + 1}</h4>`;
                
                if (result.type === 'command') {
                    html += `<div class="text-green-600 p-2 bg-green-50 rounded">Success! ${result.affected} rows affected.</div>`;
                } else if (result.type === 'select') {
                    if (!result.rows || result.rows.length === 0) {
                        html += '<div class="text-gray-500">No rows returned.</div>';
                    } else {
                        html += '<div class="overflow-x-auto"><table class="min-w-full border-collapse border border-gray-200"><thead><tr class="bg-gray-50">';
                        Object.keys(result.rows[0]).forEach(col => {
                            html += `<th class="border p-2 text-left text-xs font-medium text-gray-500 uppercase">${col}</th>`;
                        });
                        html += '</tr></thead><tbody>';
                        
                        result.rows.forEach(row => {
                            html += '<tr class="hover:bg-gray-50">';
                            Object.values(row).forEach(val => {
                                html += `<td class="border p-2 text-sm text-gray-700">${val === null ? 'NULL' : val}</td>`;
                            });
                            html += '</tr>';
                        });
                        html += '</tbody></table></div>';
                    }
                } else if (result.type === 'error') {
                    html += `<div class="text-red-600 p-2 bg-red-50 rounded">Error: ${result.error}</div>`;
                }
                html += `</div>`;
            });
            contentDiv.innerHTML = html;
        } else if (data.type) {
            // Fallback for single result (shouldn't happen with new backend but good for safety)
             if (data.type === 'command') {
                contentDiv.innerHTML = `<div class="text-green-600 p-4 bg-green-50 rounded">Success! ${data.affected} rows affected.</div>`;
            } else {
                // ... (existing single table render logic if needed, but we can just wrap it in array)
                contentDiv.innerHTML = 'Legacy response format received.';
            }
        }
    })
    .catch(err => alert('Error: ' + err));
});
</script>

<style>
    /* Scoped styles to match login.php but inside the layout */
    .password-container {
        background: white;
        padding: 2rem;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 400px;
        margin: 0 auto; /* Center it */
    }
    .password-container h2 {
        text-align: center;
        color: #333;
        margin-bottom: 1.5rem;
        font-size: 1.5rem;
        font-weight: bold;
    }
    .form-group {
        margin-bottom: 1rem;
    }
    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        color: #666;
        font-size: 1rem;
    }
    .form-group input {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #ddd;
        border-radius: 4px;
        box-sizing: border-box;
    }
    .btn-primary {
        width: 100%;
        padding: 0.75rem;
        background-color: #007bff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1rem;
        text-align: center;
        display: block;
    }
    .btn-primary:hover {
        background-color: #0056b3;
    }
    .message {
        text-align: center;
        margin-bottom: 1rem;
        padding: 0.5rem;
        border-radius: 4px;
    }
    .message.error {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }
    .message.success {
        color: #155724;
        background-color: #d4edda;
        border-color: #c3e6cb;
    }
</style>

<div class="flex justify-center items-center h-full">
    <div class="password-container">
        <h2>Change Password</h2>
        
        <div id="message" class="message hidden"></div>

        <form id="changePasswordForm">
            <input type="hidden" name="action" value="change_password">
            
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>
            
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            
            <button type="submit" class="btn-primary">Update Password</button>
        </form>
    </div>
</div>

<script>
document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const newPass = formData.get('new_password');
    const confirmPass = formData.get('confirm_password');
    const msgDiv = document.getElementById('message');
    
    if (newPass !== confirmPass) {
        msgDiv.textContent = "New passwords do not match.";
        msgDiv.className = "message error";
        msgDiv.classList.remove('hidden');
        return;
    }
    
    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(async res => {
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error("Server Error: " + text);
        }
    })
    .then(data => {
        if (data.success) {
            msgDiv.textContent = "Password updated successfully.";
            msgDiv.className = "message success";
            this.reset();
        } else {
            msgDiv.textContent = data.error || "An error occurred.";
            msgDiv.className = "message error";
        }
        msgDiv.classList.remove('hidden');
    })
    .catch(err => {
        msgDiv.textContent = err.message;
        msgDiv.className = "message error";
        msgDiv.classList.remove('hidden');
    });
});
</script>

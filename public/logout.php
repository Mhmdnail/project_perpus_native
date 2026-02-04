<?php
require_once __DIR__ . '/../core/session.php';
require_once __DIR__ . '/../core/helpers.php';

// Destroy session
Session::destroy();

// Output HTML with overflow reset before redirect
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging out...</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            overflow: auto !important;
        }
        .logout-message {
            text-align: center;
            color: white;
            animation: fadeIn 0.3s ease;
        }
        .logout-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: spin 1s linear infinite;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="logout-message">
        <i class="fas fa-spinner"></i>
        <h2>Logging out...</h2>
        <p>Anda akan segera diarahkan ke halaman login</p>
    </div>
    
    <script>
        // CRITICAL FIX: Force reset overflow before redirect
        document.body.style.overflow = 'auto';
        document.body.style.overflowX = 'hidden';
        document.body.style.overflowY = 'auto';
        document.body.removeAttribute('data-modal-open');
        
        // Remove any modals
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
        
        // Clear any localStorage/sessionStorage that might persist state
        try {
            localStorage.removeItem('modalOpen');
            sessionStorage.removeItem('modalOpen');
        } catch(e) {}
        
        console.log('✅ Logout - Overflow reset');
        
        // Redirect after 1 second
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 1000);
    </script>
</body>
</html>

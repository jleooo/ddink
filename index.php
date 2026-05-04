<?php
session_start();
require_once 'config/Database.php';

$db = new Database();
$db->initTables();
$conn = $db->getConnection();
$security = $db->getSecurity();

// Clean old sessions (older than 24 hours)
$conn->prepare("DELETE FROM user_sessions WHERE last_activity < DATE_SUB(NOW(), INTERVAL 24 HOUR)")->execute();

// If not logged in, show loading screen
if(!isset($_SESSION['user_name']) && !isset($_GET['login']) && !isset($_POST['login_name'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>D'Dink Valley | Loading</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                height: 100vh;
                display: flex;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .loading-container {
                margin: auto;
                text-align: center;
                animation: fadeInUp 1s ease-out;
            }
            .logo {
                width: 140px;
                height: 140px;
                background: white;
                border-radius: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 25px;
                box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                animation: bounce 2s infinite;
            }
            .logo i {
                font-size: 5rem;
                color: #667eea;
            }
            h1 {
                font-weight: 800;
                color: white;
                letter-spacing: -0.5px;
                font-size: 3rem;
                text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
            }
            .tagline {
                color: rgba(255,255,255,0.9);
                font-size: 1.1rem;
                margin-top: 10px;
            }
            .spinner {
                margin-top: 40px;
            }
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(30px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            @keyframes bounce {
                0%, 100% { transform: translateY(0); }
                50% { transform: translateY(-10px); }
            }
        </style>
        <script>
            setTimeout(() => {
                window.location.href = '?login=true';
            }, 2500);
        </script>
    </head>
    <body>
        <div class="loading-container">
            <div class="logo">
                <i class="fas fa-table-tennis"></i>
            </div>
            <h1>D'Dink Valley</h1>
            <div class="tagline">Pickleball Hub & Match Manager</div>
            <div class="spinner">
                <div class="spinner-border text-light" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Handle login
if(isset($_GET['login']) || isset($_POST['login_name'])) {
    if(isset($_POST['login_name']) && !empty($_POST['login_name'])) {
        // Validate login name
        $login_name = Security::sanitizeInput($_POST['login_name']);
        if(strlen($login_name) < 2 || strlen($login_name) > 50) {
            $error = "Name must be between 2 and 50 characters";
        } elseif(!preg_match('/^[a-zA-Z\s\-\'\.]+$/', $login_name)) {
            $error = "Name can only contain letters, spaces, hyphens, apostrophes, and periods";
        } else {
            $_SESSION['user_name'] = $login_name;
            $_SESSION['login_time'] = time();
            
            // Generate CSRF token
            $security->generateCSRFToken();
            
            header("Location: dashboard.php");
            exit;
        }
    }
    // Show login form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Login - D'Dink Valley</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <style>
            body { 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .login-card { 
                max-width: 450px; 
                margin: 100px auto; 
                border-radius: 25px; 
                box-shadow: 0 20px 40px rgba(0,0,0,0.2);
                border: none;
                backdrop-filter: blur(10px);
                background: rgba(255,255,255,0.95);
            }
            .btn-login {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
                border-radius: 50px;
                padding: 12px;
                font-weight: 600;
                transition: transform 0.2s;
            }
            .btn-login:hover {
                transform: translateY(-2px);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="card login-card">
                <div class="card-body p-5 text-center">
                    <div class="logo-circle mb-4">
                        <i class="fas fa-table-tennis fa-4x" style="color: #667eea;"></i>
                    </div>
                    <h3 class="mb-2">Welcome to D'Dink Valley</h3>
                    <p class="text-muted mb-4">Please enter your name to continue</p>
                    
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-4">
                            <input type="text" name="login_name" class="form-control form-control-lg" 
                                   placeholder="Enter your full name" required 
                                   pattern="[A-Za-z\s\-\'\.]{2,50}" 
                                   title="Name must be 2-50 characters and contain only letters, spaces, hyphens, apostrophes, or periods">
                        </div>
                        <button type="submit" class="btn btn-primary btn-login w-100">
                            <i class="fas fa-arrow-right me-2"></i>Enter the Hub
                        </button>
                    </form>
                    <div class="mt-4 small text-muted">
                        <i class="fas fa-shield-alt"></i> Secure session with CSRF protection
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
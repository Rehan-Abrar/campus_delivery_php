"<?php
// Login page - Authenticates users and redirects based on role
session_start();
require_once('../config/db.php');

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'admin':
            header("Location: /campus_delivery_php/admin/dashboard.php");
            break;
        case 'vendor':
            header("Location: /campus_delivery_php/vendor/dashboard.php");
            break;
        case 'customer':
            header("Location: /campus_delivery_php/customer/index.php");
            break;
        case 'delivery':
            header("Location: /campus_delivery_php/delivery/dashboard.php");
            break;
    }
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = clean_input($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } else {
        // Query to get user by email
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                
                // Redirect based on role
                switch ($user['role']) {
                    case 'admin':
                        header("Location: /campus_delivery_php/admin/dashboard.php");
                        break;
                    case 'vendor':
                        header("Location: /campus_delivery_php/vendor/dashboard.php");
                        break;
                    case 'customer':
                        header("Location: /campus_delivery_php/customer/index.php");
                        break;
                    case 'delivery':
                        header("Location: /campus_delivery_php/delivery/dashboard.php");
                        break;
                    default:
                        header("Location: /campus_delivery_php/index.php");
                }
                exit();
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "Invalid email or password";
        }
        $stmt->close();
    }
}

// Check for session expired message
if (isset($_GET['error']) && $_GET['error'] == 'session_expired') {
    $error = "Your session has expired. Please login again.";
}

// Check for generic success flags/messages
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $success = "You have been logged out successfully.";
} elseif (isset($_GET['success'])) {
    if ($_GET['success'] === 'registered') {
        $success = "Account created successfully! Please login.";
    } elseif ($_GET['success'] === 'vendor_pending') {
        $success = "Vendor account created. Your shop is pending admin approval.";
    } else {
        $success = htmlspecialchars($_GET['success']);
    }
}

$page_title = "Login";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Campus Delivery System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/campus_delivery_php/assets/css/theme.css">
    <link rel="stylesheet" href="/campus_delivery_php/assets/css/style.css">
</head>
<body class="auth-page">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-truck text-success" style="font-size: 3rem;"></i>
                            <h2 class="mt-2">Campus Delivery</h2>
                            <p class="text-muted">Sign in to your account</p>
                        </div>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="your.email@campus.edu" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Enter your password" required>
                                </div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100 py-2">
                                <i class="bi bi-box-arrow-in-right"></i> Sign In
                            </button>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="mb-0">Don't have an account? 
                                <a href="signup.php" class="text-success fw-bold">Sign up here</a>
                            </p>
                            <a href="/campus_delivery_php/index.php" class="text-muted small">
                                <i class="bi bi-arrow-left"></i> Back to Home
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Demo Credentials Info -->
                <div class="card mt-3 border-info">
                    <div class="card-body">
                        <h6 class="text-info"><i class="bi bi-info-circle"></i> Demo Credentials:</h6>
                        <small>
                            <strong>Admin:</strong> admin@campus.edu<br>
                            <strong>Vendor:</strong> vendor1@campus.edu<br>
                            <strong>Customer:</strong> customer1@campus.edu<br>
                            <strong>Delivery:</strong> delivery1@campus.edu<br>
                            <strong>Password (all):</strong> password
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
" 

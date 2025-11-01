"<?php
// Homepage - Landing page for Campus Delivery System
session_start();

// Redirect to appropriate dashboard if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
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

$page_title = "Home";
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
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-truck"></i> Campus Delivery
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="auth/login.php">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="auth/signup.php">
                            <i class="bi bi-person-plus"></i> Sign Up
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section bg-light py-5">
        <div class="container">
            <div class="row align-items-center min-vh-75">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold text-success mb-4">
                        Welcome to Campus Delivery
                    </h1>
                    <p class="lead mb-4">
                        Your favorite food from campus vendors, delivered right to your dorm room. 
                        Fast, reliable, and convenient delivery service for the entire campus community.
                    </p>
                    <div class="d-grid gap-2 d-md-flex">
                        <a href="auth/signup.php" class="btn btn-success btn-lg px-5">
                            <i class="bi bi-person-plus"></i> Get Started
                        </a>
                        <a href="auth/login.php" class="btn btn-outline-success btn-lg px-5">
                            <i class="bi bi-box-arrow-in-right"></i> Login
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="bi bi-bicycle text-success" style="font-size: 15rem; opacity: 0.1;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section py-5">
        <div class="container">
            <h2 class="text-center mb-5">Why Choose Campus Delivery?</h2>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="bi bi-lightning-charge-fill text-success" style="font-size: 3rem;"></i>
                            <h4 class="mt-3">Fast Delivery</h4>
                            <p class="text-muted">Get your food delivered in 30 minutes or less. Quick and efficient service.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="bi bi-shop-window text-success" style="font-size: 3rem;"></i>
                            <h4 class="mt-3">Multiple Vendors</h4>
                            <p class="text-muted">Choose from a variety of campus vendors and restaurants. All in one place.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <i class="bi bi-shield-check text-success" style="font-size: 3rem;"></i>
                            <h4 class="mt-3">Secure & Reliable</h4>
                            <p class="text-muted">Safe transactions and reliable delivery with real-time order tracking.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works-section py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">How It Works</h2>
            <div class="row g-4">
                <div class="col-md-3 text-center">
                    <div class="step-number bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">1</div>
                    <h5>Browse Vendors</h5>
                    <p class="text-muted">Explore food options from your favorite campus vendors</p>
                </div>
                <div class="col-md-3 text-center">
                    <div class="step-number bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">2</div>
                    <h5>Add to Cart</h5>
                    <p class="text-muted">Select your items and add them to your cart</p>
                </div>
                <div class="col-md-3 text-center">
                    <div class="step-number bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">3</div>
                    <h5>Place Order</h5>
                    <p class="text-muted">Checkout and confirm your delivery address</p>
                </div>
                <div class="col-md-3 text-center">
                    <div class="step-number bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                         style="width: 60px; height: 60px; font-size: 24px; font-weight: bold;">4</div>
                    <h5>Enjoy!</h5>
                    <p class="text-muted">Receive your food fresh and hot at your doorstep</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-truck"></i> Campus Delivery System</h5>
                    <p class="mb-0">Fast, reliable delivery service for campus community</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Campus Delivery. All rights reserved.</p>
                    <p class="mb-0"><small>Developed with <i class="bi bi-heart-fill text-danger"></i> for students</small></p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
" 

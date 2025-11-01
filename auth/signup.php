"<?php
// Signup page - New user registration form
session_start();
require_once('../config/db.php');

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: /campus_delivery_php/customer/index.php");
    exit();
}

$error = '';
$success = '';

$page_title = "Sign Up";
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
        <div class="row justify-content-center align-items-center min-vh-100 py-5">
            <div class="col-md-6">
                <div class="card shadow-lg border-0">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="bi bi-person-plus text-success" style="font-size: 3rem;"></i>
                            <h2 class="mt-2">Create Account</h2>
                            <p class="text-muted">Join Campus Delivery today</p>
                        </div>
                        
                        <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle"></i> Account created successfully! Please login.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="register_user.php">
                            <!-- Account Type -->
                            <div class="mb-3">
                                <label class="form-label">Account Type</label>
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="account_type" id="type_customer" value="customer" checked>
                                        <label class="form-check-label" for="type_customer">Customer</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="account_type" id="type_vendor" value="vendor">
                                        <label class="form-check-label" for="type_vendor">Vendor</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="account_type" id="type_delivery" value="delivery">
                                        <label class="form-check-label" for="type_delivery">Delivery Staff</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               placeholder="John Doe" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           placeholder="your.email@campus.edu" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           placeholder="555-0000" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                    <input type="text" class="form-control" id="address" name="address" 
                                           placeholder="Dorm A, Room 101" required>
                                </div>
                            </div>

                            <!-- Vendor Details (shown only for Vendor type) -->
                            <div id="vendorDetails" class="border rounded p-3 mb-3" style="display:none;">
                                <h6 class="mb-3"><i class="bi bi-shop"></i> Vendor Details</h6>
                                <div class="mb-3">
                                    <label class="form-label" for="shop_name">Shop Name</label>
                                    <input type="text" class="form-control" id="shop_name" name="shop_name" placeholder="Your Shop Name">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="location">Shop Location</label>
                                    <input type="text" class="form-control" id="location" name="location" placeholder="Food Court C, Building XYZ">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="shop_description">Shop Description</label>
                                    <textarea class="form-control" id="shop_description" name="shop_description" rows="2" placeholder="Tell customers about your offerings"></textarea>
                                </div>
                                <div class="alert alert-warning py-2">
                                    <small><i class="bi bi-shield-check"></i> New vendors require <strong>admin approval</strong> before appearing to customers.</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Minimum 6 characters" required minlength="6">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           placeholder="Re-enter password" required>
                                </div>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-success">Terms & Conditions</a>
                                </label>
                            </div>
                            
                            <div class="alert alert-info d-flex align-items-start gap-2 small">
                                <i class="bi bi-shield-lock"></i>
                                <div>
                                    Administrator accounts cannot be created via signup. 
                                    Vendor signups are allowed but require admin approval to go live.
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success w-100 py-2">
                                <i class="bi bi-person-check"></i> Create Account
                            </button>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="mb-0">Already have an account? 
                                <a href="login.php" class="text-success fw-bold">Sign in here</a>
                            </p>
                            <a href="/campus_delivery_php/index.php" class="text-muted small">
                                <i class="bi bi-arrow-left"></i> Back to Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password match validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });

        // Toggle vendor details based on account type
        const typeCustomer = document.getElementById('type_customer');
        const typeVendor = document.getElementById('type_vendor');
        const typeDelivery = document.getElementById('type_delivery');
        const vendorDetails = document.getElementById('vendorDetails');

        function updateVendorDetailsVisibility() {
            if (typeVendor && typeVendor.checked) {
                vendorDetails.style.display = 'block';
                // Make vendor fields required when vendor is selected
                document.getElementById('shop_name').setAttribute('required', 'required');
            } else {
                vendorDetails.style.display = 'none';
                document.getElementById('shop_name').removeAttribute('required');
            }
        }
        typeCustomer.addEventListener('change', updateVendorDetailsVisibility);
        typeVendor.addEventListener('change', updateVendorDetailsVisibility);
        if (typeDelivery) typeDelivery.addEventListener('change', updateVendorDetailsVisibility);
        updateVendorDetailsVisibility();
    </script>
</body>
</html>
" 

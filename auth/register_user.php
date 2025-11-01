"<?php
// Register user logic - Handles signup form submission
session_start();
require_once('../config/db.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and sanitize form data
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $address = clean_input($_POST['address']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    // Explicitly block any attempt to set role via signup (defense-in-depth)
    if (isset($_POST['role']) && strtolower(trim($_POST['role'])) === 'admin') {
        $error_message = "Administrator accounts cannot be created via signup.";
        header("Location: signup.php?error=" . urlencode($error_message));
        exit();
    }
    
    // Determine account type (customer by default)
    $account_type = isset($_POST['account_type']) ? strtolower(clean_input($_POST['account_type'])) : 'customer';
    if (!in_array($account_type, ['customer', 'vendor', 'delivery'])) {
        $account_type = 'customer';
    }

    // Vendor-specific fields
    $shop_name = isset($_POST['shop_name']) ? clean_input($_POST['shop_name']) : '';
    $shop_description = isset($_POST['shop_description']) ? clean_input($_POST['shop_description']) : '';
    $location = isset($_POST['location']) ? clean_input($_POST['location']) : '';

    // Validation
    $errors = [];
    
    if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
        $errors[] = "All fields are required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = "Email already registered";
    }
    $stmt->close();
    
    // If validation passes, insert user
    if (empty($errors)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Decide role
        if ($account_type === 'vendor') {
            $role_to_create = 'vendor';
        } elseif ($account_type === 'delivery') {
            $role_to_create = 'delivery';
        } else {
            $role_to_create = 'customer';
        }

        // Insert user
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $email, $hashed_password, $phone, $address, $role_to_create);
        
        if ($stmt->execute()) {
            $new_user_id = $stmt->insert_id;
            $stmt->close();

            // If vendor account, create vendor profile as inactive (pending approval)
            if ($role_to_create === 'vendor') {
                // Validate vendor details
                if (empty($shop_name)) {
                    $error_message = "Shop name is required for vendor signup.";
                    // Clean up created user if vendor details missing to avoid orphan vendor-less vendor user
                    $cleanup = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $cleanup->bind_param("i", $new_user_id);
                    $cleanup->execute();
                    $cleanup->close();
                    header("Location: signup.php?error=" . urlencode($error_message));
                    exit();
                }
                $vstmt = $conn->prepare("INSERT INTO vendors (user_id, shop_name, shop_description, location, is_active) VALUES (?, ?, ?, ?, 0)");
                $vstmt->bind_param("isss", $new_user_id, $shop_name, $shop_description, $location);
                if ($vstmt->execute()) {
                    $vstmt->close();
                    header("Location: login.php?success=vendor_pending");
                    exit();
                } else {
                    // Rollback user if vendor creation fails
                    $vstmt->close();
                    $cleanup = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $cleanup->bind_param("i", $new_user_id);
                    $cleanup->execute();
                    $cleanup->close();
                    $errors[] = "Failed to create vendor profile. Please try again.";
                }
            } else {
                // Customer or Delivery signup success
                header("Location: login.php?success=registered");
                exit();
            }
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
        $stmt->close();
    }
    
    // If there are errors, redirect back to signup with error message
    if (!empty($errors)) {
        $error_message = implode(", ", $errors);
        header("Location: signup.php?error=" . urlencode($error_message));
        exit();
    }
    
} else {
    // If not POST request, redirect to signup
    header("Location: signup.php");
    exit();
}
?>
" 

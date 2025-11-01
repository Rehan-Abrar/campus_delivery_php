"<?php
// Customer Checkout - Save order to orders and order_items, clear cart after success
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('customer');

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Get user details
$user_query = $conn->prepare("SELECT name, email, phone, address FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_data = $user_query->get_result()->fetch_assoc();

// Handle checkout form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    $delivery_address = clean_input($_POST['delivery_address']);
    $delivery_phone = clean_input($_POST['delivery_phone']);
    $notes = clean_input($_POST['notes']);
    // Online payments are disabled; force Cash on Delivery
    $payment_method = 'cash_on_delivery';
    
    // Get vendor_id from cart
    $first_item = reset($_SESSION['cart']);
    $vendor_id = $first_item['vendor_id'];
    
    // Calculate total
    $total_amount = 2; // Delivery fee
    foreach ($_SESSION['cart'] as $item) {
        $total_amount += $item['price'] * $item['quantity'];
    }
    
    // Generate order number
    $order_number = generate_order_number();
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        // Insert order
        $stmt = $conn->prepare("INSERT INTO orders (customer_id, vendor_id, order_number, total_amount, delivery_address, delivery_phone, payment_method, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iisdssss", $user_id, $vendor_id, $order_number, $total_amount, $delivery_address, $delivery_phone, $payment_method, $notes);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();
        
        // Insert order items
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
        foreach ($_SESSION['cart'] as $item) {
            $subtotal = $item['price'] * $item['quantity'];
            $stmt->bind_param("iiidd", $order_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal);
            $stmt->execute();
        }
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        // Cash on Delivery: Clear cart and redirect to orders
        $_SESSION['cart'] = [];
        header("Location: orders.php?success=Order placed successfully! Order #: " . $order_number);
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to place order. Please try again.";
    }
}

// Calculate cart total
$cart_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

$page_title = "Checkout";
include('../includes/header.php');
?>

<?php include('../includes/navbar_customer.php'); ?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-credit-card"></i> Checkout</h1>
            <p class="text-muted">Complete your order</p>
        </div>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="POST" action="" class="needs-validation" novalidate>
        <div class="row">
            <!-- Delivery Information -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="bi bi-truck"></i> Delivery Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user_data['name']); ?>" disabled>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="delivery_phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['phone']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Delivery Address <span class="text-danger">*</span></label>
                            <textarea name="delivery_address" class="form-control" rows="3" 
                                      required><?php echo htmlspecialchars($user_data['address']); ?></textarea>
                            <small class="text-muted">Please provide complete address including room number</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Special Instructions (Optional)</label>
                            <textarea name="notes" class="form-control" rows="2" 
                                      placeholder="E.g., Ring doorbell twice, leave at door, etc."></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="bi bi-wallet2"></i> Payment Method</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" 
                                   value="cash_on_delivery" id="cod" checked required>
                            <label class="form-check-label" for="cod">
                                <strong>Cash on Delivery</strong>
                                <br><small class="text-muted">Pay when your order arrives</small>
                            </label>
                        </div>
                        <!-- Online payments disabled: only Cash on Delivery is available -->
                    </div>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white py-3">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="mb-3">Items (<?php echo count($_SESSION['cart']); ?>)</h6>
                        <div class="mb-3" style="max-height: 200px; overflow-y: auto;">
                            <?php foreach ($_SESSION['cart'] as $item): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo htmlspecialchars($item['name']); ?> x<?php echo $item['quantity']; ?></span>
                                <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong>$<?php echo number_format($cart_total, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Delivery Fee:</span>
                            <strong>$2.00</strong>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <h5>Total:</h5>
                            <h5 class="text-success">$<?php echo number_format($cart_total + 2, 2); ?></h5>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" name="place_order" class="btn btn-success btn-lg">
                                <i class="bi bi-check-circle"></i> Place Order
                            </button>
                            <a href="cart.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Cart
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Info Card -->
                <div class="card border-0 shadow-sm mt-3">
                    <div class="card-body">
                        <h6 class="mb-3"><i class="bi bi-info-circle text-success"></i> Important Info</h6>
                        <ul class="list-unstyled small">
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Estimated delivery: 30-45 minutes</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> You can track your order status</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Contact vendor for any issues</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include('../includes/footer.php'); ?>
" 

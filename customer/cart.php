"<?php
// Customer Cart - Show session-based cart with update quantity and remove item
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('customer');

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle quantity update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $product_id => $quantity) {
        $quantity = intval($quantity);
        if ($quantity > 0 && isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] = $quantity;
        }
    }
    header("Location: cart.php?success=Cart updated");
    exit();
}

// Handle item removal
if (isset($_GET['remove'])) {
    $product_id = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    header("Location: cart.php?success=Item removed from cart");
    exit();
}

// Handle clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php?success=Cart cleared");
    exit();
}

// Calculate total
$cart_total = 0;
foreach ($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
}

$page_title = "Shopping Cart";
$include_cart_js = true;
include('../includes/header.php');
?>

<?php include('../includes/navbar_customer.php'); ?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-cart3"></i> Shopping Cart</h1>
            <p class="text-muted">Review your items before checkout</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (!empty($_SESSION['cart'])): ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Cart Items (<?php echo count($_SESSION['cart']); ?>)</h5>
                        <a href="cart.php?clear=1" class="btn btn-sm btn-outline-danger btn-delete">
                            <i class="bi bi-trash"></i> Clear Cart
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Subtotal</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                                    <tr class="cart-item" data-price="<?php echo $item['price']; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                        </td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td>
                                            <div class="input-group" style="max-width: 150px;">
                                                <button type="button" class="btn btn-outline-secondary btn-sm btn-decrease">-</button>
                                                <input type="number" name="quantity[<?php echo $product_id; ?>]" 
                                                       value="<?php echo $item['quantity']; ?>" 
                                                       class="form-control form-control-sm text-center quantity-input" 
                                                       min="1" data-product-id="<?php echo $product_id; ?>">
                                                <button type="button" class="btn btn-outline-secondary btn-sm btn-increase">+</button>
                                            </div>
                                        </td>
                                        <td>
                                            <strong class="item-subtotal">
                                                $<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <a href="cart.php?remove=<?php echo $product_id; ?>" 
                                               class="btn btn-sm btn-danger btn-remove-item" 
                                               data-product-id="<?php echo $product_id; ?>">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" name="update_cart" class="btn btn-primary">
                                <i class="bi bi-arrow-repeat"></i> Update Cart
                            </button>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Continue Shopping
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white py-3">
                    <h5 class="mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <strong id="cart-total">$<?php echo number_format($cart_total, 2); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Delivery Fee:</span>
                        <strong>$2.00</strong>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-3">
                        <h5>Total:</h5>
                        <h5 class="text-success" id="cart-final-total">$<?php echo number_format($cart_total + 2, 2); ?></h5>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <a href="checkout.php" class="btn btn-success btn-lg">
                            <i class="bi bi-credit-card"></i> Proceed to Checkout
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Payment Info -->
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body">
                    <h6 class="mb-3"><i class="bi bi-shield-check text-success"></i> Secure Checkout</h6>
                    <ul class="list-unstyled small">
                        <li><i class="bi bi-check-circle text-success"></i> Cash on Delivery</li>
                        <li><i class="bi bi-check-circle text-success"></i> Fast Delivery (30 min)</li>
                        <li><i class="bi bi-check-circle text-success"></i> Order Tracking</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Empty Cart -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-cart-x text-muted" style="font-size: 5rem; opacity: 0.3;"></i>
                    <h3 class="mt-4">Your Cart is Empty</h3>
                    <p class="text-muted">Add some delicious items to your cart!</p>
                    <a href="index.php" class="btn btn-success btn-lg mt-3">
                        <i class="bi bi-shop"></i> Browse Products
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include('../includes/footer.php'); ?>
" 

"<?php
// Customer Homepage - Browse vendors and products with Add to Cart functionality
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('customer');

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = intval($_POST['product_id']);
    $vendor_id = intval($_POST['vendor_id']);
    
    // Check if cart already has items from different vendor
    if (!empty($_SESSION['cart'])) {
        $first_item = reset($_SESSION['cart']);
        if ($first_item['vendor_id'] != $vendor_id) {
            header("Location: index.php?error=You can only order from one vendor at a time. Please clear your cart first.");
            exit();
        }
    }
    
    // Add to cart or update quantity
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']++;
    } else {
        // Get product details
        $stmt = $conn->prepare("SELECT name, price FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        
        $_SESSION['cart'][$product_id] = [
            'product_id' => $product_id,
            'vendor_id' => $vendor_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'quantity' => 1
        ];
        $stmt->close();
    }
    
    header("Location: index.php?success=Added to cart!");
    exit();
}

// Fetch vendors and their products
$vendors_query = "SELECT DISTINCT v.*, u.name as owner_name 
                  FROM vendors v 
                  JOIN users u ON v.user_id = u.id 
                  WHERE v.is_active = 1 
                  ORDER BY v.shop_name";
$vendors = $conn->query($vendors_query);

$page_title = "Browse Vendors";
$include_cart_js = true;
include('../includes/header.php');
?>

<?php include('../includes/navbar_customer.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-shop-window"></i> Browse Vendors & Products</h1>
            <p class="text-muted">Order from your favorite campus vendors</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($_GET['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Search Bar -->
    <div class="row mb-4">
        <div class="col-md-6 mx-auto">
            <div class="input-group">
                <span class="input-group-text bg-success text-white"><i class="bi bi-search"></i></span>
                <input type="text" id="searchInput" class="form-control" placeholder="Search products or vendors...">
            </div>
        </div>
    </div>

    <?php while ($vendor = $vendors->fetch_assoc()): ?>
    <!-- Vendor Section -->
    <div class="row mb-5 searchable-item">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-success text-white py-3">
                    <h4 class="mb-0">
                        <i class="bi bi-shop"></i> <?php echo htmlspecialchars($vendor['shop_name']); ?>
                    </h4>
                    <p class="mb-0 small"><?php echo htmlspecialchars($vendor['shop_description']); ?></p>
                    <small><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($vendor['location']); ?></small>
                </div>
                <div class="card-body">
                    <?php
                    // Fetch products for this vendor
                    $vendor_id = $vendor['id'];
                    $products_query = $conn->prepare("SELECT * FROM products WHERE vendor_id = ? AND is_available = 1 ORDER BY name");
                    $products_query->bind_param("i", $vendor_id);
                    $products_query->execute();
                    $products = $products_query->get_result();
                    ?>
                    
                    <?php if ($products->num_rows > 0): ?>
                    <div class="row g-4">
                        <?php while ($product = $products->fetch_assoc()): ?>
                        <div class="col-md-6 col-lg-3">
                            <div class="card h-100 product-card border-0 shadow-sm">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <span class="badge bg-info"><?php echo htmlspecialchars($product['category']); ?></span>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                    <p class="text-muted small">
                                        <?php echo htmlspecialchars(substr($product['description'], 0, 60)); ?>...
                                    </p>
                                    <h4 class="text-success mb-3">$<?php echo number_format($product['price'], 2); ?></h4>
                                    
                                    <form method="POST" action="">
                                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                        <input type="hidden" name="vendor_id" value="<?php echo $vendor_id; ?>">
                                        <button type="submit" name="add_to_cart" class="btn btn-success w-100">
                                            <i class="bi bi-cart-plus"></i> Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-muted text-center py-3">No products available from this vendor</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>

    <?php if ($vendors->num_rows == 0): ?>
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-shop text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                    <p class="text-muted mt-3">No vendors available at the moment</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include('../includes/footer.php'); ?>
" 

"<?php
// Vendor Products - CRUD (Create, Read, Update, Delete) for products
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('vendor');

// Get vendor profile
$vendor_query = $conn->prepare("SELECT id, is_active, shop_name FROM vendors WHERE user_id = ?");
$vendor_query->bind_param("i", $user_id);
$vendor_query->execute();
$vendor_row = $vendor_query->get_result()->fetch_assoc();
$vendor_id = $vendor_row ? (int)$vendor_row['id'] : 0;
$vendor_active = $vendor_row ? (int)$vendor_row['is_active'] : 0;

// Handle product addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = clean_input($_POST['name']);
    $description = clean_input($_POST['description']);
    $price = floatval($_POST['price']);
    $category = clean_input($_POST['category']);
    $stock_quantity = intval($_POST['stock_quantity']);
    
    $stmt = $conn->prepare("INSERT INTO products (vendor_id, name, description, price, category, stock_quantity, image) VALUES (?, ?, ?, ?, ?, ?, 'placeholder.jpg')");
    $stmt->bind_param("issdsi", $vendor_id, $name, $description, $price, $category, $stock_quantity);
    
    if ($stmt->execute()) {
        header("Location: products.php?success=Product added successfully");
    } else {
        header("Location: products.php?error=Failed to add product");
    }
    $stmt->close();
    exit();
}

// Handle product deletion
if (isset($_GET['delete'])) {
    $product_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param("ii", $product_id, $vendor_id);
    if ($stmt->execute()) {
        header("Location: products.php?success=Product deleted successfully");
    }
    $stmt->close();
    exit();
}

// Handle product toggle availability
if (isset($_GET['toggle'])) {
    $product_id = intval($_GET['toggle']);
    $stmt = $conn->prepare("UPDATE products SET is_available = NOT is_available WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param("ii", $product_id, $vendor_id);
    $stmt->execute();
    $stmt->close();
    header("Location: products.php?success=Product availability updated");
    exit();
}

// Fetch vendor's products
$products_query = $conn->prepare("SELECT * FROM products WHERE vendor_id = ? ORDER BY created_at DESC");
$products_query->bind_param("i", $vendor_id);
$products_query->execute();
$products = $products_query->get_result();

$page_title = "Manage Products";
include('../includes/header.php');
?>

<?php include('../includes/navbar_vendor.php'); ?>

<div class="container-fluid py-4">
    <?php if (!$vendor_active): ?>
    <div class="alert alert-warning d-flex align-items-center" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <div>
            Your vendor account <strong><?php echo htmlspecialchars($vendor_row['shop_name'] ?? ''); ?></strong> is pending admin approval. 
            Customers will not see your shop until it is activated.
        </div>
    </div>
    <?php endif; ?>
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-box-seam"></i> Product Management</h1>
            <p class="text-muted">Manage your menu items and products</p>
        </div>
        <div class="col-auto">
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProductModal">
                <i class="bi bi-plus-circle"></i> Add New Product
            </button>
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

    <div class="row g-4">
        <?php if ($products->num_rows > 0): ?>
            <?php while ($product = $products->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 product-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <span class="badge bg-<?php echo $product['is_available'] ? 'success' : 'secondary'; ?>">
                                <?php echo $product['is_available'] ? 'Available' : 'Unavailable'; ?>
                            </span>
                        </div>
                        
                        <p class="text-muted small mb-3">
                            <?php echo htmlspecialchars(substr($product['description'], 0, 80)); ?>...
                        </p>
                        
                        <div class="mb-2">
                            <span class="badge bg-info"><?php echo htmlspecialchars($product['category']); ?></span>
                        </div>
                        
                        <div class="mb-3">
                            <h4 class="text-success mb-0">$<?php echo number_format($product['price'], 2); ?></h4>
                            <small class="text-muted">Stock: <?php echo $product['stock_quantity']; ?> units</small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="products.php?toggle=<?php echo $product['id']; ?>" 
                               class="btn btn-sm btn-<?php echo $product['is_available'] ? 'warning' : 'success'; ?>">
                                <i class="bi bi-power"></i> <?php echo $product['is_available'] ? 'Mark Unavailable' : 'Mark Available'; ?>
                            </a>
                            <a href="products.php?delete=<?php echo $product['id']; ?>" 
                               class="btn btn-sm btn-danger btn-delete">
                                <i class="bi bi-trash"></i> Delete Product
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-box-seam text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                    <p class="text-muted mt-3">No products yet. Add your first product!</p>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Add New Product</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price ($)</label>
                            <input type="number" step="0.01" name="price" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Quantity</label>
                            <input type="number" name="stock_quantity" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="">Select Category</option>
                            <option value="Pizza">Pizza</option>
                            <option value="Burgers">Burgers</option>
                            <option value="Coffee">Coffee</option>
                            <option value="Pastries">Pastries</option>
                            <option value="Sides">Sides</option>
                            <option value="Drinks">Drinks</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-success">
                        <i class="bi bi-plus-circle"></i> Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
" 

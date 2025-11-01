"<?php
// Vendor Dashboard - Shows vendor stats (total products, orders)
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('vendor');

// Get vendor ID
$vendor_query = $conn->prepare("SELECT id, shop_name FROM vendors WHERE user_id = ?");
$vendor_query->bind_param("i", $user_id);
$vendor_query->execute();
$vendor_result = $vendor_query->get_result();
$vendor = $vendor_result->fetch_assoc();
$vendor_id = $vendor['id'];
$shop_name = $vendor['shop_name'];

// Get statistics
$total_products_query = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE vendor_id = ?");
$total_products_query->bind_param("i", $vendor_id);
$total_products_query->execute();
$total_products = $total_products_query->get_result()->fetch_assoc()['total'];

$total_orders_query = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE vendor_id = ?");
$total_orders_query->bind_param("i", $vendor_id);
$total_orders_query->execute();
$total_orders = $total_orders_query->get_result()->fetch_assoc()['total'];

$pending_orders_query = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE vendor_id = ? AND status IN ('pending', 'confirmed')");
$pending_orders_query->bind_param("i", $vendor_id);
$pending_orders_query->execute();
$pending_orders = $pending_orders_query->get_result()->fetch_assoc()['total'];

$total_revenue_query = $conn->prepare("SELECT SUM(total_amount) as revenue FROM orders WHERE vendor_id = ? AND payment_status = 'paid'");
$total_revenue_query->bind_param("i", $vendor_id);
$total_revenue_query->execute();
$total_revenue_result = $total_revenue_query->get_result()->fetch_assoc();
$total_revenue = $total_revenue_result['revenue'] ?? 0;

// Get recent orders
$recent_orders_query = $conn->prepare("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.customer_id = u.id WHERE o.vendor_id = ? ORDER BY o.created_at DESC LIMIT 5");
$recent_orders_query->bind_param("i", $vendor_id);
$recent_orders_query->execute();
$recent_orders = $recent_orders_query->get_result();

$page_title = "Vendor Dashboard";
include('../includes/header.php');
?>

<?php include('../includes/navbar_vendor.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-speedometer2"></i> Dashboard</h1>
            <p class="text-muted">Welcome back, <?php echo htmlspecialchars($shop_name); ?>!</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Total Products</h6>
                            <h2 class="mb-0"><?php echo $total_products; ?></h2>
                        </div>
                        <i class="bi bi-box-seam" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Total Orders</h6>
                            <h2 class="mb-0"><?php echo $total_orders; ?></h2>
                        </div>
                        <i class="bi bi-cart-check" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Pending Orders</h6>
                            <h2 class="mb-0"><?php echo $pending_orders; ?></h2>
                        </div>
                        <i class="bi bi-clock-history" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card border-0 shadow-sm bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Total Revenue</h6>
                            <h2 class="mb-0">$<?php echo number_format($total_revenue, 2); ?></h2>
                        </div>
                        <i class="bi bi-currency-dollar" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h5 class="mb-3"><i class="bi bi-lightning"></i> Quick Actions</h5>
                    <a href="products.php" class="btn btn-success me-2">
                        <i class="bi bi-plus-circle"></i> Add New Product
                    </a>
                    <a href="orders.php" class="btn btn-primary me-2">
                        <i class="bi bi-receipt"></i> View Orders
                    </a>
                    <a href="products.php" class="btn btn-info">
                        <i class="bi bi-box-seam"></i> Manage Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Orders</h5>
                </div>
                <div class="card-body">
                    <?php if ($recent_orders->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] == 'delivered' ? 'success' : 
                                                ($order['status'] == 'cancelled' ? 'danger' : 'warning'); 
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="orders.php" class="btn btn-outline-success">View All Orders</a>
                    </div>
                    <?php else: ?>
                    <p class="text-muted text-center py-4">No recent orders</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
" 

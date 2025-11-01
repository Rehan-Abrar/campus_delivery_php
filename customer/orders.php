"<?php
// Customer Orders - List all customer orders with order status
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('customer');

// Fetch customer's orders
$orders_query = $conn->prepare("SELECT o.*, vend.shop_name AS shop_name, d.name as delivery_person 
                                 FROM orders o 
                                 JOIN vendors vend ON o.vendor_id = vend.id 
                                 JOIN users v ON vend.user_id = v.id 
                                 LEFT JOIN users d ON o.delivery_person_id = d.id 
                                 WHERE o.customer_id = ? 
                                 ORDER BY o.created_at DESC");
$orders_query->bind_param("i", $user_id);
$orders_query->execute();
$orders = $orders_query->get_result();

$page_title = "My Orders";
include('../includes/header.php');
?>

<?php include('../includes/navbar_customer.php'); ?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-bag-check"></i> My Orders</h1>
            <p class="text-muted">Track and view your order history</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <?php if ($orders->num_rows > 0): ?>
    <div class="row g-4">
        <?php while ($order = $orders->fetch_assoc()): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="mb-1">
                                        <i class="bi bi-receipt"></i> Order <?php echo htmlspecialchars($order['order_number']); ?>
                                    </h5>
                                    <p class="text-muted mb-0">
                                        <i class="bi bi-shop"></i> <?php echo htmlspecialchars($order['shop_name']); ?>
                                    </p>
                                </div>
                                <span class="badge bg-<?php 
                                    echo $order['status'] == 'delivered' ? 'success' : 
                                        ($order['status'] == 'cancelled' ? 'danger' : 
                                        ($order['status'] == 'ready' ? 'info' : 'warning')); 
                                ?> fs-6">
                                    <?php echo ucfirst(str_replace('_', ' ', $order['status'])); ?>
                                </span>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <small class="text-muted">
                                        <i class="bi bi-calendar"></i> 
                                        <?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?>
                                    </small>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted d-block">
                                        <i class="bi bi-credit-card"></i> 
                                        <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                    </small>
                                    <small>
                                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?> mt-1">
                                            <?php echo ucfirst($order['payment_status']); ?>
                                        </span>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i> 
                                    <?php echo htmlspecialchars($order['delivery_address']); ?>
                                </small>
                            </div>
                            
                            <?php if ($order['delivery_person']): ?>
                            <div class="mb-2">
                                <small class="text-success">
                                    <i class="bi bi-bicycle"></i> Delivery Person: 
                                    <strong><?php echo htmlspecialchars($order['delivery_person']); ?></strong>
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                            <div class="col-md-4 text-md-end">
                            <h3 class="text-success mb-3">$<?php echo number_format($order['total_amount'], 2); ?></h3>
                            <button class="btn btn-outline-success btn-sm btn-view-order" 
                                    data-order-id="<?php echo $order['id']; ?>" 
                                    data-order-number="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES); ?>">
                                <i class="bi bi-eye"></i> View Details
                            </button>
                        </div>
                    </div>
                    
                    <!-- Order Status Timeline -->
                    <div class="mt-3 pt-3 border-top">
                        <small class="text-muted">Order Progress:</small>
                        <div class="progress mt-2" style="height: 25px;">
                            <?php
                            $progress = 0;
                            switch($order['status']) {
                                case 'pending': $progress = 20; break;
                                case 'confirmed': $progress = 40; break;
                                case 'preparing': $progress = 60; break;
                                case 'ready': $progress = 80; break;
                                case 'picked_up': $progress = 90; break;
                                case 'delivered': $progress = 100; break;
                                case 'cancelled': $progress = 0; break;
                            }
                            ?>
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: <?php echo $progress; ?>%">
                                <?php echo $progress; ?>%
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Order Details are now loaded via AJAX into the global modal -->
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <!-- No Orders -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-bag-x text-muted" style="font-size: 5rem; opacity: 0.3;"></i>
                    <h3 class="mt-4">No Orders Yet</h3>
                    <p class="text-muted">Start ordering from your favorite campus vendors!</p>
                    <a href="index.php" class="btn btn-success btn-lg mt-3">
                        <i class="bi bi-shop"></i> Browse Products
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Global Order Details Modal -->
<div class="modal fade" id="orderModalGlobal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Order Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="orderModalContent">Loading...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    const modalEl = document.getElementById('orderModalGlobal');
    const modal = new bootstrap.Modal(modalEl);
    const contentEl = document.getElementById('orderModalContent');

    document.querySelectorAll('.btn-view-order').forEach(btn => {
        btn.addEventListener('click', function(){
            const orderId = this.dataset.orderId;
            const orderNumber = this.dataset.orderNumber || '';
            modalEl.querySelector('.modal-title').textContent = 'Order Details - ' + orderNumber;
            contentEl.innerHTML = 'Loading...';
            fetch('/campus_delivery_php/ajax/order_details.php?order_id=' + encodeURIComponent(orderId), {credentials: 'same-origin'})
                .then(r => {
                    if (!r.ok) throw new Error('Failed to load order details');
                    return r.text();
                })
                .then(html => {
                    contentEl.innerHTML = html;
                })
                .catch(err => {
                    contentEl.innerHTML = '<div class="alert alert-danger">' + err.message + '</div>';
                });
            modal.show();
        });
    });
});
</script>

<?php include('../includes/footer.php'); ?>
" 

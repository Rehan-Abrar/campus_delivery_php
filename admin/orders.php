"<?php
// Admin Orders Management - View all orders with status and totals
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('admin');

// Filter by status if set
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';

// Build query
$orders_query = "SELECT o.*, u.name as customer_name, u.email as customer_email, 
                 vend.shop_name AS shop_name, d.name as delivery_person 
                 FROM orders o 
                 JOIN users u ON o.customer_id = u.id 
                 JOIN vendors vend ON o.vendor_id = vend.id 
                 JOIN users v ON vend.user_id = v.id 
                 LEFT JOIN users d ON o.delivery_person_id = d.id";

if ($status_filter) {
    $orders_query .= " WHERE o.status = '" . $conn->real_escape_string($status_filter) . "'";
}

$orders_query .= " ORDER BY o.created_at DESC";
$orders_result = $conn->query($orders_query);

$page_title = "Manage Orders";
include('../includes/header.php');
?>

<?php include('../includes/navbar_admin.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-cart-check"></i> Order Management</h1>
            <p class="text-muted">Monitor all orders in the system</p>
        </div>
    </div>

    <!-- Filter Buttons -->
    <div class="row mb-4">
        <div class="col">
            <div class="btn-group" role="group">
                <a href="orders.php" class="btn btn-<?php echo !$status_filter ? 'success' : 'outline-success'; ?>">
                    All Orders
                </a>
                <a href="orders.php?status=pending" class="btn btn-<?php echo $status_filter == 'pending' ? 'warning' : 'outline-warning'; ?>">
                    Pending
                </a>
                <a href="orders.php?status=confirmed" class="btn btn-<?php echo $status_filter == 'confirmed' ? 'info' : 'outline-info'; ?>">
                    Confirmed
                </a>
                <a href="orders.php?status=delivered" class="btn btn-<?php echo $status_filter == 'delivered' ? 'success' : 'outline-success'; ?>">
                    Delivered
                </a>
                <a href="orders.php?status=cancelled" class="btn btn-<?php echo $status_filter == 'cancelled' ? 'danger' : 'outline-danger'; ?>">
                    Cancelled
                </a>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <?php echo $status_filter ? ucfirst($status_filter) . ' Orders' : 'All Orders'; ?>
                <span class="badge bg-secondary"><?php echo $orders_result->num_rows; ?></span>
            </h5>
        </div>
        <div class="card-body">
            <?php if ($orders_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Vendor</th>
                            <th>Delivery Person</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                            <td>
                                <?php echo htmlspecialchars($order['customer_name']); ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($order['customer_email']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($order['shop_name']); ?></td>
                            <td>
                                <?php echo $order['delivery_person'] ? htmlspecialchars($order['delivery_person']) : '<span class="text-muted">Not assigned</span>'; ?>
                            </td>
                            <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $order['status'] == 'delivered' ? 'success' : 
                                        ($order['status'] == 'cancelled' ? 'danger' : 
                                        ($order['status'] == 'confirmed' ? 'info' : 'warning')); 
                                ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $order['payment_status'] == 'paid' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info btn-view-order" 
                                        data-order-id="<?php echo $order['id']; ?>" 
                                        data-order-number="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES); ?>">
                                    <i class="bi bi-eye"></i> View
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Order modal is rendered via AJAX into a global modal (see bottom of page) -->
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted text-center py-4">No orders found</p>
            <?php endif; ?>
        </div>
    </div>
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
            // set title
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

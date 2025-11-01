"<?php
// Vendor Orders - Shows orders for the logged-in vendor with status filter
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('vendor');

// Get vendor ID
$vendor_query = $conn->prepare("SELECT id FROM vendors WHERE user_id = ?");
$vendor_query->bind_param("i", $user_id);
$vendor_query->execute();
$vendor_id = $vendor_query->get_result()->fetch_assoc()['id'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = clean_input($_POST['new_status']);
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ? AND vendor_id = ?");
    $stmt->bind_param("sii", $new_status, $order_id, $vendor_id);
    if ($stmt->execute()) {
        header("Location: orders.php?success=Order status updated");
    }
    $stmt->close();
    exit();
}

// Handle assign delivery (vendor assigns a delivery staff when order is ready)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['assign_delivery'])) {
    $order_id = intval($_POST['order_id']);
    $delivery_person_id = intval($_POST['delivery_person_id']);

    // Verify this order belongs to this vendor
    $check = $conn->prepare("SELECT vendor_id, delivery_person_id FROM orders WHERE id = ?");
    $check->bind_param("i", $order_id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$row) {
        header("Location: orders.php?error=Order not found");
        exit();
    }
    if ($row['vendor_id'] != $vendor_id) {
        header("Location: orders.php?error=Unauthorized action");
        exit();
    }
    if (!empty($row['delivery_person_id'])) {
        header("Location: orders.php?error=Delivery already assigned");
        exit();
    }

    // Assign delivery: create delivery row and update order
    $conn->begin_transaction();
    try {
        $note = 'Assigned by vendor on ' . date('Y-m-d H:i:s');
        $ins = $conn->prepare("INSERT INTO delivery (order_id, delivery_person_id, status, notes) VALUES (?, ?, 'assigned', ?)");
        $ins->bind_param("iis", $order_id, $delivery_person_id, $note);
        $ins->execute();
        $ins->close();

        $upd = $conn->prepare("UPDATE orders SET delivery_person_id = ? WHERE id = ? AND vendor_id = ?");
        $upd->bind_param("iii", $delivery_person_id, $order_id, $vendor_id);
        $upd->execute();
        $upd->close();

        $conn->commit();
        header("Location: orders.php?success=Delivery assigned successfully");
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: orders.php?error=Failed to assign delivery");
        exit();
    }
}

// Filter by status
$status_filter = isset($_GET['status']) ? clean_input($_GET['status']) : '';

// Fetch orders
$orders_query = "SELECT o.*, u.name as customer_name, u.email, u.phone 
                 FROM orders o 
                 JOIN users u ON o.customer_id = u.id 
                 WHERE o.vendor_id = ?";

if ($status_filter) {
    $orders_query .= " AND o.status = ?";
}

$orders_query .= " ORDER BY o.created_at DESC";

$stmt = $conn->prepare($orders_query);
if ($status_filter) {
    $stmt->bind_param("is", $vendor_id, $status_filter);
} else {
    $stmt->bind_param("i", $vendor_id);
}
$stmt->execute();
$orders = $stmt->get_result();

// Fetch delivery staff list for assignment modal
$delivery_staff = [];
$dsq = $conn->prepare("SELECT id, name, email FROM users WHERE role = 'delivery'");
if ($dsq) {
    $dsq->execute();
    $res = $dsq->get_result();
    while ($r = $res->fetch_assoc()) {
        $delivery_staff[] = $r;
    }
    $dsq->close();
}

$page_title = "Vendor Orders";
include('../includes/header.php');
?>

<?php include('../includes/navbar_vendor.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-receipt"></i> Orders Management</h1>
            <p class="text-muted">Manage customer orders</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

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
                <a href="orders.php?status=preparing" class="btn btn-<?php echo $status_filter == 'preparing' ? 'primary' : 'outline-primary'; ?>">
                    Preparing
                </a>
                <a href="orders.php?status=ready" class="btn btn-<?php echo $status_filter == 'ready' ? 'success' : 'outline-success'; ?>">
                    Ready
                </a>
                <a href="orders.php?status=delivered" class="btn btn-<?php echo $status_filter == 'delivered' ? 'success' : 'outline-success'; ?>">
                    Delivered
                </a>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">
                <?php echo $status_filter ? ucfirst($status_filter) . ' Orders' : 'All Orders'; ?>
                <span class="badge bg-secondary"><?php echo $orders->num_rows; ?></span>
            </h5>
        </div>
        <div class="card-body">
            <?php if ($orders->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Delivery Address</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td>
                                <small>
                                    <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($order['delivery_phone']); ?><br>
                                    <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($order['email']); ?>
                                </small>
                            </td>
                            <td><small><?php echo htmlspecialchars($order['delivery_address']); ?></small></td>
                            <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $order['status'] == 'delivered' ? 'success' : 
                                        ($order['status'] == 'cancelled' ? 'danger' : 
                                        ($order['status'] == 'ready' ? 'success' : 'warning')); 
                                ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary btn-update-order" 
                                        data-order-id="<?php echo $order['id']; ?>"
                                        data-order-number="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES); ?>"
                                        data-customer-name="<?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES); ?>"
                                        data-current-status="<?php echo $order['status']; ?>"
                                        data-total-amount="<?php echo number_format($order['total_amount'], 2); ?>">
                                    <i class="bi bi-pencil"></i> Update
                                </button>
                                <?php if ($order['status'] == 'ready'): ?>
                                    <?php if (empty($order['delivery_person_id'])): ?>
                                        <button class="btn btn-sm btn-warning btn-assign-delivery ms-1"
                                                data-order-id="<?php echo $order['id']; ?>"
                                                data-order-number="<?php echo htmlspecialchars($order['order_number'], ENT_QUOTES); ?>"
                                                data-customer-name="<?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES); ?>">
                                            <i class="bi bi-person-plus"></i> Assign Delivery
                                        </button>
                                    <?php else: ?>
                                        <span class="badge bg-info ms-2">Assigned</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- Status update now uses a single global modal (rendered below) -->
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

<!-- Global Order Status Modal for Vendor -->
<div class="modal fade" id="vendorStatusModalGlobal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Update Order Status</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="order_id" value="">
                    <p><strong>Order:</strong> <span class="vendor-order-number"></span></p>
                    <p><strong>Customer:</strong> <span class="vendor-customer-name"></span></p>
                    <p><strong>Amount:</strong> $<span class="vendor-total-amount"></span></p>
                    <hr>
                    <label class="form-label">New Status</label>
                    <select name="new_status" class="form-select" required>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="preparing">Preparing</option>
                        <option value="ready">Ready for Pickup</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-success">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Global Assign Delivery Modal -->
<div class="modal fade" id="assignDeliveryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">Assign Delivery Person</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="order_id" value="">
                    <p><strong>Order:</strong> <span class="assign-order-number"></span></p>
                    <p><strong>Customer:</strong> <span class="assign-customer-name"></span></p>
                    <hr>
                    <label class="form-label">Select Delivery Staff</label>
                    <select name="delivery_person_id" class="form-select" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($delivery_staff as $ds): ?>
                            <option value="<?php echo $ds['id']; ?>"><?php echo htmlspecialchars($ds['name']); ?> &lt;<?php echo htmlspecialchars($ds['email']); ?>&gt;</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="assign_delivery" class="btn btn-warning">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    const modalEl = document.getElementById('vendorStatusModalGlobal');
    const modal = new bootstrap.Modal(modalEl);

    document.querySelectorAll('.btn-update-order').forEach(btn=>{
        btn.addEventListener('click', function(){
            const orderId = this.dataset.orderId;
            const orderNumber = this.dataset.orderNumber || '';
            const customerName = this.dataset.customerName || '';
            const totalAmount = this.dataset.totalAmount || '';
            const currentStatus = this.dataset.currentStatus || '';

            modalEl.querySelector('input[name="order_id"]').value = orderId;
            modalEl.querySelector('.vendor-order-number').textContent = orderNumber;
            modalEl.querySelector('.vendor-customer-name').textContent = customerName;
            modalEl.querySelector('.vendor-total-amount').textContent = totalAmount;
            const select = modalEl.querySelector('select[name="new_status"]');
            if (select) select.value = currentStatus;

            modal.show();
        });
    });
});
</script>

<script>
window.addEventListener('load', function(){
    const assignModalEl = document.getElementById('assignDeliveryModal');
    if (!assignModalEl) return;
    const assignModal = new bootstrap.Modal(assignModalEl);

    document.querySelectorAll('.btn-assign-delivery').forEach(btn=>{
        btn.addEventListener('click', function(){
            const orderId = this.dataset.orderId;
            const orderNumber = this.dataset.orderNumber || '';
            const customerName = this.dataset.customerName || '';

            assignModalEl.querySelector('input[name="order_id"]').value = orderId;
            assignModalEl.querySelector('.assign-order-number').textContent = orderNumber;
            assignModalEl.querySelector('.assign-customer-name').textContent = customerName;
            assignModal.show();
        });
    });
});
</script>

<?php include('../includes/footer.php'); ?>
" 

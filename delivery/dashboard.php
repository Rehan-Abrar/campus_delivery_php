"<?php
// Delivery Dashboard - Shows assigned deliveries and update delivery status
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('delivery');

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_delivery'])) {
    $delivery_id = intval($_POST['delivery_id']);
    $order_id = intval($_POST['order_id']);
    $new_status = clean_input($_POST['new_status']);
    
    $conn->begin_transaction();
    try {
        // Update delivery status
        $stmt = $conn->prepare("UPDATE delivery SET status = ?, pickup_time = IF(? = 'picked_up', NOW(), pickup_time), delivery_time = IF(? = 'delivered', NOW(), delivery_time) WHERE id = ? AND delivery_person_id = ?");
        $stmt->bind_param("sssii", $new_status, $new_status, $new_status, $delivery_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
        // Update order status
        $order_status = ($new_status == 'delivered') ? 'delivered' : 'picked_up';
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $order_status, $order_id);
        $stmt->execute();
        $stmt->close();
        
        $conn->commit();
        header("Location: dashboard.php?success=Delivery status updated");
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: dashboard.php?error=Failed to update status");
    }
    exit();
}

// Get delivery statistics
$total_deliveries_query = $conn->prepare("SELECT COUNT(*) as total FROM delivery WHERE delivery_person_id = ?");
$total_deliveries_query->bind_param("i", $user_id);
$total_deliveries_query->execute();
$total_deliveries = $total_deliveries_query->get_result()->fetch_assoc()['total'];

$pending_deliveries_query = $conn->prepare("SELECT COUNT(*) as total FROM delivery WHERE delivery_person_id = ? AND status IN ('assigned', 'picked_up', 'in_transit')");
$pending_deliveries_query->bind_param("i", $user_id);
$pending_deliveries_query->execute();
$pending_deliveries = $pending_deliveries_query->get_result()->fetch_assoc()['total'];

$completed_deliveries_query = $conn->prepare("SELECT COUNT(*) as total FROM delivery WHERE delivery_person_id = ? AND status = 'delivered'");
$completed_deliveries_query->bind_param("i", $user_id);
$completed_deliveries_query->execute();
$completed_deliveries = $completed_deliveries_query->get_result()->fetch_assoc()['total'];

// Fetch assigned deliveries
$deliveries_query = $conn->prepare("SELECT d.*, o.order_number, o.delivery_address, o.delivery_phone, 
                                    o.total_amount, u.name as customer_name, vend.shop_name AS shop_name, vend.location as vendor_location
                                    FROM delivery d
                                    JOIN orders o ON d.order_id = o.id
                                    JOIN users u ON o.customer_id = u.id
                                    JOIN vendors vend ON o.vendor_id = vend.id
                                    JOIN users v ON vend.user_id = v.id
                                    WHERE d.delivery_person_id = ?
                                    ORDER BY d.created_at DESC");
$deliveries_query->bind_param("i", $user_id);
$deliveries_query->execute();
$deliveries = $deliveries_query->get_result();

$page_title = "Delivery Dashboard";
include('../includes/header.php');
?>

<?php include('../includes/navbar_delivery.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-bicycle"></i> Delivery Dashboard</h1>
            <p class="text-muted">Welcome back, <?php echo htmlspecialchars($user_name); ?>!</p>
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

    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Total Deliveries</h6>
                            <h2 class="mb-0"><?php echo $total_deliveries; ?></h2>
                        </div>
                        <i class="bi bi-box-seam" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Pending Deliveries</h6>
                            <h2 class="mb-0"><?php echo $pending_deliveries; ?></h2>
                        </div>
                        <i class="bi bi-clock-history" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50 mb-2">Completed</h6>
                            <h2 class="mb-0"><?php echo $completed_deliveries; ?></h2>
                        </div>
                        <i class="bi bi-check-circle" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Deliveries List -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="bi bi-list-task"></i> My Deliveries</h5>
        </div>
        <div class="card-body">
            <?php if ($deliveries->num_rows > 0): ?>
            <div class="row g-4">
                <?php while ($delivery = $deliveries->fetch_assoc()): ?>
                <div class="col-12">
                    <div class="card border-start border-5 border-<?php 
                        echo $delivery['status'] == 'delivered' ? 'success' : 
                            ($delivery['status'] == 'assigned' ? 'warning' : 'info'); 
                    ?>">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h5 class="mb-1">
                                                <i class="bi bi-receipt"></i> <?php echo htmlspecialchars($delivery['order_number']); ?>
                                            </h5>
                                            <span class="badge bg-<?php 
                                                echo $delivery['status'] == 'delivered' ? 'success' : 
                                                    ($delivery['status'] == 'assigned' ? 'warning' : 'info'); 
                                            ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $delivery['status'])); ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6 class="mb-2"><i class="bi bi-person"></i> Customer Information</h6>
                                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($delivery['customer_name']); ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($delivery['delivery_phone']); ?></p>
                                        <p class="mb-1"><strong>Address:</strong> <?php echo htmlspecialchars($delivery['delivery_address']); ?></p>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6 class="mb-2"><i class="bi bi-shop"></i> Pickup Information</h6>
                                        <p class="mb-1"><strong>Vendor:</strong> <?php echo htmlspecialchars($delivery['shop_name']); ?></p>
                                        <p class="mb-1"><strong>Location:</strong> <?php echo htmlspecialchars($delivery['vendor_location']); ?></p>
                                    </div>
                                    
                                    <?php if ($delivery['notes']): ?>
                                    <div class="alert alert-info py-2">
                                        <small><strong>Notes:</strong> <?php echo htmlspecialchars($delivery['notes']); ?></small>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <h4 class="text-success">$<?php echo number_format($delivery['total_amount'], 2); ?></h4>
                                    </div>
                                    
                                    <?php if ($delivery['pickup_time']): ?>
                                    <p class="small text-muted mb-2">
                                        <i class="bi bi-clock"></i> Picked up: 
                                        <?php echo date('M d, H:i', strtotime($delivery['pickup_time'])); ?>
                                    </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($delivery['delivery_time']): ?>
                                    <p class="small text-success mb-3">
                                        <i class="bi bi-check-circle"></i> Delivered: 
                                        <?php echo date('M d, H:i', strtotime($delivery['delivery_time'])); ?>
                                    </p>
                                    <?php endif; ?>
                                    
                                    <?php if ($delivery['status'] != 'delivered'): ?>
                                    <button class="btn btn-success w-100 btn-update-delivery" 
                                            data-delivery-id="<?php echo $delivery['id']; ?>" 
                                            data-order-id="<?php echo $delivery['order_id']; ?>" 
                                            data-order-number="<?php echo htmlspecialchars($delivery['order_number'], ENT_QUOTES); ?>"
                                            data-current-status="<?php echo $delivery['status']; ?>">
                                        <i class="bi bi-arrow-right-circle"></i> Update Status
                                    </button>
                                    <?php else: ?>
                                    <button class="btn btn-outline-success w-100" disabled>
                                        <i class="bi bi-check-circle"></i> Completed
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Update Status uses a global modal to avoid per-row modal duplication -->
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5">
                <i class="bi bi-bicycle text-muted" style="font-size: 5rem; opacity: 0.3;"></i>
                <h4 class="mt-3">No Deliveries Assigned</h4>
                <p class="text-muted">You don't have any deliveries assigned yet.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Global Update Delivery Status Modal -->
<div class="modal fade" id="updateDeliveryModalGlobal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Update Delivery Status</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="delivery_id" value="">
                    <input type="hidden" name="order_id" value="">
                    <p><strong>Order:</strong> <span class="global-order-number"></span></p>
                    <p><strong>Customer:</strong> <span class="global-customer-name"></span></p>
                    <p><strong>Current Status:</strong> <span class="badge bg-warning global-current-status"></span></p>
                    <hr>
                    <label class="form-label">New Status</label>
                    <select name="new_status" class="form-select" required>
                        <option value="assigned">Assigned</option>
                        <option value="picked_up">Picked Up</option>
                        <option value="in_transit">In Transit</option>
                        <option value="delivered">Delivered</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_delivery" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    const modalEl = document.getElementById('updateDeliveryModalGlobal');
    const modal = new bootstrap.Modal(modalEl);

    document.querySelectorAll('.btn-update-delivery').forEach(btn=>{
        btn.addEventListener('click', function(){
            const deliveryId = this.dataset.deliveryId;
            const orderId = this.dataset.orderId;
            const orderNumber = this.dataset.orderNumber || '';
            const currentStatus = this.dataset.currentStatus || '';

            modalEl.querySelector('input[name="delivery_id"]').value = deliveryId;
            modalEl.querySelector('input[name="order_id"]').value = orderId;
            modalEl.querySelector('.global-order-number').textContent = orderNumber;
            modalEl.querySelector('.global-current-status').textContent = currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1);
            const select = modalEl.querySelector('select[name="new_status"]');
            if (select) select.value = currentStatus;

            modal.show();
        });
    });
});
</script>

<?php include('../includes/footer.php'); ?>
" 

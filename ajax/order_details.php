<?php
// AJAX endpoint to return order details HTML for modal
session_start();
require_once(__DIR__ . '/../config/db.php');
require_once(__DIR__ . '/../includes/auth_session.php');

if (!isset($_GET['order_id']) || !ctype_digit($_GET['order_id'])) {
    http_response_code(400);
    echo 'Invalid order ID';
    exit();
}
$order_id = intval($_GET['order_id']);

// Fetch order
$stmt = $conn->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, vend.shop_name
                        FROM orders o
                        JOIN users u ON o.customer_id = u.id
                        JOIN vendors vend ON o.vendor_id = vend.id
                        WHERE o.id = ? LIMIT 1");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    http_response_code(404);
    echo 'Order not found';
    exit();
}
$order = $result->fetch_assoc();
$stmt->close();

// Authorization: allow admin; allow customer only for their own orders
$allowed = false;
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
    $allowed = true;
} elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'customer') {
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $order['customer_id']) {
        $allowed = true;
    }
}
if (!$allowed) {
    http_response_code(403);
    echo 'Unauthorized';
    exit();
}

// Fetch order items
$items_stmt = $conn->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$items_stmt->bind_param('i', $order_id);
$items_stmt->execute();
$items = $items_stmt->get_result();

// Render HTML fragment for modal body
ob_start();
?>
<div class="row">
    <div class="col-md-6">
        <h6>Customer Information</h6>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?></p>
        <p><strong>Address:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
    </div>
    <div class="col-md-6">
        <h6>Order Information</h6>
        <p><strong>Vendor:</strong> <?php echo htmlspecialchars($order['shop_name']); ?></p>
        <p><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($order['status']); ?></span></p>
        <p><strong>Payment:</strong> <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?></p>
        <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
    </div>
</div>
<?php if ($order['notes']): ?>
<hr>
<h6>Notes</h6>
<p><?php echo htmlspecialchars($order['notes']); ?></p>
<?php endif; ?>
<hr>
<h6>Order Items</h6>
<div class="table-responsive mb-3">
    <table class="table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = $items->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['quantity']; ?></td>
                <td>$<?php echo number_format($item['price'], 2); ?></td>
                <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php
$html = ob_get_clean();
echo $html;
$items_stmt->close();
$conn->close();
?>
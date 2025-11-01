"<?php
// Admin Vendors Management - CRUD operations for vendors
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('admin');

// Handle vendor status toggle
if (isset($_GET['toggle'])) {
    $vendor_id = intval($_GET['toggle']);
    $stmt = $conn->prepare("UPDATE vendors SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $vendor_id);
    if ($stmt->execute()) {
        header("Location: vendors.php?success=Vendor status updated");
    }
    $stmt->close();
    exit();
}

// Handle vendor deletion
if (isset($_GET['delete'])) {
    $vendor_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM vendors WHERE id = ?");
    $stmt->bind_param("i", $vendor_id);
    if ($stmt->execute()) {
        header("Location: vendors.php?success=Vendor deleted successfully");
    } else {
        header("Location: vendors.php?error=Failed to delete vendor");
    }
    $stmt->close();
    exit();
}

// Fetch all vendors with user info
$vendors_query = "SELECT v.*, u.name as owner_name, u.email, u.phone 
                  FROM vendors v 
                  JOIN users u ON v.user_id = u.id 
                  ORDER BY v.created_at DESC";
$vendors_result = $conn->query($vendors_query);

$page_title = "Manage Vendors";
include('../includes/header.php');
?>

<?php include('../includes/navbar_admin.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-shop"></i> Vendor Management</h1>
            <p class="text-muted">Manage all vendors and their shops</p>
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
        <?php if ($vendors_result->num_rows > 0): ?>
            <?php while ($vendor = $vendors_result->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="card-title mb-1"><?php echo htmlspecialchars($vendor['shop_name']); ?></h5>
                                <span class="badge bg-<?php echo $vendor['is_active'] ? 'success' : 'secondary'; ?>">
                                    <?php echo $vendor['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                            <i class="bi bi-shop-window text-success" style="font-size: 2rem; opacity: 0.3;"></i>
                        </div>
                        
                        <p class="text-muted small mb-3">
                            <?php echo htmlspecialchars(substr($vendor['shop_description'], 0, 100)); ?>...
                        </p>
                        
                        <div class="mb-3">
                            <small class="text-muted">
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($vendor['location']); ?>
                            </small>
                        </div>
                        
                        <hr>
                        
                        <div class="mb-2">
                            <strong>Owner:</strong> <?php echo htmlspecialchars($vendor['owner_name']); ?>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">
                                <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($vendor['email']); ?>
                            </small>
                        </div>
                        <div class="mb-3">
                            <small class="text-muted">
                                <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($vendor['phone']); ?>
                            </small>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="vendors.php?toggle=<?php echo $vendor['id']; ?>" 
                               class="btn btn-sm btn-<?php echo $vendor['is_active'] ? 'warning' : 'success'; ?>">
                                <i class="bi bi-power"></i> <?php echo $vendor['is_active'] ? 'Deactivate' : 'Activate'; ?>
                            </a>
                            <a href="vendors.php?delete=<?php echo $vendor['id']; ?>" 
                               class="btn btn-sm btn-danger btn-delete">
                                <i class="bi bi-trash"></i> Delete Vendor
                            </a>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <small class="text-muted">
                            Joined: <?php echo date('M d, Y', strtotime($vendor['created_at'])); ?>
                        </small>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="bi bi-shop text-muted" style="font-size: 4rem; opacity: 0.3;"></i>
                    <p class="text-muted mt-3">No vendors found</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include('../includes/footer.php'); ?>
" 

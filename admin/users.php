<?php
// Admin Users Management - View, edit, delete users and change roles
session_start();
require_once('../config/db.php');
require_once('../includes/auth_session.php');
check_role('admin');

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        header("Location: users.php?success=User deleted successfully");
    } else {
        header("Location: users.php?error=Failed to delete user");
    }
    $stmt->close();
    exit();
}

// Handle role change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_role'])) {
    $user_id = intval($_POST['user_id']);
    $new_role = clean_input($_POST['new_role']);
    
    $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->bind_param("si", $new_role, $user_id);
    if ($stmt->execute()) {
        header("Location: users.php?success=Role updated successfully");
    } else {
        header("Location: users.php?error=Failed to update role");
    }
    $stmt->close();
    exit();
}

// Fetch all users
$users_query = "SELECT * FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_query);

$page_title = "Manage Users";
include('../includes/header.php');
?>

<?php include('../includes/navbar_admin.php'); ?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <h1 class="h3"><i class="bi bi-people"></i> User Management</h1>
            <p class="text-muted">Manage all system users and their roles</p>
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

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="mb-0">All Users</h5>
                </div>
                <div class="col-auto">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search users...">
                </div>
            </div>
        </div>
        <div class="card-body">
            <?php if ($users_result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users_result->fetch_assoc()): ?>
                        <tr class="searchable-item">
                            <td><?php echo $user['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    echo $user['role'] == 'admin' ? 'danger' : 
                                        ($user['role'] == 'vendor' ? 'success' : 
                                        ($user['role'] == 'delivery' ? 'info' : 'primary')); 
                                ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning btn-change-role" 
                                        data-user-id="<?php echo $user['id']; ?>" 
                                        data-user-name="<?php echo htmlspecialchars($user['name'], ENT_QUOTES); ?>" 
                                        data-user-role="<?php echo $user['role']; ?>">
                                    <i class="bi bi-pencil"></i> Change Role
                                </button>
                                <?php if ($user['id'] != $user_id): ?>
                                <a href="users.php?delete=<?php echo $user['id']; ?>" 
                                   class="btn btn-sm btn-danger btn-delete">
                                    <i class="bi bi-trash"></i> Delete
                                </a>
                                <?php endif; ?>
                                
                                <!-- role change button uses the global modal (see bottom of page) -->
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted text-center py-4">No users found</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Global Role Change Modal -->
<div class="modal fade" id="roleModalGlobal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change User Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="user_id" value="">
                    <p>Change role for: <strong class="role-user-name"></strong></p>
                    <label class="form-label">New Role</label>
                    <select name="new_role" class="form-select" required>
                        <option value="customer">Customer</option>
                        <option value="vendor">Vendor</option>
                        <option value="delivery">Delivery</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="change_role" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    const roleModalEl = document.getElementById('roleModalGlobal');
    if (!roleModalEl) return;
    const roleModal = new bootstrap.Modal(roleModalEl);
    document.querySelectorAll('.btn-change-role').forEach(btn=>{
        btn.addEventListener('click', function(){
            const id = this.dataset.userId;
            const name = this.dataset.userName;
            const role = this.dataset.userRole;
            roleModalEl.querySelector('input[name="user_id"]').value = id;
            roleModalEl.querySelector('.role-user-name').textContent = name;
            const select = roleModalEl.querySelector('select[name="new_role"]');
            if (select) select.value = role;
            roleModal.show();
        });
    });
});
</script>

<?php include('../includes/footer.php'); ?>

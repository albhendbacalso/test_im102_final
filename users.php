<?php
include "config.php";
include "auth.php";

// ADMIN ONLY: Only admins can manage users
requireAdmin();

$errors = [];
$success = '';

// CREATE: Add new user
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = "Username must be between 3 and 50 characters";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    // Check if username exists
    if (empty($errors)) {
        $username_escaped = $conn->real_escape_string($username);
        $check = $conn->query("SELECT id FROM users WHERE username = '$username_escaped'");
        if ($check->num_rows > 0) {
            $errors[] = "Username already exists";
        }
    }
    
    // Check if email exists
    if (empty($errors)) {
        $email_escaped = $conn->real_escape_string($email);
        $check = $conn->query("SELECT id FROM users WHERE email = '$email_escaped'");
        if ($check->num_rows > 0) {
            $errors[] = "Email already exists";
        }
    }
    
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $username_escaped = $conn->real_escape_string($username);
        $email_escaped = $conn->real_escape_string($email);
        $role_escaped = $conn->real_escape_string($role);
        
        $sql = "INSERT INTO users (username, email, password_hash, role) 
                VALUES ('$username_escaped', '$email_escaped', '$password_hash', '$role_escaped')";
        
        if ($conn->query($sql)) {
            $success = "User created successfully!";
        } else {
            $errors[] = "Error creating user: " . $conn->error;
        }
    }
}

// UPDATE: Change role
if (isset($_POST['change_role'])) {
    $user_id = intval($_POST['user_id']);
    $new_role = $_POST['new_role'];
    
    if ($user_id == getUserId()) {
        $errors[] = "You cannot change your own role!";
    } else if ($new_role === 'admin' || $new_role === 'staff') {
        $new_role_escaped = $conn->real_escape_string($new_role);
        $sql = "UPDATE users SET role = '$new_role_escaped' WHERE id = $user_id";
        
        if ($conn->query($sql)) {
            $success = "User role updated successfully!";
        } else {
            $errors[] = "Error updating role: " . $conn->error;
        }
    }
}

// UPDATE: Edit user details
if (isset($_POST['edit_user'])) {
    $user_id = intval($_POST['user_id']);
    $username = trim($_POST['edit_username']);
    $email = trim($_POST['edit_email']);
    $new_password = $_POST['edit_password'];
    $role = $_POST['edit_role'];
    
    // Validation
    if (empty($username) || strlen($username) < 3) {
        $errors[] = "Valid username is required";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    // Check username uniqueness (except for current user)
    if (empty($errors)) {
        $username_escaped = $conn->real_escape_string($username);
        $check = $conn->query("SELECT id FROM users WHERE username = '$username_escaped' AND id != $user_id");
        if ($check->num_rows > 0) {
            $errors[] = "Username already taken";
        }
    }
    
    // Check email uniqueness (except for current user)
    if (empty($errors)) {
        $email_escaped = $conn->real_escape_string($email);
        $check = $conn->query("SELECT id FROM users WHERE email = '$email_escaped' AND id != $user_id");
        if ($check->num_rows > 0) {
            $errors[] = "Email already in use";
        }
    }
    
    if (empty($errors)) {
        $username_escaped = $conn->real_escape_string($username);
        $email_escaped = $conn->real_escape_string($email);
        $role_escaped = $conn->real_escape_string($role);
        
        // Build UPDATE query
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                $errors[] = "Password must be at least 6 characters";
            } else {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users 
                        SET username = '$username_escaped', 
                            email = '$email_escaped', 
                            password_hash = '$password_hash',
                            role = '$role_escaped'
                        WHERE id = $user_id";
            }
        } else {
            $sql = "UPDATE users 
                    SET username = '$username_escaped', 
                        email = '$email_escaped',
                        role = '$role_escaped'
                    WHERE id = $user_id";
        }
        
        if (empty($errors) && $conn->query($sql)) {
            $success = "User updated successfully!";
        } else if (empty($errors)) {
            $errors[] = "Error updating user: " . $conn->error;
        }
    }
}

// DELETE: Remove user
if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    
    if ($user_id == getUserId()) {
        $errors[] = "You cannot delete your own account!";
    } else {
        $sql = "DELETE FROM users WHERE id = $user_id";
        
        if ($conn->query($sql)) {
            $success = "User deleted successfully!";
        } else {
            $errors[] = "Error deleting user: " . $conn->error;
        }
    }
}

// Fetch all users with their product counts
$users = $conn->query("
    SELECT 
        u.id, 
        u.username, 
        u.email, 
        u.role, 
        u.created_at,
        COUNT(p.id) AS product_count
    FROM users u
    LEFT JOIN products p ON u.id = p.added_by
    GROUP BY u.id, u.username, u.email, u.role, u.created_at
    ORDER BY u.created_at DESC
");

// Get statistics
$total_users = $users->num_rows;
$admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$staff_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'staff'")->fetch_assoc()['count'];
$total_products_added = $conn->query("SELECT COUNT(*) as count FROM products WHERE added_by IS NOT NULL")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Management - Inventory System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        
        .modal-header h2 {
            margin: 0;
            border: none;
            padding: 0;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            line-height: 20px;
        }
        
        .close:hover {
            color: #000;
        }
    </style>
</head>
<body>

<?php include "navbar.php"; ?>

<div class="container">
    <div class="header">
        <h1> User Management</h1>
        <button onclick="openAddModal()" class="btn-add">+ Add User</button>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul style="margin: 0; padding-left: 20px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <!-- User Statistics -->
    <div class="stats">
        <div class="stat-box">
            <h3><?= $total_users; ?></h3>
            <p>Total Users</p>
        </div>
        <div class="stat-box">
            <h3><?= $admin_count; ?></h3>
            <p>Administrators</p>
        </div>
        <div class="stat-box">
            <h3><?= $staff_count; ?></h3>
            <p>Staff Members</p>
        </div>
        <div class="stat-box">
            <h3><?= $total_products_added; ?></h3>
            <p>Products Added</p>
        </div>
    </div>
    
    <!-- Users Table -->
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Products Added</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $users->data_seek(0); // Reset pointer
            while($user = $users->fetch_assoc()): 
            ?>
            <tr>
                <td><?= $user['id']; ?></td>
                <td>
                    <strong><?= htmlspecialchars($user['username']); ?></strong>
                    <?php if ($user['id'] == getUserId()): ?>
                        <span class="badge" style="background: #007bff;">You</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($user['email']); ?></td>
                <td>
                    <span class="badge-role <?= $user['role'] == 'admin' ? 'badge-admin' : 'badge-staff'; ?>">
                        <?= htmlspecialchars($user['role']); ?>
                    </span>
                </td>
                <td>
                    <?php if ($user['product_count'] > 0): ?>
                        <span class="product-count"><?= $user['product_count']; ?> products</span>
                    <?php else: ?>
                        <span class="text-muted">None</span>
                    <?php endif; ?>
                </td>
                <td><?= date('M d, Y', strtotime($user['created_at'])); ?></td>
                <td class="action-buttons">
                    <?php if ($user['id'] != getUserId()): ?>
                        <button onclick='openEditModal(<?= json_encode($user); ?>)' class="btn-edit">
                            Edit
                        </button>
                        
                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user? Their products will remain but show Unknown as creator.');">
                            <input type="hidden" name="user_id" value="<?= $user['id']; ?>">
                            <button type="submit" name="delete_user" class="btn-delete-small">Delete</button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">Current User</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add User Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2>Add New User</h2>
        </div>
        <form method="POST" class="form-product">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" required 
                       placeholder="Enter username" minlength="3" maxlength="50">
                <small>3-50 characters, letters, numbers, and underscores only</small>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required 
                       placeholder="Enter email address">
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Enter password" minlength="6">
                <small>Minimum 6 characters</small>
            </div>
            
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="add_user" class="btn-submit">Create User</button>
                <button type="button" onclick="closeAddModal()" class="btn-cancel">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2>Edit User</h2>
        </div>
        <form method="POST" class="form-product">
            <input type="hidden" id="edit_user_id" name="user_id">
            
            <div class="form-group">
                <label for="edit_username">Username *</label>
                <input type="text" id="edit_username" name="edit_username" required 
                       minlength="3" maxlength="50">
            </div>
            
            <div class="form-group">
                <label for="edit_email">Email *</label>
                <input type="email" id="edit_email" name="edit_email" required>
            </div>
            
            <div class="form-group">
                <label for="edit_password">New Password</label>
                <input type="password" id="edit_password" name="edit_password" 
                       placeholder="Leave blank to keep current password" minlength="6">
                <small>Leave blank to keep current password</small>
            </div>
            
            <div class="form-group">
                <label for="edit_role">Role *</label>
                <select id="edit_role" name="edit_role" required>
                    <option value="staff">Staff</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div class="form-actions">
                <button type="submit" name="edit_user" class="btn-submit">Update User</button>
                <button type="button" onclick="closeEditModal()" class="btn-cancel">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Add User Modal
function openAddModal() {
    document.getElementById('addModal').style.display = 'block';
}

function closeAddModal() {
    document.getElementById('addModal').style.display = 'none';
}

// Edit User Modal
function openEditModal(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_password').value = '';
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    
    if (event.target == addModal) {
        closeAddModal();
    }
    if (event.target == editModal) {
        closeEditModal();
    }
}

// Close modal on Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeAddModal();
        closeEditModal();
    }
});
</script>

</body>
</html>
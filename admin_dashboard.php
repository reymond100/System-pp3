<?php
// admin_dashboard.php
require_once 'config.php';

// Force admin session
startAdminSession();

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Initialize variables
$error = '';
$success = '';

// Handle staff deletion FIRST and separately
if (isset($_POST['delete_staff'])) {
    $staff_id = intval($_POST['staff_id']);
    
    try {
        // Prevent deleting own account
        if ($staff_id == $_SESSION['user_id']) {
            $error = "You cannot delete your own account!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'staff'");
            if ($stmt->execute([$staff_id])) {
                if ($stmt->rowCount() > 0) {
                    $success = "Staff account deleted successfully!";
                } else {
                    $error = "Staff account not found!";
                }
            }
        }
    } catch (Exception $e) {
        $error = "Error deleting staff account: " . $e->getMessage();
    }
}

// Handle staff creation
if (isset($_POST['add_staff'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash('staff123', PASSWORD_DEFAULT);
    
    try {
        // Check if email already exists
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->execute([$email]);
        if ($check_stmt->fetch()) {
            $error = "Email already exists!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, role, password, created_by, is_active) VALUES (?, ?, 'staff', ?, ?, 1)");
            $stmt->execute([$name, $email, $password, $_SESSION['user_id']]);
            $success = "Staff account created successfully!";
        }
    } catch (Exception $e) {
        $error = "Error creating staff account: " . $e->getMessage();
    }
}

// Handle staff editing
if (isset($_POST['edit_staff'])) {
    $staff_id = intval($_POST['staff_id']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    try {
        // Check if email already exists for other staff
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ? AND role = 'staff'");
        $check_stmt->execute([$email, $staff_id]);
        if ($check_stmt->fetch()) {
            $error = "Email already exists for another staff account!";
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, is_active = ? WHERE id = ? AND role = 'staff'");
            $stmt->execute([$name, $email, $is_active, $staff_id]);
            $success = "Staff account updated successfully!";
        }
    } catch (Exception $e) {
        $error = "Error updating staff account: " . $e->getMessage();
    }
}

// Handle staff password change
if (isset($_POST['change_staff_password'])) {
    $staff_id = intval($_POST['staff_id']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    try {
        // Validate passwords
        if (empty($new_password)) {
            $error = "New password cannot be empty!";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long!";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'staff'");
            $stmt->execute([$hashed_password, $staff_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Staff password updated successfully!";
            } else {
                $error = "Staff account not found!";
            }
        }
    } catch (Exception $e) {
        $error = "Error changing staff password: " . $e->getMessage();
    }
}

// Handle product addition
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category_id, is_available) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$name, $description, $price, $category_id]);
        $success = "Product added successfully!";
    } catch (Exception $e) {
        $error = "Error adding product: " . $e->getMessage();
    }
}

// Handle product editing
if (isset($_POST['edit_product'])) {
    $product_id = intval($_POST['product_id']);
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, is_available = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $is_available, $product_id]);
        $success = "Product updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating product: " . $e->getMessage();
    }
}

// Handle product deletion
if (isset($_POST['delete_product'])) {
    $product_id = intval($_POST['product_id']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $success = "Product deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}

// Handle order deletion
if (isset($_POST['delete_order'])) {
    $order_id = $_POST['order_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $success = "Order deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting order: " . $e->getMessage();
    }
}

// Get dashboard statistics
$stats = [
    'total_orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn(),
    'pending_orders' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'completed_orders' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn(),
    'total_staff' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND is_active = 1")->fetchColumn(),
    'total_products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
];

// Get all orders with special instructions
$orders = $pdo->query("
    SELECT o.*, u.name as customer_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.order_date DESC
")->fetchAll();

// Get all products
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.name")->fetchAll();

// Get all categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get all staff
$staff_members = $pdo->query("SELECT * FROM users WHERE role = 'staff' ORDER BY created_at DESC")->fetchAll();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ☕Mons Coffeeshop</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #8B4513, #D2691E); min-height: 100vh; padding: 20px; }
        .container { max-width: 1400px; margin: 0 auto; }
        
        .header { background: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.2); }
        .header h1 { color: #8B4513; font-size: 2.5em; margin-bottom: 10px; }
        .header p { color: #666; font-size: 1.2em; margin-bottom: 20px; }
        .user-info { display: flex; justify-content: center; align-items: center; gap: 20px; margin-top: 15px; flex-wrap: wrap; }
        
        .action-btn { background: #8B4513; color: white; border: none; padding: 10px 20px; border-radius: 25px; cursor: pointer; text-decoration: none; display: inline-block; transition: all 0.3s ease; font-weight: bold; }
        .action-btn:hover { transform: scale(1.05); box-shadow: 0 4px 15px rgba(0,0,0,0.2); }
        .action-btn.logout { background: #dc3545; }
        .action-btn.staff { background: #2E8B57; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 30px; border-radius: 15px; text-align: center; box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .stat-icon { font-size: 3em; margin-bottom: 15px; opacity: 0.8; }
        .stat-number { font-size: 2.5em; font-weight: bold; color: #8B4513; margin: 10px 0; }
        .stat-label { color: #666; font-size: 1.1em; }

        .nav-tabs { display: flex; gap: 15px; margin-bottom: 30px; justify-content: center; flex-wrap: wrap; }
        .nav-tab { background: white; border: none; padding: 15px 30px; border-radius: 10px; cursor: pointer; font-size: 1.1em; font-weight: bold; color: #8B4513; transition: all 0.3s ease; }
        .nav-tab:hover, .nav-tab.active { background: #8B4513; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        .management-section { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .management-section h2 { color: #8B4513; margin-bottom: 25px; font-size: 1.8em; text-align: center; }
        .table-container { overflow-x: auto; }
        .management-table { width: 100%; border-collapse: collapse; }
        .management-table th, .management-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        .management-table th { background: #8B4513; color: white; font-weight: bold; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #8B4513; font-weight: bold; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px 15px; border: 2px solid #ddd; border-radius: 8px; font-size: 1em; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: #8B4513; }
        
        .submit-btn { background: #8B4513; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-size: 1.1em; font-weight: bold; }
        .edit-btn { background: #ffc107; color: black; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; margin-right: 5px; }
        .delete-btn { background: #dc3545; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; }
        .password-btn { background: #17a2b8; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; margin-right: 5px; }
        
        .success-message { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .error-message { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; }

        /* Fixed scrollable orders section */
        .orders-container { 
            background: white; 
            padding: 30px; 
            border-radius: 15px; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.1); 
            max-height: 70vh; 
            overflow-y: auto;
            position: relative;
        }
        .orders-container h2 { 
            color: #8B4513; 
            margin-bottom: 25px; 
            font-size: 1.8em; 
            text-align: center; 
            position: sticky; 
            top: 0; 
            background: white; 
            padding: 15px 0; 
            z-index: 10; 
            border-bottom: 2px solid #f0f0f0;
            margin-top: 0;
        }
        .orders-content {
            max-height: calc(70vh - 100px);
            overflow-y: auto;
            padding-right: 10px;
        }
        .order-card { 
            background: #f8f9fa; 
            padding: 20px; 
            border-radius: 10px; 
            margin-bottom: 15px; 
            border-left: 4px solid #8B4513; 
            position: relative;
            width: 100%;
            box-sizing: border-box;
        }
        .special-instructions { 
            background: #fff3cd; 
            padding: 10px; 
            border-radius: 5px; 
            margin: 10px 0; 
            border-left: 3px solid #ffc107; 
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin: 15px 0; }
        .checkbox-group input[type="checkbox"] { width: auto; }
        
        .password-strength { margin-top: 5px; font-size: 0.9em; }
        .password-weak { color: #dc3545; }
        .password-medium { color: #ffc107; }
        .password-strong { color: #28a745; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👑 Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
            
            <div class="user-info">
                <a href="?logout=true" class="action-btn logout">🚪 Logout Admin</a>
            </div>
        </div>

        <?php if (!empty($success)): ?>
            <div class="success-message">✅ <?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="error-message">❌ <?php echo $error; ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number">₱<?php echo number_format($stats['total_revenue'], 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $stats['pending_orders']; ?></div>
                <div class="stat-label">Pending Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo $stats['completed_orders']; ?></div>
                <div class="stat-label">Completed Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-number"><?php echo $stats['total_staff']; ?></div>
                <div class="stat-label">Staff Members</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">☕</div>
                <div class="stat-number"><?php echo $stats['total_products']; ?></div>
                <div class="stat-label">Products</div>
            </div>
        </div>

        <div class="nav-tabs">
            <button class="nav-tab active" onclick="switchTab('all-orders')">📋 All Orders</button>
            <button class="nav-tab" onclick="switchTab('product-management')">☕ Product Management</button>
            <button class="nav-tab" onclick="switchTab('staff-management')">👥 Staff Management</button>
        </div>

        <!-- All Orders Tab -->
        <div id="all-orders" class="tab-content active">
            <div class="orders-container">
                <h2>All Orders</h2>
                <div class="orders-content">
                    <?php if (empty($orders)): ?>
                        <p style="text-align: center; color: #666;">No orders found.</p>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <div class="order-card">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 250px;">
                                    <h3 style="color: #8B4513; margin-bottom: 5px;">Order #<?php echo $order['id']; ?></h3>
                                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                                    <p><strong>Date:</strong> <?php echo date('M j, g:i A', strtotime($order['order_date'])); ?></p>
                                    <p><strong>Status:</strong> 
                                        <span style="padding: 4px 8px; border-radius: 4px; background: 
                                            <?php echo $order['status'] == 'completed' ? '#d4edda' : 
                                                  ($order['status'] == 'pending' ? '#fff3cd' : '#f8d7da'); ?>;">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </p>
                                </div>
                                <div style="text-align: right; min-width: 150px;">
                                    <div style="font-weight: bold; color: #8B4513; font-size: 1.2em;">
                                        ₱<?php echo number_format($order['total_amount'], 2); ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($order['special_instructions'])): ?>
                                <div class="special-instructions">
                                    <strong>📝 Special Instructions:</strong><br>
                                    <?php echo htmlspecialchars($order['special_instructions']); ?>
                                </div>
                            <?php endif; ?>

                            <div style="margin-top: 15px;">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <button type="submit" name="delete_order" class="delete-btn" onclick="return confirm('Delete this order?')">
                                        🗑️ Delete Order
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Management Tab -->
        <div id="product-management" class="tab-content">
            <div class="management-section">
                <h2>Add New Product</h2>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Product Name *</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Price (₱) *</label>
                            <input type="number" name="price" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_product" class="submit-btn">➕ Add Product</button>
                </form>
            </div>

            <div class="management-section">
                <h2>Manage Products</h2>
                <?php if (empty($products)): ?>
                    <p style="text-align: center; color: #666;">No products found.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="management-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Price</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['description'] ?? 'N/A'); ?></td>
                                    <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                    <td>
                                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.8em; font-weight: bold; background: <?php echo $product['is_available'] ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $product['is_available'] ? '#155724' : '#721c24'; ?>;">
                                            <?php echo $product['is_available'] ? 'Available' : 'Unavailable'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="edit-btn" onclick="openEditProductModal(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>', '<?php echo addslashes($product['description'] ?? ''); ?>', <?php echo $product['price']; ?>, <?php echo $product['category_id']; ?>, <?php echo $product['is_available']; ?>)">
                                            ✏️ Edit
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                            <button type="submit" name="delete_product" class="delete-btn" onclick="return confirm('Delete this product?')">
                                                🗑️ Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Staff Management Tab -->
        <div id="staff-management" class="tab-content">
            <div class="management-section">
                <h2>Add New Staff Member</h2>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label>Staff Name *</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <p style="color: #666; font-size: 0.9em;">
                            Default password: <strong>staff123</strong> (Staff should change after first login)
                        </p>
                    </div>
                    <button type="submit" name="add_staff" class="submit-btn">➕ Add Staff Member</button>
                </form>
            </div>

            <div class="management-section">
                <h2>Staff Accounts</h2>
                <?php if (empty($staff_members)): ?>
                    <p style="text-align: center; color: #666;">No staff accounts found.</p>
                <?php else: ?>
                    <div class="table-container">
                        <table class="management-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff_members as $staff): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($staff['name']); ?></td>
                                    <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                    <td>
                                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.8em; font-weight: bold; background: <?php echo $staff['is_active'] ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $staff['is_active'] ? '#155724' : '#721c24'; ?>;">
                                            <?php echo $staff['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($staff['created_at'])); ?></td>
                                    <td>
                                        <button type="button" class="edit-btn" onclick="openEditStaffModal(<?php echo $staff['id']; ?>, '<?php echo addslashes($staff['name']); ?>', '<?php echo addslashes($staff['email']); ?>', <?php echo $staff['is_active']; ?>)">
                                            ✏️ Edit
                                        </button>
                                        <button type="button" class="password-btn" onclick="openChangePasswordModal(<?php echo $staff['id']; ?>, '<?php echo addslashes($staff['name']); ?>')">
                                            🔑 Password
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                            <button type="submit" name="delete_staff" class="delete-btn" onclick="return confirm('Delete this staff account?')">
                                                🗑️ Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <h2 style="color: #8B4513; margin-bottom: 20px;">Edit Product</h2>
            <form method="POST" id="editProductForm">
                <input type="hidden" name="product_id" id="edit_product_id">
                <input type="hidden" name="edit_product" value="1">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" id="edit_product_name" required>
                    </div>
                    <div class="form-group">
                        <label>Price (₱) *</label>
                        <input type="number" name="price" id="edit_product_price" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_product_description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" id="edit_product_category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" name="is_available" id="edit_product_is_available" value="1">
                    <label for="edit_product_is_available" style="margin: 0;">Product Available</label>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="submit-btn">💾 Update Product</button>
                    <button type="button" class="delete-btn" onclick="closeEditProductModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Staff Modal -->
    <div id="editStaffModal" class="modal">
        <div class="modal-content">
            <h2 style="color: #8B4513; margin-bottom: 20px;">Edit Staff Account</h2>
            <form method="POST" id="editStaffForm">
                <input type="hidden" name="staff_id" id="edit_staff_id">
                <input type="hidden" name="edit_staff" value="1">
                
                <div class="form-group">
                    <label>Staff Name *</label>
                    <input type="text" name="name" id="edit_staff_name" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="edit_staff_email" required>
                </div>
                <div class="checkbox-group">
                    <input type="checkbox" name="is_active" id="edit_staff_is_active" value="1">
                    <label for="edit_staff_is_active" style="margin: 0;">Account Active</label>
                </div>
                <div style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px;">
                    <p style="color: #666; font-size: 0.9em; margin: 0;">
                        <strong>Note:</strong> To change password, use the "Password" button in the staff list.
                    </p>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="submit-btn">💾 Update Staff</button>
                    <button type="button" class="delete-btn" onclick="closeEditStaffModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Change Staff Password Modal -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <h2 style="color: #8B4513; margin-bottom: 20px;">Change Staff Password</h2>
            <form method="POST" id="changePasswordForm">
                <input type="hidden" name="staff_id" id="change_password_staff_id">
                <input type="hidden" name="change_staff_password" value="1">
                
                <div class="form-group">
                    <label>Staff Name</label>
                    <input type="text" id="change_password_staff_name" readonly style="background: #f8f9fa;">
                </div>
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" id="new_password" required onkeyup="checkPasswordStrength()">
                    <div class="password-strength" id="passwordStrength"></div>
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" required onkeyup="checkPasswordMatch()">
                    <div class="password-strength" id="passwordMatch"></div>
                </div>
                <div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 5px;">
                    <p style="color: #856404; font-size: 0.9em; margin: 0;">
                        <strong>⚠️ Important:</strong> The staff member will need to use this new password for login.
                    </p>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="submit-btn">🔑 Change Password</button>
                    <button type="button" class="delete-btn" onclick="closeChangePasswordModal()">❌ Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.nav-tab').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Activate clicked button
            event.target.classList.add('active');
        }

        function openEditProductModal(id, name, description, price, categoryId, isAvailable) {
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_product_name').value = name;
            document.getElementById('edit_product_description').value = description;
            document.getElementById('edit_product_price').value = price;
            document.getElementById('edit_product_category_id').value = categoryId;
            document.getElementById('edit_product_is_available').checked = isAvailable == 1;
            
            document.getElementById('editProductModal').style.display = 'flex';
        }

        function closeEditProductModal() {
            document.getElementById('editProductModal').style.display = 'none';
        }

        function openEditStaffModal(id, name, email, isActive) {
            document.getElementById('edit_staff_id').value = id;
            document.getElementById('edit_staff_name').value = name;
            document.getElementById('edit_staff_email').value = email;
            document.getElementById('edit_staff_is_active').checked = isActive == 1;
            
            document.getElementById('editStaffModal').style.display = 'flex';
        }

        function closeEditStaffModal() {
            document.getElementById('editStaffModal').style.display = 'none';
        }

        function openChangePasswordModal(id, name) {
            document.getElementById('change_password_staff_id').value = id;
            document.getElementById('change_password_staff_name').value = name;
            
            // Reset form
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
            document.getElementById('passwordStrength').innerHTML = '';
            document.getElementById('passwordMatch').innerHTML = '';
            
            document.getElementById('changePasswordModal').style.display = 'flex';
        }

        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').style.display = 'none';
        }

        function checkPasswordStrength() {
            const password = document.getElementById('new_password').value;
            const strengthText = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthText.innerHTML = '';
                return;
            }
            
            let strength = 0;
            let feedback = '';
            
            if (password.length >= 6) strength++;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            if (strength <= 2) {
                feedback = '<span class="password-weak">Weak password</span>';
            } else if (strength <= 4) {
                feedback = '<span class="password-medium">Medium strength</span>';
            } else {
                feedback = '<span class="password-strong">Strong password</span>';
            }
            
            strengthText.innerHTML = feedback;
        }

        function checkPasswordMatch() {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchText = document.getElementById('passwordMatch');
            
            if (confirmPassword.length === 0) {
                matchText.innerHTML = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchText.innerHTML = '<span class="password-strong">✓ Passwords match</span>';
            } else {
                matchText.innerHTML = '<span class="password-weak">✗ Passwords do not match</span>';
            }
        }

        // Close modals when clicking outside
        document.getElementById('editProductModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditProductModal();
            }
        });

        document.getElementById('editStaffModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditStaffModal();
            }
        });

        document.getElementById('changePasswordModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeChangePasswordModal();
            }
        });
    </script>
</body>
</html>         
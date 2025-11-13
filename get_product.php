<?php
// get_product.php
require_once 'config.php';

startAdminSession();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

if (isset($_GET['product_id'])) {
    $product_id = intval($_GET['product_id']);
    
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    if ($product) {
        $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
        ?>
        <h2 style="color: #8B4513; margin-bottom: 20px; text-align: center;">Edit Product</h2>
        <form method="POST" action="admin_dashboard.php">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
            
            <div class="form-group">
                <label for="edit_name">Product Name *</label>
                <input type="text" id="edit_name" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="edit_description">Description</label>
                <textarea id="edit_description" name="description" rows="3"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="edit_price">Price (₱) *</label>
                <input type="number" id="edit_price" name="price" step="0.01" min="0" value="<?php echo $product['price']; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="edit_category_id">Category *</label>
                <select id="edit_category_id" name="category_id" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php echo $category['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" name="is_available" value="1" <?php echo $product['is_available'] ? 'checked' : ''; ?>>
                    <span>Product is available</span>
                </label>
            </div>
            
            <div style="display: flex; gap: 10px;">
                <button type="submit" class="submit-btn" style="flex: 1;">💾 Save Changes</button>
                <button type="button" class="close-receipt" onclick="closeEditProduct()">Cancel</button>
            </div>
        </form>
        <?php
    } else {
        echo '<p>Product not found.</p>';
    }
} else {
    echo '<p>No product specified.</p>';
}
?>
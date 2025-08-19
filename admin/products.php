<?php
// /admin/products.php
$page_title = "Manage Products";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$message = '';
$error = '';
$edit_mode = false;
$product_to_edit = [
    'id' => '', 'name' => '', 'description' => '', 'price' => '',
    'stock_quantity' => '', 'category_id' => '', 'image_url' => ''
];
$upload_dir = '../assets/uploads/products/';

// --- Helper function for file uploads ---
function handle_image_upload($file_input_name, $upload_dir, $existing_image_url = null) {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES[$file_input_name];
        $file_name = uniqid() . '_' . basename($file['name']);
        $target_path = $upload_dir . $file_name;
        $image_type = strtolower(pathinfo($target_path, PATHINFO_EXTENSION));

        // Basic validation
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($image_type, $allowed_types)) {
            return ['error' => 'Invalid file type. Only JPG, JPEG, PNG, GIF are allowed.'];
        }
        if ($file['size'] > 2000000) { // 2MB limit
            return ['error' => 'File size exceeds the 2MB limit.'];
        }

        // Move the file
        if (move_uploaded_file($file['tmp_name'], $target_path)) {
            // Delete old image if one exists
            if ($existing_image_url && file_exists($upload_dir . $existing_image_url)) {
                unlink($upload_dir . $existing_image_url);
            }
            return ['success' => $file_name];
        } else {
            return ['error' => 'Failed to upload the image.'];
        }
    }
    // If no new file is uploaded during an update, keep the old one
    if ($existing_image_url) {
        return ['success' => $existing_image_url];
    }
    return ['success' => null]; // No file uploaded and no existing file
}

// --- Handle Delete Action ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_to_delete = intval($_GET['id']);
    // First, get the image url to delete the file
    $stmt = $mysqli->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->bind_param("i", $id_to_delete);
    $stmt->execute();
    $result = $stmt->get_result();
    if($row = $result->fetch_assoc()) {
        if ($row['image_url'] && file_exists($upload_dir . $row['image_url'])) {
            unlink($upload_dir . $row['image_url']);
        }
    }
    $stmt->close();

    // Then, delete the product record
    $stmt = $mysqli->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id_to_delete);
    if ($stmt->execute()) {
        $message = "Product deleted successfully.";
    } else {
        $error = "Error deleting product: " . $stmt->error;
    }
    $stmt->close();
}

// --- Handle Form Submission (Create or Update) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT);
    $stock_quantity = filter_var($_POST['stock_quantity'], FILTER_VALIDATE_INT);
    $category_id = intval($_POST['category_id']);
    $existing_image_url = sanitize_input($_POST['existing_image_url'] ?? null);

    if (empty($name) || $price === false || $stock_quantity === false || empty($category_id)) {
        $error = "Please fill all required fields with valid data.";
    } else {
        $upload_result = handle_image_upload('image', $upload_dir, $existing_image_url);

        if (isset($upload_result['error'])) {
            $error = $upload_result['error'];
        } else {
            $image_url = $upload_result['success'];
            if ($id) { // Update
                $stmt = $mysqli->prepare("UPDATE products SET name=?, description=?, price=?, stock_quantity=?, category_id=?, image_url=? WHERE id=?");
                $stmt->bind_param("ssdiisi", $name, $description, $price, $stock_quantity, $category_id, $image_url, $id);
                if ($stmt->execute()) {
                    $message = "Product updated successfully.";
                } else {
                    $error = "Error updating product: " . $stmt->error;
                }
            } else { // Create
                $stmt = $mysqli->prepare("INSERT INTO products (name, description, price, stock_quantity, category_id, image_url) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssdiis", $name, $description, $price, $stock_quantity, $category_id, $image_url);
                if ($stmt->execute()) {
                    $message = "Product added successfully.";
                } else {
                    $error = "Error adding product: " . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}

// --- Handle Edit Action (Fetch data for the form) ---
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_mode = true;
    $id_to_edit = intval($_GET['id']);
    $stmt = $mysqli->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id_to_edit);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $product_to_edit = $result->fetch_assoc();
    } else {
        $error = "Product not found.";
        $edit_mode = false;
    }
    $stmt->close();
}

// --- Sorting Logic ---
$sort_column = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'name';
$sort_order = isset($_GET['order']) ? sanitize_input($_GET['order']) : 'ASC';

// Whitelist sortable columns
$allowed_sort_columns = ['name', 'category_name', 'price', 'stock_quantity'];
if (!in_array($sort_column, $allowed_sort_columns)) {
    $sort_column = 'name';
}
$sort_order = strtoupper($sort_order) === 'DESC' ? 'DESC' : 'ASC';

// --- Fetch data for display ---
$products_query = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    ORDER BY $sort_column $sort_order
";
$products_result = $mysqli->query($products_query);
$categories_result = $mysqli->query("SELECT id, name FROM categories ORDER BY name ASC");

// --- Helper for sortable table headers ---
function sortable_header($title, $column, $current_sort, $current_order) {
    $order = ($column == $current_sort && $current_order == 'ASC') ? 'DESC' : 'ASC';
    $arrow = ($column == $current_sort) ? ($current_order == 'ASC' ? ' &uarr;' : ' &darr;') : '';
    return "<a href='?sort=$column&order=$order'>$title$arrow</a>";
}

?>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<!-- Add/Edit Form -->
<div class="form-container">
    <h3><?php echo $edit_mode ? 'Edit Product' : 'Add New Product'; ?></h3>
    <form action="products.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($product_to_edit['id']); ?>">
        <input type="hidden" name="existing_image_url" value="<?php echo htmlspecialchars($product_to_edit['image_url']); ?>">

        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" class="form-control" required>
                <option value="">-- Select a Category --</option>
                <?php while($cat = $categories_result->fetch_assoc()): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo ($product_to_edit['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="price">Price</label>
            <input type="number" id="price" name="price" class="form-control" step="0.01" value="<?php echo htmlspecialchars($product_to_edit['price']); ?>" required>
        </div>
        <div class="form-group">
            <label for="stock_quantity">Stock Quantity</label>
            <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['stock_quantity']); ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product_to_edit['description']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="image">Product Image</label>
            <input type="file" id="image" name="image" class="form-control">
            <?php if ($edit_mode && $product_to_edit['image_url']): ?>
                <p>Current image: <img src="<?php echo $upload_dir . htmlspecialchars($product_to_edit['image_url']); ?>" alt="Product Image" style="max-width: 100px; margin-top: 10px;"></p>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $edit_mode ? 'Update Product' : 'Add Product'; ?></button>
        <?php if ($edit_mode): ?>
            <a href="products.php" class="btn">Cancel Edit</a>
        <?php endif; ?>
    </form>
</div>

<hr style="margin: 40px 0;">

<!-- Products List -->
<h3>Existing Products</h3>
<table class="table">
    <thead>
        <tr>
            <th>Image</th>
            <th><?php echo sortable_header('Name', 'name', $sort_column, $sort_order); ?></th>
            <th><?php echo sortable_header('Category', 'category_name', $sort_column, $sort_order); ?></th>
            <th><?php echo sortable_header('Price', 'price', $sort_column, $sort_order); ?></th>
            <th><?php echo sortable_header('Stock', 'stock_quantity', $sort_column, $sort_order); ?></th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($products_result && $products_result->num_rows > 0): ?>
            <?php while($row = $products_result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php if ($row['image_url']): ?>
                            <img src="<?php echo $upload_dir . htmlspecialchars($row['image_url']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;">
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                    <td><?php echo format_currency($row['price']); ?></td>
                    <td><?php echo $row['stock_quantity']; ?></td>
                    <td class="actions">
                        <a href="products.php?action=edit&id=<?php echo $row['id']; ?>" class="btn-edit">Edit</a>
                        <a href="products.php?action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this product?');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6">No products found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$mysqli->close();
include 'footer.php';
?>

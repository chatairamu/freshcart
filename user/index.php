<?php
// /user/index.php
$page_title = "Shop";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// --- Filtering and Searching Logic ---
$search_term = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

$query = "
    SELECT p.id, p.name, p.price, p.image_url, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.stock_quantity > 0
";

$params = [];
$types = '';

if ($category_filter > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}
if (!empty($search_term)) {
    $query .= " AND p.name LIKE ?";
    $params[] = "%" . $search_term . "%";
    $types .= 's';
}

$query .= " ORDER BY p.name ASC";

$stmt = $mysqli->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products_result = $stmt->get_result();

// Fetch categories for the filter dropdown
$categories_result = $mysqli->query("SELECT id, name FROM categories ORDER BY name ASC");

?>
<style>
    .shop-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; }
    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; }
    .product-card { border: 1px solid #ddd; border-radius: 5px; overflow: hidden; text-align: center; background: #fff; }
    .product-card img { max-width: 100%; height: 200px; object-fit: cover; }
    .product-card-content { padding: 15px; }
    .product-card h3 { margin-top: 0; font-size: 1.2rem; }
</style>

<title><?php echo $page_title; ?> - FreshCart</title>

<div class="shop-header">
    <h1>Our Products</h1>
    <form action="index.php" method="GET" style="display: flex; gap: 10px;">
        <input type="search" name="search" placeholder="Search by name..." class="form-control" value="<?php echo htmlspecialchars($search_term); ?>">
        <select name="category" class="form-control" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <?php while($cat = $categories_result->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ($category_filter == $cat['id']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['name']); ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
<?php endif; ?>

<div class="product-grid">
    <?php if ($products_result->num_rows > 0): ?>
        <?php while($product = $products_result->fetch_assoc()): ?>
            <div class="product-card">
                <a href="product_details.php?id=<?php echo $product['id']; ?>">
                    <img src="../assets/uploads/products/<?php echo htmlspecialchars($product['image_url'] ?? 'default.jpg'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                </a>
                <div class="product-card-content">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p><?php echo htmlspecialchars($product['category_name']); ?></p>
                    <p><strong><?php echo format_currency($product['price']); ?></strong></p>
                    <form action="cart_actions.php" method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="action" value="add">
                        <input type="number" name="quantity" value="1" min="1" style="width: 60px; margin-bottom: 10px;" class="form-control">
                        <button type="submit" class="btn btn-primary">Add to Cart</button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No products found that match your criteria.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
$mysqli->close();
include 'footer.php';
?>

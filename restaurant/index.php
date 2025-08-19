<?php
// /restaurant/index.php
$page_title = "Bulk Order Form";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Fetch all products for the bulk order form
$query = "
    SELECT p.id, p.name, p.price, p.stock_quantity, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.stock_quantity > 0
    ORDER BY c.name, p.name
";
$products_result = $mysqli->query($query);

?>
<title><?php echo $page_title; ?> - FreshCart Business</title>

<h1><?php echo $page_title; ?></h1>
<p>Enter the quantity for each item you wish to order and click "Add All to Cart" at the bottom.</p>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<form action="../user/cart_actions.php" method="POST">
    <input type="hidden" name="action" value="add_bulk">
    <table class="table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Category</th>
                <th>Price per Unit</th>
                <th>Available Stock</th>
                <th style="width: 120px;">Quantity</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($products_result->num_rows > 0): ?>
                <?php while($product = $products_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                        <td><?php echo format_currency($product['price']); ?></td>
                        <td><?php echo $product['stock_quantity']; ?></td>
                        <td>
                            <input type="number" name="quantities[<?php echo $product['id']; ?>]" class="form-control" min="0" max="<?php echo $product['stock_quantity']; ?>" placeholder="0">
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No products are currently available.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <div style="text-align: right; margin-top: 20px;">
        <button type="submit" class="btn btn-primary" style="font-size: 1.2rem;">Add All to Cart</button>
    </div>
</form>

<?php
$mysqli->close();
include 'footer.php';
?>

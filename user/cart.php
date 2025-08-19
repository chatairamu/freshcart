<?php
// /user/cart.php
$page_title = "My Shopping Cart";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$cart_items = [];
$total_price = 0;
$cart_product_ids = isset($_SESSION['cart']) ? array_keys($_SESSION['cart']) : [];

if (!empty($cart_product_ids)) {
    // Create placeholders for the IN clause
    $placeholders = implode(',', array_fill(0, count($cart_product_ids), '?'));
    $types = str_repeat('i', count($cart_product_ids));

    $query = "SELECT id, name, price, image_url, stock_quantity FROM products WHERE id IN ($placeholders)";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param($types, ...$cart_product_ids);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($product = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$product['id']];
        $subtotal = $product['price'] * $quantity;
        $total_price += $subtotal;
        $cart_items[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'image_url' => $product['image_url'],
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'stock' => $product['stock_quantity']
        ];
    }
    $stmt->close();
}
?>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>

<?php if (!empty($cart_items)): ?>
    <form action="cart_actions.php" method="POST">
        <input type="hidden" name="action" value="update_all"> <!-- Example for a potential bulk update -->
        <table class="table">
            <thead>
                <tr>
                    <th colspan="2">Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Remove</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): ?>
                <tr>
                    <td style="width: 100px;">
                        <img src="../assets/uploads/products/<?php echo htmlspecialchars($item['image_url'] ?? 'default.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 80px; height: 80px; object-fit: cover;">
                    </td>
                    <td><?php echo htmlspecialchars($item['name']); ?></td>
                    <td><?php echo format_currency($item['price']); ?></td>
                    <td style="width: 150px;">
                        <form action="cart_actions.php" method="POST" style="display: flex;">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" class="form-control" style="width: 70px;">
                            <button type="submit" class="btn btn-primary" style="padding: 5px 10px; margin-left: 5px;">✓</button>
                        </form>
                    </td>
                    <td><?php echo format_currency($item['subtotal']); ?></td>
                    <td>
                        <a href="cart_actions.php?action=remove&product_id=<?php echo $item['id']; ?>"
                           onclick="event.preventDefault(); document.getElementById('remove-form-<?php echo $item['id']; ?>').submit();"
                           class="btn-delete" style="font-size: 1.5rem;">&times;</a>
                        <form id="remove-form-<?php echo $item['id']; ?>" action="cart_actions.php" method="POST" style="display: none;">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </form>
    <div style="text-align: right; margin-top: 20px;">
        <h3>Total: <?php echo format_currency($total_price); ?></h3>
        <a href="checkout.php" class="btn btn-primary" style="font-size: 1.2rem;">Proceed to Checkout</a>
    </div>
<?php else: ?>
    <div class="alert">
        Your shopping cart is empty. <a href="index.php">Continue shopping</a>.
    </div>
<?php endif; ?>

<?php
$mysqli->close();
include 'footer.php';
?>

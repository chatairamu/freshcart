<?php
// /user/checkout.php
$page_title = "Checkout";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// If cart is empty, redirect away
if (empty($_SESSION['cart'])) {
    redirect('index.php');
}

$error_message = '';
$user_id = $_SESSION['user_id'];

// --- Fetch user's address info ---
$user_stmt = $mysqli->prepare("SELECT address, latitude, longitude FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();
$delivery_address = "{$user['address']}\nLat: {$user['latitude']}, Lon: {$user['longitude']}";

// --- Fetch cart items and calculate total ---
$cart_items = [];
$total_price = 0;
$cart_product_ids = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($cart_product_ids), '?'));
$types = str_repeat('i', count($cart_product_ids));
$query = "SELECT id, name, price, stock_quantity FROM products WHERE id IN ($placeholders)";
$stmt = $mysqli->prepare($query);
$stmt->bind_param($types, ...$cart_product_ids);
$stmt->execute();
$products_result = $stmt->get_result();
$products_in_cart = [];
while($p = $products_result->fetch_assoc()) {
    $products_in_cart[$p['id']] = $p;
}
$stmt->close();

// Check stock availability and calculate total
foreach ($_SESSION['cart'] as $product_id => $quantity) {
    if (!isset($products_in_cart[$product_id])) {
        $error_message = "An item in your cart is no longer available.";
        break;
    }
    $product = $products_in_cart[$product_id];
    if ($product['stock_quantity'] < $quantity) {
        $error_message = "Sorry, the quantity for '{$product['name']}' is no longer available. Only {$product['stock_quantity']} left.";
        break;
    }
    $total_price += $product['price'] * $quantity;
}


// --- Handle Order Placement ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error_message)) {
    $mysqli->begin_transaction();
    try {
        // 1. Insert into orders table
        $order_stmt = $mysqli->prepare("INSERT INTO orders (user_id, total_amount, delivery_address, payment_method, status) VALUES (?, ?, ?, 'Cash on Delivery', 'Pending')");
        $order_stmt->bind_param("ids", $user_id, $total_price, $delivery_address);
        $order_stmt->execute();
        $order_id = $mysqli->insert_id;
        $order_stmt->close();

        // 2. Insert into order_items and update stock
        $item_stmt = $mysqli->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stock_stmt = $mysqli->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");

        foreach ($_SESSION['cart'] as $product_id => $quantity) {
            $product = $products_in_cart[$product_id];
            // Insert item
            $item_stmt->bind_param("iiid", $order_id, $product_id, $quantity, $product['price']);
            $item_stmt->execute();
            // Update stock
            $stock_stmt->bind_param("ii", $quantity, $product_id);
            $stock_stmt->execute();
        }
        $item_stmt->close();
        $stock_stmt->close();

        // 3. Commit transaction
        $mysqli->commit();

        // 4. Clear cart and redirect
        unset($_SESSION['cart']);
        $_SESSION['success_message'] = "Your order (#$order_id) has been placed successfully!";
        redirect('orders.php');

    } catch (mysqli_sql_exception $exception) {
        $mysqli->rollback();
        $error_message = "Failed to place order. Please try again.";
    }
}

?>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<?php if (!empty($error_message)): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
<?php endif; ?>

<div style="display: flex; gap: 30px;">
    <!-- Left Column: Details -->
    <div style="flex: 1.5;">
        <h3>1. Confirm Delivery Address</h3>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
            <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
            <p><?php echo nl2br(htmlspecialchars($delivery_address)); ?></p>
            <small><a href="profile.php">Change address in your profile</a></small>
        </div>

        <h3 style="margin-top: 30px;">2. Payment Method</h3>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
            <p><strong>Cash on Delivery</strong></p>
            <p>You will pay the delivery boy in cash when your order arrives.</p>
        </div>
    </div>

    <!-- Right Column: Order Summary -->
    <div style="flex: 1;">
        <h3>3. Order Summary</h3>
        <table class="table">
            <tbody>
                <?php foreach ($_SESSION['cart'] as $product_id => $quantity):
                    $product = $products_in_cart[$product_id];
                    $subtotal = $product['price'] * $quantity;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['name']); ?> (x<?php echo $quantity; ?>)</td>
                    <td style="text-align: right;"><?php echo format_currency($subtotal); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight: bold; border-top: 2px solid #333;">
                    <td>Total</td>
                    <td style="text-align: right;"><?php echo format_currency($total_price); ?></td>
                </tr>
            </tbody>
        </table>

        <?php if (empty($error_message)): ?>
        <form action="checkout.php" method="POST" style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary btn-block" style="font-size: 1.2rem;">Place Order</button>
        </form>
        <?php else: ?>
        <p>Please resolve the errors above before placing an order. <a href="cart.php">Return to cart.</a></p>
        <?php endif; ?>
    </div>
</div>


<?php
$mysqli->close();
include 'footer.php';
?>

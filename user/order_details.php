<?php
// /user/order_details.php
$page_title = "Order Details";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

if ($order_id <= 0) {
    redirect('orders.php');
}

// --- Security Check & Fetch Order Details ---
// Ensure the user can only see their own order
$stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

// If order doesn't exist or doesn't belong to the user, boot them
if (!$order) {
    $_SESSION['error_message'] = "Order not found.";
    redirect('orders.php');
}

// --- Fetch Order Items ---
$items_query = "
    SELECT oi.quantity, oi.price, p.id as product_id, p.name AS product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
";
$stmt = $mysqli->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
$stmt->close();

// --- Fetch existing ratings for this order to avoid re-rating ---
$ratings_query = $mysqli->prepare("SELECT product_id, rating FROM product_ratings WHERE order_id = ? AND user_id = ?");
$ratings_query->bind_param("ii", $order_id, $user_id);
$ratings_query->execute();
$ratings_result = $ratings_query->get_result();
$existing_ratings = [];
while($r = $ratings_result->fetch_assoc()) {
    $existing_ratings[$r['product_id']] = $r['rating'];
}
$ratings_query->close();

?>

<title><?php echo $page_title; ?> #<?php echo $order['id']; ?> - FreshCart</title>

<a href="orders.php">&larr; Back to My Orders</a>
<h1 style="margin-top: 10px;">Details for Order #<?php echo $order['id']; ?></h1>

<div style="display: flex; gap: 30px;">
    <!-- Left Column: Summary -->
    <div style="flex: 1;">
        <h3>Order Summary</h3>
        <p><strong>Order Date:</strong> <?php echo date('M d, Y, g:i a', strtotime($order['order_date'])); ?></p>
        <p><strong>Total Amount:</strong> <?php echo format_currency($order['total_amount']); ?></p>
        <p><strong>Status:</strong> <span class="<?php echo get_status_class($order['status']); ?>"><?php echo htmlspecialchars($order['status']); ?></span></p>

        <h3 style="margin-top: 20px;">Delivery Address</h3>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
            <p><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
        </div>
    </div>

    <!-- Right Column: Items -->
    <div style="flex: 1.5;">
        <h3>Items in this Order</h3>
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
        <?php endif; ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Subtotal</th>
                    <th>Your Rating</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $items_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo format_currency($item['price']); ?></td>
                    <td><?php echo format_currency($item['quantity'] * $item['price']); ?></td>
                    <td>
                        <?php if ($order['status'] === 'Delivered'): ?>
                            <?php if (isset($existing_ratings[$item['product_id']])): ?>
                                You rated: <strong><?php echo $existing_ratings[$item['product_id']]; ?> / 5</strong>
                            <?php else: ?>
                                <a href="rate_product.php?order_id=<?php echo $order_id; ?>&product_id=<?php echo $item['product_id']; ?>" class="btn">Rate</a>
                            <?php endif; ?>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>


<?php
$mysqli->close();
include 'footer.php';
?>

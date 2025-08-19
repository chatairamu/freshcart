<?php
// /restaurant/order_details.php
$page_title = "Order Details";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$restaurant_id = $_SESSION['user_id'];

if ($order_id <= 0) {
    redirect('orders.php');
}

// Security Check: Ensure the restaurant can only see their own order
$stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? AND restaurant_id = ?");
$stmt->bind_param("ii", $order_id, $restaurant_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

if (!$order) {
    $_SESSION['error_message'] = "Order not found.";
    redirect('orders.php');
}

// Fetch Order Items
$items_query = "
    SELECT oi.quantity, oi.price, p.name AS product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
";
$stmt = $mysqli->prepare($items_query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_result = $stmt->get_result();
$stmt->close();

?>

<title><?php echo $page_title; ?> #<?php echo $order['id']; ?> - FreshCart Business</title>

<a href="orders.php">&larr; Back to Order History</a>
<h1 style="margin-top: 10px;">Details for Order #<?php echo $order['id']; ?></h1>

<div style="display: flex; gap: 30px;">
    <!-- Left Column: Summary -->
    <div style="flex: 1;">
        <h3>Order Summary</h3>
        <p><strong>Order Date:</strong> <?php echo date('M d, Y, g:i a', strtotime($order['order_date'])); ?></p>
        <p><strong>Total Amount:</strong> <?php echo format_currency($order['total_amount']); ?></p>
        <p><strong>Status:</strong> <span class="<?php echo get_status_class($order['status']); // Function from orders.php ?>"><?php echo htmlspecialchars($order['status']); ?></span></p>

        <h3 style="margin-top: 20px;">Delivery Address</h3>
        <div style="background: #f9f9f9; padding: 15px; border-radius: 5px;">
            <p><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
        </div>
        <a href="invoice.php?id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-primary" style="margin-top:20px;">Print Invoice</a>
    </div>

    <!-- Right Column: Items -->
    <div style="flex: 1.5;">
        <h3>Items in this Order</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price per Item</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php while($item = $items_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo format_currency($item['price']); ?></td>
                    <td><?php echo format_currency($item['quantity'] * $item['price']); ?></td>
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

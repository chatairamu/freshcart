<?php
// /admin/order_details.php
$page_title = "Order Details";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$message = '';
$error = '';
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($order_id <= 0) {
    redirect('orders.php');
}

// --- Handle Form Submission for Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = sanitize_input($_POST['status']);
    $new_delivery_boy_id = !empty($_POST['delivery_boy_id']) ? intval($_POST['delivery_boy_id']) : null;

    $stmt = $mysqli->prepare("UPDATE orders SET status = ?, delivery_boy_id = ? WHERE id = ?");
    $stmt->bind_param("sii", $new_status, $new_delivery_boy_id, $order_id);

    if ($stmt->execute()) {
        $message = "Order updated successfully.";
    } else {
        $error = "Failed to update order: " . $stmt->error;
    }
    $stmt->close();
}


// --- Fetch Order Details ---
$query = "
    SELECT
        o.*,
        COALESCE(u.name, r.restaurant_name) AS customer_name,
        COALESCE(u.email, r.contact_email) AS customer_email,
        db.name AS delivery_boy_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN restaurants r ON o.restaurant_id = r.id
    LEFT JOIN delivery_boys db ON o.delivery_boy_id = db.id
    WHERE o.id = ?
";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "<div class='alert alert-danger'>Order not found.</div>";
    include 'footer.php';
    exit();
}

// --- Fetch Order Items ---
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

// --- Fetch Available Delivery Boys ---
$delivery_boys_result = $mysqli->query("SELECT id, name FROM delivery_boys WHERE status != 'offline' ORDER BY name");
$order_statuses = ['Pending', 'Processing', 'Out for Delivery', 'Delivered', 'Cancelled'];

?>

<title><?php echo $page_title; ?> #<?php echo $order['id']; ?> - FreshCart</title>

<a href="orders.php">&larr; Back to All Orders</a>
<h1>Order Details: #<?php echo $order['id']; ?></h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<div style="display: flex; gap: 20px;">
    <!-- Left Column: Order Details -->
    <div style="flex: 2;">
        <h3>Order Summary</h3>
        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email'] ?? 'N/A'); ?></p>
        <p><strong>Order Date:</strong> <?php echo date('M d, Y, g:i a', strtotime($order['order_date'])); ?></p>
        <p><strong>Total Amount:</strong> <?php echo format_currency($order['total_amount']); ?></p>
        <p><strong>Delivery Address:</strong> <?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>

        <hr>

        <h3>Order Items</h3>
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

    <!-- Right Column: Actions -->
    <div style="flex: 1;">
        <h3>Manage Order</h3>
        <form action="order_details.php?id=<?php echo $order_id; ?>" method="POST">
            <div class="form-group">
                <label for="status"><strong>Current Status:</strong> <?php echo htmlspecialchars($order['status']); ?></label>
                <select name="status" id="status" class="form-control">
                    <?php foreach ($order_statuses as $status): ?>
                        <option value="<?php echo $status; ?>" <?php echo ($order['status'] == $status) ? 'selected' : ''; ?>>
                            <?php echo $status; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="delivery_boy_id"><strong>Assigned Delivery Boy:</strong> <?php echo htmlspecialchars($order['delivery_boy_name'] ?? 'Not Assigned'); ?></label>
                <select name="delivery_boy_id" id="delivery_boy_id" class="form-control">
                    <option value="">-- Unassign --</option>
                    <?php while($boy = $delivery_boys_result->fetch_assoc()): ?>
                        <option value="<?php echo $boy['id']; ?>" <?php echo ($order['delivery_boy_id'] == $boy['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($boy['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Update Order</button>
        </form>
    </div>
</div>


<?php
$mysqli->close();
include 'footer.php';
?>

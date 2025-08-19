<?php
// /restaurant/orders.php
$page_title = "My Order History";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$restaurant_id = $_SESSION['user_id'];

// Fetch orders for the logged-in restaurant
$stmt = $mysqli->prepare("SELECT id, order_date, total_amount, status FROM orders WHERE restaurant_id = ? ORDER BY order_date DESC");
$stmt->bind_param("i", $restaurant_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$stmt->close();

// Re-using this helper function
function get_status_class($status) {
    switch ($status) {
        case 'Pending': return 'status-pending';
        case 'Processing': return 'status-processing';
        case 'Out for Delivery': return 'status-delivery';
        case 'Delivered': return 'status-delivered';
        case 'Cancelled': return 'status-cancelled';
        default: return '';
    }
}

?>
<style>
    .status-pending { background-color: #f1c40f; color: #fff; padding: 5px; border-radius: 3px; display: inline-block; }
    .status-processing { background-color: #3498db; color: #fff; padding: 5px; border-radius: 3px; display: inline-block; }
    .status-delivery { background-color: #e67e22; color: #fff; padding: 5px; border-radius: 3px; display: inline-block; }
    .status-delivered { background-color: #2ecc71; color: #fff; padding: 5px; border-radius: 3px; display: inline-block; }
    .status-cancelled { background-color: #e74c3c; color: #fff; padding: 5px; border-radius: 3px; display: inline-block; }
</style>

<title><?php echo $page_title; ?> - FreshCart Business</title>

<h1><?php echo $page_title; ?></h1>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
<?php endif; ?>

<table class="table">
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Date</th>
            <th>Total</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($orders_result->num_rows > 0): ?>
            <?php while($order = $orders_result->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                    <td><?php echo format_currency($order['total_amount']); ?></td>
                    <td><span class="<?php echo get_status_class($order['status']); ?>"><?php echo htmlspecialchars($order['status']); ?></span></td>
                    <td>
                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-primary" style="padding: 5px 10px;">View Details</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="5">You haven't placed any orders yet.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$mysqli->close();
include 'footer.php';
?>

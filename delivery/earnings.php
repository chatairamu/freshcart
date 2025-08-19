<?php
// /delivery/earnings.php
$page_title = "My Earnings Report";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$delivery_boy_id = $_SESSION['user_id'];

// Fetch all delivered orders for the logged-in delivery boy
$query = "
    SELECT id, order_date, total_amount
    FROM orders
    WHERE delivery_boy_id = ? AND status = 'Delivered'
    ORDER BY order_date DESC
";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $delivery_boy_id);
$stmt->execute();
$completed_orders_result = $stmt->get_result();
$stmt->close();

// Calculate stats
$total_deliveries = $completed_orders_result->num_rows;
$total_value_delivered = 0;
$completed_orders = [];
while ($row = $completed_orders_result->fetch_assoc()) {
    $completed_orders[] = $row;
    $total_value_delivered += $row['total_amount'];
}
$avg_value_per_delivery = ($total_deliveries > 0) ? $total_value_delivered / $total_deliveries : 0;

?>
<style>
    .stats-container {
        display: flex;
        justify-content: space-around;
        margin-bottom: 30px;
        text-align: center;
    }
    .stat-box {
        padding: 20px;
        background-color: #f9f9f9;
        border-radius: 5px;
        flex-basis: 30%;
    }
    .stat-box h3 {
        margin-top: 0;
        font-size: 1.2rem;
        color: #555;
    }
    .stat-box p {
        font-size: 2rem;
        font-weight: bold;
        color: #2c3e50;
        margin: 0;
    }
</style>

<title><?php echo $page_title; ?> - FreshCart Delivery</title>

<h1><?php echo $page_title; ?></h1>
<p>Here is a summary of your completed deliveries and performance.</p>

<div class="stats-container">
    <div class="stat-box">
        <h3>Total Deliveries</h3>
        <p><?php echo $total_deliveries; ?></p>
    </div>
    <div class="stat-box">
        <h3>Total Value Delivered</h3>
        <p><?php echo format_currency($total_value_delivered); ?></p>
    </div>
    <div class="stat-box">
        <h3>Average Order Value</h3>
        <p><?php echo format_currency($avg_value_per_delivery); ?></p>
    </div>
</div>

<h3>Completed Delivery History</h3>
<table class="table">
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Date Delivered</th>
            <th>Order Value</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($total_deliveries > 0): ?>
            <?php foreach ($completed_orders as $order): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                    <td><?php echo format_currency($order['total_amount']); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="3">You have not completed any deliveries yet.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$mysqli->close();
include 'footer.php';
?>

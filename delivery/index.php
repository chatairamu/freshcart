<?php
// /delivery/index.php
$page_title = "My Delivery Tasks";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$delivery_boy_id = $_SESSION['user_id'];

// Fetch active assigned orders
$query = "
    SELECT
        o.id,
        o.total_amount,
        o.status,
        o.delivery_address,
        COALESCE(u.name, r.restaurant_name) AS customer_name,
        COALESCE(u.email, r.contact_email) AS customer_contact -- Assuming we need a contact
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN restaurants r ON o.restaurant_id = r.id
    WHERE o.delivery_boy_id = ? AND o.status IN ('Processing', 'Out for Delivery')
    ORDER BY o.status DESC, o.order_date ASC
";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("i", $delivery_boy_id);
$stmt->execute();
$tasks_result = $stmt->get_result();
$stmt->close();
?>
<style>
    .task-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; }
    .task-card { border: 1px solid #ddd; border-radius: 5px; background: #fff; padding: 20px; }
    .task-card h3 { margin-top: 0; border-bottom: 1px solid #eee; padding-bottom: 10px; }
    .task-card p { margin: 5px 0; }
</style>

<title><?php echo $page_title; ?> - FreshCart Delivery</title>

<h1><?php echo $page_title; ?></h1>
<p>Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?>. Here are your active delivery tasks.</p>

<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success"><?php echo $_SESSION['message']; unset($_SESSION['message']); ?></div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
<?php endif; ?>


<div class="task-grid">
    <?php if ($tasks_result->num_rows > 0): ?>
        <?php while($task = $tasks_result->fetch_assoc()): ?>
            <div class="task-card">
                <h3>Order #<?php echo $task['id']; ?></h3>
                <p><strong>Customer:</strong> <?php echo htmlspecialchars($task['customer_name']); ?></p>
                <p><strong>Contact:</strong> <?php echo htmlspecialchars($task['customer_contact']); ?></p>
                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($task['delivery_address'])); ?></p>
                <p><strong>Amount to Collect:</strong> <?php echo format_currency($task['total_amount']); ?></p>
                <p><strong>Current Status:</strong> <?php echo htmlspecialchars($task['status']); ?></p>

                <form action="update_order.php" method="POST" style="margin-top: 20px;">
                    <input type="hidden" name="order_id" value="<?php echo $task['id']; ?>">
                    <?php if ($task['status'] == 'Processing'): ?>
                        <input type="hidden" name="new_status" value="Out for Delivery">
                        <button type="submit" class="btn btn-primary">Start Delivery</button>
                    <?php elseif ($task['status'] == 'Out for Delivery'): ?>
                        <input type="hidden" name="new_status" value="Delivered">
                        <button type="submit" class="btn btn-primary">Mark as Delivered</button>
                    <?php endif; ?>
                </form>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>You have no active delivery tasks. Great job!</p>
    <?php endif; ?>
</div>


<?php
$mysqli->close();
include 'footer.php';
?>

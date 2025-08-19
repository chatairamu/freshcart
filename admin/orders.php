<?php
// /admin/orders.php
$page_title = "Manage Orders";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// --- Filtering and Sorting Logic ---
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$sort_column = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'order_date';
$sort_order = isset($_GET['order']) ? sanitize_input($_GET['order']) : 'DESC';

// Whitelist sortable columns to prevent SQL injection
$allowed_sort_columns = ['id', 'order_date', 'total_amount', 'status'];
if (!in_array($sort_column, $allowed_sort_columns)) {
    $sort_column = 'order_date';
}
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$where_clause = '';
if (!empty($status_filter)) {
    $where_clause = "WHERE o.status = '" . $mysqli->real_escape_string($status_filter) . "'";
}

// --- Fetch Orders ---
$query = "
    SELECT
        o.id,
        o.order_date,
        o.total_amount,
        o.status,
        o.delivery_address,
        COALESCE(u.name, r.restaurant_name) AS customer_name,
        db.name AS delivery_boy_name
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN restaurants r ON o.restaurant_id = r.id
    LEFT JOIN delivery_boys db ON o.delivery_boy_id = db.id
    $where_clause
    ORDER BY o.$sort_column $sort_order
";

$orders_result = $mysqli->query($query);

// --- Helper for sortable table headers ---
function sortable_header($title, $column, $current_sort, $current_order) {
    $order = ($column == $current_sort && $current_order == 'ASC') ? 'DESC' : 'ASC';
    $arrow = ($column == $current_sort) ? ($current_order == 'ASC' ? ' &uarr;' : ' &darr;') : '';
    $status_param = isset($_GET['status']) ? "&status=" . urlencode($_GET['status']) : "";
    return "<a href='?sort=$column&order=$order$status_param'>$title$arrow</a>";
}

// Helper to give status a color class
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
    /* Simple status styling */
    .status-pending { background-color: #f1c40f; color: #fff; padding: 5px; border-radius: 3px; }
    .status-processing { background-color: #3498db; color: #fff; padding: 5px; border-radius: 3px; }
    .status-delivery { background-color: #e67e22; color: #fff; padding: 5px; border-radius: 3px; }
    .status-delivered { background-color: #2ecc71; color: #fff; padding: 5px; border-radius: 3px; }
    .status-cancelled { background-color: #e74c3c; color: #fff; padding: 5px; border-radius: 3px; }
</style>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<!-- Filter Form -->
<form action="orders.php" method="GET" style="margin-bottom: 20px;">
    <label for="status">Filter by Status:</label>
    <select name="status" id="status" onchange="this.form.submit()">
        <option value="">All Statuses</option>
        <option value="Pending" <?php echo ($status_filter == 'Pending') ? 'selected' : ''; ?>>Pending</option>
        <option value="Processing" <?php echo ($status_filter == 'Processing') ? 'selected' : ''; ?>>Processing</option>
        <option value="Out for Delivery" <?php echo ($status_filter == 'Out for Delivery') ? 'selected' : ''; ?>>Out for Delivery</option>
        <option value="Delivered" <?php echo ($status_filter == 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
        <option value="Cancelled" <?php echo ($status_filter == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
    </select>
    <noscript><button type="submit">Filter</button></noscript>
</form>


<!-- Orders List -->
<table class="table">
    <thead>
        <tr>
            <th><?php echo sortable_header('Order ID', 'id', $sort_column, $sort_order); ?></th>
            <th>Customer</th>
            <th><?php echo sortable_header('Order Date', 'order_date', $sort_column, $sort_order); ?></th>
            <th><?php echo sortable_header('Total', 'total_amount', $sort_column, $sort_order); ?></th>
            <th><?php echo sortable_header('Status', 'status', $sort_column, $sort_order); ?></th>
            <th>Delivery Boy</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($orders_result && $orders_result->num_rows > 0): ?>
            <?php while($order = $orders_result->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></td>
                    <td><?php echo date('M d, Y, g:i a', strtotime($order['order_date'])); ?></td>
                    <td><?php echo format_currency($order['total_amount']); ?></td>
                    <td><span class="<?php echo get_status_class($order['status']); ?>"><?php echo htmlspecialchars($order['status']); ?></span></td>
                    <td><?php echo htmlspecialchars($order['delivery_boy_name'] ?? 'Not Assigned'); ?></td>
                    <td class="actions">
                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn-edit">View Details</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7">No orders found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$mysqli->close();
include 'footer.php';
?>

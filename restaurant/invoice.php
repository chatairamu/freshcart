<?php
// /restaurant/invoice.php
// This is a simplified, printer-friendly view of an order.

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();
require_login('restaurant', 'login.php');

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$restaurant_id = $_SESSION['user_id'];

if ($order_id <= 0) { die("Invalid Order ID."); }

// Security Check & Fetch Order Details
$stmt = $mysqli->prepare("SELECT * FROM orders WHERE id = ? AND restaurant_id = ?");
$stmt->bind_param("ii", $order_id, $restaurant_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

if (!$order) { die("Order not found or access denied."); }

// Fetch Restaurant Details
$r_stmt = $mysqli->prepare("SELECT restaurant_name, address FROM restaurants WHERE id = ?");
$r_stmt->bind_param("i", $restaurant_id);
$r_stmt->execute();
$restaurant = $r_stmt->get_result()->fetch_assoc();
$r_stmt->close();

// Fetch Order Items
$items_stmt = $mysqli->prepare("SELECT oi.quantity, oi.price, p.name AS product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $order['id']; ?></title>
    <style>
        body { font-family: sans-serif; line-height: 1.5; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0, 0, 0, .15); font-size: 16px; }
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { margin: 0; }
        .details { margin-bottom: 40px; }
        .details table { width: 100%; }
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th, .items-table td { border: 1px solid #eee; padding: 8px; text-align: left; }
        .items-table thead { background-color: #f9f9f9; }
        .total { text-align: right; margin-top: 20px; font-size: 1.2em; font-weight: bold; }
        @media print {
            body, .invoice-box { margin: 0; border: 0; box-shadow: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="header">
            <h1>Invoice</h1>
            <p>FreshCart Business</p>
        </div>

        <div class="details">
            <table>
                <tr>
                    <td>
                        <strong>Billed To:</strong><br>
                        <?php echo htmlspecialchars($restaurant['restaurant_name']); ?><br>
                        <?php echo nl2br(htmlspecialchars($restaurant['address'])); ?>
                    </td>
                    <td style="text-align: right;">
                        <strong>Invoice #:</strong> <?php echo $order['id']; ?><br>
                        <strong>Order Date:</strong> <?php echo date('M d, Y', strtotime($order['order_date'])); ?><br>
                        <strong>Payment Due:</strong> On Delivery
                    </td>
                </tr>
            </table>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price per Unit</th>
                    <th>Total</th>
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

        <div class="total">
            Total: <?php echo format_currency($order['total_amount']); ?>
        </div>

        <div style="text-align: center; margin-top: 50px;" class="no-print">
            <button onclick="window.print();" class="btn btn-primary">Print Invoice</button>
        </div>
    </div>
</body>
</html>

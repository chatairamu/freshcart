<?php
// /delivery/update_order.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();
require_login('delivery_boy', 'login.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$delivery_boy_id = $_SESSION['user_id'];
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$new_status = isset($_POST['new_status']) ? sanitize_input($_POST['new_status']) : '';
$allowed_statuses = ['Out for Delivery', 'Delivered'];

// --- Validation ---
if ($order_id <= 0 || !in_array($new_status, $allowed_statuses)) {
    $_SESSION['error'] = "Invalid data provided.";
    redirect('index.php');
}

$mysqli->begin_transaction();

try {
    // --- Update Order Status ---
    // The WHERE clause ensures a delivery boy can only update their own assigned orders.
    $order_stmt = $mysqli->prepare("UPDATE orders SET status = ? WHERE id = ? AND delivery_boy_id = ?");
    $order_stmt->bind_param("sii", $new_status, $order_id, $delivery_boy_id);
    $order_stmt->execute();

    // Check if the update was successful (if a row was affected)
    if ($order_stmt->affected_rows === 0) {
        throw new Exception("Order not found or you do not have permission to update it.");
    }
    $order_stmt->close();

    // --- Update Delivery Boy Status ---
    if ($new_status === 'Out for Delivery') {
        $db_stmt = $mysqli->prepare("UPDATE delivery_boys SET status = 'on-delivery' WHERE id = ?");
        $db_stmt->bind_param("i", $delivery_boy_id);
        $db_stmt->execute();
        $db_stmt->close();
    } elseif ($new_status === 'Delivered') {
        // Check if this was the last active order
        $check_stmt = $mysqli->prepare("SELECT COUNT(id) as active_tasks FROM orders WHERE delivery_boy_id = ? AND status IN ('Processing', 'Out for Delivery')");
        $check_stmt->bind_param("i", $delivery_boy_id);
        $check_stmt->execute();
        $active_tasks = $check_stmt->get_result()->fetch_assoc()['active_tasks'];
        $check_stmt->close();

        if ($active_tasks == 0) {
            // If no more active tasks, set status to available
            $db_stmt = $mysqli->prepare("UPDATE delivery_boys SET status = 'available' WHERE id = ?");
            $db_stmt->bind_param("i", $delivery_boy_id);
            $db_stmt->execute();
            $db_stmt->close();
        }
    }

    $mysqli->commit();
    $_SESSION['message'] = "Order #$order_id status updated to '$new_status'.";

} catch (Exception $e) {
    $mysqli->rollback();
    $_SESSION['error'] = "Failed to update order: " . $e->getMessage();
}

$mysqli->close();
redirect('index.php');
?>

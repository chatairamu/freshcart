<?php
// /user/cart_actions.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();

// Ensure the user is logged in to modify the cart (can be a user or a restaurant)
if (!is_logged_in(['user', 'restaurant'])) {
    // Or redirect to login with an error message
    die("You must be logged in to manage your cart.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$action = isset($_POST['action']) ? sanitize_input($_POST['action']) : '';
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
$redirect_url = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';

if ($product_id <= 0) {
    $_SESSION['error'] = "Invalid product specified.";
    redirect($redirect_url);
}

// Check if product exists and has enough stock before adding
if ($action === 'add' || $action === 'update') {
    $stmt = $mysqli->prepare("SELECT stock_quantity FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        $_SESSION['error'] = "Product not found.";
        redirect($redirect_url);
    }
    $product = $result->fetch_assoc();
    $current_cart_qty = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 0;
    $requested_qty = ($action === 'add') ? $current_cart_qty + $quantity : $quantity;

    if ($product['stock_quantity'] < $requested_qty) {
        $_SESSION['error'] = "Sorry, not enough stock for this item. Only " . $product['stock_quantity'] . " available.";
        redirect($redirect_url);
    }
    $stmt->close();
}


switch ($action) {
    case 'add':
        if ($quantity > 0) {
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
            $_SESSION['message'] = "Item added to your cart.";
        }
        break;

    case 'add_bulk':
        $quantities = isset($_POST['quantities']) ? $_POST['quantities'] : [];
        $items_added = 0;
        foreach ($quantities as $pid => $qty) {
            $pid = intval($pid);
            $qty = intval($qty);
            if ($qty > 0) {
                if (isset($_SESSION['cart'][$pid])) {
                    $_SESSION['cart'][$pid] += $qty;
                } else {
                    $_SESSION['cart'][$pid] = $qty;
                }
                $items_added++;
            }
        }
        if ($items_added > 0) {
            $_SESSION['message'] = "$items_added item(s) added/updated in your cart.";
        } else {
            $_SESSION['error'] = "No items were added. Please specify a quantity.";
        }
        // Redirect to cart page after bulk add
        $redirect_url = '../restaurant/cart.php';
        break;

    case 'update':
        if ($quantity > 0) {
            $_SESSION['cart'][$product_id] = $quantity;
            $_SESSION['message'] = "Cart updated.";
        } else {
            // If quantity is 0 or less, treat it as a remove action
            unset($_SESSION['cart'][$product_id]);
            $_SESSION['message'] = "Item removed from your cart.";
        }
        break;

    case 'remove':
        unset($_SESSION['cart'][$product_id]);
        $_SESSION['message'] = "Item removed from your cart.";
        break;

    default:
        $_SESSION['error'] = "Invalid cart action.";
        break;
}

$mysqli->close();
redirect($redirect_url);
?>

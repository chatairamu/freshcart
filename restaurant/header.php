<?php
// /restaurant/header.php
require_once __DIR__ . '/../includes/functions.php';

// Enforce restaurant-only access
require_login('restaurant', 'login.php');

// Calculate cart item count
$cart_item_count = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $quantity) {
        $cart_item_count += $quantity;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- The title will be set dynamically on each page -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="navbar">
    <a href="index.php" class="logo">FreshCart Business</a>
    <ul>
        <li><a href="index.php">Bulk Order</a></li>
        <li><a href="cart.php">My Cart (<?php echo $cart_item_count; ?>)</a></li>
        <li><a href="orders.php">Order History</a></li>
        <li><a href="profile.php">Profile</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</div>

<div class="container">
    <!-- Page content will start here -->

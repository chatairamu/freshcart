<?php
// /delivery/header.php
require_once __DIR__ . '/../includes/functions.php';

// Enforce delivery boy only access
require_login('delivery_boy', 'login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="navbar">
    <a href="index.php" class="logo">FreshCart Delivery</a>
    <ul>
        <li><a href="index.php">My Tasks</a></li>
        <li><a href="earnings.php">My Earnings</a></li>
        <li><a href="logout.php">Logout</a></li>
    </ul>
</div>

<div class="container">
    <!-- Page content will start here -->

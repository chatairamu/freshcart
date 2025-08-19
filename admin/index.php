<?php
// /admin/index.php
$page_title = "Admin Dashboard";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// In the future, we will fetch stats here.
// For example:
// $total_sales = $mysqli->query("SELECT COUNT(id) FROM orders")->fetch_row()[0];
// $total_users = $mysqli->query("SELECT COUNT(id) FROM users")->fetch_row()[0];

?>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>
<p>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>

<p>This is the main dashboard. From here, you can manage all aspects of the FreshCart store. Use the navigation bar above to manage products, categories, orders, and users.</p>

<!-- Placeholder for future dashboard widgets -->
<div class="dashboard-widgets">
    <div class="widget">
        <h3>Total Sales</h3>
        <p>Loading...</p>
    </div>
    <div class="widget">
        <h3>New Orders</h3>
        <p>Loading...</p>
    </div>
    <div class="widget">
        <h3>Registered Users</h3>
        <p>Loading...</p>
    </div>
    <div class="widget">
        <h3>Low Stock Items</h3>
        <p>Loading...</p>
    </div>
</div>

<?php
$mysqli->close();
include 'footer.php';
?>

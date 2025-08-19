<?php
// /admin/reports.php
$page_title = "Store Reports";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

// --- Fetch Data for Reports ---

// 1. Top 10 Selling Products
$top_products_query = "
    SELECT p.name, SUM(oi.quantity) as total_sold
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 10
";
$top_products_result = $mysqli->query($top_products_query);
$top_products_data = [];
while($row = $top_products_result->fetch_assoc()) {
    $top_products_data[] = $row;
}
$top_products_json = json_encode($top_products_data);


// 2. Daily Sales for the Last 30 Days
$daily_sales_query = "
    SELECT DATE(order_date) as day, SUM(total_amount) as total
    FROM orders
    WHERE status = 'Delivered' AND order_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY day
    ORDER BY day ASC
";
$daily_sales_result = $mysqli->query($daily_sales_query);
$daily_sales_data = [];
while($row = $daily_sales_result->fetch_assoc()) {
    $daily_sales_data[] = $row;
}
$daily_sales_json = json_encode($daily_sales_data);


// 3. Top 5 Customers by Order Volume
$top_customers_query = "
    SELECT COALESCE(u.name, r.restaurant_name) AS customer_name, COUNT(o.id) as order_count
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN restaurants r ON o.restaurant_id = r.id
    WHERE o.user_id IS NOT NULL OR o.restaurant_id IS NOT NULL
    GROUP BY customer_name
    ORDER BY order_count DESC
    LIMIT 5
";
$top_customers_result = $mysqli->query($top_customers_query);
$top_customers_data = [];
while($row = $top_customers_result->fetch_assoc()) {
    $top_customers_data[] = $row;
}
$top_customers_json = json_encode($top_customers_data);


// 4. Low Stock Items (Stock < 10)
$low_stock_query = "SELECT name, stock_quantity FROM products WHERE stock_quantity < 10 AND stock_quantity > 0 ORDER BY stock_quantity ASC";
$low_stock_result = $mysqli->query($low_stock_query);


// 5. Product Ratings
$ratings_query = "
    SELECT
        p.name,
        COUNT(pr.id) as rating_count,
        AVG(pr.rating) as avg_rating
    FROM products p
    LEFT JOIN product_ratings pr ON p.id = pr.product_id
    GROUP BY p.id
    HAVING rating_count > 0
    ORDER BY avg_rating DESC
";
$ratings_result = $mysqli->query($ratings_query);

?>
<style>
    .report-container {
        margin-bottom: 40px;
        padding: 20px;
        border: 1px solid #eee;
        border-radius: 5px;
    }
    .report-container h3 {
        border-bottom: 1px solid #ddd;
        padding-bottom: 10px;
    }
    canvas {
        max-width: 100%;
        height: auto;
        background-color: #f9f9f9;
        border: 1px solid #ddd;
    }
</style>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>
<p>Visual reports of store performance. Charts are custom-built with JS and Canvas.</p>

<!-- Top Selling Products Report -->
<div class="report-container">
    <h3>Top 10 Selling Products</h3>
    <canvas id="topProductsChart" width="800" height="400"></canvas>
</div>

<!-- Daily Sales Report -->
<div class="report-container">
    <h3>Daily Sales (Last 30 Days)</h3>
    <canvas id="dailySalesReportChart" width="800" height="400"></canvas>
</div>

<!-- Top Customers Report -->
<div class="report-container">
    <h3>Top 5 Customers (by Order Count)</h3>
    <canvas id="topCustomersChart" width="800" height="400"></canvas>
</div>

<!-- Low Stock Items Report -->
<div class="report-container">
    <h3>Low Stock Items (under 10 units)</h3>
    <?php if ($low_stock_result && $low_stock_result->num_rows > 0): ?>
    <table class="table">
        <thead><tr><th>Product Name</th><th>Quantity Left</th></tr></thead>
        <tbody>
            <?php while($item = $low_stock_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><strong><?php echo $item['stock_quantity']; ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No items with low stock. Great job!</p>
    <?php endif; ?>
</div>

<!-- Product Ratings Report -->
<div class="report-container">
    <h3>Product Ratings</h3>
    <?php if ($ratings_result && $ratings_result->num_rows > 0): ?>
    <table class="table">
        <thead><tr><th>Product Name</th><th>Number of Ratings</th><th>Average Rating</th></tr></thead>
        <tbody>
            <?php while($item = $ratings_result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['name']); ?></td>
                <td><?php echo $item['rating_count']; ?></td>
                <td><strong><?php echo number_format($item['avg_rating'], 2); ?> / 5.00</strong></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No products have been rated yet.</p>
    <?php endif; ?>
</div>


<?php
$mysqli->close();
// We include the footer, which contains the script.js file
include 'footer.php';
?>

<!-- This script block passes the PHP data to JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if the chart drawing functions exist before calling them
    if (typeof drawBarChart === 'function') {
        const topProductsData = <?php echo $top_products_json; ?>;
        drawBarChart(
            'topProductsChart',
            topProductsData.map(item => item.name),
            topProductsData.map(item => item.total_sold),
            'Total Units Sold'
        );

        const topCustomersData = <?php echo $top_customers_json; ?>;
        drawBarChart(
            'topCustomersChart',
            topCustomersData.map(item => item.customer_name),
            topCustomersData.map(item => item.order_count),
            'Number of Orders'
        );
    }

    if (typeof drawLineChart === 'function') {
        const dailySalesData = <?php echo $daily_sales_json; ?>;
        drawLineChart(
            'dailySalesReportChart',
            dailySalesData.map(item => new Date(item.day).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })),
            dailySalesData.map(item => item.total),
            'Total Sales ($)'
        );
    }
});
</script>

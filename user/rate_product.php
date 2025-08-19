<?php
// /user/rate_product.php
$page_title = "Rate Product";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$user_id = $_SESSION['user_id'];
$error = '';

// --- Security Validation ---
// 1. Check if order/product IDs are valid
if ($order_id <= 0 || $product_id <= 0) {
    redirect('orders.php');
}

// 2. Check if the order exists, belongs to the user, is delivered, and contains the product
$stmt = $mysqli->prepare("
    SELECT o.id FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    WHERE o.id = ? AND o.user_id = ? AND oi.product_id = ? AND o.status = 'Delivered'
");
$stmt->bind_param("iii", $order_id, $user_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $_SESSION['error_message'] = "You are not eligible to rate this product.";
    redirect("order_details.php?id=$order_id");
}
$stmt->close();

// 3. Check if the product has already been rated for this order
$stmt = $mysqli->prepare("SELECT id FROM product_ratings WHERE order_id = ? AND product_id = ? AND user_id = ?");
$stmt->bind_param("iii", $order_id, $product_id, $user_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $_SESSION['error_message'] = "You have already rated this product for this order.";
    redirect("order_details.php?id=$order_id");
}
$stmt->close();


// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $comment = sanitize_input($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating between 1 and 5.";
    } else {
        $insert_stmt = $mysqli->prepare("INSERT INTO product_ratings (order_id, product_id, user_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("iiiis", $order_id, $product_id, $user_id, $rating, $comment);

        if ($insert_stmt->execute()) {
            $_SESSION['success_message'] = "Thank you for your feedback!";
            redirect("order_details.php?id=$order_id");
        } else {
            $error = "There was an error submitting your rating. Please try again.";
        }
        $insert_stmt->close();
    }
}

// Fetch product name for display
$product_stmt = $mysqli->prepare("SELECT name FROM products WHERE id = ?");
$product_stmt->bind_param("i", $product_id);
$product_stmt->execute();
$product_name = $product_stmt->get_result()->fetch_assoc()['name'];
$product_stmt->close();

?>
<style>
.rating { display: flex; flex-direction: row-reverse; justify-content: center; }
.rating input { display: none; }
.rating label { font-size: 2rem; color: #ccc; cursor: pointer; }
.rating input:checked ~ label, .rating label:hover, .rating label:hover ~ label { color: #f1c40f; }
</style>

<title><?php echo $page_title; ?> - FreshCart</title>

<a href="order_details.php?id=<?php echo $order_id; ?>">&larr; Back to Order Details</a>
<h1 style="margin-top: 10px;">Rate Product: <?php echo htmlspecialchars($product_name); ?></h1>

<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<form action="rate_product.php?order_id=<?php echo $order_id; ?>&product_id=<?php echo $product_id; ?>" method="POST">
    <div class="form-group">
        <label>Your Rating</label>
        <div class="rating">
            <input type="radio" id="star5" name="rating" value="5" /><label for="star5" title="5 stars">&#9733;</label>
            <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="4 stars">&#9733;</label>
            <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="3 stars">&#9733;</label>
            <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="2 stars">&#9733;</label>
            <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="1 star">&#9733;</label>
        </div>
    </div>
    <div class="form-group">
        <label for="comment">Your Comments (Optional)</label>
        <textarea name="comment" id="comment" rows="4" class="form-control"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Submit Rating</button>
</form>

<?php
$mysqli->close();
include 'footer.php';
?>

<?php
// /restaurant/login.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();

if (is_logged_in('restaurant')) {
    redirect('index.php');
}

$error_message = '';
$success_message = '';

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_message = "Email and password are required.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, restaurant_name, password FROM restaurants WHERE contact_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $restaurant = $result->fetch_assoc();
            if (password_verify($password, $restaurant['password'])) {
                // Set session variables for restaurant
                $_SESSION['user_id'] = $restaurant['id'];
                $_SESSION['user_role'] = 'restaurant';
                $_SESSION['user_name'] = $restaurant['restaurant_name'];

                if (!isset($_SESSION['cart'])) {
                    $_SESSION['cart'] = [];
                }
                redirect('index.php');
            } else {
                $error_message = "Invalid email or password.";
            }
        } else {
            $error_message = "Invalid email or password.";
        }
        $stmt->close();
    }
}
$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Login - FreshCart</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="login-container">
        <h2>Restaurant Login</h2>
        <p>Welcome back to FreshCart for Business.</p>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="email">Contact Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        <p style="margin-top: 20px;">
            Don't have a business account? <a href="register.php">Register here</a>
        </p>
    </div>

</body>
</html>

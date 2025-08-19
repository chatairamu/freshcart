<?php
// /delivery/login.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();

if (is_logged_in('delivery_boy')) {
    redirect('index.php');
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];

    if (empty($phone) || empty($password)) {
        $error_message = "Phone number and password are required.";
    } else {
        $stmt = $mysqli->prepare("SELECT id, name, password FROM delivery_boys WHERE phone = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $delivery_boy = $result->fetch_assoc();
            if (password_verify($password, $delivery_boy['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $delivery_boy['id'];
                $_SESSION['user_role'] = 'delivery_boy';
                $_SESSION['user_name'] = $delivery_boy['name'];

                redirect('index.php');
            } else {
                $error_message = "Invalid phone number or password.";
            }
        } else {
            $error_message = "Invalid phone number or password.";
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
    <title>Delivery Login - FreshCart</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="login-container">
        <h2>Delivery Team Login</h2>
        <p>Login to view your assigned delivery tasks.</p>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>

</body>
</html>

<?php
// /user/register.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/functions.php';

safe_session_start();

// If user is already logged in, redirect them away
if (is_logged_in('user')) {
    redirect('index.php');
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize all inputs
    $name = sanitize_input($_POST['name']);
    $email = sanitize_input($_POST['email']);
    $address = sanitize_input($_POST['address']);
    $latitude = filter_var($_POST['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'], FILTER_VALIDATE_FLOAT);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    // Basic validation
    if (empty($name) || empty($email) || empty($address) || $latitude === false || $longitude === false || empty($password)) {
        $error_message = 'Please fill in all fields with valid data.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Invalid email format.';
    } elseif ($password !== $password_confirm) {
        $error_message = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error_message = 'Password must be at least 8 characters long.';
    } else {
        // Hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Prepare and execute the insert statement
        $stmt = $mysqli->prepare("INSERT INTO users (name, email, password, address, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdd", $name, $email, $hashed_password, $address, $latitude, $longitude);

        if ($stmt->execute()) {
            // On success, redirect to login page with a success message
            $_SESSION['success_message'] = "Registration successful! Please log in.";
            redirect('login.php');
        } else {
            // Check for duplicate email
            if ($mysqli->errno === 1062) {
                $error_message = 'An account with this email address already exists.';
            } else {
                $error_message = 'An error occurred during registration. Please try again later.';
            }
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
    <title>Register - FreshCart</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

    <div class="login-container" style="margin-top: 50px; max-width: 600px;">
        <h2>Create a Customer Account</h2>
        <p>Join FreshCart to order fresh groceries delivered to your door.</p>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" class="form-control" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="address">Full Delivery Address</label>
                <textarea id="address" name="address" class="form-control" rows="3" required><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
            </div>
            <div class="form-group">
                <label for="latitude">Delivery Latitude</label>
                <input type="text" id="latitude" name="latitude" class="form-control" placeholder="e.g., 40.7128" required value="<?php echo isset($_POST['latitude']) ? htmlspecialchars($_POST['latitude']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="longitude">Delivery Longitude</label>
                <input type="text" id="longitude" name="longitude" class="form-control" placeholder="e.g., -74.0060" required value="<?php echo isset($_POST['longitude']) ? htmlspecialchars($_POST['longitude']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="password">Password (min. 8 characters)</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="password_confirm">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </form>
        <p style="margin-top: 20px;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>

</body>
</html>

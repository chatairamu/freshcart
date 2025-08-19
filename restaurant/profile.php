<?php
// /restaurant/profile.php
$page_title = "My Business Profile";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$restaurant_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $restaurant_name = sanitize_input($_POST['restaurant_name']);
    $contact_email = sanitize_input($_POST['contact_email']);
    $address = sanitize_input($_POST['address']);
    $latitude = filter_var($_POST['latitude'], FILTER_VALIDATE_FLOAT);
    $longitude = filter_var($_POST['longitude'], FILTER_VALIDATE_FLOAT);

    if (empty($restaurant_name) || empty($contact_email) || !filter_var($contact_email, FILTER_VALIDATE_EMAIL) || empty($address) || $latitude === false || $longitude === false) {
        $error = "Please fill all profile fields with valid data.";
    } else {
        $query = "UPDATE restaurants SET restaurant_name = ?, contact_email = ?, address = ?, latitude = ?, longitude = ? WHERE id = ?";
        $params = [$restaurant_name, $contact_email, $address, $latitude, $longitude];
        $types = "sssddi";

        // Handle Password Change
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_new_password = $_POST['confirm_new_password'];

        if (!empty($current_password) || !empty($new_password)) {
            $stmt = $mysqli->prepare("SELECT password FROM restaurants WHERE id = ?");
            $stmt->bind_param("i", $restaurant_id);
            $stmt->execute();
            $user_data = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!password_verify($current_password, $user_data['password'])) {
                $error = "Your current password does not match.";
            } elseif ($new_password !== $confirm_new_password) {
                $error = "New passwords do not match.";
            } elseif (strlen($new_password) < 8) {
                $error = "New password must be at least 8 characters long.";
            } else {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $query = "UPDATE restaurants SET restaurant_name = ?, contact_email = ?, address = ?, latitude = ?, longitude = ?, password = ? WHERE id = ?";
                $params[] = $hashed_password;
                $types .= "si";
            }
        }

        if (empty($error)) {
            array_push($params, $restaurant_id);
            $update_stmt = $mysqli->prepare($query);
            $update_stmt->bind_param($types, ...$params);

            if ($update_stmt->execute()) {
                $message = "Profile updated successfully.";
                $_SESSION['user_name'] = $restaurant_name;
            } else {
                 if ($mysqli->errno === 1062) {
                    $error = 'A restaurant with this email address already exists.';
                } else {
                    $error = "An error occurred while updating. Please try again.";
                }
            }
            $update_stmt->close();
        }
    }
}

// Fetch current restaurant data
$stmt = $mysqli->prepare("SELECT restaurant_name, contact_email, address, latitude, longitude FROM restaurants WHERE id = ?");
$stmt->bind_param("i", $restaurant_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) { die("Could not find restaurant data."); }

?>

<title><?php echo $page_title; ?> - FreshCart Business</title>

<h1><?php echo $page_title; ?></h1>
<p>View and update your business details and delivery address.</p>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<form action="profile.php" method="POST">
    <h3>Business Information</h3>
    <div class="form-group">
        <label for="restaurant_name">Restaurant Name</label>
        <input type="text" id="restaurant_name" name="restaurant_name" class="form-control" required value="<?php echo htmlspecialchars($user['restaurant_name']); ?>">
    </div>
    <div class="form-group">
        <label for="contact_email">Contact Email Address</label>
        <input type="email" id="contact_email" name="contact_email" class="form-control" required value="<?php echo htmlspecialchars($user['contact_email']); ?>">
    </div>

    <h3 style="margin-top: 30px;">Delivery Address</h3>
     <div class="form-group">
        <label for="address">Full Delivery Address</label>
        <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
    </div>
    <div class="form-group">
        <label for="latitude">Delivery Latitude</label>
        <input type="text" id="latitude" name="latitude" class="form-control" placeholder="e.g., 40.7128" required value="<?php echo htmlspecialchars($user['latitude']); ?>">
    </div>
    <div class="form-group">
        <label for="longitude">Delivery Longitude</label>
        <input type="text" id="longitude" name="longitude" class="form-control" placeholder="e.g., -74.0060" required value="<?php echo htmlspecialchars($user['longitude']); ?>">
    </div>

    <hr style="margin: 30px 0;">

    <h3>Change Password</h3>
    <p>Leave these fields blank to keep your current password.</p>
     <div class="form-group">
        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" class="form-control">
    </div>
     <div class="form-group">
        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" class="form-control">
    </div>
     <div class="form-group">
        <label for="confirm_new_password">Confirm New Password</label>
        <input type="password" id="confirm_new_password" name="confirm_new_password" class="form-control">
    </div>

    <button type="submit" class="btn btn-primary">Save Changes</button>
</form>

<?php
$mysqli->close();
include 'footer.php';
?>

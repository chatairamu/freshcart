<?php
// /admin/users.php
$page_title = "User Management";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$message = '';
$error = '';

// --- Handle Delete Action ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id']) && isset($_GET['type'])) {
    $id_to_delete = intval($_GET['id']);
    $type = $_GET['type'];
    $table_name = '';

    switch ($type) {
        case 'customer': $table_name = 'users'; break;
        case 'restaurant': $table_name = 'restaurants'; break;
        case 'delivery_boy': $table_name = 'delivery_boys'; break;
    }

    if ($table_name) {
        // Note: Deleting users might have consequences on orders due to foreign key constraints (ON DELETE SET NULL).
        // This is generally acceptable for this project's scope.
        $stmt = $mysqli->prepare("DELETE FROM $table_name WHERE id = ?");
        $stmt->bind_param("i", $id_to_delete);
        if ($stmt->execute()) {
            $message = ucfirst($type) . " deleted successfully.";
        } else {
            $error = "Error deleting " . $type . ": " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Invalid user type specified for deletion.";
    }
}


// --- Tab selection ---
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'customers';

// --- Fetch data for the active tab ---
$customers = [];
$restaurants = [];
$delivery_boys = [];

if ($active_tab == 'customers') {
    $result = $mysqli->query("SELECT id, name, email, address, created_at FROM users ORDER BY created_at DESC");
    if ($result) $customers = $result->fetch_all(MYSQLI_ASSOC);
} elseif ($active_tab == 'restaurants') {
    $result = $mysqli->query("SELECT id, restaurant_name, contact_email, address, created_at FROM restaurants ORDER BY created_at DESC");
    if ($result) $restaurants = $result->fetch_all(MYSQLI_ASSOC);
} elseif ($active_tab == 'delivery_boys') {
    $result = $mysqli->query("SELECT id, name, phone, status, created_at FROM delivery_boys ORDER BY created_at DESC");
    if ($result) $delivery_boys = $result->fetch_all(MYSQLI_ASSOC);
}

?>
<style>
    .tabs {
        display: flex;
        border-bottom: 2px solid #ccc;
        margin-bottom: 20px;
    }
    .tab-link {
        padding: 10px 20px;
        cursor: pointer;
        border: 1px solid transparent;
        border-bottom: none;
        margin-right: 5px;
        text-decoration: none;
        color: #333;
    }
    .tab-link.active {
        border-color: #ccc;
        border-bottom: 2px solid #fff;
        background-color: #fff;
        margin-bottom: -2px;
        border-radius: 5px 5px 0 0;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
</style>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<div class="tabs">
    <a href="?tab=customers" class="tab-link <?php echo $active_tab == 'customers' ? 'active' : ''; ?>">Customers</a>
    <a href="?tab=restaurants" class="tab-link <?php echo $active_tab == 'restaurants' ? 'active' : ''; ?>">Restaurants</a>
    <a href="?tab=delivery_boys" class="tab-link <?php echo $active_tab == 'delivery_boys' ? 'active' : ''; ?>">Delivery Boys</a>
</div>

<div id="customers" class="tab-content <?php echo $active_tab == 'customers' ? 'active' : ''; ?>">
    <h3>Customers</h3>
    <table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Address</th><th>Registered On</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($customers as $user): ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo htmlspecialchars($user['name']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo htmlspecialchars($user['address']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                <td class="actions">
                    <a href="?tab=customers&action=delete&type=customer&id=<?php echo $user['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure? This action cannot be undone.');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="restaurants" class="tab-content <?php echo $active_tab == 'restaurants' ? 'active' : ''; ?>">
    <h3>Restaurants</h3>
    <table class="table">
        <thead><tr><th>ID</th><th>Restaurant Name</th><th>Contact Email</th><th>Address</th><th>Registered On</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($restaurants as $r): ?>
            <tr>
                <td><?php echo $r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['restaurant_name']); ?></td>
                <td><?php echo htmlspecialchars($r['contact_email']); ?></td>
                <td><?php echo htmlspecialchars($r['address']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($r['created_at'])); ?></td>
                <td class="actions">
                    <a href="?tab=restaurants&action=delete&type=restaurant&id=<?php echo $r['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure? This action cannot be undone.');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div id="delivery_boys" class="tab-content <?php echo $active_tab == 'delivery_boys' ? 'active' : ''; ?>">
    <h3>Delivery Boys</h3>
    <table class="table">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Status</th><th>Registered On</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($delivery_boys as $db): ?>
            <tr>
                <td><?php echo $db['id']; ?></td>
                <td><?php echo htmlspecialchars($db['name']); ?></td>
                <td><?php echo htmlspecialchars($db['phone']); ?></td>
                <td><?php echo htmlspecialchars($db['status']); ?></td>
                <td><?php echo date('Y-m-d', strtotime($db['created_at'])); ?></td>
                <td class="actions">
                    <a href="?tab=delivery_boys&action=delete&type=delivery_boy&id=<?php echo $db['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure? This action cannot be undone.');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$mysqli->close();
include 'footer.php';
?>

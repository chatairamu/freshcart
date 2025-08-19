<?php
// /admin/categories.php
$page_title = "Manage Categories";
include 'header.php';
require_once __DIR__ . '/../includes/db_connect.php';

$message = '';
$error = '';
$edit_mode = false;
$category_to_edit = ['id' => '', 'name' => '', 'description' => ''];

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_to_delete = intval($_GET['id']);
    // Note: Deleting a category will cascade and delete all products within it due to the schema design.
    $stmt = $mysqli->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id_to_delete);
    if ($stmt->execute()) {
        $message = "Category deleted successfully.";
    } else {
        $error = "Error deleting category: " . $stmt->error;
    }
    $stmt->close();
}

// Handle Form Submission (Create or Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $description = sanitize_input($_POST['description']);
    $id = isset($_POST['id']) ? intval($_POST['id']) : null;

    if (empty($name)) {
        $error = "Category name is required.";
    } else {
        if ($id) { // Update existing category
            $stmt = $mysqli->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $description, $id);
            if ($stmt->execute()) {
                $message = "Category updated successfully.";
            } else {
                $error = "Error updating category: " . $stmt->error;
            }
        } else { // Insert new category
            $stmt = $mysqli->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            if ($stmt->execute()) {
                $message = "Category added successfully.";
            } else {
                // Check for duplicate entry
                if ($mysqli->errno === 1062) {
                    $error = "Error: A category with this name already exists.";
                } else {
                    $error = "Error adding category: " . $stmt->error;
                }
            }
        }
        $stmt->close();
    }
}

// Handle Edit Action (Fetch data for the form)
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_mode = true;
    $id_to_edit = intval($_GET['id']);
    $stmt = $mysqli->prepare("SELECT id, name, description FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id_to_edit);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $category_to_edit = $result->fetch_assoc();
    } else {
        $error = "Category not found.";
        $edit_mode = false;
    }
    $stmt->close();
}

// Fetch all categories for display
$categories_result = $mysqli->query("SELECT * FROM categories ORDER BY name ASC");

?>

<title><?php echo $page_title; ?> - FreshCart</title>

<h1><?php echo $page_title; ?></h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>

<!-- Add/Edit Form -->
<div class="form-container">
    <h3><?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?></h3>
    <form action="categories.php" method="POST">
        <input type="hidden" name="id" value="<?php echo htmlspecialchars($category_to_edit['id']); ?>">
        <div class="form-group">
            <label for="name">Category Name</label>
            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($category_to_edit['name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" class="form-control"><?php echo htmlspecialchars($category_to_edit['description']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $edit_mode ? 'Update Category' : 'Add Category'; ?></button>
        <?php if ($edit_mode): ?>
            <a href="categories.php" class="btn">Cancel Edit</a>
        <?php endif; ?>
    </form>
</div>

<hr style="margin: 40px 0;">

<!-- Categories List -->
<h3>Existing Categories</h3>
<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Description</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
            <?php while($row = $categories_result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                    <td class="actions">
                        <a href="categories.php?action=edit&id=<?php echo $row['id']; ?>" class="btn-edit">Edit</a>
                        <a href="categories.php?action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this category? This will also delete all products in it.');">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="4">No categories found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php
$mysqli->close();
include 'footer.php';
?>

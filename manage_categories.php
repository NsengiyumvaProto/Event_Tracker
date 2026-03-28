<?php
require_once 'config.php';
requireRole('admin');

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name']);
    $icon = trim($_POST['icon']);
    $desc = trim($_POST['description']);
    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO event_categories (name, icon, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $icon, $desc]);
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM event_categories WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM event_categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Event Categories</title>
    <link rel="stylesheet" href="custom.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css">
</head>

<body>
    <div class="container mt-5">
        <h2>Event Categories</h2>
        <form method="post" class="row g-2 mb-4">
            <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Category Name" required></div>
            <div class="col-md-3"><input type="text" name="icon" class="form-control" placeholder="Icon (bi-...)"></div>
            <div class="col-md-4"><input type="text" name="description" class="form-control" placeholder="Description"></div>
            <div class="col-md-2"><button type="submit" name="add_category" class="btn btn-primary w-100">Add</button></div>
        </form>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Icon</th>
                    <th>Description</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cat['name']); ?></td>
                        <td><i class="bi <?php echo htmlspecialchars($cat['icon']); ?>"></i> <?php echo htmlspecialchars($cat['icon']); ?></td>
                        <td><?php echo htmlspecialchars($cat['description']); ?></td>
                        <td>
                            <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>
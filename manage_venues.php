<?php
require_once 'config.php';
requireRole('admin');

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_venue'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $capacity = intval($_POST['capacity']);
    $image_url = trim($_POST['image_url']);
    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO venues (name, address, capacity, image_url) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $address, $capacity, $image_url]);
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM venues WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
}

// Fetch venues
$venues = $pdo->query("SELECT * FROM venues ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Venues</title>
    <link rel="stylesheet" href="custom.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css">
</head>

<body>
    <div class="container mt-5">
        <h2>Venues</h2>
        <form method="post" class="row g-2 mb-4">
            <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Venue Name" required></div>
            <div class="col-md-3"><input type="text" name="address" class="form-control" placeholder="Address"></div>
            <div class="col-md-2"><input type="number" name="capacity" class="form-control" placeholder="Capacity"></div>
            <div class="col-md-2"><input type="text" name="image_url" class="form-control" placeholder="Image URL"></div>
            <div class="col-md-2"><button type="submit" name="add_venue" class="btn btn-primary w-100">Add</button></div>
        </form>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Capacity</th>
                    <th>Image</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($venues as $venue): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($venue['name']); ?></td>
                        <td><?php echo htmlspecialchars($venue['address']); ?></td>
                        <td><?php echo htmlspecialchars($venue['capacity']); ?></td>
                        <td>
                            <?php if ($venue['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($venue['image_url']); ?>" alt="Venue" style="width:60px;height:40px;object-fit:cover;">
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="?delete=<?php echo $venue['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this venue?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>
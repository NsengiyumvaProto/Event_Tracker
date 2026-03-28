<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($event_id <= 0) {
    header('Location: ' . ($role == 'admin' ? 'events.php' : 'my_events.php'));
    exit();
}

// Get event details
$stmt = $pdo->prepare("
    SELECT e.*, c.name as category_name, v.name as venue_name
    FROM events e
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    WHERE e.id = ? AND (e.organizer_id = ? OR ? = 'admin')
");
$stmt->execute([$event_id, $user_id, $role]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: ' . ($role == 'admin' ? 'events.php' : 'my_events.php'));
    exit();
}

// Get existing ticket tiers for this event
$stmt = $pdo->prepare("
    SELECT * FROM ticket_tiers 
    WHERE event_id = ? 
    ORDER BY display_order, price ASC
");
$stmt->execute([$event_id]);
$existing_tiers = $stmt->fetchAll();

// Get categories and venues
$categories = $pdo->query("SELECT id, name FROM event_categories ORDER BY name")->fetchAll();
$venues = $pdo->query("SELECT id, name, address FROM venues WHERE status = 'active' ORDER BY name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'] ?? null;
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $venue_id = $_POST['venue_id'] ?? null;
    $location = trim($_POST['location'] ?? '');

    // Handle image upload
    $image_url = $event['image_url'];
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $file_type = $_FILES['event_image']['type'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (in_array($file_type, $allowed_types)) {
            if ($_FILES['event_image']['size'] <= $max_size) {
                $upload_dir = 'uploads/events/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                // Delete old image if exists
                if ($image_url && file_exists($image_url)) {
                    unlink($image_url);
                }

                $file_extension = pathinfo($_FILES['event_image']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['event_image']['tmp_name'], $upload_path)) {
                    $image_url = $upload_path;
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = 'Image size must be less than 5MB.';
            }
        } else {
            $error = 'Only JPG, PNG, and WebP images are allowed.';
        }
    }

    // Validation
    $errors = [];

    if (empty($title)) {
        $errors[] = 'Event title is required';
    } elseif (strlen($title) < 3) {
        $errors[] = 'Event title must be at least 3 characters';
    }

    if (empty($description)) {
        $errors[] = 'Event description is required';
    } elseif (strlen($description) < 20) {
        $errors[] = 'Event description must be at least 20 characters';
    }

    if (empty($category_id)) {
        $errors[] = 'Please select a category';
    }

    if (empty($event_date)) {
        $errors[] = 'Event date is required';
    }

    if (empty($event_time)) {
        $errors[] = 'Event time is required';
    }

    // Check if using venue or custom location
    $use_venue = isset($_POST['use_venue']) && $_POST['use_venue'] == '1';

    if ($use_venue) {
        if (empty($venue_id)) {
            $errors[] = 'Please select a venue';
        }
        $location = null;
    } else {
        if (empty($location)) {
            $errors[] = 'Please provide a location';
        } elseif (strlen($location) < 5) {
            $errors[] = 'Location must be at least 5 characters';
        }
        $venue_id = null;
    }

    // Check if date is in the past (allow editing for past events, but warn)
    $event_datetime = $event_date . ' ' . $event_time;
    if (strtotime($event_datetime) < strtotime(date('Y-m-d H:i:s')) && $event['event_date'] != $event_date) {
        $errors[] = 'Event date and time cannot be changed to the past.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update event
            $stmt = $pdo->prepare("
                UPDATE events SET 
                    title = ?, description = ?, image_url = ?, category_id = ?, 
                    event_date = ?, event_time = ?, venue_id = ?, location = ?, 
                    updated_at = NOW()
                WHERE id = ?
            ");

            if ($stmt->execute([
                $title,
                $description,
                $image_url,
                $category_id,
                $event_date,
                $event_time,
                $venue_id,
                $location,
                $event_id
            ])) {
                // Update ticket tiers
                // First, delete existing tiers that are marked for deletion
                if (isset($_POST['delete_tiers'])) {
                    $delete_tiers = $_POST['delete_tiers'];
                    if (!empty($delete_tiers)) {
                        $placeholders = str_repeat('?,', count($delete_tiers) - 1) . '?';
                        $stmt = $pdo->prepare("DELETE FROM ticket_tiers WHERE id IN ($placeholders) AND event_id = ?");
                        $params = array_merge($delete_tiers, [$event_id]);
                        $stmt->execute($params);
                    }
                }

                // Update or insert new tiers
                $tier_ids = $_POST['tier_id'] ?? [];
                $tier_names = $_POST['tier_name'] ?? [];
                $tier_prices = $_POST['tier_price'] ?? [];
                $tier_quantities = $_POST['tier_quantity'] ?? [];
                $tier_descriptions = $_POST['tier_description'] ?? [];
                $tier_benefits = $_POST['tier_benefits'] ?? [];

                $update_stmt = $pdo->prepare("
                    UPDATE ticket_tiers SET 
                        name = ?, description = ?, price = ?, quantity = ?, benefits = ?, 
                        updated_at = NOW()
                    WHERE id = ? AND event_id = ?
                ");

                $insert_stmt = $pdo->prepare("
                    INSERT INTO ticket_tiers (event_id, name, description, price, quantity, benefits, display_order, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                for ($i = 0; $i < count($tier_names); $i++) {
                    if (!empty($tier_names[$i]) && isset($tier_prices[$i]) && $tier_prices[$i] !== '' && isset($tier_quantities[$i]) && $tier_quantities[$i] > 0) {
                        if (isset($tier_ids[$i]) && $tier_ids[$i] > 0) {
                            // Update existing tier
                            $update_stmt->execute([
                                $tier_names[$i],
                                $tier_descriptions[$i] ?? '',
                                $tier_prices[$i],
                                $tier_quantities[$i],
                                $tier_benefits[$i] ?? '',
                                $tier_ids[$i],
                                $event_id
                            ]);
                        } else {
                            // Insert new tier
                            $insert_stmt->execute([
                                $event_id,
                                $tier_names[$i],
                                $tier_descriptions[$i] ?? '',
                                $tier_prices[$i],
                                $tier_quantities[$i],
                                $tier_benefits[$i] ?? '',
                                $i
                            ]);
                        }
                    }
                }

                $pdo->commit();
                $success = 'Event updated successfully!';

                // Refresh event data
                $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
                $stmt->execute([$event_id]);
                $event = $stmt->fetch();

                // Refresh tiers
                $stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE event_id = ? ORDER BY display_order");
                $stmt->execute([$event_id]);
                $existing_tiers = $stmt->fetchAll();
            } else {
                $pdo->rollBack();
                $error = 'Failed to update event.';
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 0%, rgb(19, 19, 19) 100%);
            --success-gradient: linear-gradient(145deg, #00b09b 0%, #96c93d 100%);
            --danger-gradient: linear-gradient(145deg, #ff0844 0%, #ffb199 100%);
            --warning-gradient: linear-gradient(145deg, #FA8BFF 0%, #2BD2FF 52%, #2BFF88 100%);
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .navbar {
            background: var(--primary-gradient) !important;
        }

        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .card-header {
            background: var(--primary-gradient);
            color: white;
            border-radius: 20px 20px 0 0;
            padding: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #555;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            padding: 10px 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #C850C0;
            box-shadow: 0 0 0 3px rgba(200, 80, 192, 0.1);
        }

        .btn-update {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
        }

        .image-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            border-radius: 10px;
        }

        .tier-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #e0e0e0;
        }

        .btn-add-tier {
            background: var(--success-gradient);
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
        }

        .btn-remove-tier {
            background: var(--danger-gradient);
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
        }

        .location-toggle {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }

        .btn-toggle {
            flex: 1;
            padding: 10px;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
            background: white;
            transition: all 0.3s ease;
        }

        .btn-toggle.active {
            background: var(--primary-gradient);
            color: white;
            border-color: transparent;
        }

        .current-image {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .current-image img {
            max-width: 150px;
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-stars me-2"></i>EventHub Pro</a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="bi bi-pencil-fill me-2"></i>Edit Event</h3>
                        <p class="mb-0">Update your event details and ticket tiers</p>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <!-- Basic Event Info -->
                            <h4 class="mb-3"><i class="bi bi-info-circle-fill me-2"></i>Basic Information</h4>

                            <div class="mb-3">
                                <label class="form-label">Event Title</label>
                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($event['title']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Event Image/Flyer</label>
                                <input type="file" name="event_image" class="form-control" accept="image/*" onchange="previewImage(this)">
                                <?php if ($event['image_url']): ?>
                                    <div class="current-image">
                                        <p class="mb-2">Current Image:</p>
                                        <img src="<?php echo htmlspecialchars($event['image_url']); ?>" alt="Current event image">
                                        <small class="text-muted d-block mt-1">Upload a new image to replace this one</small>
                                    </div>
                                <?php endif; ?>
                                <div id="imagePreview"></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($event['description']); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $event['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Event Date</label>
                                    <input type="date" name="event_date" class="form-control" value="<?php echo $event['event_date']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Event Time</label>
                                    <input type="time" name="event_time" class="form-control" value="<?php echo $event['event_time']; ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <div class="location-toggle">
                                    <button type="button" class="btn-toggle <?php echo $event['venue_id'] ? 'active' : ''; ?>" onclick="setLocationType('venue')">Select Venue</button>
                                    <button type="button" class="btn-toggle <?php echo !$event['venue_id'] ? 'active' : ''; ?>" onclick="setLocationType('custom')">Custom Location</button>
                                </div>

                                <div id="venue-section" style="display: <?php echo $event['venue_id'] ? 'block' : 'none'; ?>">
                                    <select name="venue_id" class="form-select">
                                        <option value="">Select a venue</option>
                                        <?php foreach ($venues as $ven): ?>
                                            <option value="<?php echo $ven['id']; ?>" <?php echo $event['venue_id'] == $ven['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($ven['name']); ?> - <?php echo htmlspecialchars($ven['address']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" name="use_venue" id="use_venue" value="<?php echo $event['venue_id'] ? '1' : '0'; ?>">
                                </div>

                                <div id="custom-section" style="display: <?php echo !$event['venue_id'] ? 'block' : 'none'; ?>">
                                    <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($event['location']); ?>" placeholder="Enter custom location">
                                </div>
                            </div>

                            <!-- Ticket Tiers Section -->
                            <h4 class="mb-3 mt-4"><i class="bi bi-ticket-perforated me-2"></i>Ticket Tiers</h4>
                            <p class="text-muted mb-3">Manage different ticket types (VIP, VVIP, Regular, etc.) with their own pricing and quantity limits</p>

                            <div id="tiersContainer">
                                <?php foreach ($existing_tiers as $index => $tier): ?>
                                    <div class="tier-card" id="tier_<?php echo $tier['id']; ?>">
                                        <input type="hidden" name="tier_id[]" value="<?php echo $tier['id']; ?>">
                                        <div class="row">
                                            <div class="col-md-3 mb-2">
                                                <label class="form-label small">Ticket Name *</label>
                                                <input type="text" name="tier_name[]" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tier['name']); ?>" required>
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Price (Rwf) *</label>
                                                <input type="number" name="tier_price[]" class="form-control form-control-sm" step="0.01" min="0" value="<?php echo $tier['price']; ?>" required>
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Quantity *</label>
                                                <input type="number" name="tier_quantity[]" class="form-control form-control-sm" min="1" value="<?php echo $tier['quantity']; ?>" required>
                                            </div>
                                            <div class="col-md-3 mb-2">
                                                <label class="form-label small">Description</label>
                                                <input type="text" name="tier_description[]" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tier['description']); ?>" placeholder="Brief description">
                                            </div>
                                            <div class="col-md-2 mb-2">
                                                <label class="form-label small">Benefits</label>
                                                <input type="text" name="tier_benefits[]" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tier['benefits']); ?>" placeholder="e.g., Early entry">
                                            </div>
                                        </div>
                                        <div class="text-end mt-2">
                                            <button type="button" class="btn-remove-tier btn-sm" onclick="removeTier(<?php echo $tier['id']; ?>, this)">
                                                <i class="bi bi-trash-fill me-1"></i>Remove Tier
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <button type="button" class="btn-add-tier mb-3" onclick="addTier()">
                                <i class="bi bi-plus-circle-fill me-2"></i>Add Another Ticket Tier
                            </button>

                            <div class="alert alert-info mt-3">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                <strong>Note:</strong> Removing a ticket tier that already has bookings may affect existing customers. Consider marking it as sold out instead.
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn-update">
                                    <i class="bi bi-check-circle-fill me-2"></i>Update Event
                                </button>
                                <a href="<?php echo $role == 'admin' ? 'events.php' : 'my_events.php'; ?>" class="btn btn-secondary ms-2">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let tierCount = <?php echo count($existing_tiers); ?>;

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').innerHTML =
                        '<img src="' + e.target.result + '" class="image-preview" alt="Preview">';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function addTier() {
            const container = document.getElementById('tiersContainer');
            const tierId = 'new_' + Date.now() + '_' + tierCount;
            const tierHtml = `
                <div class="tier-card" id="tier_${tierId}">
                    <input type="hidden" name="tier_id[]" value="0">
                    <div class="row">
                        <div class="col-md-3 mb-2">
                            <label class="form-label small">Ticket Name *</label>
                            <input type="text" name="tier_name[]" class="form-control form-control-sm" placeholder="e.g., VIP, Regular" required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small">Price (Rwf) *</label>
                            <input type="number" name="tier_price[]" class="form-control form-control-sm" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small">Quantity *</label>
                            <input type="number" name="tier_quantity[]" class="form-control form-control-sm" min="1" required>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label class="form-label small">Description</label>
                            <input type="text" name="tier_description[]" class="form-control form-control-sm" placeholder="Brief description">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label small">Benefits</label>
                            <input type="text" name="tier_benefits[]" class="form-control form-control-sm" placeholder="e.g., Early entry">
                        </div>
                    </div>
                    <div class="text-end mt-2">
                        <button type="button" class="btn-remove-tier btn-sm" onclick="removeTier('${tierId}', this)">
                            <i class="bi bi-trash-fill me-1"></i>Remove Tier
                        </button>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', tierHtml);
            tierCount++;
        }

        function removeTier(id, button) {
            const tierCard = button.closest('.tier-card');
            const totalTiers = document.querySelectorAll('.tier-card').length;

            if (totalTiers > 1) {
                // If it's an existing tier (numeric ID), mark it for deletion
                if (!isNaN(id) && id > 0) {
                    // Add hidden input to mark for deletion
                    const deleteInput = document.createElement('input');
                    deleteInput.type = 'hidden';
                    deleteInput.name = 'delete_tiers[]';
                    deleteInput.value = id;
                    document.querySelector('form').appendChild(deleteInput);
                }
                tierCard.remove();
            } else {
                alert('You must have at least one ticket tier');
            }
        }

        function setLocationType(type) {
            const venueSection = document.getElementById('venue-section');
            const customSection = document.getElementById('custom-section');
            const btns = document.querySelectorAll('.btn-toggle');

            if (type === 'venue') {
                venueSection.style.display = 'block';
                customSection.style.display = 'none';
                btns[0].classList.add('active');
                btns[1].classList.remove('active');
                document.getElementById('use_venue').value = '1';
            } else {
                venueSection.style.display = 'none';
                customSection.style.display = 'block';
                btns[0].classList.remove('active');
                btns[1].classList.add('active');
                document.getElementById('use_venue').value = '0';
            }
        }

        // Set initial location type based on existing data
        document.addEventListener('DOMContentLoaded', function() {
            const hasVenue = <?php echo $event['venue_id'] ? 'true' : 'false'; ?>;
            if (!hasVenue) {
                setLocationType('custom');
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
<?php
require_once 'config.php';
requireLogin();

$error = '';
$success = '';

// Fetch categories for dropdown
$categories = $pdo->query("SELECT id, name FROM event_categories ORDER BY name")->fetchAll();

// Fetch venues for dropdown
$venues = $pdo->query("SELECT id, name, address FROM venues WHERE status = 'active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = $_POST['category_id'] ?? null;
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $venue_id = $_POST['venue_id'] ?? null;
    $location = trim($_POST['location'] ?? '');
    $organizer_id = $_SESSION['user_id'];

    // Handle image upload
    $image_url = null;
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        $file_type = $_FILES['event_image']['type'];
        $max_size = 5 * 1024 * 1024;

        if (in_array($file_type, $allowed_types)) {
            if ($_FILES['event_image']['size'] <= $max_size) {
                $upload_dir = 'uploads/events/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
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

    $event_datetime = $event_date . ' ' . $event_time;
    if (strtotime($event_datetime) < strtotime(date('Y-m-d H:i:s'))) {
        $errors[] = 'Event date and time cannot be in the past';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO events (
                    title, description, image_url, category_id, event_date, event_time, 
                    venue_id, location, organizer_id, status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())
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
                $organizer_id
            ])) {
                $event_id = $pdo->lastInsertId();

                $tier_names = $_POST['tier_name'] ?? [];
                $tier_prices = $_POST['tier_price'] ?? [];
                $tier_quantities = $_POST['tier_quantity'] ?? [];
                $tier_descriptions = $_POST['tier_description'] ?? [];
                $tier_benefits = $_POST['tier_benefits'] ?? [];

                $tier_stmt = $pdo->prepare("
                    INSERT INTO ticket_tiers (event_id, name, description, price, quantity, benefits, display_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $tier_added = false;
                for ($i = 0; $i < count($tier_names); $i++) {
                    if (!empty($tier_names[$i]) && isset($tier_prices[$i]) && $tier_prices[$i] !== '' && isset($tier_quantities[$i]) && $tier_quantities[$i] > 0) {
                        $tier_stmt->execute([
                            $event_id,
                            $tier_names[$i],
                            $tier_descriptions[$i] ?? '',
                            $tier_prices[$i],
                            $tier_quantities[$i],
                            $tier_benefits[$i] ?? '',
                            $i
                        ]);
                        $tier_added = true;
                    }
                }

                if (!$tier_added) {
                    $tier_stmt->execute([$event_id, 'Regular', 'Standard admission ticket', 0, 1000, '', 0]);
                }

                $pdo->commit();
                $success = 'Event created successfully with ticket tiers!';
                header("refresh:2;url=view_event.php?id=$event_id");
                exit();
            } else {
                $pdo->rollBack();
                $error = 'Failed to create event. Please try again.';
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
    <title>Create Event - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #FDFCF7;
            font-family: 'Segoe UI', 'Roboto', system-ui, sans-serif;
            color: #1a1a1a;
        }

        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: #4b5320;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }

        .sidebar-brand {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-brand h3 {
            color: #D4A017;
            font-weight: 700;
            margin: 0;
            font-size: 1.5rem;
        }

        .sidebar-brand p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-item {
            margin: 5px 15px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            gap: 12px;
        }

        .nav-link i {
            font-size: 1.2rem;
            width: 24px;
        }

        .nav-link:hover {
            background: rgba(212, 160, 23, 0.2);
            color: #D4A017;
        }

        .nav-link.active {
            background: #D4A017;
            color: #4b5320;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px 40px;
        }

        .page-header {
            background: white;
            border-radius: 16px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #D4A017;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            background: white;
            border: 1px solid #e8e8e8;
        }

        .card-header {
            background: #4b5320;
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
            border: 1px solid #ddd;
            padding: 10px 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #D4A017;
            outline: none;
            box-shadow: 0 0 0 3px rgba(212, 160, 23, 0.1);
        }

        .btn-create {
            background: #4b5320;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-create:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .image-preview {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            border-radius: 10px;
        }

        .tier-card {
            background: #FDFCF7;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            border: 1px solid #e8e8e8;
        }

        .btn-add-tier {
            background: #D4A017;
            color: #4b5320;
            border: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-add-tier:hover {
            background: #c09010;
            transform: translateY(-2px);
        }

        .btn-remove-tier {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-remove-tier:hover {
            background: #c82333;
            transform: translateY(-2px);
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
            border: 1px solid #ddd;
            background: white;
            transition: all 0.3s ease;
        }

        .btn-toggle.active {
            background: #4b5320;
            color: white;
            border-color: #4b5320;
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
            }

            .sidebar-brand h3,
            .sidebar-brand p,
            .nav-link span {
                display: none;
            }

            .nav-link {
                justify-content: center;
                padding: 12px;
            }

            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #FDFCF7;
        }

        ::-webkit-scrollbar-thumb {
            background: #4b5320;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <div class="app-wrapper">
        <div class="sidebar">
            <div class="sidebar-brand">
                <h3>EventHub Pro</h3>
                <p>Organizer Panel</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="my_events.php" class="nav-link"><i class="bi bi-calendar-check-fill"></i><span>My Events</span></a></li>
                <li class="nav-item"><a href="create_event.php" class="nav-link active"><i class="bi bi-plus-circle-fill"></i><span>Create Event</span></a></li>
                <li class="nav-item"><a href="event_status.php" class="nav-link"><i class="bi bi-toggle-on"></i><span>Event Status</span></a></li>
                <li class="nav-item"><a href="profile.php" class="nav-link"><i class="bi bi-person-circle"></i><span>Profile</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1><i class="bi bi-plus-circle-fill me-2"></i>Create New Event</h1>
                <p>Fill in the details below to create your event with multiple ticket tiers</p>
            </div>

            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0"><i class="bi bi-info-circle-fill me-2"></i>Event Information</h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" id="createEventForm">
                        <div class="mb-3"><label class="form-label">Event Title</label><input type="text" name="title" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label">Event Image/Flyer</label><input type="file" name="event_image" class="form-control" accept="image/*" onchange="previewImage(this)">
                            <div id="imagePreview"></div><small class="text-muted">Max 5MB, JPG, PNG, WebP</small>
                        </div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="5" required></textarea></div>
                        <div class="mb-3"><label class="form-label">Category</label><select name="category_id" class="form-select" required>
                                <option value="">Select Category</option><?php foreach ($categories as $cat): ?><option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="row">
                            <div class="col-md-6 mb-3"><label class="form-label">Event Date</label><input type="date" name="event_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="col-md-6 mb-3"><label class="form-label">Event Time</label><input type="time" name="event_time" class="form-control" required></div>
                        </div>
                        <div class="mb-3"><label class="form-label">Location</label>
                            <div class="location-toggle"><button type="button" class="btn-toggle active" onclick="setLocationType('venue')">Select Venue</button><button type="button" class="btn-toggle" onclick="setLocationType('custom')">Custom Location</button></div>
                            <div id="venue-section"><select name="venue_id" class="form-select">
                                    <option value="">Select a venue</option><?php foreach ($venues as $ven): ?><option value="<?php echo $ven['id']; ?>"><?php echo htmlspecialchars($ven['name']); ?> - <?php echo htmlspecialchars($ven['address']); ?></option><?php endforeach; ?>
                                </select><input type="hidden" name="use_venue" id="use_venue" value="1"></div>
                            <div id="custom-section" style="display: none;"><input type="text" name="location" class="form-control" placeholder="Enter custom location"></div>
                        </div>
                        <h4 class="mb-3 mt-4"><i class="bi bi-ticket-perforated me-2"></i>Ticket Tiers</h4>
                        <p class="text-muted mb-3">Create different ticket types with their own pricing and quantity limits</p>
                        <div id="tiersContainer"></div>
                        <button type="button" class="btn-add-tier mb-3" onclick="addTier()"><i class="bi bi-plus-circle-fill me-2"></i>Add Another Ticket Tier</button>
                        <button type="submit" class="btn-create mt-3"><i class="bi bi-check-circle-fill me-2"></i>Create Event</button>
                        <a href="my_events.php" class="btn btn-secondary ms-2 mt-3">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        let tierCount = 0;

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('imagePreview').innerHTML = '<img src="' + e.target.result + '" class="image-preview" alt="Preview">';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function addTier() {
            const container = document.getElementById('tiersContainer');
            const tierHtml = `<div class="tier-card" id="tier_${tierCount}"><div class="row"><div class="col-md-3 mb-2"><label class="form-label small">Ticket Name *</label><input type="text" name="tier_name[]" class="form-control form-control-sm" placeholder="e.g., VIP, Regular" required></div><div class="col-md-2 mb-2"><label class="form-label small">Price (Rwf) *</label><input type="number" name="tier_price[]" class="form-control form-control-sm" step="0.01" min="0" required></div><div class="col-md-2 mb-2"><label class="form-label small">Quantity *</label><input type="number" name="tier_quantity[]" class="form-control form-control-sm" min="1" required></div><div class="col-md-3 mb-2"><label class="form-label small">Description</label><input type="text" name="tier_description[]" class="form-control form-control-sm" placeholder="Brief description"></div><div class="col-md-2 mb-2"><label class="form-label small">Benefits</label><input type="text" name="tier_benefits[]" class="form-control form-control-sm" placeholder="e.g., Early entry"></div></div><div class="text-end mt-2"><button type="button" class="btn-remove-tier btn-sm" onclick="removeTier(${tierCount})">Remove Tier</button></div></div>`;
            container.insertAdjacentHTML('beforeend', tierHtml);
            tierCount++;
        }

        function removeTier(id) {
            const tierCard = document.getElementById(`tier_${id}`);
            if (document.querySelectorAll('.tier-card').length > 1) tierCard.remove();
            else alert('You must have at least one ticket tier');
        }

        function setLocationType(type) {
            const venueSection = document.getElementById('venue-section'),
                customSection = document.getElementById('custom-section'),
                btns = document.querySelectorAll('.btn-toggle');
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
        document.addEventListener('DOMContentLoaded', function() {
            addTier();
            const timeInput = document.querySelector('input[name="event_time"]');
            if (timeInput && !timeInput.value) timeInput.value = '18:00';
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
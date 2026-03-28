<?php
require_once 'config.php';
requireRole('organizer');

$event_id = $_GET['event_id'] ?? 0;
$organizer_id = $_SESSION['user_id'];

// Verify event belongs to organizer
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$event_id, $organizer_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: my_events.php');
    exit();
}

// Fetch attendees
$stmt = $pdo->prepare("
    SELECT u.name, u.email, b.booking_date
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    WHERE b.event_id = ? AND b.status = 'confirmed'
    ORDER BY b.booking_date DESC
");
$stmt->execute([$event_id]);
$attendees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendees - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="custom.css">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Event Management</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="my_events.php">My Events</a></li>
                    <li class="nav-item"><a class="nav-link" href="create_event.php">Create Event</a></li>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2><?php echo htmlspecialchars($event['title']); ?> - Attendees</h2>
        <p class="text-muted">Total attendees: <?php echo count($attendees); ?></p>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Booking Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendees as $attendee): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($attendee['name']); ?></td>
                            <td><?php echo htmlspecialchars($attendee['email']); ?></td>
                            <td><?php echo date('M j, Y g:i A', strtotime($attendee['booking_date'])); ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($attendees)): ?>
                        <tr>
                            <td colspan="3" class="text-center">No attendees yet</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a href="my_events.php" class="btn btn-secondary">Back to My Events</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
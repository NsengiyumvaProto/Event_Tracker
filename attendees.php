<?php
require_once 'config.php';
requireLogin();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

if ($role !== 'organizer') {
    header('Location: dashboard.php');
    exit();
}

$event_id = $_GET['event_id'] ?? 0;

// Get event details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$event_id, $user_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: my_events.php');
    exit();
}

// Get attendees list
$stmt = $pdo->prepare("
    SELECT u.*, b.quantity, b.total_amount, b.booking_date, b.status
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
    <title>Attendees - <?php echo htmlspecialchars($event['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 46%, #FFCC70 100%);
        }

        .navbar {
            background: var(--primary-gradient) !important;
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people-fill me-2"></i>Attendees for "<?php echo htmlspecialchars($event['title']); ?>"</h2>
            <a href="my_events.php" class="btn btn-outline-secondary">Back to Events</a>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Tickets</th>
                                <th>Amount</th>
                                <th>Booking Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendees as $attendee): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($attendee['name']); ?></td>
                                    <td><?php echo htmlspecialchars($attendee['email']); ?></td>
                                    <td><?php echo $attendee['quantity']; ?></td>
                                    <td>Rwf <?php echo number_format($attendee['total_amount'], 2); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($attendee['booking_date'])); ?></td>
                                    <td><span class="badge bg-success">Confirmed</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
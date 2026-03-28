<?php
require_once 'config.php';
requireLogin();
$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

if ($role !== 'organizer') {
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 46%, #FFCC70 100%);
        }

        .navbar {
            background: var(--primary-gradient) !important;
        }

        .analytics-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .chart-container {
            position: relative;
            height: 300px;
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
        <h2 class="mb-4"><i class="bi bi-bar-chart-fill me-2"></i>Event Analytics</h2>

        <?php
        // Get overall stats
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT e.id) as total_events,
                COUNT(DISTINCT b.id) as total_bookings,
                COUNT(DISTINCT b.user_id) as unique_attendees,
                COALESCE(SUM(b.total_amount), 0) as total_revenue
            FROM events e
            LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
            WHERE e.organizer_id = ?
        ");
        $stmt->execute([$user_id]);
        $stats = $stmt->fetch();
        ?>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="analytics-card text-center">
                    <i class="bi bi-calendar-event" style="font-size: 2rem; color: #4158D0;"></i>
                    <h3><?php echo $stats['total_events']; ?></h3>
                    <p class="text-muted">Total Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="analytics-card text-center">
                    <i class="bi bi-ticket" style="font-size: 2rem; color: #C850C0;"></i>
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p class="text-muted">Total Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="analytics-card text-center">
                    <i class="bi bi-people" style="font-size: 2rem; color: #FFCC70;"></i>
                    <h3><?php echo $stats['unique_attendees']; ?></h3>
                    <p class="text-muted">Unique Attendees</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="analytics-card text-center">
                    <i class="bi bi-cash-stack" style="font-size: 2rem; color: #00b09b;"></i>
                    <h3>Rwf <?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p class="text-muted">Total Revenue</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="analytics-card">
                    <h5>Booking Trends</h5>
                    <div class="chart-container">
                        <canvas id="bookingTrends"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="analytics-card">
                    <h5>Event Performance</h5>
                    <div class="chart-container" style="height: 250px;">
                        <canvas id="eventPerformance"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add your chart configurations here
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
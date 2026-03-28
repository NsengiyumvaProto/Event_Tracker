<?php
require_once 'config.php';
requireLogin();
requireAdmin();

// Get date filters
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-d');

// Get revenue by category
$stmt = $pdo->prepare("
    SELECT c.name as category_name, 
           COALESCE(SUM(p.amount), 0) as revenue,
           COUNT(DISTINCT b.id) as bookings
    FROM event_categories c
    LEFT JOIN events e ON c.id = e.category_id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    LEFT JOIN payments p ON b.id = p.booking_id AND p.status = 'completed'
    WHERE DATE(b.created_at) BETWEEN ? AND ? OR b.created_at IS NULL
    GROUP BY c.id
    ORDER BY revenue DESC
");
$stmt->execute([$from_date, $to_date]);
$category_revenue = $stmt->fetchAll();

// Get revenue by venue
$stmt = $pdo->prepare("
    SELECT v.name as venue_name, 
           COALESCE(SUM(p.amount), 0) as revenue,
           COUNT(DISTINCT b.id) as bookings
    FROM venues v
    LEFT JOIN events e ON v.id = e.venue_id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    LEFT JOIN payments p ON b.id = p.booking_id AND p.status = 'completed'
    WHERE DATE(b.created_at) BETWEEN ? AND ? OR b.created_at IS NULL
    GROUP BY v.id
    ORDER BY revenue DESC
");
$stmt->execute([$from_date, $to_date]);
$venue_revenue = $stmt->fetchAll();

// Get total stats
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(amount), 0) as total_revenue,
        COUNT(DISTINCT b.id) as total_bookings,
        COUNT(DISTINCT b.user_id) as unique_customers
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    WHERE p.status = 'completed' AND DATE(p.payment_date) BETWEEN ? AND ?
");
$stmt->execute([$from_date, $to_date]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Reports - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 46%, #FFCC70 100%);
        }

        body {
            background: #f8f9fa;
        }

        .navbar {
            background: var(--primary-gradient) !important;
        }

        .report-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .stat-box {
            background: linear-gradient(145deg, #f6f9fc, #ffffff);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            border-left: 4px solid #4158D0;
        }

        .stat-box h3 {
            font-size: 2rem;
            font-weight: 700;
            color: #4158D0;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin: 20px 0;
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
        <h2 class="mb-4"><i class="bi bi-graph-up me-2"></i>Analytics Reports</h2>

        <!-- Date Filter -->
        <div class="report-card">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control" value="<?php echo $from_date; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control" value="<?php echo $to_date; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                </div>
            </form>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-box">
                    <i class="bi bi-cash-stack" style="font-size: 2rem;"></i>
                    <h3>Rwf <?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p class="text-muted">Total Revenue</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <i class="bi bi-ticket-fill" style="font-size: 2rem;"></i>
                    <h3><?php echo $stats['total_bookings']; ?></h3>
                    <p class="text-muted">Total Bookings</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-box">
                    <i class="bi bi-people-fill" style="font-size: 2rem;"></i>
                    <h3><?php echo $stats['unique_customers']; ?></h3>
                    <p class="text-muted">Unique Customers</p>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Revenue by Category -->
            <div class="col-md-6">
                <div class="report-card">
                    <h5><i class="bi bi-tag-fill me-2"></i>Revenue by Category</h5>
                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>
                    <div class="mt-3">
                        <?php foreach ($category_revenue as $cat): ?>
                            <div class="d-flex justify-content-between">
                                <span><?php echo htmlspecialchars($cat['category_name']); ?></span>
                                <span class="fw-bold">Rwf <?php echo number_format($cat['revenue'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Revenue by Venue -->
            <div class="col-md-6">
                <div class="report-card">
                    <h5><i class="bi bi-building me-2"></i>Revenue by Venue</h5>
                    <div class="chart-container">
                        <canvas id="venueChart"></canvas>
                    </div>
                    <div class="mt-3">
                        <?php foreach ($venue_revenue as $venue): ?>
                            <div class="d-flex justify-content-between">
                                <span><?php echo htmlspecialchars($venue['venue_name']); ?></span>
                                <span class="fw-bold">Rwf <?php echo number_format($venue['revenue'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Category Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($category_revenue, 'category_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($category_revenue, 'revenue')); ?>,
                    backgroundColor: ['#4158D0', '#C850C0', '#FFCC70', '#00b09b', '#0093E9']
                }]
            }
        });

        // Venue Chart
        const venueCtx = document.getElementById('venueChart').getContext('2d');
        new Chart(venueCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($venue_revenue, 'venue_name')); ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?php echo json_encode(array_column($venue_revenue, 'revenue')); ?>,
                    backgroundColor: '#4158D0'
                }]
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
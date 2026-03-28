<?php
require_once 'config.php';
requireLogin();
requireAdmin();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue Analytics - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .revenue-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
            transition: all 0.3s ease;
        }

        .revenue-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(75, 83, 32, 0.1);
        }

        .metric-box {
            background: #FDFCF7;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border-left: 4px solid #D4A017;
            border: 1px solid #e8e8e8;
        }

        .metric-box h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #4b5320;
            margin-bottom: 5px;
        }

        .chart-container {
            position: relative;
            height: 400px;
            margin: 20px 0;
        }

        .period-selector {
            background: white;
            border-radius: 50px;
            padding: 5px;
            display: inline-block;
            border: 1px solid #e8e8e8;
        }

        .period-btn {
            border: none;
            background: none;
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .period-btn.active {
            background: #4b5320;
            color: white;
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

            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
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
                <p>Admin Panel</p>
            </div>
            <ul class="nav-menu">
                <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a href="users.php" class="nav-link"><i class="bi bi-people-fill"></i><span>Users</span></a></li>
                <li class="nav-item"><a href="events.php" class="nav-link"><i class="bi bi-calendar-event-fill"></i><span>Events</span></a></li>
                <li class="nav-item"><a href="bookings.php" class="nav-link"><i class="bi bi-ticket-fill"></i><span>Bookings</span></a></li>
                <li class="nav-item"><a href="revenue.php" class="nav-link active"><i class="bi bi-cash-stack"></i><span>Revenue</span></a></li>
                <li class="nav-item"><a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i><span>Logout</span></a></li>
            </ul>
        </div>

        <div class="main-content">
            <div class="page-header">
                <div>
                    <h1><i class="bi bi-cash-stack me-2"></i>Revenue Analytics</h1>
                    <p>Track your platform earnings and financial performance</p>
                </div>
                <div class="period-selector"><button class="period-btn active" onclick="changePeriod('week')">Week</button><button class="period-btn" onclick="changePeriod('month')">Month</button><button class="period-btn" onclick="changePeriod('year')">Year</button></div>
            </div>

            <?php
            $current_month = date('Y-m');
            $prev_month = date('Y-m', strtotime('-1 month'));
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ? AND status = 'completed'");
            $stmt->execute([$current_month]);
            $current_revenue = $stmt->fetchColumn();
            $stmt->execute([$prev_month]);
            $prev_revenue = $stmt->fetchColumn();
            $growth = $prev_revenue > 0 ? (($current_revenue - $prev_revenue) / $prev_revenue) * 100 : 0;
            $stmt = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'completed'");
            $transactions = $stmt->fetchColumn();
            $avg_transaction = $transactions > 0 ? $current_revenue / $transactions : 0;
            ?>

            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="metric-box"><i class="bi bi-cash-stack" style="font-size: 2rem; color: #D4A017;"></i>
                        <h2>Rwf <?php echo number_format($current_revenue); ?></h2>
                        <p class="text-muted mb-0">Current Month Revenue</p><small class="<?php echo $growth >= 0 ? 'text-success' : 'text-danger'; ?>"><i class="bi bi-arrow-<?php echo $growth >= 0 ? 'up' : 'down'; ?>"></i><?php echo number_format(abs($growth), 1); ?>% vs last month</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-box"><i class="bi bi-credit-card" style="font-size: 2rem; color: #4b5320;"></i>
                        <h2><?php echo number_format($transactions); ?></h2>
                        <p class="text-muted mb-0">Total Transactions</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-box"><i class="bi bi-calculator" style="font-size: 2rem; color: #D4A017;"></i>
                        <h2>Rwf <?php echo number_format($avg_transaction, 2); ?></h2>
                        <p class="text-muted mb-0">Avg. Transaction Value</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="metric-box"><i class="bi bi-ticket" style="font-size: 2rem; color: #4b5320;"></i>
                        <h2><?php $stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'");
                            echo $stmt->fetchColumn(); ?></h2>
                        <p class="text-muted mb-0">Paid Bookings</p>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="revenue-card">
                        <h5 class="mb-3"><i class="bi bi-graph-up me-2"></i>Revenue Trend</h5>
                        <div class="chart-container"><canvas id="revenueTrendChart"></canvas></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="revenue-card">
                        <h5 class="mb-3"><i class="bi bi-pie-chart me-2"></i>Revenue by Category</h5>
                        <div class="chart-container" style="height: 300px;"><canvas id="categoryChart"></canvas></div>
                    </div>
                </div>
            </div>

            <div class="revenue-card">
                <h5 class="mb-3"><i class="bi bi-table me-2"></i>Recent Transactions</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Event</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody><?php $stmt = $pdo->query("SELECT p.*, e.title as event_title, u.name as user_name FROM payments p JOIN bookings b ON p.booking_id = b.id JOIN events e ON b.event_id = e.id JOIN users u ON b.user_id = u.id WHERE p.status = 'completed' ORDER BY p.payment_date DESC LIMIT 10");
                                while ($row = $stmt->fetch()): ?><tr>
                                    <td>#<?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['event_title']); ?></td>
                                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                                    <td><strong>Rwf <?php echo number_format($row['amount'], 2); ?></strong></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($row['payment_date'])); ?></td>
                                    <td><span class="badge" style="background: #28a745; color: white;">Completed</span></td>
                                </tr><?php endwhile; ?></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const ctx1 = document.getElementById('revenueTrendChart').getContext('2d');
        <?php
        $stmt = $pdo->query("SELECT DATE(payment_date) as date, COALESCE(SUM(amount), 0) as revenue FROM payments WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND status = 'completed' GROUP BY DATE(payment_date) ORDER BY date");
        $daily_revenue = $stmt->fetchAll();
        $dates = [];
        $revenues = [];
        foreach ($daily_revenue as $row) {
            $dates[] = date('M d', strtotime($row['date']));
            $revenues[] = $row['revenue'];
        }
        ?>

        // Format RWF function with k and M notation
        function formatRWF(value) {
            if (value >= 1000000) {
                // Format as millions (e.g., 1.5M)
                return (value / 1000000).toFixed(1).replace(/\.0$/, '') + 'M RWF';
            } else if (value >= 1000) {
                // Format as thousands (e.g., 1.5k)
                return (value / 1000).toFixed(1).replace(/\.0$/, '') + 'k RWF';
            } else {
                // Show exact amount
                return value.toFixed(0) + ' RWF';
            }
        }

        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [{
                    label: 'Revenue (RWF)',
                    data: <?php echo json_encode($revenues); ?>,
                    borderColor: '#D4A017',
                    backgroundColor: 'rgba(212,160,23,0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#D4A017',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            color: '#4b5320'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += formatRWF(context.raw);
                                return label;
                            }
                        },
                        backgroundColor: '#4b5320',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#D4A017',
                        borderWidth: 1
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            callback: function(value) {
                                return formatRWF(value);
                            },
                            font: {
                                size: 11
                            }
                        },
                        title: {
                            display: true,
                            text: 'Amount (RWF)',
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            color: '#4b5320'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 11
                            },
                            maxRotation: 45,
                            minRotation: 45
                        },
                        title: {
                            display: true,
                            text: 'Date',
                            font: {
                                size: 12,
                                weight: 'bold'
                            },
                            color: '#4b5320'
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        const ctx2 = document.getElementById('categoryChart').getContext('2d');
        <?php
        $stmt = $pdo->query("SELECT c.name as category, COALESCE(SUM(p.amount), 0) as revenue FROM events e LEFT JOIN event_categories c ON e.category_id = c.id LEFT JOIN bookings b ON e.id = b.event_id LEFT JOIN payments p ON b.id = p.booking_id AND p.status = 'completed' WHERE c.name IS NOT NULL GROUP BY c.name ORDER BY revenue DESC LIMIT 5");
        $category_revenue = $stmt->fetchAll();
        $categories = [];
        $cat_revenues = [];
        foreach ($category_revenue as $row) {
            $categories[] = $row['category'];
            $cat_revenues[] = $row['revenue'];
        }
        ?>
        new Chart(ctx2, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($categories); ?>,
                datasets: [{
                    data: <?php echo json_encode($cat_revenues); ?>,
                    backgroundColor: ['#4b5320', '#D4A017', '#6b7a2e', '#c09010', '#3e451a'],
                    borderWidth: 0,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 11
                            },
                            color: '#4b5320',
                            usePointStyle: true,
                            boxWidth: 10,
                            padding: 10
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.raw;
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((value / total) * 100).toFixed(1);
                                return `${label}: ${formatRWF(value)} (${percentage}%)`;
                            }
                        },
                        backgroundColor: '#4b5320',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#D4A017',
                        borderWidth: 1
                    }
                },
                cutout: '60%'
            }
        });

        function changePeriod(period) {
            document.querySelectorAll('.period-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            // You can implement AJAX here to load data for different periods
            // For now, just show an alert
            alert('Loading ' + period + ' data...');

            // Example of how you could fetch data for different periods:
            // fetch(`get_revenue_data.php?period=${period}`)
            //     .then(response => response.json())
            //     .then(data => {
            //         // Update chart with new data
            //         chart1.data.datasets[0].data = data.revenues;
            //         chart1.data.labels = data.dates;
            //         chart1.update();
            //     });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
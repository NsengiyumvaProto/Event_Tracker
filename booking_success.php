<?php
require_once 'config.php';
requireLogin();

$booking_success = $_SESSION['booking_success'] ?? null;

if (!$booking_success) {
    header('Location: available_events.php');
    exit();
}

// Clear session data
unset($_SESSION['booking_success']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 0%, rgb(19, 19, 19) 100%);
            --success-gradient: linear-gradient(145deg, #00b09b 0%, #96c93d 100%);
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .success-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 90%;
            animation: slideUp 0.5s ease;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: var(--success-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .success-icon i {
            font-size: 3rem;
            color: white;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .btn-primary {
            background: var(--primary-gradient);
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            margin: 10px;
        }

        .booking-details {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }
    </style>
</head>

<body>
    <div class="success-card">
        <div class="success-icon">
            <i class="bi bi-check-lg"></i>
        </div>

        <h2 class="text-success mb-3">Booking Confirmed!</h2>
        <p class="text-muted">Your tickets have been booked successfully.</p>

        <div class="booking-details">
            <h5>Booking Details</h5>
            <hr>
            <div class="d-flex justify-content-between mb-2">
                <span>Booking ID:</span>
                <strong>#<?php echo $booking_success['booking_id']; ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>Event:</span>
                <strong><?php echo htmlspecialchars($booking_success['event_title']); ?></strong>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span>Quantity:</span>
                <span><?php echo $booking_success['quantity']; ?> ticket(s)</span>
            </div>
            <div class="d-flex justify-content-between">
                <span>Total Paid:</span>
                <strong class="text-primary">
                    Rwf <?php echo number_format($booking_success['total_amount'], 2); ?>
                </strong>
            </div>
        </div>

        <div class="mt-3">
            <a href="my_bookings.php" class="btn btn-primary">
                <i class="bi bi-ticket-fill me-2"></i>View My Bookings
            </a>
            <a href="available_events.php" class="btn btn-outline-secondary">
                <i class="bi bi-calendar-heart me-2"></i>Browse More Events
            </a>
        </div>

        <div class="mt-4">
            <small class="text-muted">
                <i class="bi bi-envelope-fill me-1"></i>
                A confirmation email has been sent to your email address.
            </small>
        </div>
    </div>
</body>

</html>
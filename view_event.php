<?php
require_once 'config.php';
requireLogin();

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($event_id <= 0) {
    header('Location: available_events.php');
    exit();
}

// Get event details
$stmt = $pdo->prepare("
    SELECT e.*, 
           u.name as organizer_name,
           u.email as organizer_email,
           c.name as category_name,
           c.icon as category_icon,
           v.name as venue_name,
           v.address as venue_address,
           v.image_url as venue_image,
           COUNT(DISTINCT b.id) as total_bookings,
           COALESCE(SUM(bi.quantity), 0) as total_attendees
    FROM events e
    LEFT JOIN users u ON e.organizer_id = u.id
    LEFT JOIN event_categories c ON e.category_id = c.id
    LEFT JOIN venues v ON e.venue_id = v.id
    LEFT JOIN bookings b ON e.id = b.event_id AND b.status = 'confirmed'
    LEFT JOIN booking_items bi ON b.id = bi.booking_id
    WHERE e.id = ?
    GROUP BY e.id
");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: available_events.php');
    exit();
}

// Get ticket tiers with available quantities
$stmt = $pdo->prepare("
    SELECT tt.*, 
           COALESCE(SUM(bi.quantity), 0) as sold
    FROM ticket_tiers tt
    LEFT JOIN booking_items bi ON tt.id = bi.ticket_tier_id
    LEFT JOIN bookings b ON bi.booking_id = b.id AND b.status = 'confirmed'
    WHERE tt.event_id = ? AND tt.status = 'active'
    GROUP BY tt.id
    ORDER BY 
        CASE 
            WHEN tt.name LIKE '%VVIP%' THEN 1
            WHEN tt.name LIKE '%VIP%' THEN 2
            WHEN tt.name LIKE '%Early%' THEN 3
            WHEN tt.name LIKE '%Regular%' THEN 4
            ELSE 5
        END,
        tt.price ASC
");
$stmt->execute([$event_id]);
$ticket_tiers = $stmt->fetchAll();

// Calculate available tickets for each tier
foreach ($ticket_tiers as &$tier) {
    $tier['available'] = max(0, $tier['quantity'] - $tier['sold']);
}
unset($tier);

// Get lowest price tier for display
$min_price_tier = !empty($ticket_tiers) ? min(array_column($ticket_tiers, 'price')) : 0;

// Check if user has already booked
$user_booked = false;
$user_bookings = [];
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT b.id, bi.ticket_tier_id, bi.quantity 
        FROM bookings b
        LEFT JOIN booking_items bi ON b.id = bi.booking_id
        WHERE b.event_id = ? AND b.user_id = ? AND b.status = 'confirmed'
    ");
    $stmt->execute([$event_id, $_SESSION['user_id']]);
    $user_bookings = $stmt->fetchAll();
    $user_booked = !empty($user_bookings);
}

// Calculate total capacity from all tiers
$total_capacity = !empty($ticket_tiers) ? array_sum(array_column($ticket_tiers, 'quantity')) : 0;
$total_sold = !empty($ticket_tiers) ? array_sum(array_column($ticket_tiers, 'sold')) : 0;
$capacity_percentage = $total_capacity > 0 ? ($total_sold / $total_capacity) * 100 : 0;
$is_upcoming = strtotime($event['event_date']) >= time();
$has_tickets = !empty($ticket_tiers);
$is_available = $event['status'] == 'open' && $is_upcoming && $has_tickets;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - Event Management System</title>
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

        .event-hero {
            background: linear-gradient(135deg, #4b5320, #6b7a2e);
            color: white;
            padding: 50px 0;
            margin-bottom: 40px;
            border-radius: 20px;
        }

        .event-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border: 1px solid #e8e8e8;
        }

        .status-badge {
            padding: 6px 18px;
            border-radius: 50px;
            font-weight: 600;
            display: inline-block;
        }

        .status-open {
            background: #28a745;
            color: white;
        }

        .status-closed {
            background: #D4A017;
            color: #4b5320;
        }

        .status-cancelled {
            background: #dc3545;
            color: white;
        }

        .info-row {
            padding: 12px 0;
            border-bottom: 1px solid #e8e8e8;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .btn-book {
            background: #4b5320;
            color: white;
            border: none;
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-book:hover {
            background: #3e451a;
            transform: translateY(-2px);
        }

        .capacity-bar {
            height: 8px;
            background: #e8e8e8;
            border-radius: 4px;
            overflow: hidden;
        }

        .capacity-fill {
            height: 100%;
            background: #D4A017;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .tier-card {
            border: 2px solid #e8e8e8;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .tier-card:hover {
            border-color: #D4A017;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-2px);
        }

        .tier-card.selected {
            border-color: #4b5320;
            background: #FDFCF7;
        }

        .tier-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .tier-vvip {
            background: #dc3545;
            color: white;
        }

        .tier-vip {
            background: #D4A017;
            color: #4b5320;
        }

        .tier-earlybird {
            background: #28a745;
            color: white;
        }

        .tier-regular {
            background: #4b5320;
            color: white;
        }

        .tier-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #4b5320;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }

        .quantity-selector button {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid #ddd;
            background: white;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .quantity-selector button:hover {
            background: #4b5320;
            color: white;
            border-color: #4b5320;
        }

        .quantity-selector input {
            width: 60px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 5px;
        }

        .total-section {
            background: #FDFCF7;
            border-radius: 12px;
            padding: 15px;
            margin-top: 15px;
            border: 1px solid #e8e8e8;
        }

        .price-from {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-top: 10px;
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

            .event-hero {
                padding: 30px 0;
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
                <p>Event Management</p>
            </div>
            <ul class="nav-menu">
                <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'organizer'): ?>
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="my_events.php" class="nav-link">
                            <i class="bi bi-calendar-check-fill"></i>
                            <span>My Events</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="create_event.php" class="nav-link">
                            <i class="bi bi-plus-circle-fill"></i>
                            <span>Create Event</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="event_status.php" class="nav-link">
                            <i class="bi bi-toggle-on"></i>
                            <span>Event Status</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="available_events.php" class="nav-link">
                            <i class="bi bi-calendar-heart"></i>
                            <span>Available Events</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="my_bookings.php" class="nav-link">
                            <i class="bi bi-ticket-fill"></i>
                            <span>My Bookings</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="wishlist.php" class="nav-link">
                            <i class="bi bi-heart-fill"></i>
                            <span>Wishlist</span>
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a href="profile.php" class="nav-link">
                        <i class="bi bi-person-circle"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="main-content">
            <div class="event-hero">
                <div class="container">
                    <span class="status-badge status-<?php echo $event['status']; ?> mb-3">
                        <?php echo ucfirst($event['status']); ?>
                    </span>
                    <h1 class="display-5"><?php echo htmlspecialchars($event['title']); ?></h1>
                    <p class="lead"><?php echo htmlspecialchars(substr($event['description'], 0, 150)); ?>...</p>
                    <?php if ($has_tickets && $is_available): ?>
                        <div class="price-from">
                            <i class="bi bi-ticket-perforated"></i> Tickets from Rwf <?php echo number_format($min_price_tier, 2); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="container">
                <div class="row">
                    <div class="col-lg-8">
                        <?php if ($event['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($event['image_url']); ?>" class="img-fluid rounded-3 mb-4" alt="<?php echo htmlspecialchars($event['title']); ?>">
                        <?php endif; ?>

                        <div class="event-card">
                            <h4><i class="bi bi-info-circle-fill me-2"></i>Event Details</h4>

                            <div class="info-row">
                                <i class="bi bi-calendar-event me-3" style="font-size: 1.2rem;"></i>
                                <strong>Date & Time:</strong>
                                <?php echo date('F d, Y', strtotime($event['event_date'])); ?>
                                at <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-geo-alt-fill me-3" style="font-size: 1.2rem;"></i>
                                <strong>Location:</strong><br>
                                <?php if ($event['venue_name']): ?>
                                    <strong><?php echo htmlspecialchars($event['venue_name']); ?></strong><br>
                                    <?php echo htmlspecialchars($event['venue_address']); ?>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($event['location']); ?>
                                <?php endif; ?>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-tag-fill me-3" style="font-size: 1.2rem;"></i>
                                <strong>Category:</strong>
                                <span class="badge" style="background: #D4A017; color: #4b5320;"><?php echo htmlspecialchars($event['category_name'] ?? 'General'); ?></span>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-person-circle me-3" style="font-size: 1.2rem;"></i>
                                <strong>Organizer:</strong>
                                <?php echo htmlspecialchars($event['organizer_name']); ?>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-ticket-perforated me-3" style="font-size: 1.2rem;"></i>
                                <strong>Available Ticket Types:</strong>
                                <div class="mt-2">
                                    <?php foreach ($ticket_tiers as $tier): ?>
                                        <span class="badge me-2 mb-2" style="background: #4b5320;">
                                            <?php echo htmlspecialchars($tier['name']); ?>
                                            (Rwf <?php echo number_format($tier['price'], 2); ?>)
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-people-fill me-3" style="font-size: 1.2rem;"></i>
                                <strong>Capacity:</strong>
                                <?php echo number_format($total_sold); ?> / <?php echo number_format($total_capacity); ?> tickets sold
                                <div class="capacity-bar mt-2">
                                    <div class="capacity-fill" style="width: <?php echo $capacity_percentage; ?>%"></div>
                                </div>
                            </div>

                            <div class="info-row">
                                <i class="bi bi-file-text-fill me-3" style="font-size: 1.2rem;"></i>
                                <strong>Full Description:</strong>
                                <p class="mt-2"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="event-card">
                            <h4><i class="bi bi-ticket-perforated me-2"></i>Select Your Tickets</h4>

                            <?php if ($user_booked): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    You have already booked this event!
                                </div>
                                <a href="my_bookings.php" class="btn-book text-center" style="display: block;">View My Bookings</a>

                            <?php elseif ($event['status'] == 'cancelled'): ?>
                                <div class="alert alert-danger">
                                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                    This event has been cancelled.
                                </div>

                            <?php elseif ($event['status'] == 'closed'): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-x-circle-fill me-2"></i>
                                    Booking is closed for this event.
                                </div>

                            <?php elseif (!$is_upcoming): ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-clock-history me-2"></i>
                                    This event has already passed.
                                </div>

                            <?php elseif (empty($ticket_tiers)): ?>
                                <div class="alert alert-secondary">
                                    <i class="bi bi-calendar-x me-2"></i>
                                    No tickets available for this event.
                                </div>

                            <?php else: ?>
                                <form action="process_booking.php" method="POST" id="bookingForm">
                                    <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">

                                    <?php foreach ($ticket_tiers as $tier):
                                        $available = $tier['available'];
                                        $sold_out = $available <= 0;

                                        $tier_class = 'tier-regular';
                                        $tier_name_lower = strtolower($tier['name']);
                                        if (strpos($tier_name_lower, 'vvip') !== false) {
                                            $tier_class = 'tier-vvip';
                                        } elseif (strpos($tier_name_lower, 'vip') !== false) {
                                            $tier_class = 'tier-vip';
                                        } elseif (strpos($tier_name_lower, 'early') !== false) {
                                            $tier_class = 'tier-earlybird';
                                        }
                                    ?>
                                        <div class="tier-card" data-tier-id="<?php echo $tier['id']; ?>" data-price="<?php echo $tier['price']; ?>" data-max="<?php echo min($available, $tier['max_per_order']); ?>">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div>
                                                    <span class="tier-badge <?php echo $tier_class; ?>"><?php echo htmlspecialchars($tier['name']); ?></span>
                                                    <div class="tier-price mt-2">Rwf <?php echo number_format($tier['price'], 2); ?></div>
                                                    <?php if ($sold_out): ?>
                                                        <div class="text-danger mt-1">
                                                            <i class="bi bi-x-circle-fill me-1"></i> Sold Out
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="text-success mt-1">
                                                            <i class="bi bi-check-circle-fill me-1"></i> <?php echo $available; ?> tickets available
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-end">
                                                    <?php if (!$sold_out): ?>
                                                        <div class="quantity-selector">
                                                            <button type="button" onclick="updateQuantity(<?php echo $tier['id']; ?>, -1)">-</button>
                                                            <input type="number"
                                                                name="tickets[<?php echo $tier['id']; ?>]"
                                                                id="qty_<?php echo $tier['id']; ?>"
                                                                class="ticket-quantity text-center"
                                                                min="0"
                                                                max="<?php echo min($available, $tier['max_per_order']); ?>"
                                                                value="0"
                                                                data-price="<?php echo $tier['price']; ?>"
                                                                data-tier-id="<?php echo $tier['id']; ?>"
                                                                onchange="updateTotal()">
                                                            <button type="button" onclick="updateQuantity(<?php echo $tier['id']; ?>, 1)">+</button>
                                                        </div>
                                                        <small class="text-muted">Max <?php echo min($available, $tier['max_per_order']); ?> per order</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <?php if (!empty($tier['description'])): ?>
                                                <div class="mt-2 small text-muted">
                                                    <i class="bi bi-info-circle-fill me-1"></i> <?php echo htmlspecialchars($tier['description']); ?>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($tier['benefits'])): ?>
                                                <div class="mt-1 small text-success">
                                                    <i class="bi bi-gift-fill me-1"></i> <?php echo htmlspecialchars($tier['benefits']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="total-section">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong>Total Amount:</strong>
                                            <h3 class="mb-0" id="totalAmount" style="color: #4b5320 !important;">Rwf 0.00</h3>
                                        </div>
                                    </div>

                                    <button type="submit" class="btn-book mt-3" onclick="return validateBooking()">
                                        <i class="bi bi-ticket-fill me-2"></i>Book Selected Tickets
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'organizer' && $event['organizer_id'] == $_SESSION['user_id']): ?>
                            <div class="event-card">
                                <h5><i class="bi bi-tools me-2"></i>Organizer Tools</h5>
                                <a href="edit_event.php?id=<?php echo $event['id']; ?>" class="btn btn-outline-primary w-100 mb-2" style="border-color: #4b5320; color: #4b5320;">Edit Event</a>
                                <a href="attendees.php?event_id=<?php echo $event['id']; ?>" class="btn btn-outline-info w-100 mb-2" style="border-color: #D4A017; color: #D4A017;">View Attendees</a>
                                <a href="event_status.php" class="btn btn-outline-secondary w-100">Manage Status</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateTotal() {
            let total = 0;
            const quantities = document.querySelectorAll('.ticket-quantity');
            quantities.forEach(input => {
                const qty = parseInt(input.value) || 0;
                const price = parseFloat(input.dataset.price);
                total += qty * price;
            });
            document.getElementById('totalAmount').textContent = 'Rwf ' + total.toFixed(2);
        }

        function updateQuantity(tierId, change) {
            const input = document.getElementById(`qty_${tierId}`);
            if (!input) return;

            let currentValue = parseInt(input.value) || 0;
            const maxValue = parseInt(input.getAttribute('max'));
            const newValue = currentValue + change;

            if (newValue >= 0 && newValue <= maxValue) {
                input.value = newValue;
                updateTotal();

                const tierCard = document.querySelector(`.tier-card[data-tier-id="${tierId}"]`);
                if (newValue > 0) {
                    tierCard.classList.add('selected');
                } else {
                    tierCard.classList.remove('selected');
                }
            }
        }

        function validateBooking() {
            let totalTickets = 0;
            const quantities = document.querySelectorAll('.ticket-quantity');
            const selectedTiers = [];

            quantities.forEach(input => {
                const qty = parseInt(input.value) || 0;
                if (qty > 0) {
                    totalTickets += qty;
                    const tierId = input.dataset.tierId;
                    selectedTiers.push(tierId);
                }
            });

            if (totalTickets === 0) {
                alert('Please select at least one ticket');
                return false;
            }

            let message = `You are booking ${totalTickets} ticket(s).\n\n`;
            message += `Total: ${document.getElementById('totalAmount').textContent}\n\n`;
            message += `Proceed with booking?`;

            return confirm(message);
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateTotal();
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
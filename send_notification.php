<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// Check if user has permission (organizer or admin)
if ($role !== 'organizer' && $role !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

// Get event_id if specified
$event_id = isset($_GET['event_id']) ? (int)$_GET['event_id'] : 0;

// Fetch events for dropdown based on role
if ($role === 'admin') {
    $events = $pdo->query("SELECT id, title, event_date FROM events ORDER BY event_date DESC")->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT id, title, event_date FROM events WHERE organizer_id = ? ORDER BY event_date DESC");
    $stmt->execute([$user_id]);
    $events = $stmt->fetchAll();
}

// Handle AJAX request to get event details
if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && isset($_GET['event_id'])) {
    header('Content-Type: application/json');
    $ajax_event_id = (int)$_GET['event_id'];

    if ($role === 'admin') {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$ajax_event_id]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND organizer_id = ?");
        $stmt->execute([$ajax_event_id, $user_id]);
    }
    $event_details = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($event_details) {
        // Get recipient counts
        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE event_id = ? AND status = 'confirmed'");
        $stmt->execute([$ajax_event_id]);
        $confirmed_count = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE event_id = ? AND status = 'pending'");
        $stmt->execute([$ajax_event_id]);
        $pending_count = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) FROM bookings WHERE event_id = ? AND status = 'cancelled'");
        $stmt->execute([$ajax_event_id]);
        $cancelled_count = $stmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'event' => $event_details,
            'counts' => [
                'confirmed' => $confirmed_count,
                'pending' => $pending_count,
                'cancelled' => $cancelled_count
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
    exit();
}

// Handle notification sending via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    $selected_event_id = (int)$_POST['event_id'];
    $notification_type = $_POST['notification_type'];
    $subject = trim($_POST['subject']);
    $content = trim($_POST['content']);
    $send_to = $_POST['send_to'];

    $errors = [];

    if (empty($selected_event_id)) {
        $errors[] = 'Please select an event';
    }
    if (empty($subject)) {
        $errors[] = 'Please enter a subject';
    }
    if (empty($content)) {
        $errors[] = 'Please enter notification content';
    }

    if (empty($errors)) {
        // Get event details
        $stmt = $pdo->prepare("SELECT title FROM events WHERE id = ?");
        $stmt->execute([$selected_event_id]);
        $event = $stmt->fetch();

        // Get recipients based on selection
        $recipients = [];

        if ($send_to === 'all' || $send_to === 'confirmed') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT u.id, u.name, u.email 
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                WHERE b.event_id = ? AND b.status = 'confirmed'
            ");
            $stmt->execute([$selected_event_id]);
            $recipients = $stmt->fetchAll();
        } elseif ($send_to === 'pending') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT u.id, u.name, u.email 
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                WHERE b.event_id = ? AND b.status = 'pending'
            ");
            $stmt->execute([$selected_event_id]);
            $recipients = $stmt->fetchAll();
        } elseif ($send_to === 'cancelled') {
            $stmt = $pdo->prepare("
                SELECT DISTINCT u.id, u.name, u.email 
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                WHERE b.event_id = ? AND b.status = 'cancelled'
            ");
            $stmt->execute([$selected_event_id]);
            $recipients = $stmt->fetchAll();
        }

        if (empty($recipients)) {
            echo json_encode(['success' => false, 'message' => 'No recipients found for the selected criteria.']);
            exit();
        }

        // Store notification in database
        $stmt = $pdo->prepare("
            INSERT INTO notifications (event_id, sender_id, subject, content, type, sent_at, created_at)
            VALUES (?, ?, ?, ?, ?, NOW(), NOW())
        ");

        if ($stmt->execute([$selected_event_id, $user_id, $subject, $content, $notification_type])) {
            $notification_id = $pdo->lastInsertId();

            $recipient_count = 0;
            $stmt_recipient = $pdo->prepare("
                INSERT INTO notification_recipients (notification_id, user_id, status, sent_at)
                VALUES (?, ?, 'sent', NOW())
            ");

            foreach ($recipients as $recipient) {
                if ($stmt_recipient->execute([$notification_id, $recipient['id']])) {
                    $recipient_count++;
                }
            }

            echo json_encode([
                'success' => true,
                'message' => "Notification sent successfully to $recipient_count recipient(s)!",
                'count' => $recipient_count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save notification.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => implode('<br>', $errors)]);
    }
    exit();
}

// Get notification history for selected event (for initial load)
$notification_history = [];
if ($event_id > 0) {
    $stmt = $pdo->prepare("
        SELECT n.*, u.name as sender_name,
               COUNT(nr.id) as recipient_count
        FROM notifications n
        LEFT JOIN notification_recipients nr ON n.id = nr.notification_id
        LEFT JOIN users u ON n.sender_id = u.id
        WHERE n.event_id = ?
        GROUP BY n.id
        ORDER BY n.sent_at DESC
        LIMIT 10
    ");
    $stmt->execute([$event_id]);
    $notification_history = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Notification - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 0%, rgb(19, 19, 19) 100%);
            --success-gradient: linear-gradient(145deg, #00b09b 0%, #96c93d 100%);
            --info-gradient: linear-gradient(145deg, #0093E9 0%, #80D0C7 100%);
            --warning-gradient: linear-gradient(145deg, #FA8BFF 0%, #2BD2FF 52%, #2BFF88 100%);
            --danger-gradient: linear-gradient(145deg, #ff0844 0%, #ffb199 100%);
        }

        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }

        .navbar {
            background: var(--primary-gradient) !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }

        .nav-link {
            font-weight: 500;
            margin: 0 5px;
            border-radius: 30px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.3);
        }

        .notification-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #C850C0;
            box-shadow: 0 0 0 3px rgba(200, 80, 192, 0.1);
            outline: none;
        }

        .btn-send {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(65, 88, 208, 0.3);
        }

        .event-info {
            background: linear-gradient(145deg, #f6f9fc, #ffffff);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #4158D0;
            display: none;
        }

        .event-info.show {
            display: block;
        }

        .recipient-stats {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }

        .stat-badge {
            background: #f0f0f0;
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
        }

        .stat-badge i {
            margin-right: 5px;
        }

        .notification-history {
            background: white;
            border-radius: 20px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .history-item {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            transition: all 0.3s ease;
        }

        .history-item:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }

        .notification-type {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .type-announcement {
            background: var(--primary-gradient);
            color: white;
        }

        .type-reminder {
            background: var(--warning-gradient);
            color: white;
        }

        .type-update {
            background: var(--info-gradient);
            color: white;
        }

        .type-cancellation {
            background: var(--danger-gradient);
            color: white;
        }

        .alert-custom {
            border-radius: 15px;
            border: none;
            padding: 15px 20px;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            padding: 10px 0;
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
        }

        @media (max-width: 768px) {
            .notification-card {
                padding: 20px;
            }

            .radio-group {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php"><i class="bi bi-stars me-2"></i>EventHub Pro</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if ($role === 'admin'): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="events.php">Events</a></li>
                        <li class="nav-item"><a class="nav-link" href="users.php">Users</a></li>
                        <li class="nav-item"><a class="nav-link" href="bookings.php">Bookings</a></li>
                    <?php elseif ($role === 'organizer'): ?>
                        <li class="nav-item"><a class="nav-link" href="my_events.php">My Events</a></li>
                        <li class="nav-item"><a class="nav-link" href="create_event.php">Create Event</a></li>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link active" href="send_notification.php">
                            <i class="bi bi-megaphone-fill me-1"></i>Send Notification
                        </a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-lg-8">
                <div class="notification-card">
                    <h3><i class="bi bi-megaphone-fill me-2"></i>Send Notification</h3>
                    <p class="text-muted">Send updates, reminders, or announcements to event attendees</p>

                    <hr>

                    <div id="alertMessage"></div>

                    <form id="notificationForm">
                        <!-- Event Selection -->
                        <div class="mb-4">
                            <label class="form-label">Select Event</label>
                            <select name="event_id" id="event_id" class="form-select" required>
                                <option value="">-- Select an event --</option>
                                <?php foreach ($events as $event): ?>
                                    <option value="<?php echo $event['id']; ?>">
                                        <?php echo htmlspecialchars($event['title']); ?>
                                        (<?php echo date('M d, Y', strtotime($event['event_date'])); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Loading Spinner -->
                        <div id="loadingSpinner" class="loading-spinner">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2">Loading event details...</p>
                        </div>

                        <!-- Event Info -->
                        <div id="eventInfo" class="event-info">
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Event Title</small>
                                    <p class="mb-2"><strong id="eventTitle"></strong></p>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Event Date</small>
                                    <p class="mb-2"><strong id="eventDate"></strong></p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <small class="text-muted">Location</small>
                                    <p class="mb-2" id="eventLocation"></p>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted">Current Status</small>
                                    <p class="mb-2" id="eventStatus"></p>
                                </div>
                            </div>
                            <div class="recipient-stats">
                                <div class="stat-badge"><i class="bi bi-check-circle-fill text-success"></i> <span id="confirmedCount">0</span> Confirmed</div>
                                <div class="stat-badge"><i class="bi bi-clock-fill text-warning"></i> <span id="pendingCount">0</span> Pending</div>
                                <div class="stat-badge"><i class="bi bi-x-circle-fill text-danger"></i> <span id="cancelledCount">0</span> Cancelled</div>
                            </div>
                        </div>

                        <!-- Notification Type -->
                        <div class="mb-4">
                            <label class="form-label">Notification Type</label>
                            <select name="notification_type" id="notification_type" class="form-select" required>
                                <option value="announcement">📢 Announcement</option>
                                <option value="reminder">⏰ Reminder</option>
                                <option value="update">🔄 Update</option>
                                <option value="cancellation">⚠️ Cancellation</option>
                            </select>
                        </div>

                        <!-- Send To -->
                        <div class="mb-4">
                            <label class="form-label">Send To</label>
                            <div class="radio-group">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="send_to" id="send_all" value="all" checked>
                                    <label class="form-check-label" for="send_all">
                                        All Confirmed Attendees
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="send_to" id="send_pending" value="pending">
                                    <label class="form-check-label" for="send_pending">
                                        Pending Bookings
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="send_to" id="send_cancelled" value="cancelled">
                                    <label class="form-check-label" for="send_cancelled">
                                        Cancelled Bookings
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Subject -->
                        <div class="mb-4">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" id="subject" class="form-control" placeholder="Enter notification subject" required>
                        </div>

                        <!-- Content -->
                        <div class="mb-4">
                            <label class="form-label">Message Content</label>
                            <textarea name="content" id="content" class="form-control" rows="8"
                                placeholder="Write your notification message here..."
                                onkeyup="updateCharCount()" required></textarea>
                            <div class="char-counter">
                                <span id="charCount">0</span> characters
                            </div>
                        </div>

                        <!-- Preview Button -->
                        <div class="mb-4">
                            <button type="button" class="btn btn-outline-secondary" onclick="previewMessage()">
                                <i class="bi bi-eye-fill me-2"></i>Preview Message
                            </button>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn-send" id="sendBtn">
                            <i class="bi bi-send-fill me-2"></i>Send Notification
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Quick Stats -->
                <div class="notification-card">
                    <h5><i class="bi bi-info-circle-fill me-2"></i>Notification Tips</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <strong>Announcements</strong> - General information about the event
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-clock-fill text-warning me-2"></i>
                            <strong>Reminders</strong> - Send 1-2 days before the event
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-pencil-fill text-info me-2"></i>
                            <strong>Updates</strong> - Changes to schedule, location, etc.
                        </li>
                        <li class="mb-2">
                            <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                            <strong>Cancellations</strong> - Urgent notifications
                        </li>
                    </ul>
                    <hr>
                    <h5><i class="bi bi-lightbulb-fill me-2"></i>Best Practices</h5>
                    <ul class="small text-muted">
                        <li>Keep messages clear and concise</li>
                        <li>Include event details for context</li>
                        <li>Send reminders 24-48 hours before event</li>
                        <li>Avoid sending too many notifications</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Notification History -->
        <div id="notificationHistory" class="notification-history" style="display: <?php echo $event_id > 0 ? 'block' : 'none'; ?>">
            <h5><i class="bi bi-clock-history me-2"></i>Recent Notifications</h5>
            <div id="historyContent" class="mt-3">
                <?php if (!empty($notification_history)): ?>
                    <?php foreach ($notification_history as $notification): ?>
                        <div class="history-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="notification-type type-<?php echo $notification['type']; ?>">
                                        <?php echo ucfirst($notification['type']); ?>
                                    </span>
                                    <strong class="ms-2"><?php echo htmlspecialchars($notification['subject']); ?></strong>
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>
                                    <?php echo date('M d, Y H:i', strtotime($notification['sent_at'])); ?>
                                </small>
                            </div>
                            <div class="mt-2">
                                <p class="mb-1"><?php echo htmlspecialchars(substr($notification['content'], 0, 150)); ?>...</p>
                                <small class="text-muted">
                                    <i class="bi bi-envelope-fill me-1"></i>
                                    Sent to <?php echo $notification['recipient_count']; ?> recipients
                                    by <?php echo htmlspecialchars($notification['sender_name']); ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-3">No notifications sent yet for this event.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background: var(--primary-gradient); color: white;">
                    <h5 class="modal-title">Notification Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="previewContent">
                        <div class="mb-3">
                            <strong>Subject:</strong>
                            <div id="previewSubject" class="mt-1"></div>
                        </div>
                        <div class="mb-3">
                            <strong>Message:</strong>
                            <div id="previewMessage" class="mt-1" style="white-space: pre-wrap;"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentEventId = 0;

        // Character counter
        function updateCharCount() {
            const textarea = document.getElementById('content');
            const charCount = textarea.value.length;
            document.getElementById('charCount').textContent = charCount;
        }

        // Load event details via AJAX
        document.getElementById('event_id').addEventListener('change', function() {
            const eventId = this.value;
            if (!eventId) {
                document.getElementById('eventInfo').classList.remove('show');
                document.getElementById('notificationHistory').style.display = 'none';
                return;
            }

            currentEventId = eventId;

            // Show loading spinner
            document.getElementById('loadingSpinner').style.display = 'block';
            document.getElementById('eventInfo').classList.remove('show');

            // Fetch event details
            fetch(`send_notification.php?ajax=1&event_id=${eventId}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loadingSpinner').style.display = 'none';

                    if (data.success) {
                        // Update event info
                        document.getElementById('eventTitle').textContent = data.event.title;
                        document.getElementById('eventDate').textContent = new Date(data.event.event_date).toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                        document.getElementById('eventLocation').textContent = data.event.location || 'TBD';

                        let statusHtml = '';
                        if (data.event.status === 'open') {
                            statusHtml = '<span class="badge bg-success">Open</span>';
                        } else if (data.event.status === 'closed') {
                            statusHtml = '<span class="badge bg-warning">Closed</span>';
                        } else {
                            statusHtml = '<span class="badge bg-danger">Cancelled</span>';
                        }
                        document.getElementById('eventStatus').innerHTML = statusHtml;

                        // Update recipient counts
                        document.getElementById('confirmedCount').textContent = data.counts.confirmed;
                        document.getElementById('pendingCount').textContent = data.counts.pending;
                        document.getElementById('cancelledCount').textContent = data.counts.cancelled;

                        // Show event info
                        document.getElementById('eventInfo').classList.add('show');

                        // Load notification history
                        loadNotificationHistory(eventId);
                    } else {
                        alert('Error loading event details');
                    }
                })
                .catch(error => {
                    document.getElementById('loadingSpinner').style.display = 'none';
                    console.error('Error:', error);
                    alert('Failed to load event details');
                });
        });

        // Load notification history
        function loadNotificationHistory(eventId) {
            fetch(`get_notification_history.php?event_id=${eventId}`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('historyContent').innerHTML = html;
                    document.getElementById('notificationHistory').style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Preview message
        function previewMessage() {
            const subject = document.getElementById('subject').value;
            const content = document.getElementById('content').value;

            if (!subject || !content) {
                alert('Please enter both subject and message content');
                return;
            }

            document.getElementById('previewSubject').textContent = subject;
            document.getElementById('previewMessage').textContent = content;

            const modal = new bootstrap.Modal(document.getElementById('previewModal'));
            modal.show();
        }

        // Handle form submission via AJAX
        document.getElementById('notificationForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const eventId = document.getElementById('event_id').value;
            const notificationType = document.getElementById('notification_type').value;
            const subject = document.getElementById('subject').value.trim();
            const content = document.getElementById('content').value.trim();
            const sendTo = document.querySelector('input[name="send_to"]:checked').value;

            if (!eventId) {
                alert('Please select an event');
                return;
            }

            if (!subject) {
                alert('Please enter a subject');
                return;
            }

            if (!content) {
                alert('Please enter a message');
                return;
            }

            if (content.length < 10) {
                alert('Message should be at least 10 characters long');
                return;
            }

            if (!confirm('Are you sure you want to send this notification to attendees?')) {
                return;
            }

            // Disable send button
            const sendBtn = document.getElementById('sendBtn');
            sendBtn.disabled = true;
            sendBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Sending...';

            // Prepare form data
            const formData = new FormData();
            formData.append('ajax', '1');
            formData.append('event_id', eventId);
            formData.append('notification_type', notificationType);
            formData.append('subject', subject);
            formData.append('content', content);
            formData.append('send_to', sendTo);

            // Send notification
            fetch('send_notification.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="bi bi-send-fill me-2"></i>Send Notification';

                    const alertDiv = document.getElementById('alertMessage');
                    if (data.success) {
                        alertDiv.innerHTML = `
                        <div class="alert alert-success alert-custom alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>${data.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;

                        // Clear form
                        document.getElementById('subject').value = '';
                        document.getElementById('content').value = '';
                        updateCharCount();

                        // Reload notification history
                        if (currentEventId) {
                            loadNotificationHistory(currentEventId);
                        }

                        // Auto hide alert after 5 seconds
                        setTimeout(() => {
                            const alert = document.querySelector('#alertMessage .alert');
                            if (alert) {
                                alert.classList.remove('show');
                                setTimeout(() => {
                                    alertDiv.innerHTML = '';
                                }, 500);
                            }
                        }, 5000);
                    } else {
                        alertDiv.innerHTML = `
                        <div class="alert alert-danger alert-custom alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>${data.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `;
                    }
                })
                .catch(error => {
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="bi bi-send-fill me-2"></i>Send Notification';
                    console.error('Error:', error);
                    alert('Failed to send notification. Please try again.');
                });
        });

        // Initialize character count on page load
        document.addEventListener('DOMContentLoaded', function() {
            const textarea = document.getElementById('content');
            if (textarea && textarea.value) {
                updateCharCount();
            }

            // If there's a pre-selected event from URL, trigger change
            const urlParams = new URLSearchParams(window.location.search);
            const eventId = urlParams.get('event_id');
            if (eventId) {
                document.getElementById('event_id').value = eventId;
                document.getElementById('event_id').dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>

</html>
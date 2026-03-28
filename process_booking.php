<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: available_events.php');
    exit();
}

$event_id = isset($_POST['event_id']) ? (int)$_POST['event_id'] : 0;
$tickets = isset($_POST['tickets']) ? $_POST['tickets'] : [];

if ($event_id <= 0) {
    header('Location: available_events.php');
    exit();
}

// Get event details
$stmt = $pdo->prepare("SELECT * FROM events WHERE id = ? AND status = 'open'");
$stmt->execute([$event_id]);
$event = $stmt->fetch();

if (!$event) {
    $error = 'Event not available.';
}

// Validate tickets
$total_quantity = 0;
$total_amount = 0;
$booking_items = [];

if (empty($error)) {
    foreach ($tickets as $tier_id => $quantity) {
        $quantity = (int)$quantity;
        if ($quantity > 0) {
            // Get ticket tier details
            $stmt = $pdo->prepare("SELECT * FROM ticket_tiers WHERE id = ? AND event_id = ? AND status = 'active'");
            $stmt->execute([$tier_id, $event_id]);
            $tier = $stmt->fetch();

            if (!$tier) {
                $error = 'Invalid ticket type selected.';
                break;
            }

            $available = $tier['quantity'] - $tier['sold'];
            if ($quantity > $available) {
                $error = "Only $available tickets available for {$tier['name']}.";
                break;
            }

            if ($quantity > $tier['max_per_order']) {
                $error = "Maximum {$tier['max_per_order']} tickets allowed for {$tier['name']} per order.";
                break;
            }

            $total_quantity += $quantity;
            $total_amount += $quantity * $tier['price'];
            $booking_items[] = [
                'tier_id' => $tier_id,
                'quantity' => $quantity,
                'price' => $tier['price'],
                'name' => $tier['name']
            ];
        }
    }

    if ($total_quantity == 0) {
        $error = 'Please select at least one ticket.';
    }
}

// Process booking if no errors
if (empty($error)) {
    try {
        $pdo->beginTransaction();

        // Create booking record
        $stmt = $pdo->prepare("
            INSERT INTO bookings (event_id, user_id, quantity, total_amount, status, booking_date, created_at)
            VALUES (?, ?, ?, ?, 'pending', NOW(), NOW())
        ");
        $stmt->execute([$event_id, $user_id, $total_quantity, $total_amount]);
        $booking_id = $pdo->lastInsertId();

        // Create booking items for each ticket tier
        $stmt_item = $pdo->prepare("
            INSERT INTO booking_items (booking_id, ticket_tier_id, quantity, price_per_ticket, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");

        foreach ($booking_items as $item) {
            $stmt_item->execute([
                $booking_id,
                $item['tier_id'],
                $item['quantity'],
                $item['price'],
                $item['quantity'] * $item['price']
            ]);

            // Update sold count for ticket tier
            $stmt_update = $pdo->prepare("
                UPDATE ticket_tiers 
                SET sold = sold + ? 
                WHERE id = ?
            ");
            $stmt_update->execute([$item['quantity'], $item['tier_id']]);
        }

        // Handle payment
        if ($total_amount > 0) {
            $stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, amount, payment_method, status, created_at)
                VALUES (?, ?, 'pending', 'pending', NOW())
            ");
            $stmt->execute([$booking_id, $total_amount]);
            $payment_id = $pdo->lastInsertId();

            $_SESSION['pending_booking'] = [
                'booking_id' => $booking_id,
                'payment_id' => $payment_id,
                'event_title' => $event['title'],
                'amount' => $total_amount,
                'items' => $booking_items
            ];

            $pdo->commit();
            header('Location: payment.php?booking_id=' . $booking_id);
            exit();
        } else {
            // Free event - confirm immediately
            $stmt = $pdo->prepare("
                UPDATE bookings SET status = 'confirmed', updated_at = NOW() WHERE id = ?
            ");
            $stmt->execute([$booking_id]);

            $stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, amount, payment_method, status, transaction_id, created_at)
                VALUES (?, 0, 'free', 'completed', ?, NOW())
            ");
            $stmt->execute([$booking_id, 'FREE_' . uniqid()]);

            $pdo->commit();

            $_SESSION['booking_success'] = [
                'booking_id' => $booking_id,
                'event_title' => $event['title'],
                'quantity' => $total_quantity,
                'total_amount' => $total_amount,
                'items' => $booking_items,
                'is_free' => true
            ];

            header('Location: booking_success.php');
            exit();
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Database error: ' . $e->getMessage();
    }
}

// If there was an error, redirect back
if (!empty($error)) {
    $_SESSION['booking_error'] = $error;
    header('Location: view_event.php?id=' . $event_id . '&error=1');
    exit();
}

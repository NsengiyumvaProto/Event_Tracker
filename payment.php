<?php
require_once 'config.php';
requireLogin();

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$user_id = $_SESSION['user_id'];

if ($booking_id <= 0) {
    header('Location: available_events.php');
    exit();
}

// Get booking details with ticket tier information
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        e.title as event_title,
        e.description as event_description,
        u.name as user_name,
        u.email as user_email,
        GROUP_CONCAT(
            CONCAT(tt.name, ' (x', bi.quantity, ' @ Rwf ', bi.price_per_ticket, ')') 
            SEPARATOR '<br>'
        ) as ticket_details,
        SUM(bi.price_per_ticket * bi.quantity) as calculated_total
    FROM bookings b
    JOIN events e ON b.event_id = e.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN booking_items bi ON b.id = bi.booking_id
    LEFT JOIN ticket_tiers tt ON bi.ticket_tier_id = tt.id
    WHERE b.id = ? AND b.user_id = ? AND b.status = 'pending'
    GROUP BY b.id
");
$stmt->execute([$booking_id, $user_id]);
$booking = $stmt->fetch();

if (!$booking) {
    header('Location: my_bookings.php');
    exit();
}

// Calculate price per ticket if we have multiple tiers
$ticket_price_display = '';
if (!empty($booking['ticket_details'])) {
    $ticket_price_display = $booking['ticket_details'];
    // For display purposes, use average price per ticket
    $avg_price = $booking['total_amount'] / $booking['quantity'];
} else {
    // Fallback for simple bookings
    $avg_price = $booking['total_amount'] / $booking['quantity'];
    $ticket_price_display = 'Rwf ' . number_format($avg_price, 2);
}

// Process payment form submission
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'];
    $card_number = $_POST['card_number'] ?? '';
    $card_name = $_POST['card_name'] ?? '';
    $expiry_date = $_POST['expiry_date'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    $mobile_number = $_POST['mobile_number'] ?? '';
    $mobile_provider = $_POST['mobile_provider'] ?? '';

    // Validate payment details
    $errors = [];

    if ($payment_method === 'card') {
        $clean_card = preg_replace('/\s+/', '', $card_number);
        if (empty($clean_card) || strlen($clean_card) < 16) {
            $errors[] = 'Invalid card number';
        }
        if (empty($card_name)) {
            $errors[] = 'Cardholder name is required';
        }
        if (empty($expiry_date) || !preg_match('/^\d{2}\/\d{2}$/', $expiry_date)) {
            $errors[] = 'Invalid expiry date (MM/YY)';
        }
        if (empty($cvv) || strlen($cvv) < 3) {
            $errors[] = 'Invalid CVV';
        }
    } elseif ($payment_method === 'mobile_money') {
        $clean_mobile = preg_replace('/[^0-9]/', '', $mobile_number);
        if (empty($clean_mobile)) {
            $errors[] = 'Mobile number is required';
        } elseif (strlen($clean_mobile) < 9 || strlen($clean_mobile) > 15) {
            $errors[] = 'Invalid mobile number format. Please enter a valid phone number (9-15 digits)';
        }
        if (empty($mobile_provider)) {
            $errors[] = 'Please select your mobile money provider';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Generate transaction ID
            $transaction_id = 'TXN_' . strtoupper(uniqid());

            // Additional details for payment method
            $additional_details = null;
            if ($payment_method === 'mobile_money') {
                $additional_details = json_encode([
                    'mobile_number' => $clean_mobile,
                    'mobile_provider' => $mobile_provider,
                    'payment_date' => date('Y-m-d H:i:s')
                ]);
            } elseif ($payment_method === 'card') {
                $additional_details = json_encode([
                    'card_last4' => substr($clean_card, -4),
                    'cardholder_name' => $card_name,
                    'payment_date' => date('Y-m-d H:i:s')
                ]);
            }

            // Check if payment record exists
            $stmt = $pdo->prepare("SELECT id FROM payments WHERE booking_id = ?");
            $stmt->execute([$booking_id]);
            $existing_payment = $stmt->fetch();

            if ($existing_payment) {
                // Update existing payment
                $stmt = $pdo->prepare("
                    UPDATE payments 
                    SET payment_method = ?, status = 'completed', 
                        transaction_id = ?, payment_date = NOW(),
                        additional_details = ?
                    WHERE booking_id = ?
                ");
                $stmt->execute([$payment_method, $transaction_id, $additional_details, $booking_id]);
            } else {
                // Insert new payment record
                $stmt = $pdo->prepare("
                    INSERT INTO payments (booking_id, amount, payment_method, status, transaction_id, payment_date, additional_details) 
                    VALUES (?, ?, ?, 'completed', ?, NOW(), ?)
                ");
                $stmt->execute([$booking_id, $booking['total_amount'], $payment_method, $transaction_id, $additional_details]);
            }

            // Update booking status
            $stmt = $pdo->prepare("
                UPDATE bookings 
                SET status = 'confirmed', updated_at = NOW()
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$booking_id]);

            // Update ticket tier sold count if booking_items exist
            $stmt = $pdo->prepare("
                SELECT ticket_tier_id, quantity FROM booking_items WHERE booking_id = ?
            ");
            $stmt->execute([$booking_id]);
            $items = $stmt->fetchAll();

            foreach ($items as $item) {
                $stmt = $pdo->prepare("
                    UPDATE ticket_tiers 
                    SET sold = sold + ? 
                    WHERE id = ?
                ");
                $stmt->execute([$item['quantity'], $item['ticket_tier_id']]);
            }

            $pdo->commit();

            // Store success data in session
            $_SESSION['booking_success'] = [
                'booking_id' => $booking_id,
                'event_title' => $booking['event_title'],
                'quantity' => $booking['quantity'],
                'total_amount' => $booking['total_amount'],
                'payment_method' => $payment_method,
                'transaction_id' => $transaction_id
            ];

            header('Location: booking_success.php');
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Payment processing failed. Please try again.';
            error_log("Payment error for booking $booking_id: " . $e->getMessage());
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
    <title>Payment - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(145deg, #4158D0 0%, #C850C0 0%, rgb(19, 19, 19) 100%);
        }

        body {
            background: #f8f9fa;
        }

        .payment-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
        }

        .order-summary {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .btn-pay {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            width: 100%;
            transition: transform 0.2s;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
        }

        .payment-method {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .payment-method:hover {
            border-color: #C850C0;
            background: #f8f9fa;
        }

        .payment-method.selected {
            border-color: #4158D0;
            background: #f0f0ff;
        }

        .mobile-money-icon {
            color: #25D366;
            font-size: 1.2rem;
        }

        .ticket-detail-item {
            border-left: 3px solid #4158D0;
            padding-left: 10px;
            margin-bottom: 5px;
        }
    </style>
</head>

<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="payment-card">
                    <h3 class="mb-4"><i class="bi bi-credit-card me-2"></i>Complete Payment</h3>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <div class="order-summary">
                        <h5>Order Summary</h5>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Event:</span>
                            <strong><?php echo htmlspecialchars($booking['event_title']); ?></strong>
                        </div>

                        <?php if (!empty($booking['ticket_details'])): ?>
                            <div class="mb-2">
                                <span>Tickets:</span>
                                <div class="mt-1">
                                    <?php echo $booking['ticket_details']; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mb-2">
                            <span>Total Tickets:</span>
                            <span><?php echo $booking['quantity']; ?> tickets</span>
                        </div>

                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total Amount:</strong>
                            <strong class="text-primary">Rwf <?php echo number_format($booking['total_amount'], 2); ?></strong>
                        </div>
                    </div>

                    <form method="POST" id="paymentForm">
                        <h5 class="mb-3">Select Payment Method</h5>

                        <!-- Card Payment Option -->
                        <div class="payment-method" onclick="selectMethod('card')">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="card" value="card" checked>
                                <label class="form-check-label" for="card">
                                    <i class="bi bi-credit-card me-2"></i>Credit/Debit Card
                                </label>
                            </div>
                        </div>

                        <div id="card-details" class="mt-3">
                            <div class="mb-3">
                                <label>Card Number</label>
                                <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" autocomplete="off">
                            </div>
                            <div class="mb-3">
                                <label>Cardholder Name</label>
                                <input type="text" name="card_name" class="form-control" placeholder="John Doe">
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Expiry Date</label>
                                    <input type="text" name="expiry_date" class="form-control" placeholder="MM/YY" maxlength="5">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>CVV</label>
                                    <input type="text" name="cvv" class="form-control" placeholder="123" maxlength="4">
                                </div>
                            </div>
                        </div>

                        <!-- Mobile Money Option -->
                        <div class="payment-method" onclick="selectMethod('mobile_money')">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="mobile_money" value="mobile_money">
                                <label class="form-check-label" for="mobile_money">
                                    <i class="bi bi-phone mobile-money-icon me-2"></i>Mobile Money
                                </label>
                            </div>
                        </div>

                        <div id="mobile-money-details" style="display: none;" class="mt-3">
                            <div class="alert alert-info mb-3">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                Enter your mobile money number to complete the payment.
                            </div>

                            <div class="mb-3">
                                <label for="mobile_provider">Mobile Money Provider</label>
                                <select name="mobile_provider" id="mobile_provider" class="form-control">
                                    <option value="">Select Provider</option>
                                    <option value="MTN Mobile Money">MTN Mobile Money</option>
                                    <option value="Airtel Money">Airtel Money</option>
                                    <option value="Tigo Cash">Tigo Cash</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="mobile_number">Mobile Number</label>
                                <div class="input-group">
                                    <span class="input-group-text">+250</span>
                                    <input type="tel" name="mobile_number" id="mobile_number" class="form-control"
                                        placeholder="788123456" maxlength="15">
                                </div>
                                <small class="text-muted">Enter your mobile money registered number (e.g., 788123456)</small>
                            </div>

                            <div class="alert alert-warning mt-3">
                                <i class="bi bi-shield-check me-2"></i>
                                <strong>Payment Instructions:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>You will receive a payment request on your mobile phone</li>
                                    <li>Enter your PIN to authorize the payment</li>
                                    <li>Payment confirmation will be sent via SMS</li>
                                </ul>
                            </div>
                        </div>

                        <!-- PayPal Option -->
                        <div class="payment-method" onclick="selectMethod('paypal')">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                <label class="form-check-label" for="paypal">
                                    <i class="bi bi-paypal me-2"></i>PayPal
                                </label>
                            </div>
                        </div>

                        <div id="paypal-details" style="display: none;" class="mt-3">
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle-fill me-2"></i>
                                You will be redirected to PayPal to complete your payment.
                            </div>
                        </div>

                        <button type="submit" class="btn-pay mt-4">
                            <i class="bi bi-lock-fill me-2"></i>Pay Rwf <?php echo number_format($booking['total_amount'], 2); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectMethod(method) {
            const cardDetails = document.getElementById('card-details');
            const mobileMoneyDetails = document.getElementById('mobile-money-details');
            const paypalDetails = document.getElementById('paypal-details');

            if (method === 'card') {
                cardDetails.style.display = 'block';
                mobileMoneyDetails.style.display = 'none';
                paypalDetails.style.display = 'none';
                document.getElementById('card').checked = true;
            } else if (method === 'mobile_money') {
                cardDetails.style.display = 'none';
                mobileMoneyDetails.style.display = 'block';
                paypalDetails.style.display = 'none';
                document.getElementById('mobile_money').checked = true;
            } else {
                cardDetails.style.display = 'none';
                mobileMoneyDetails.style.display = 'none';
                paypalDetails.style.display = 'block';
                document.getElementById('paypal').checked = true;
            }
        }

        // Format expiry date
        document.querySelector('input[name="expiry_date"]')?.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            this.value = value;
        });

        // Format card number
        document.querySelector('input[name="card_number"]')?.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 16) value = value.substring(0, 16);
            value = value.replace(/(\d{4})/g, '$1 ').trim();
            this.value = value;
        });

        // Only allow numbers in CVV
        document.querySelector('input[name="cvv"]')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '');
        });

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;

            if (selectedMethod === 'mobile_money') {
                const mobileNumber = document.getElementById('mobile_number').value;
                const mobileProvider = document.getElementById('mobile_provider').value;

                if (!mobileNumber) {
                    e.preventDefault();
                    alert('Please enter your mobile number');
                    return false;
                }

                if (!mobileProvider) {
                    e.preventDefault();
                    alert('Please select your mobile money provider');
                    return false;
                }

                const cleanNumber = mobileNumber.replace(/[^0-9]/g, '');
                if (cleanNumber.length < 9 || cleanNumber.length > 15) {
                    e.preventDefault();
                    alert('Please enter a valid mobile number (9-15 digits)');
                    return false;
                }
            }
        });

        // Format mobile number input
        document.getElementById('mobile_number')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
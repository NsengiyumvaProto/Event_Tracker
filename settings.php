<?php
require_once 'config.php';
requireLogin();
requireAdmin();


$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_settings'])) {
        // Update settings in database or config file
        $message = 'Settings saved successfully!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Event Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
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

        .settings-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        }

        .settings-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .settings-header h4 {
            color: #4158D0;
            font-weight: 600;
        }

        .form-label {
            font-weight: 600;
            color: #555;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            padding: 10px 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #C850C0;
            box-shadow: 0 0 0 0.2rem rgba(200, 80, 192, 0.25);
        }

        .save-btn {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(65, 88, 208, 0.3);
        }

        .nav-tabs {
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 30px;
        }

        .nav-tabs .nav-link {
            border: none;
            color: #666;
            font-weight: 600;
            padding: 12px 25px;
            border-radius: 0;
        }

        .nav-tabs .nav-link.active {
            color: #4158D0;
            border-bottom: 3px solid #4158D0;
            background: none;
        }

        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.toggle-slider {
            background: var(--primary-gradient);
        }

        input:checked+.toggle-slider:before {
            transform: translateX(26px);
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
                    <li class="nav-item"><a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2 me-1"></i>Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="users.php"><i class="bi bi-people-fill me-1"></i>Users</a></li>
                    <li class="nav-item"><a class="nav-link" href="events.php"><i class="bi bi-calendar-event-fill me-1"></i>Events</a></li>
                    <li class="nav-item"><a class="nav-link active" href="settings.php"><i class="bi bi-gear-fill me-1"></i>Settings</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right me-1"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4"><i class="bi bi-gear-fill me-2"></i>System Settings</h2>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <ul class="nav nav-tabs" id="settingsTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                    <i class="bi bi-gear me-2"></i>General
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment" type="button" role="tab">
                    <i class="bi bi-credit-card me-2"></i>Payment
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email" type="button" role="tab">
                    <i class="bi bi-envelope me-2"></i>Email
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                    <i class="bi bi-shield me-2"></i>Security
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="backup-tab" data-bs-toggle="tab" data-bs-target="#backup" type="button" role="tab">
                    <i class="bi bi-database me-2"></i>Backup
                </button>
            </li>
        </ul>

        <div class="tab-content" id="settingsTabContent">
            <!-- General Settings -->
            <div class="tab-pane fade show active" id="general" role="tabpanel">
                <div class="settings-card">
                    <div class="settings-header">
                        <h4><i class="bi bi-gear me-2"></i>General Settings</h4>
                        <p class="text-muted">Configure basic system settings</p>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Site Name</label>
                                <input type="text" class="form-control" name="site_name" value="EventHub Pro">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Site URL</label>
                                <input type="url" class="form-control" name="site_url" value="http://localhost/event-management">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Admin Email</label>
                                <input type="email" class="form-control" name="admin_email" value="admin@example.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Timezone</label>
                                <select class="form-select" name="timezone">
                                    <option value="UTC" selected>UTC</option>
                                    <option value="America/New_York">Eastern Time</option>
                                    <option value="America/Chicago">Central Time</option>
                                    <option value="America/Denver">Mountain Time</option>
                                    <option value="America/Los_Angeles">Pacific Time</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date Format</label>
                                <select class="form-select" name="date_format">
                                    <option value="Y-m-d" selected>YYYY-MM-DD (2024-03-19)</option>
                                    <option value="m/d/Y">MM/DD/YYYY (03/19/2024)</option>
                                    <option value="d/m/Y">DD/MM/YYYY (19/03/2024)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Items Per Page</label>
                                <input type="number" class="form-control" name="items_per_page" value="20">
                            </div>
                            <div class="col-12 mb-3">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="maintenanceMode" checked>
                                    <label class="form-check-label" for="maintenanceMode">Enable Maintenance Mode</label>
                                </div>
                                <small class="text-muted">When enabled, only admins can access the site</small>
                            </div>
                        </div>

                        <button type="submit" name="save_settings" class="save-btn">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- Payment Settings -->
            <div class="tab-pane fade" id="payment" role="tabpanel">
                <div class="settings-card">
                    <div class="settings-header">
                        <h4><i class="bi bi-credit-card me-2"></i>Payment Settings</h4>
                        <p class="text-muted">Configure payment gateways and currency</p>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Currency</label>
                                <select class="form-select" name="currency">
                                    <option value="USD" selected>USD ($)</option>
                                    <option value="EUR">EUR (€)</option>
                                    <option value="GBP">GBP (£)</option>
                                    <option value="JPY">JPY (¥)</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Tax Rate (%)</label>
                                <input type="number" class="form-control" name="tax_rate" value="10" step="0.1">
                            </div>
                        </div>

                        <h5 class="mt-4 mb-3">Payment Gateways</h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="stripe" checked>
                                        <label class="form-check-label fw-bold" for="stripe">Stripe</label>
                                    </div>
                                    <input type="text" class="form-control mb-2" placeholder="Publishable Key" value="pk_test_...">
                                    <input type="text" class="form-control" placeholder="Secret Key" value="sk_test_...">
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <div class="card p-3">
                                    <div class="form-check form-switch mb-2">
                                        <input class="form-check-input" type="checkbox" id="paypal">
                                        <label class="form-check-label fw-bold" for="paypal">PayPal</label>
                                    </div>
                                    <input type="text" class="form-control mb-2" placeholder="Client ID">
                                    <input type="text" class="form-control" placeholder="Client Secret">
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="save_settings" class="save-btn">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- Email Settings -->
            <div class="tab-pane fade" id="email" role="tabpanel">
                <div class="settings-card">
                    <div class="settings-header">
                        <h4><i class="bi bi-envelope me-2"></i>Email Settings</h4>
                        <p class="text-muted">Configure email notifications and SMTP</p>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Host</label>
                                <input type="text" class="form-control" name="smtp_host" value="smtp.gmail.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Port</label>
                                <input type="number" class="form-control" name="smtp_port" value="587">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Username</label>
                                <input type="email" class="form-control" name="smtp_username" value="noreply@example.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">SMTP Password</label>
                                <input type="password" class="form-control" name="smtp_password" value="********">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">From Email</label>
                                <input type="email" class="form-control" name="from_email" value="noreply@example.com">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">From Name</label>
                                <input type="text" class="form-control" name="from_name" value="EventHub Pro">
                            </div>
                        </div>

                        <h5 class="mt-4 mb-3">Email Notifications</h5>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="newUserEmail" checked>
                                    <label class="form-check-label" for="newUserEmail">New User Registration</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="newBookingEmail" checked>
                                    <label class="form-check-label" for="newBookingEmail">New Booking</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="paymentEmail" checked>
                                    <label class="form-check-label" for="paymentEmail">Payment Confirmation</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="eventReminder" checked>
                                    <label class="form-check-label" for="eventReminder">Event Reminders</label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="newsletter" checked>
                                    <label class="form-check-label" for="newsletter">Newsletter</label>
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="save_settings" class="save-btn mt-3">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- Security Settings -->
            <div class="tab-pane fade" id="security" role="tabpanel">
                <div class="settings-card">
                    <div class="settings-header">
                        <h4><i class="bi bi-shield me-2"></i>Security Settings</h4>
                        <p class="text-muted">Configure security and access controls</p>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Session Lifetime (minutes)</label>
                                <input type="number" class="form-control" name="session_lifetime" value="120">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password Minimum Length</label>
                                <input type="number" class="form-control" name="password_length" value="8">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password Requirements</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="requireUppercase" checked>
                                        <label class="form-check-label" for="requireUppercase">Uppercase letter</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="requireLowercase" checked>
                                        <label class="form-check-label" for="requireLowercase">Lowercase letter</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="requireNumber" checked>
                                        <label class="form-check-label" for="requireNumber">Number</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="requireSpecial" checked>
                                        <label class="form-check-label" for="requireSpecial">Special character</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Login Attempts</label>
                            <div class="row">
                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="max_attempts" value="5" placeholder="Max attempts">
                                </div>
                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="lockout_time" value="15" placeholder="Lockout time (minutes)">
                                </div>
                            </div>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="twoFactor" checked>
                            <label class="form-check-label" for="twoFactor">Enable Two-Factor Authentication</label>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="recaptcha" checked>
                            <label class="form-check-label" for="recaptcha">Enable reCAPTCHA on login</label>
                        </div>

                        <h5 class="mt-4 mb-3">API Security</h5>

                        <div class="mb-3">
                            <label class="form-label">API Key</label>
                            <div class="input-group">
                                <input type="text" class="form-control" value="evthub_8a7f6e5d4c3b2a1" readonly>
                                <button class="btn btn-outline-secondary" type="button">Regenerate</button>
                            </div>
                        </div>

                        <button type="submit" name="save_settings" class="save-btn">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- Backup Settings -->
            <div class="tab-pane fade" id="backup" role="tabpanel">
                <div class="settings-card">
                    <div class="settings-header">
                        <h4><i class="bi bi-database me-2"></i>Backup Settings</h4>
                        <p class="text-muted">Configure automatic backups</p>
                    </div>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Backup Frequency</label>
                                <select class="form-select" name="backup_frequency">
                                    <option value="daily" selected>Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Backup Time</label>
                                <input type="time" class="form-control" name="backup_time" value="02:00">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Backup Location</label>
                            <input type="text" class="form-control" name="backup_location" value="/backups/">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Keep Backups (days)</label>
                            <input type="number" class="form-control" name="keep_backups" value="30">
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="autoBackup" checked>
                            <label class="form-check-label" for="autoBackup">Enable Automatic Backups</label>
                        </div>

                        <hr>

                        <h5 class="mb-3">Manual Backup</h5>

                        <div class="row">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-outline-primary w-100 mb-2" onclick="alert('Creating database backup...')">
                                    <i class="bi bi-database me-2"></i>Backup Database
                                </button>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-outline-success w-100 mb-2" onclick="alert('Creating files backup...')">
                                    <i class="bi bi-folder me-2"></i>Backup Files
                                </button>
                            </div>
                        </div>

                        <h5 class="mt-4 mb-3">Recent Backups</h5>

                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Size</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>2024-03-19 02:00</td>
                                        <td><span class="badge bg-info">Database</span></td>
                                        <td>15.2 MB</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">Download</button>
                                            <button class="btn btn-sm btn-outline-danger">Restore</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>2024-03-18 02:00</td>
                                        <td><span class="badge bg-info">Database</span></td>
                                        <td>14.8 MB</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">Download</button>
                                            <button class="btn btn-sm btn-outline-danger">Restore</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>2024-03-18 02:00</td>
                                        <td><span class="badge bg-success">Files</span></td>
                                        <td>156 MB</td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary">Download</button>
                                            <button class="btn btn-sm btn-outline-danger">Restore</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <button type="submit" name="save_settings" class="save-btn mt-3">Save Settings</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
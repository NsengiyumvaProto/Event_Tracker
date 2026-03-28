<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Check if account is active
            if ($user['status'] !== 'active') {
                $statusMessages = [
                    'inactive' => 'Your account is inactive. Please contact administrator.',
                    'suspended' => 'Your account has been suspended. Please contact administrator.'
                ];
                $error = $statusMessages[$user['status']] ?? 'Your account is not active. Please contact administrator.';
            } else {
                // Update last login time
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                header('Location: dashboard.php');
                exit();
            }
        } else {
            $error = 'Invalid email or password';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EventHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #4b5320;
            /* Military Green */
            --primary-dark: #3e451a;
            --bg: #ffffff;
            --my-color: rgb(13, 13, 13);

        }

        body {
            background: var(--my-color);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-card {
            background: #fff;
            border-radius: 16px;
            padding: 50px 45px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 520px;
            /* Bigger card */
        }

        .login-header h2 {
            color: var(--primary);
            font-weight: 700;
            font-size: 28px;
        }

        .login-header p {
            font-size: 15px;
        }

        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ddd;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.1rem rgba(75, 83, 32, 0.2);
        }

        .btn-login {
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            transition: 0.3s;
        }

        .btn-login:hover {
            background: var(--primary-dark);
        }

        .extra-links a {
            text-decoration: none;
            font-size: 14px;
        }

        .extra-links a:hover {
            text-decoration: underline;
        }

        .password-toggle {
            position: relative;
        }

        .toggle-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            font-size: 14px;
            color: #777;
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="login-header text-center mb-4">
            <h2>The Owner</h2>
            <p class="text-muted">Sign with given credentials</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="Enter your email" required>
            </div>

            <div class="mb-3 password-toggle">
                <label class="form-label">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                <span class="toggle-btn" onclick="togglePassword()">👁️</span>
            </div>

            <button type="submit" class="btn-login">Sign In</button>
        </form>

        <div class="text-center mt-4 extra-links">
            <p class="mb-1">
                Don’t have an account?
                <a href="register.php" style="color: var(--primary);">Create one</a>
            </p>
            <p>
                <a href="index.php" class="text-muted">← Back to Home</a>
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            password.type = password.type === 'password' ? 'text' : 'password';
        }
    </script>

</body>

</html>
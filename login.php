<?php
// login.php - Unified Role-based Login
session_start();
require_once 'db.php';

// If user is already logged in, redirect them to their dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] === 'Admin') {
        header("Location: admin_dashboard.php");
        exit;
    } elseif ($_SESSION['user_type'] === 'Employee') {
        header("Location: employee_dashboard.php");
        exit;
    } else {
        header("Location: passenger_dashboard.php");
        exit;
    }
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE Email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['Password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['UserID'];
                $_SESSION['email'] = $user['Email'];
                $_SESSION['user_type'] = $user['UserType'];
                $_SESSION['phone_number'] = $user['Phone_Number'];
                $_SESSION['cnic'] = $user['CNIC'];
                
                if ($user['UserType'] === 'Employee') {
                    $_SESSION['employee_role'] = $user['Employee_Role'];
                }

                // Redirect based on role
                if ($user['UserType'] === 'Admin') {
                    header("Location: admin_dashboard.php");
                } elseif ($user['UserType'] === 'Employee') {
                    header("Location: employee_dashboard.php");
                } else {
                    header("Location: passenger_dashboard.php");
                }
                exit;
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all fields.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AMS Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-container">
    <div class="glass-panel auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 5px;"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                AMS Portal
            </div>
            <p style="color: var(--text-secondary);">Sign in to manage flights, bookings, and fleet logistics.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="name@ams.com" required>
            </div>
            <div class="form-group" style="margin-bottom: 25px;">
                <label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">Sign In</button>
        </form>

        <div class="auth-switch">
            Don't have a passenger account? <a href="register.php">Sign Up Now</a>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; border-top: 1px solid var(--border-glass); font-size: 11px; color: var(--text-secondary); text-align: center;">
            <p><strong>Demo Accounts (Password: <code>password</code>):</strong></p>
            <p style="margin-top: 4px;">Admin: <code>admin@ams.com</code> | Passenger: <code>passenger1@ams.com</code></p>
            <p>Crew: <code>crew1@ams.com</code> | Support: <code>cs1@ams.com</code> | Agent: <code>agent1@ams.com</code></p>
        </div>
    </div>
</body>
</html>

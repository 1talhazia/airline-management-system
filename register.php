<?php
// register.php - Passenger Registration
session_start();
require_once 'db.php';

// If user is already logged in, redirect them
if (isset($_SESSION['user_id'])) {
    header("Location: passenger_dashboard.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $phone = trim($_POST['phone']);
    $cnic = trim($_POST['cnic']);

    if (!empty($email) && !empty($password) && !empty($confirm_password) && !empty($phone) && !empty($cnic)) {
        if ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT UserID FROM users WHERE Email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "Email address is already registered.";
                } else {
                    // Insert new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (UserType, Email, Password, Phone_Number, CNIC) VALUES ('Passenger', ?, ?, ?, ?)");
                    $stmt->execute([$email, $hashed_password, $phone, $cnic]);

                    // Send simulated welcome notification
                    $new_user_id = $pdo->lastInsertId();
                    $msg = "Welcome to the Airline Management System! Your passenger account is successfully registered.";
                    $notif_stmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
                    $notif_stmt->execute([$new_user_id, $msg]);

                    $success = "Registration successful! You can now sign in.";
                }
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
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
    <title>Register - AMS Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-container">
    <div class="glass-panel auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-right: 5px;"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                AMS Sign Up
            </div>
            <p style="color: var(--text-secondary);">Create a passenger account to search and book seats.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="passenger@example.com" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="phone">Phone Number</label>
                <input type="text" id="phone" name="phone" class="form-control" placeholder="+923001234567" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="cnic">CNIC / ID Number</label>
                <input type="text" id="cnic" name="cnic" class="form-control" placeholder="42101-1234567-1" required>
            </div>
            <div class="grid-cols-2" style="gap: 15px; margin-bottom: 25px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px;">Create Account</button>
        </form>

        <div class="auth-switch">
            Already have an account? <a href="login.php">Sign In</a>
        </div>
    </div>
</body>
</html>

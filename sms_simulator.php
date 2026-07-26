<?php
// sms_simulator.php - Simulated SMS Outbox Log Viewer
session_start();
require_once 'db.php';

// Allow access to logged in users to view simulated SMS confirmations
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userID = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

try {
    if ($userType === 'Admin') {
        // Admins can see all SMS outbox logs
        $stmt = $pdo->query("SELECT * FROM sms_logs ORDER BY Sent_Time DESC");
    } else {
        // Passengers and Employees only see logs associated with their phone number
        $phone = $_SESSION['phone_number'];
        $stmt = $pdo->prepare("SELECT * FROM sms_logs WHERE Phone_Number = ? ORDER BY Sent_Time DESC");
        $stmt->execute([$phone]);
    }
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Simulator Outbox - AMS Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Nav -->
    <header style="padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-glass); background: rgba(6, 9, 19, 0.8); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            <span style="font-family: var(--font-heading); font-weight: 700; font-size: 18px; letter-spacing: 0.05em; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">AMS SMS LOGS</span>
        </div>
        <div style="display: flex; gap: 20px; align-items: center;">
            <?php
            $dashboard = 'passenger_dashboard.php';
            if ($userType === 'Admin') $dashboard = 'admin_dashboard.php';
            elseif ($userType === 'Employee') $dashboard = 'employee_dashboard.php';
            ?>
            <a href="<?php echo $dashboard; ?>" class="btn btn-secondary" style="padding: 8px 16px;">Back to Dashboard</a>
        </div>
    </header>

    <main style="max-width: 800px; margin: 40px auto; padding: 0 20px;">
        <div class="glass-panel">
            <h2 style="margin-bottom: 10px; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">Simulated SMS Gateway</h2>
            <p style="color: var(--text-secondary); font-size: 14px; margin-bottom: 30px;">
                Optional Task 1 compliance log. Shows confirmation text messages dispatched over simulated cellular network to passengers following bookings.
            </p>

            <div style="display: flex; flex-direction: column; gap: 20px;">
                <?php if ($logs): ?>
                    <?php foreach ($logs as $log): ?>
                        <div style="padding: 20px; border-radius: 12px; border: 1px solid var(--border-glass); background: rgba(255, 255, 255, 0.02); display: flex; align-items: center; justify-content: space-between; gap: 20px;">
                            <div>
                                <span style="font-size: 11px; color: var(--text-secondary);"><?php echo date('M d, Y h:i:s A', strtotime($log['Sent_Time'])); ?></span>
                                <p style="font-size: 15px; font-weight: 600; margin-top: 5px; color: var(--text-primary);">To: <?php echo htmlspecialchars($log['Phone_Number']); ?></p>
                                <p style="font-size: 14px; color: #ddd; margin-top: 8px; font-family: monospace; background: rgba(0,0,0,0.2); padding: 8px 12px; border-radius: 6px;">
                                    <?php echo htmlspecialchars($log['Message']); ?>
                                </p>
                            </div>
                            <div>
                                <span class="badge badge-arrived" style="white-space: nowrap;">Delivered</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 0; color: var(--text-secondary);">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px; opacity: 0.5;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <p>No SMS logs exist in the database outbox.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>

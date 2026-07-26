<?php
// employee_dashboard.php - Employee Portal
session_start();
require_once 'db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Employee') {
    header("Location: login.php");
    exit;
}

$userID = $_SESSION['user_id'];
$empRole = $_SESSION['employee_role'];
$success = "";
$error = "";
$section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';

// Fetch Employee Profile & Salary
try {
    $profStmt = $pdo->prepare("SELECT * FROM users WHERE UserID = ?");
    $profStmt->execute([$userID]);
    $employee = $profStmt->fetch();
} catch (PDOException $e) {
    $error = "Error loading profile details.";
}

// Handle Task Completion
if (isset($_GET['complete_task'])) {
    $taskID = intval($_GET['complete_task']);
    try {
        $stmt = $pdo->prepare("UPDATE employee_tasks SET Status = 'Completed' WHERE TaskID = ? AND EmployeeID = ?");
        $stmt->execute([$taskID, $userID]);
        $success = "Task marked as completed successfully!";
        header("Location: employee_dashboard.php?section=tasks&success=" . urlencode($success));
        exit;
    } catch (PDOException $e) {
        $error = "Failed to update task: " . $e->getMessage();
    }
}

// Handle Ticket Selling (Ticketing Agent Only)
if (isset($_POST['sell_ticket']) && $empRole === 'Ticketing Agent') {
    $passengerEmail = trim($_POST['passenger_email']);
    $flightID = intval($_POST['flight_id']);
    $seatNo = trim($_POST['seat_no']);
    $cost = floatval($_POST['cost']);
    
    try {
        $pdo->beginTransaction();
        
        // 1. Find passenger ID by email
        $passStmt = $pdo->prepare("SELECT UserID, Phone_Number FROM users WHERE Email = ? AND UserType = 'Passenger'");
        $passStmt->execute([$passengerEmail]);
        $passenger = $passStmt->fetch();
        
        if (!$passenger) {
            throw new Exception("Passenger account with email \"$passengerEmail\" not found. Please ask them to register first.");
        }
        
        $pID = $passenger['UserID'];
        $pPhone = $passenger['Phone_Number'];
        
        // 2. Check if seat is already taken
        $checkStmt = $pdo->prepare("SELECT BookingID FROM bookings WHERE FlightID = ? AND Seat_No = ? AND Status = 'Confirmed'");
        $checkStmt->execute([$flightID, $seatNo]);
        if ($checkStmt->fetch()) {
            throw new Exception("Seat $seatNo is already reserved for this flight.");
        }
        
        // 3. Insert Booking
        $bookStmt = $pdo->prepare("INSERT INTO bookings (PassengerID, FlightID, Seat_No, Cost, Status) VALUES (?, ?, ?, ?, 'Confirmed')");
        $bookStmt->execute([$pID, $flightID, $seatNo, $cost]);
        $bookingID = $pdo->lastInsertId();
        
        // 4. Create baggage
        $bagStmt = $pdo->prepare("INSERT INTO baggage (PassengerID, FlightID, Status, Location) VALUES (?, ?, 'Checked In', 'Counter Checked In - Agent Sales')");
        $bagStmt->execute([$pID, $flightID]);
        
        // 5. Add revenue
        $revStmt = $pdo->prepare("INSERT INTO revenue (Transaction_Date, Amount, Source, Description) VALUES (CURDATE(), ?, 'Ticket Booking', ?)");
        $desc = "Counter Sale Booking #$bookingID by Agent #$userID (Passenger: $passengerEmail)";
        $revStmt->execute([$cost, $desc]);
        
        // 6. Send simulated confirmation SMS
        $smsMsg = "AMS Counter Ticket: Booking Confirmed! Ref: #$bookingID, Seat: $seatNo. Sold by Agent #$userID. Thank you for flying with us!";
        $smsStmt = $pdo->prepare("INSERT INTO sms_logs (Phone_Number, Message) VALUES (?, ?)");
        $smsStmt->execute([$pPhone, $smsMsg]);
        
        // 7. Add notification for Passenger
        $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
        $notifStmt->execute([$pID, "A booking has been processed on your behalf by counter staff. Seat: $seatNo. Baggage tag generated."]);
        
        $pdo->commit();
        $success = "Ticket sold and booked successfully! Simulated Passenger SMS dispatched.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Handle Customer Support Responses (Customer Support Only)
if (isset($_POST['reply_feedback']) && $empRole === 'Customer Support') {
    $fbID = intval($_POST['feedback_id']);
    $reply = trim($_POST['response']);
    
    try {
        $stmt = $pdo->prepare("UPDATE feedback SET Response = ?, Status = 'Resolved' WHERE FeedbackID = ?");
        $stmt->execute([$reply, $fbID]);
        
        // Notify passenger
        $getPassenger = $pdo->prepare("SELECT PassengerID FROM feedback WHERE FeedbackID = ?");
        $getPassenger->execute([$fbID]);
        $pID = $getPassenger->fetchColumn();
        
        if ($pID) {
            $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
            $notifStmt->execute([$pID, "Customer Support resolved your query: \"$reply\""]);
        }
        
        $success = "Customer support case resolved and reply dispatched.";
    } catch (PDOException $e) {
        $error = "Failed to resolve support case: " . $e->getMessage();
    }
}

// Get user notifications count
$unread_notifs = 0;
try {
    $notif_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE UserID = ? AND Is_Read = 0");
    $notif_count_stmt->execute([$userID]);
    $unread_notifs = $notif_count_stmt->fetchColumn();
} catch (PDOException $e) {}

// Mark notifications read
if ($section === 'notifications') {
    try {
        $markStmt = $pdo->prepare("UPDATE notifications SET Is_Read = 1 WHERE UserID = ?");
        $markStmt->execute([$userID]);
        $unread_notifs = 0;
    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Portal - AMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="sidebar-logo">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    <span>AMS staff</span>
                </div>
                <ul class="nav-links">
                    <li class="<?php echo $section === 'dashboard' ? 'active' : ''; ?>">
                        <a href="employee_dashboard.php?section=dashboard">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Dashboard & Profile
                        </a>
                    </li>
                    <li class="<?php echo $section === 'tasks' ? 'active' : ''; ?>">
                        <a href="employee_dashboard.php?section=tasks">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            To-Do Tasks
                        </a>
                    </li>
                    
                    <!-- Dynamic Role-Based Sidebar Options -->
                    <?php if ($empRole === 'Crew'): ?>
                        <li class="<?php echo $section === 'schedule' ? 'active' : ''; ?>">
                            <a href="employee_dashboard.php?section=schedule">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                                Flight Schedules
                            </a>
                        </li>
                    <?php elseif ($empRole === 'Customer Support'): ?>
                        <li class="<?php echo $section === 'support' ? 'active' : ''; ?>">
                            <a href="employee_dashboard.php?section=support">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                Support Console
                            </a>
                        </li>
                    <?php elseif ($empRole === 'Ticketing Agent'): ?>
                        <li class="<?php echo $section === 'ticketing' ? 'active' : ''; ?>">
                            <a href="employee_dashboard.php?section=ticketing">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8l-4 4h8z"/></svg>
                                Ticket Sales
                            </a>
                        </li>
                    <?php endif; ?>

                    <li class="<?php echo $section === 'notifications' ? 'active' : ''; ?>">
                        <a href="employee_dashboard.php?section=notifications" class="<?php echo $unread_notifs > 0 ? 'notification-dot' : ''; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            Notifications (<?php echo $unread_notifs; ?>)
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="user-info-bar">
                <div>Position: <strong><?php echo $empRole; ?></strong></div>
                <div>ID: <?php echo htmlspecialchars($employee['Email']); ?></div>
                <a href="logout.php" class="btn btn-secondary" style="margin-top: 10px; width: 100%; text-align: center; justify-content: center;">Sign Out</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <?php 
            if (isset($_GET['success'])) $success = htmlspecialchars($_GET['success']);
            if (isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);
            ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- SECTION: DASHBOARD / PROFILE -->
            <?php if ($section === 'dashboard'): ?>
                <div style="margin-bottom: 30px;">
                    <h2>Welcome to the staff Hub, <?php echo htmlspecialchars(explode('@', $employee['Email'])[0]); ?></h2>
                    <p style="color: var(--text-secondary);">Manage tasks and view contract operation details.</p>
                </div>

                <div class="grid-cols-2" style="margin-bottom: 40px;">
                    <!-- Profile Card -->
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 15px;">Operational Profile</h3>
                        <div style="display:flex; flex-direction:column; gap:12px; font-size: 14px;">
                            <div>
                                <span style="color:var(--text-secondary);">CNIC Number:</span>
                                <p style="font-weight:600; margin-top:2px;"><?php echo htmlspecialchars($employee['CNIC']); ?></p>
                            </div>
                            <div>
                                <span style="color:var(--text-secondary);">Mobile Number:</span>
                                <p style="font-weight:600; margin-top:2px;"><?php echo htmlspecialchars($employee['Phone_Number']); ?></p>
                            </div>
                            <div>
                                <span style="color:var(--text-secondary);">Work Role / Status:</span>
                                <p style="font-weight:600; margin-top:2px; color:#00f2fe;"><?php echo $empRole; ?> (Full-Time)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Salary Card -->
                    <div class="glass-panel" style="display:flex; flex-direction:column; justify-content:space-between; position:relative; overflow:hidden;">
                        <div style="position:absolute; right: -20px; top: -20px; opacity: 0.05;">
                            <svg width="150" height="150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <div>
                            <h3 style="margin-bottom: 15px;">Salary Account</h3>
                            <div class="metric-value" style="color:#43e97b; font-size: 36px; margin-top: 10px;">
                                $<?php echo number_format($employee['Salary'], 2); ?>
                            </div>
                            <span style="font-size:12px; color:var(--text-secondary); display:block; margin-top:4px;">Direct Deposit Monthly Base Salary</span>
                        </div>
                        <div style="margin-top: 20px; border-top: 1px solid var(--border-glass); padding-top:15px; font-size: 13px; color:var(--text-secondary);">
                            Account status: <span style="color:#43e97b; font-weight:600;">Active / Paid Monthly</span>
                        </div>
                    </div>
                </div>

            <!-- SECTION: TO-DO TASKS -->
            <?php elseif ($section === 'tasks'): ?>
                <div class="glass-panel">
                    <h3 style="margin-bottom: 20px;">My Assigned Tasks</h3>
                    <div class="table-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Task ID</th>
                                    <th>Task Details</th>
                                    <th>Date Assigned</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $tskStmt = $pdo->prepare("SELECT * FROM employee_tasks WHERE EmployeeID = ? ORDER BY Assigned_Date DESC");
                                $tskStmt->execute([$userID]);
                                $tasks = $tskStmt->fetchAll();
                                if ($tasks):
                                    foreach ($tasks as $t): ?>
                                        <tr>
                                            <td><strong>#<?php echo $t['TaskID']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($t['Task_Description']); ?></td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($t['Assigned_Date'])); ?></td>
                                            <td>
                                                <?php
                                                $st = ($t['Status'] === 'Completed') ? 'badge-completed' : 'badge-pending';
                                                echo "<span class='badge {$st}'>{$t['Status']}</span>";
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($t['Status'] === 'Pending'): ?>
                                                    <a href="employee_dashboard.php?complete_task=<?php echo $t['TaskID']; ?>" class="btn btn-success btn-sm" style="padding: 6px 12px; font-size: 11px;">Complete</a>
                                                <?php else: ?>
                                                    <span style="color:var(--text-secondary); font-size:12px;">No Actions</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach;
                                else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center; color:var(--text-secondary);">No tasks assigned to you. Enjoy your day!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- SECTION: FLIGHT SCHEDULES (CREW ONLY) -->
            <?php elseif ($section === 'schedule' && $empRole === 'Crew'): ?>
                <div class="glass-panel">
                    <h3 style="margin-bottom: 10px;">Crew Assigned Flights & Aircraft</h3>
                    <p style="color:var(--text-secondary); font-size:14px; margin-bottom: 20px;">Review the routes, aircraft models, and departure information for your roster.</p>
                    
                    <div class="table-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Flight ID</th>
                                    <th>Route</th>
                                    <th>Departure & Arrival Times</th>
                                    <th>Aircraft Model</th>
                                    <th>Operation Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fetch flights scheduled that use aircraft this crew member is linked to (via contact details or generic)
                                // For crew dashboard, let's display all active scheduled flights so they are fully updated on flight status.
                                $flightsStmt = $pdo->query("
                                    SELECT f.*, a.Model 
                                    FROM flights f 
                                    JOIN aircraft a ON f.AircraftID = a.AircraftID 
                                    ORDER BY f.Departure_Time ASC
                                ");
                                $flights = $flightsStmt->fetchAll();
                                foreach ($flights as $f): ?>
                                    <tr>
                                        <td><strong>#<?php echo $f['FlightID']; ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($f['Departure']); ?></strong> &rarr;
                                            <div><?php echo htmlspecialchars($f['Destination']); ?></div>
                                        </td>
                                        <td>
                                            Dep: <?php echo date('M d, h:i A', strtotime($f['Departure_Time'])); ?><br>
                                            Arr: <?php echo date('M d, h:i A', strtotime($f['Arrival_Time'])); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($f['Model']); ?></td>
                                        <td>
                                            <?php
                                            $st = strtolower($f['Status']);
                                            echo "<span class='badge badge-{$st}'>{$f['Status']}</span>";
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- SECTION: SUPPORT CONSOLE (CUSTOMER SUPPORT ONLY) -->
            <?php elseif ($section === 'support' && $empRole === 'Customer Support'): ?>
                <div class="glass-panel">
                    <h3 style="margin-bottom: 20px;">Customer Service Enquiries</h3>
                    <div style="display:flex; flex-direction:column; gap:20px;">
                        <?php
                        $fbList = $pdo->query("SELECT f.*, u.Email FROM feedback f JOIN users u ON f.PassengerID = u.UserID ORDER BY f.Created_At DESC");
                        $feedbacks = $fbList->fetchAll();
                        if ($feedbacks):
                            foreach ($feedbacks as $fb): ?>
                                <div style="border: 1px solid var(--border-glass); border-radius:12px; padding:20px; background: rgba(255,255,255,0.02);">
                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                                        <div>
                                            <strong style="font-size:15px;"><?php echo htmlspecialchars($fb['Email']); ?></strong>
                                            <div style="font-size:12px; color:var(--text-secondary); margin-top:2px;">Submitted: <?php echo date('M d, Y h:i A', strtotime($fb['Created_At'])); ?></div>
                                        </div>
                                        <div>
                                            <?php
                                            $st = ($fb['Status'] === 'Resolved') ? 'badge-arrived' : 'badge-pending';
                                            echo "<span class='badge {$st}'>{$fb['Status']}</span>";
                                            ?>
                                        </div>
                                    </div>
                                    <p style="font-size:14px; margin-bottom: 15px; color:#ddd;"><?php echo htmlspecialchars($fb['Message']); ?></p>
                                    
                                    <?php if ($fb['Status'] === 'Pending'): ?>
                                        <form method="POST" action="employee_dashboard.php?section=support" style="display:flex; gap:10px; border-top:1px solid rgba(255,255,255,0.05); padding-top:15px;">
                                            <input type="hidden" name="feedback_id" value="<?php echo $fb['FeedbackID']; ?>">
                                            <input type="text" name="response" class="form-control" placeholder="Write reply to Passenger query..." style="flex-grow:1;" required>
                                            <button type="submit" name="reply_feedback" class="btn btn-primary">Submit Reply</button>
                                        </form>
                                    <?php else: ?>
                                        <div style="margin-top: 15px; padding-top:15px; border-top: 1px solid rgba(255,255,255,0.05); font-size:13px; color:#00f2fe;">
                                            <strong>Response:</strong> <?php echo htmlspecialchars($fb['Response']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach;
                        else: ?>
                            <p style="color:var(--text-secondary); text-align:center; padding: 40px 0;">No feedbacks currently registered.</p>
                        <?php endif; ?>
                    </div>
                </div>

            <!-- SECTION: TICKET SALES (TICKETING AGENT ONLY) -->
            <?php elseif ($section === 'ticketing' && $empRole === 'Ticketing Agent'): ?>
                <div class="grid-cols-3">
                    <!-- Ticket Sale Form -->
                    <div class="glass-panel" style="grid-column: span 1;">
                        <h3 style="margin-bottom: 20px;">Sell Airport Ticket</h3>
                        <form method="POST" action="employee_dashboard.php?section=ticketing">
                            <div class="form-group">
                                <label class="form-label">Passenger Registered Email</label>
                                <input type="email" name="passenger_email" class="form-control" placeholder="passenger@example.com" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Select Flight</label>
                                <select id="ticketFlight" name="flight_id" class="form-control" onchange="calculateAgentCost()" required>
                                    <option value="" disabled selected>Select active route...</option>
                                    <?php
                                    $fts = $pdo->query("SELECT FlightID, Departure, Destination FROM flights WHERE Status = 'Scheduled'");
                                    while ($f = $fts->fetch()) {
                                        echo "<option value='{$f['FlightID']}'>#{$f['FlightID']}: {$f['Departure']} to {$f['Destination']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Assigned Seat (e.g. 05A, 19B)</label>
                                <input type="text" name="seat_no" class="form-control" placeholder="05A" required>
                            </div>

                            <div class="form-group" style="margin-bottom: 25px;">
                                <label class="form-label">Ticket Fare ($)</label>
                                <input type="text" id="ticketCost" name="cost" class="form-control" value="850.00" readonly>
                            </div>

                            <button type="submit" name="sell_ticket" class="btn btn-primary" style="width:100%;">Process Booking</button>
                        </form>
                    </div>

                    <script>
                        function calculateAgentCost() {
                            var select = document.getElementById('ticketFlight');
                            var flightID = select.value;
                            if (flightID) {
                                var calculated = 650 + (parseInt(flightID) * 75);
                                document.getElementById('ticketCost').value = calculated.toFixed(2);
                            }
                        }
                    </script>

                    <!-- Recent Bookings Table -->
                    <div class="glass-panel" style="grid-column: span 2;">
                        <h3 style="margin-bottom: 20px;">Counter Booking Log</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Passenger</th>
                                        <th>Route</th>
                                        <th>Seat</th>
                                        <th>Amount</th>
                                        <th>Baggage Location</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $bLog = $pdo->query("
                                        SELECT b.*, u.Email, f.Departure, f.Destination, bg.Location 
                                        FROM bookings b
                                        JOIN users u ON b.PassengerID = u.UserID
                                        JOIN flights f ON b.FlightID = f.FlightID
                                        LEFT JOIN baggage bg ON b.FlightID = bg.FlightID AND b.PassengerID = bg.PassengerID
                                        ORDER BY b.Booking_Date DESC LIMIT 5
                                    ");
                                    $bookings = $bLog->fetchAll();
                                    foreach ($bookings as $b): ?>
                                        <tr>
                                            <td>#<?php echo $b['BookingID']; ?></td>
                                            <td><?php echo htmlspecialchars($b['Email']); ?></td>
                                            <td><?php echo htmlspecialchars($b['Departure']); ?> &rarr; <?php echo htmlspecialchars($b['Destination']); ?></td>
                                            <td><?php echo htmlspecialchars($b['Seat_No']); ?></td>
                                            <td>$<?php echo number_format($b['Cost'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($b['Location']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <!-- SECTION: NOTIFICATIONS -->
            <?php elseif ($section === 'notifications'): ?>
                <div class="glass-panel" style="max-width: 700px; margin: 0 auto;">
                    <h3 style="margin-bottom: 20px;">Duty Alerts & System Notifications</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php
                        $notStmt = $pdo->prepare("SELECT * FROM notifications WHERE UserID = ? ORDER BY Created_At DESC");
                        $notStmt->execute([$userID]);
                        $notifs = $notStmt->fetchAll();
                        if ($notifs):
                            foreach ($notifs as $n): ?>
                                <div style="padding: 15px; border-radius:10px; border: 1px solid var(--border-glass); background: rgba(255,255,255,0.02); display: flex; align-items: flex-start; gap: 15px;">
                                    <div style="margin-top: 3px;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                    </div>
                                    <div style="flex-grow: 1;">
                                        <p style="font-size: 14px; color: var(--text-primary);"><?php echo htmlspecialchars($n['Message']); ?></p>
                                        <span style="font-size:11px; color:var(--text-secondary); margin-top:5px; display:inline-block;"><?php echo date('M d, Y h:i A', strtotime($n['Created_At'])); ?></span>
                                    </div>
                                </div>
                            <?php endforeach;
                        else: ?>
                            <p style="color:var(--text-secondary); text-align:center; padding: 40px 0;">No operations notifications logged.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

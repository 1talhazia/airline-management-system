<?php
// passenger_dashboard.php - Passenger Portal
session_start();
require_once 'db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Passenger') {
    header("Location: login.php");
    exit;
}

$userID = $_SESSION['user_id'];
$success = "";
$error = "";
$section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';

// Handle Profile Update
if (isset($_POST['update_profile'])) {
    $phone = trim($_POST['phone_number']);
    $cnic = trim($_POST['cnic']);
    $password = trim($_POST['password']);
    
    try {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET Phone_Number = ?, CNIC = ?, Password = ? WHERE UserID = ?");
            $stmt->execute([$phone, $cnic, $hashed, $userID]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET Phone_Number = ?, CNIC = ? WHERE UserID = ?");
            $stmt->execute([$phone, $cnic, $userID]);
        }
        $_SESSION['phone_number'] = $phone;
        $_SESSION['cnic'] = $cnic;
        $success = "Profile updated successfully!";
    } catch (PDOException $e) {
        $error = "Error updating profile: " . $e->getMessage();
    }
}

// Handle Seat Booking
if (isset($_POST['book_flight'])) {
    $flightID = intval($_POST['flight_id']);
    $seatNo = trim($_POST['seat_no']);
    $cost = floatval($_POST['cost']);
    
    try {
        // Start transaction
        $pdo->beginTransaction();
        
        // 1. Double check if seat is already booked for this flight
        $checkStmt = $pdo->prepare("SELECT BookingID FROM bookings WHERE FlightID = ? AND Seat_No = ? AND Status = 'Confirmed'");
        $checkStmt->execute([$flightID, $seatNo]);
        if ($checkStmt->fetch()) {
            throw new Exception("Seat $seatNo is already booked for this flight.");
        }
        
        // 2. Insert booking
        $bookStmt = $pdo->prepare("INSERT INTO bookings (PassengerID, FlightID, Seat_No, Cost, Status) VALUES (?, ?, ?, ?, 'Confirmed')");
        $bookStmt->execute([$userID, $flightID, $seatNo, $cost]);
        $bookingID = $pdo->lastInsertId();
        
        // 3. Automatically add baggage record
        $bagStmt = $pdo->prepare("INSERT INTO baggage (PassengerID, FlightID, Status, Location) VALUES (?, ?, 'Checked In', 'Departure Airport Baggage Desk')");
        $bagStmt->execute([$userID, $flightID]);
        
        // 4. Record revenue transaction
        $revStmt = $pdo->prepare("INSERT INTO revenue (Transaction_Date, Amount, Source, Description) VALUES (CURDATE(), ?, 'Ticket Booking', ?)");
        $desc = "Booking ID #$bookingID (Passenger ID #$userID, Flight ID #$flightID, Seat $seatNo)";
        $revStmt->execute([$cost, $desc]);
        
        // 5. Send Simulated SMS Confirmation (Optional Task 1)
        $smsMsg = "AMS Alert: Booking Confirmed! Ref: #$bookingID, Seat: $seatNo, Cost: $$cost. Thank you for choosing AMS!";
        $smsStmt = $pdo->prepare("INSERT INTO sms_logs (Phone_Number, Message) VALUES (?, ?)");
        $smsStmt->execute([$_SESSION['phone_number'], $smsMsg]);
        
        // 6. Send System Notification
        $notifMsg = "Your booking for Flight ID #$flightID is confirmed. Seat assigned: $seatNo. Baggage tag generated.";
        $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
        $notifStmt->execute([$userID, $notifMsg]);
        
        $pdo->commit();
        $success = "Flight booked successfully! Simulated SMS confirmation sent.";
        header("Location: passenger_dashboard.php?section=reservations&success=" . urlencode($success));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Booking failed: " . $e->getMessage();
    }
}

// Handle Service Request
if (isset($_POST['request_service'])) {
    $flightID = intval($_POST['flight_id']);
    $sType = trim($_POST['service_type']);
    $sDetails = trim($_POST['service_details']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO passenger_services (PassengerID, FlightID, Service_Type, Service_Details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userID, $flightID, $sType, $sDetails]);
        $success = "Passenger service request submitted successfully.";
    } catch (PDOException $e) {
        $error = "Failed to submit request: " . $e->getMessage();
    }
}

// Handle Feedback Submission
if (isset($_POST['submit_feedback'])) {
    $msg = trim($_POST['message']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO feedback (PassengerID, Message, Status) VALUES (?, ?, 'Pending')");
        $stmt->execute([$userID, $msg]);
        $success = "Feedback submitted successfully! Customer support will review it.";
    } catch (PDOException $e) {
        $error = "Failed to submit feedback: " . $e->getMessage();
    }
}

// Get user notifications count
$unread_notifs = 0;
try {
    $notif_count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE UserID = ? AND Is_Read = 0");
    $notif_count_stmt->execute([$userID]);
    $unread_notifs = $notif_count_stmt->fetchColumn();
} catch (PDOException $e) {
    // Ignore
}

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
    <title>Passenger Dashboard - AMS Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="sidebar-logo">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    <span>AMS Passenger</span>
                </div>
                <ul class="nav-links">
                    <li class="<?php echo $section === 'dashboard' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=dashboard">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Dashboard
                        </a>
                    </li>
                    <li class="<?php echo $section === 'profile' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=profile">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            Check Profile
                        </a>
                    </li>
                    <li class="<?php echo $section === 'book' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=book">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8l-4 4h8z"/></svg>
                            Book Seat
                        </a>
                    </li>
                    <li class="<?php echo $section === 'reservations' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=reservations">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            Previous Reservations
                        </a>
                    </li>
                    <li class="<?php echo $section === 'feedback' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=feedback">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Feedback
                        </a>
                    </li>
                    <li class="<?php echo $section === 'notifications' ? 'active' : ''; ?>">
                        <a href="passenger_dashboard.php?section=notifications" class="<?php echo $unread_notifs > 0 ? 'notification-dot' : ''; ?>">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            Notifications (<?php echo $unread_notifs; ?>)
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="user-info-bar">
                <div>Logged in as:</div>
                <strong><?php echo htmlspecialchars($_SESSION['email']); ?></strong>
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

            <!-- SECTION: DASHBOARD -->
            <?php if ($section === 'dashboard'): ?>
                <div style="margin-bottom: 30px;">
                    <h2>Welcome back, Passenger</h2>
                    <p style="color: var(--text-secondary);">Manage your bookings, track flights and request terminal operations.</p>
                </div>

                <div class="grid-cols-3" style="margin-bottom: 40px;">
                    <?php
                    // Get dashboard counts
                    $bookings_count = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE PassengerID = ?");
                    $bookings_count->execute([$userID]);
                    $cnt_bookings = $bookings_count->fetchColumn();

                    $baggage_count = $pdo->prepare("SELECT COUNT(*) FROM baggage WHERE PassengerID = ?");
                    $baggage_count->execute([$userID]);
                    $cnt_baggage = $baggage_count->fetchColumn();

                    $feedback_count = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE PassengerID = ?");
                    $feedback_count->execute([$userID]);
                    $cnt_feedback = $feedback_count->fetchColumn();
                    ?>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Reservations</div>
                            <div class="metric-value"><?php echo $cnt_bookings; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Tracked Baggage</div>
                            <div class="metric-value"><?php echo $cnt_baggage; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    </div>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Feedback Sent</div>
                            <div class="metric-value"><?php echo $cnt_feedback; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                </div>

                <div class="grid-cols-2">
                    <!-- Quick Flight Track -->
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 15px;">Track Flight Status</h3>
                        <form method="GET" action="passenger_dashboard.php">
                            <input type="hidden" name="section" value="dashboard">
                            <div class="form-group">
                                <label class="form-label">Flight ID</label>
                                <input type="number" name="track_id" class="form-control" placeholder="e.g. 1" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Locate Flight</button>
                        </form>
                        
                        <?php if (isset($_GET['track_id'])): ?>
                            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-glass);">
                                <?php
                                $trackID = intval($_GET['track_id']);
                                $tStmt = $pdo->prepare("SELECT * FROM flights WHERE FlightID = ?");
                                $tStmt->execute([$trackID]);
                                $flight = $tStmt->fetch();
                                if ($flight): ?>
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <div>
                                            <strong><?php echo $flight['Departure']; ?> &rarr; <?php echo $flight['Destination']; ?></strong>
                                            <div style="font-size:12px; color:var(--text-secondary); margin-top:4px;">
                                                Departs: <?php echo date('M d, Y h:i A', strtotime($flight['Departure_Time'])); ?>
                                            </div>
                                        </div>
                                        <div>
                                            <?php 
                                            $st = strtolower($flight['Status']);
                                            echo "<span class='badge badge-{$st}'>{$flight['Status']}</span>";
                                            ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <p style="color:var(--text-secondary); font-size:14px;">No flight found with ID #<?php echo $trackID; ?>.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SMS Simulated Logs (Task 1 confirmation) -->
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 15px;">Recent SMS Confirmations</h3>
                        <p style="font-size:12px; color:var(--text-secondary); margin-bottom:15px;">Simulated messages sent to: <strong><?php echo htmlspecialchars($_SESSION['phone_number']); ?></strong></p>
                        <div style="max-height: 180px; overflow-y: auto;">
                            <?php
                            $smsStmt = $pdo->prepare("SELECT * FROM sms_logs WHERE Phone_Number = ? ORDER BY Sent_Time DESC LIMIT 3");
                            $smsStmt->execute([$_SESSION['phone_number']]);
                            $logs = $smsStmt->fetchAll();
                            if ($logs):
                                foreach ($logs as $log): ?>
                                    <div class="sms-log-box">
                                        <div style="font-size: 11px; color: var(--text-secondary);"><?php echo date('M d, h:i A', strtotime($log['Sent_Time'])); ?></div>
                                        <p style="font-size: 13px; margin-top: 2px; color: var(--text-primary);"><?php echo htmlspecialchars($log['Message']); ?></p>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <p style="color:var(--text-secondary); font-size:13px;">No SMS logs found for this number.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <!-- SECTION: CHECK PROFILE -->
            <?php elseif ($section === 'profile'): ?>
                <div class="glass-panel profile-card">
                    <h3 style="margin-bottom: 20px;">Profile Information</h3>
                    <form method="POST" action="passenger_dashboard.php?section=profile">
                        <div class="form-group">
                            <label class="form-label">Email Address (Cannot change)</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($_SESSION['email']); ?>" disabled>
                        </div>
                        <div class="form-group">
                            <label class="form-label">CNIC / ID Number</label>
                            <input type="text" name="cnic" class="form-control" value="<?php echo htmlspecialchars($_SESSION['cnic']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($_SESSION['phone_number']); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 25px;">
                            <label class="form-label">Update Password (Leave blank to keep current)</label>
                            <input type="password" name="password" class="form-control" placeholder="••••••••">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary" style="width: 100%;">Save Changes</button>
                    </form>
                </div>

            <!-- SECTION: BOOK SEAT -->
            <?php elseif ($section === 'book'): ?>
                <div class="glass-panel" style="margin-bottom: 30px;">
                    <h3 style="margin-bottom: 10px;">Book a Flight</h3>
                    <p style="color:var(--text-secondary); font-size:14px; margin-bottom: 20px;">Select a scheduled flight, enter a seat number, and book your ticket.</p>
                    
                    <div class="table-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Flight ID</th>
                                    <th>Departure</th>
                                    <th>Destination</th>
                                    <th>Departure Time</th>
                                    <th>Aircraft</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $flightsStmt = $pdo->query("SELECT f.*, a.Model FROM flights f JOIN aircraft a ON f.AircraftID = a.AircraftID WHERE f.Status = 'Scheduled'");
                                $flights = $flightsStmt->fetchAll();
                                if ($flights):
                                    foreach ($flights as $f): ?>
                                        <tr>
                                            <td><strong>#<?php echo $f['FlightID']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($f['Departure']); ?></td>
                                            <td><?php echo htmlspecialchars($f['Destination']); ?></td>
                                            <td><?php echo date('M d, Y h:i A', strtotime($f['Departure_Time'])); ?></td>
                                            <td><?php echo htmlspecialchars($f['Model']); ?></td>
                                            <td><span class="badge badge-scheduled"><?php echo $f['Status']; ?></span></td>
                                            <td>
                                                <button class="btn btn-primary btn-sm" onclick="openBookingModal(<?php echo $f['FlightID']; ?>, '<?php echo htmlspecialchars($f['Departure']); ?>', '<?php echo htmlspecialchars($f['Destination']); ?>')" style="padding: 6px 12px; font-size: 12px;">Book</button>
                                            </td>
                                        </tr>
                                    <?php endforeach;
                                else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-secondary);">No scheduled flights available.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Booking Modal (Simulated in page) -->
                <div id="bookingModal" class="glass-panel" style="display:none; max-width: 500px; margin: 0 auto; position: relative;">
                    <h3 style="margin-bottom: 15px;">Confirm Your Reservation</h3>
                    <div style="margin-bottom: 15px; font-size:14px; color: var(--text-secondary);">
                        Flight: <strong id="modalFlightRoute" style="color:var(--text-primary);"></strong> (ID: #<span id="modalFlightIDText"></span>)
                    </div>
                    <form method="POST" action="passenger_dashboard.php?section=book">
                        <input type="hidden" id="modalFlightID" name="flight_id">
                        <div class="form-group">
                            <label class="form-label">Preferred Seat (e.g. 12A, 14F)</label>
                            <input type="text" name="seat_no" class="form-control" placeholder="12A" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ticket Fare ($)</label>
                            <input type="text" id="modalCost" name="cost" class="form-control" value="850.00" readonly>
                        </div>
                        <div style="display:flex; gap:10px; margin-top:20px;">
                            <button type="submit" name="book_flight" class="btn btn-primary" style="flex-grow:1;">Confirm Booking</button>
                            <button type="button" class="btn btn-secondary" onclick="closeBookingModal()">Cancel</button>
                        </div>
                    </form>
                </div>

                <script>
                    function openBookingModal(id, dep, dest) {
                        document.getElementById('bookingModal').style.display = 'block';
                        document.getElementById('modalFlightID').value = id;
                        document.getElementById('modalFlightIDText').innerText = id;
                        document.getElementById('modalFlightRoute').innerText = dep + ' to ' + dest;
                        
                        // Dynamic cost calculation based on flight id
                        var baseCost = 650 + (id * 75);
                        document.getElementById('modalCost').value = baseCost.toFixed(2);
                        
                        // Scroll down to modal
                        document.getElementById('bookingModal').scrollIntoView({ behavior: 'smooth' });
                    }
                    function closeBookingModal() {
                        document.getElementById('bookingModal').style.display = 'none';
                    }
                </script>

            <!-- SECTION: PREVIOUS RESERVATIONS -->
            <?php elseif ($section === 'reservations'): ?>
                <div class="glass-panel" style="margin-bottom: 40px;">
                    <h3 style="margin-bottom: 20px;">My Reservations</h3>
                    <div class="table-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Flight</th>
                                    <th>Date</th>
                                    <th>Seat</th>
                                    <th>Cost</th>
                                    <th>Baggage Location / Status</th>
                                    <th>Status</th>
                                    <th>Request Service</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $reservationsStmt = $pdo->prepare("
                                    SELECT b.*, f.Departure, f.Destination, f.Departure_Time, 
                                           bg.Location AS BagLocation, bg.Status AS BagStatus
                                    FROM bookings b
                                    JOIN flights f ON b.FlightID = f.FlightID
                                    LEFT JOIN baggage bg ON b.FlightID = bg.FlightID AND b.PassengerID = bg.PassengerID
                                    WHERE b.PassengerID = ?
                                    ORDER BY b.Booking_Date DESC
                                ");
                                $reservationsStmt->execute([$userID]);
                                $reservations = $reservationsStmt->fetchAll();
                                if ($reservations):
                                    foreach ($reservations as $r): ?>
                                        <tr>
                                            <td><strong>#<?php echo $r['BookingID']; ?></strong></td>
                                            <td>
                                                <div><?php echo htmlspecialchars($r['Departure']); ?> &rarr;</div>
                                                <div style="font-size:12px; color:var(--text-secondary);"><?php echo htmlspecialchars($r['Destination']); ?></div>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($r['Departure_Time'])); ?></td>
                                            <td><?php echo htmlspecialchars($r['Seat_No']); ?></td>
                                            <td>$<?php echo number_format($r['Cost'], 2); ?></td>
                                            <td>
                                                <?php if ($r['BagStatus']): ?>
                                                    <span style="font-size:13px; font-weight: 500;"><?php echo htmlspecialchars($r['BagLocation']); ?></span>
                                                    <div style="font-size:11px; color:var(--text-secondary); margin-top:2px;">Status: <?php echo $r['BagStatus']; ?></div>
                                                <?php else: ?>
                                                    <span style="color:var(--text-secondary);">No Baggage Logged</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php 
                                                $st = strtolower($r['Status']);
                                                $badgeType = ($st === 'confirmed') ? 'arrived' : 'cancelled';
                                                echo "<span class='badge badge-{$badgeType}'>{$r['Status']}</span>";
                                                ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-secondary btn-sm" onclick="openServiceModal(<?php echo $r['FlightID']; ?>, '<?php echo htmlspecialchars($r['Departure']); ?> to <?php echo htmlspecialchars($r['Destination']); ?>')" style="padding: 6px 10px; font-size: 11px;">Request</button>
                                            </td>
                                        </tr>
                                    <?php endforeach;
                                else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-secondary);">You have no reservations yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Service Request Modal (Simulated in page) -->
                <div id="serviceModal" class="glass-panel" style="display:none; max-width: 500px; margin: 0 auto;">
                    <h3 style="margin-bottom: 15px;">Passenger Service Request</h3>
                    <div style="margin-bottom: 15px; font-size:14px; color: var(--text-secondary);">
                        Flight: <strong id="serviceFlightRoute" style="color:var(--text-primary);"></strong>
                    </div>
                    <form method="POST" action="passenger_dashboard.php?section=reservations">
                        <input type="hidden" id="serviceFlightID" name="flight_id">
                        <div class="form-group">
                            <label class="form-label">Service Type</label>
                            <select name="service_type" class="form-control" required>
                                <option value="Meal Request">Meal Request (e.g. Vegetarian, Halal)</option>
                                <option value="Special Assistance">Special Assistance (e.g. Wheelchair)</option>
                                <option value="In-flight Upgrade">In-flight Upgrade (Extra Legroom)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service Details / Description</label>
                            <textarea name="service_details" class="form-control" rows="3" placeholder="Provide specific instructions..." required></textarea>
                        </div>
                        <div style="display:flex; gap:10px; margin-top:20px;">
                            <button type="submit" name="request_service" class="btn btn-primary" style="flex-grow:1;">Submit Request</button>
                            <button type="button" class="btn btn-secondary" onclick="closeServiceModal()">Cancel</button>
                        </div>
                    </form>
                </div>

                <script>
                    function openServiceModal(id, route) {
                        document.getElementById('serviceModal').style.display = 'block';
                        document.getElementById('serviceFlightID').value = id;
                        document.getElementById('serviceFlightRoute').innerText = route;
                        document.getElementById('serviceModal').scrollIntoView({ behavior: 'smooth' });
                    }
                    function closeServiceModal() {
                        document.getElementById('serviceModal').style.display = 'none';
                    }
                </script>

            <!-- SECTION: FEEDBACK -->
            <?php elseif ($section === 'feedback'): ?>
                <div class="grid-cols-2">
                    <!-- Send Feedback Form -->
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 20px;">Submit Passenger Feedback</h3>
                        <form method="POST" action="passenger_dashboard.php?section=feedback">
                            <div class="form-group">
                                <label class="form-label">Your Message</label>
                                <textarea name="message" class="form-control" rows="5" placeholder="Share your experience or submit a complaint regarding our operations..." required></textarea>
                            </div>
                            <button type="submit" name="submit_feedback" class="btn btn-primary" style="width: 100%;">Submit Feedback</button>
                        </form>
                    </div>

                    <!-- Previous Feedbacks -->
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 20px;">Feedback History</h3>
                        <div style="max-height: 350px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px;">
                            <?php
                            $fbStmt = $pdo->prepare("SELECT * FROM feedback WHERE PassengerID = ? ORDER BY Created_At DESC");
                            $fbStmt->execute([$userID]);
                            $feedbacks = $fbStmt->fetchAll();
                            if ($feedbacks):
                                foreach ($feedbacks as $fb): ?>
                                    <div style="border: 1px solid var(--border-glass); border-radius: 10px; padding: 15px; background: rgba(255, 255, 255, 0.02);">
                                        <div style="display:flex; justify-content:space-between; font-size:12px; margin-bottom:8px;">
                                            <span style="color:var(--text-secondary);"><?php echo date('M d, Y h:i A', strtotime($fb['Created_At'])); ?></span>
                                            <?php 
                                            $badgeClass = ($fb['Status'] === 'Resolved') ? 'badge-arrived' : 'badge-pending';
                                            echo "<span class='badge {$badgeClass}'>{$fb['Status']}</span>";
                                            ?>
                                        </div>
                                        <p style="font-size:14px;"><?php echo htmlspecialchars($fb['Message']); ?></p>
                                        <?php if ($fb['Response']): ?>
                                            <div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.05); font-size: 13px; color: #00f2fe;">
                                                <strong>Response:</strong> <?php echo htmlspecialchars($fb['Response']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach;
                            else: ?>
                                <p style="color:var(--text-secondary); text-align: center; padding: 20px 0;">You have not submitted any feedback yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <!-- SECTION: NOTIFICATIONS -->
            <?php elseif ($section === 'notifications'): ?>
                <div class="glass-panel" style="max-width: 700px; margin: 0 auto;">
                    <h3 style="margin-bottom: 20px;">System Alerts & Notifications</h3>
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
                            <p style="color:var(--text-secondary); text-align:center; padding: 40px 0;">No system alerts active.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

<?php
// admin_dashboard.php - Admin Portal
session_start();
require_once 'db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$userID = $_SESSION['user_id'];
$success = "";
$error = "";
$section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';

// ----------------------------------------------------
// HANDLERS: MANAGE EMPLOYEES (CRUD)
// ----------------------------------------------------
if (isset($_POST['add_employee'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $phone = trim($_POST['phone']);
    $cnic = trim($_POST['cnic']);
    $role = trim($_POST['role']);
    $salary = floatval($_POST['salary']);
    
    try {
        $stmt = $pdo->prepare("SELECT UserID FROM users WHERE Email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception("Email already exists.");
        }
        
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (UserType, Email, Password, Phone_Number, CNIC, Employee_Role, Salary) VALUES ('Employee', ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$email, $hashed, $phone, $cnic, $role, $salary]);
        $success = "Employee added successfully.";
    } catch (Exception $e) {
        $error = "Failed to add employee: " . $e->getMessage();
    }
}

if (isset($_POST['edit_employee'])) {
    $empID = intval($_POST['employee_id']);
    $phone = trim($_POST['phone']);
    $cnic = trim($_POST['cnic']);
    $role = trim($_POST['role']);
    $salary = floatval($_POST['salary']);
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET Phone_Number = ?, CNIC = ?, Employee_Role = ?, Salary = ? WHERE UserID = ? AND UserType = 'Employee'");
        $stmt->execute([$phone, $cnic, $role, $salary, $empID]);
        $success = "Employee updated successfully.";
    } catch (PDOException $e) {
        $error = "Failed to update employee: " . $e->getMessage();
    }
}

if (isset($_GET['delete_employee'])) {
    $empID = intval($_GET['delete_employee']);
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE UserID = ? AND UserType = 'Employee'");
        $stmt->execute([$empID]);
        $success = "Employee deleted successfully.";
        header("Location: admin_dashboard.php?section=employees&success=" . urlencode($success));
        exit;
    } catch (PDOException $e) {
        $error = "Failed to delete employee: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// HANDLERS: MANAGE FLIGHT SCHEDULE (CRUD)
// ----------------------------------------------------
if (isset($_POST['add_flight'])) {
    $departure = trim($_POST['departure']);
    $destination = trim($_POST['destination']);
    $depTime = trim($_POST['departure_time']);
    $arrTime = trim($_POST['arrival_time']);
    $aircraftID = intval($_POST['aircraft_id']);
    $status = trim($_POST['status']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO flights (Departure, Destination, Departure_Time, Arrival_Time, AircraftID, Status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$departure, $destination, $depTime, $arrTime, $aircraftID, $status]);
        $success = "Flight scheduled successfully.";
    } catch (PDOException $e) {
        $error = "Failed to add flight: " . $e->getMessage();
    }
}

if (isset($_POST['edit_flight'])) {
    $flightID = intval($_POST['flight_id']);
    $departure = trim($_POST['departure']);
    $destination = trim($_POST['destination']);
    $depTime = trim($_POST['departure_time']);
    $arrTime = trim($_POST['arrival_time']);
    $aircraftID = intval($_POST['aircraft_id']);
    $status = trim($_POST['status']);
    
    try {
        // Start transaction for operations and notifications
        $pdo->beginTransaction();
        
        // Update flight
        $stmt = $pdo->prepare("UPDATE flights SET Departure = ?, Destination = ?, Departure_Time = ?, Arrival_Time = ?, AircraftID = ?, Status = ? WHERE FlightID = ?");
        $stmt->execute([$departure, $destination, $depTime, $arrTime, $aircraftID, $status, $flightID]);
        
        // Optional Task 2: Notify Respective Passengers & Employees
        $notifMsg = "AMS Operation Alert: The schedule for Flight #$flightID ($departure to $destination) has been updated to depart at $depTime. Status: $status.";
        
        // Get passenger UserIDs who booked this flight
        $passStmt = $pdo->prepare("SELECT DISTINCT PassengerID FROM bookings WHERE FlightID = ?");
        $passStmt->execute([$flightID]);
        $passengers = $passStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Insert notification for each passenger
        $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
        foreach ($passengers as $pID) {
            $notifStmt->execute([$pID, $notifMsg]);
        }
        
        // Get employees (crew members) associated with this flight's AircraftID
        // We select users of type Employee whose Employee_Role is Crew, and we notify them. 
        // Note: For simplicity, we can notify all employees linked to crew positions, or those assigned in the crew table for this AircraftID.
        $crewStmt = $pdo->prepare("
            SELECT u.UserID 
            FROM users u
            JOIN crew c ON c.Name LIKE CONCAT('%', SUBSTRING_INDEX(u.Email, '@', 1), '%') OR c.Contact_Number = u.Phone_Number
            WHERE c.AircraftID = ? AND u.UserType = 'Employee'
        ");
        $crewStmt->execute([$aircraftID]);
        $crewEmployees = $crewStmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Fallback: Notify all employees of role 'Crew' to ensure operational alignment
        if (empty($crewEmployees)) {
            $crewFallback = $pdo->prepare("SELECT UserID FROM users WHERE UserType = 'Employee' AND Employee_Role = 'Crew'");
            $crewFallback->execute();
            $crewEmployees = $crewFallback->fetchAll(PDO::FETCH_COLUMN);
        }
        
        foreach ($crewEmployees as $eID) {
            $notifStmt->execute([$eID, $notifMsg]);
        }
        
        $pdo->commit();
        $success = "Flight updated successfully and notifications dispatched to passengers & crew.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Failed to update flight: " . $e->getMessage();
    }
}

if (isset($_GET['delete_flight'])) {
    $flightID = intval($_GET['delete_flight']);
    try {
        $stmt = $pdo->prepare("DELETE FROM flights WHERE FlightID = ?");
        $stmt->execute([$flightID]);
        $success = "Flight deleted successfully.";
        header("Location: admin_dashboard.php?section=flights&success=" . urlencode($success));
        exit;
    } catch (PDOException $e) {
        $error = "Failed to delete flight: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// HANDLER: ASSIGN TASKS
// ----------------------------------------------------
if (isset($_POST['assign_task'])) {
    $empID = intval($_POST['employee_id']);
    $desc = trim($_POST['task_description']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO employee_tasks (EmployeeID, Task_Description, Status) VALUES (?, ?, 'Pending')");
        $stmt->execute([$empID, $desc]);
        
        // Insert notification for the employee
        $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
        $notifStmt->execute([$empID, "New task assigned: $desc"]);
        
        $success = "Task assigned successfully.";
    } catch (PDOException $e) {
        $error = "Failed to assign task: " . $e->getMessage();
    }
}

// ----------------------------------------------------
// HANDLER: RESOLVE FEEDBACK
// ----------------------------------------------------
if (isset($_POST['resolve_feedback'])) {
    $fbID = intval($_POST['feedback_id']);
    $response = trim($_POST['response']);
    
    try {
        $stmt = $pdo->prepare("UPDATE feedback SET Response = ?, Status = 'Resolved' WHERE FeedbackID = ?");
        $stmt->execute([$response, $fbID]);
        
        // Notify passenger
        $getPassenger = $pdo->prepare("SELECT PassengerID FROM feedback WHERE FeedbackID = ?");
        $getPassenger->execute([$fbID]);
        $pID = $getPassenger->fetchColumn();
        
        if ($pID) {
            $notifStmt = $pdo->prepare("INSERT INTO notifications (UserID, Message) VALUES (?, ?)");
            $notifStmt->execute([$pID, "Your feedback #$fbID has been resolved: \"$response\""]);
        }
        
        $success = "Feedback resolved successfully.";
    } catch (PDOException $e) {
        $error = "Failed to resolve feedback: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AMS Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div>
                <div class="sidebar-logo">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    <span>AMS Admin</span>
                </div>
                <ul class="nav-links">
                    <li class="<?php echo $section === 'dashboard' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=dashboard">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            Dashboard
                        </a>
                    </li>
                    <li class="<?php echo $section === 'employees' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=employees">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Manage Employees
                        </a>
                    </li>
                    <li class="<?php echo $section === 'flights' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=flights">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                            Manage Flights
                        </a>
                    </li>
                    <li class="<?php echo $section === 'tasks' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=tasks">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            Assign Tasks
                        </a>
                    </li>
                    <li class="<?php echo $section === 'revenue' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=revenue">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                            Revenue
                        </a>
                    </li>
                    <li class="<?php echo $section === 'feedback' ? 'active' : ''; ?>">
                        <a href="admin_dashboard.php?section=feedback">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            View Feedback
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
                    <h2>Welcome to the AMS Admin Dashboard</h2>
                    <p style="color: var(--text-secondary);">Oversee operations, manage staff, configure flight plans, and review earnings.</p>
                </div>

                <?php
                // Fetch analytic data
                $tRev = $pdo->query("SELECT SUM(Amount) FROM revenue")->fetchColumn();
                $tBks = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
                $tFts = $pdo->query("SELECT COUNT(*) FROM flights")->fetchColumn();
                $tEmps = $pdo->query("SELECT COUNT(*) FROM users WHERE UserType = 'Employee'")->fetchColumn();
                ?>

                <div class="grid-cols-4" style="margin-bottom: 40px;">
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Total Revenue</div>
                            <div class="metric-value">$<?php echo number_format($tRev, 2); ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                    </div>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Bookings</div>
                            <div class="metric-value"><?php echo $tBks; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </div>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Flights</div>
                            <div class="metric-value"><?php echo $tFts; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                    </div>
                    <div class="metric-card">
                        <div>
                            <div class="metric-label">Employees</div>
                            <div class="metric-value"><?php echo $tEmps; ?></div>
                        </div>
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    </div>
                </div>

                <div class="grid-cols-2">
                    <div class="glass-panel">
                        <h3 style="margin-bottom: 15px;">Safety Events Log</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Details</th>
                                        <th>Severity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $safStmt = $pdo->query("SELECT * FROM safety_compliance ORDER BY Event_Date DESC LIMIT 3");
                                    $events = $safStmt->fetchAll();
                                    foreach ($events as $ev): ?>
                                        <tr>
                                            <td><?php echo $ev['Event_Date']; ?></td>
                                            <td><?php echo htmlspecialchars(substr($ev['Description'], 0, 45)) . '...'; ?></td>
                                            <td>
                                                <?php
                                                $sev = strtolower($ev['Severity']);
                                                $bClass = 'badge-scheduled';
                                                if ($sev === 'critical') $bClass = 'badge-cancelled';
                                                elseif ($sev === 'high') $bClass = 'badge-delayed';
                                                echo "<span class='badge {$bClass}'>{$ev['Severity']}</span>";
                                                ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="glass-panel">
                        <h3 style="margin-bottom: 15px;">Fleet Status</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Aircraft ID</th>
                                        <th>Model</th>
                                        <th>Seats</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $airStmt = $pdo->query("SELECT * FROM aircraft");
                                    $fleet = $airStmt->fetchAll();
                                    foreach ($fleet as $ac): ?>
                                        <tr>
                                            <td>#<?php echo $ac['AircraftID']; ?></td>
                                            <td><?php echo htmlspecialchars($ac['Model']); ?></td>
                                            <td><?php echo $ac['Seats']; ?> Seats</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <!-- SECTION: MANAGE EMPLOYEES -->
            <?php elseif ($section === 'employees'): ?>
                <div class="grid-cols-3">
                    <!-- Add/Edit Employee Form -->
                    <div class="glass-panel" style="grid-column: span 1;">
                        <h3 id="formTitle" style="margin-bottom: 20px;">Add New Employee</h3>
                        <form id="employeeForm" method="POST" action="admin_dashboard.php?section=employees">
                            <input type="hidden" id="employeeID" name="employee_id">
                            
                            <div class="form-group" id="emailGroup">
                                <label class="form-label">Email Address</label>
                                <input type="email" id="empEmail" name="email" class="form-control" placeholder="employee@ams.com" required>
                            </div>
                            
                            <div class="form-group" id="passGroup">
                                <label class="form-label">Password</label>
                                <input type="password" id="empPass" name="password" class="form-control" placeholder="••••••••" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">CNIC / ID Number</label>
                                <input type="text" id="empCNIC" name="cnic" class="form-control" placeholder="42101-0000000-0" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Phone Number</label>
                                <input type="text" id="empPhone" name="phone" class="form-control" placeholder="+923000000000" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Employee Role</label>
                                <select id="empRole" name="role" class="form-control" required>
                                    <option value="Crew">Crew</option>
                                    <option value="Customer Support">Customer Support</option>
                                    <option value="Ticketing Agent">Ticketing Agent</option>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 25px;">
                                <label class="form-label">Monthly Salary ($)</label>
                                <input type="number" id="empSalary" name="salary" class="form-control" placeholder="4000.00" step="0.01" required>
                            </div>

                            <div style="display:flex; gap:10px;">
                                <button type="submit" id="submitBtn" name="add_employee" class="btn btn-primary" style="flex-grow:1;">Save Employee</button>
                                <button type="button" id="cancelBtn" class="btn btn-secondary" onclick="resetEmployeeForm()" style="display:none;">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <!-- Employee List -->
                    <div class="glass-panel" style="grid-column: span 2;">
                        <h3 style="margin-bottom: 20px;">Active Employees</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>CNIC</th>
                                        <th>Salary</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $empsStmt = $pdo->query("SELECT * FROM users WHERE UserType = 'Employee'");
                                    $employees = $empsStmt->fetchAll();
                                    if ($employees):
                                        foreach ($employees as $emp): ?>
                                            <tr>
                                                <td>#<?php echo $emp['UserID']; ?></td>
                                                <td><?php echo htmlspecialchars($emp['Email']); ?></td>
                                                <td><span class="badge badge-inprogress"><?php echo $emp['Employee_Role']; ?></span></td>
                                                <td><?php echo htmlspecialchars($emp['CNIC']); ?></td>
                                                <td>$<?php echo number_format($emp['Salary'], 2); ?></td>
                                                <td>
                                                    <div style="display:flex; gap:5px;">
                                                        <button class="btn btn-secondary btn-sm" onclick="populateEmployeeForm(<?php echo htmlspecialchars(json_encode($emp)); ?>)" style="padding: 4px 8px; font-size:11px;">Edit</button>
                                                        <a href="admin_dashboard.php?section=employees&delete_employee=<?php echo $emp['UserID']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size:11px;" onclick="return confirm('Delete this employee record?')">Delete</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach;
                                    else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align:center; color:var(--text-secondary);">No employees registered yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <script>
                    function populateEmployeeForm(emp) {
                        document.getElementById('formTitle').innerText = "Edit Employee";
                        document.getElementById('employeeID').value = emp.UserID;
                        document.getElementById('empEmail').value = emp.Email;
                        document.getElementById('empCNIC').value = emp.CNIC;
                        document.getElementById('empPhone').value = emp.Phone_Number;
                        document.getElementById('empRole').value = emp.Employee_Role;
                        document.getElementById('empSalary').value = emp.Salary;
                        
                        // Hide password and email inputs for safety during edit
                        document.getElementById('emailGroup').style.display = 'none';
                        document.getElementById('passGroup').style.display = 'none';
                        document.getElementById('empEmail').removeAttribute('required');
                        document.getElementById('empPass').removeAttribute('required');
                        
                        document.getElementById('submitBtn').name = "edit_employee";
                        document.getElementById('submitBtn').innerText = "Update Details";
                        document.getElementById('cancelBtn').style.display = 'block';
                    }

                    function resetEmployeeForm() {
                        document.getElementById('formTitle').innerText = "Add New Employee";
                        document.getElementById('employeeID').value = "";
                        document.getElementById('employeeForm').reset();
                        
                        document.getElementById('emailGroup').style.display = 'flex';
                        document.getElementById('passGroup').style.display = 'flex';
                        document.getElementById('empEmail').setAttribute('required', 'required');
                        document.getElementById('empPass').setAttribute('required', 'required');
                        
                        document.getElementById('submitBtn').name = "add_employee";
                        document.getElementById('submitBtn').innerText = "Save Employee";
                        document.getElementById('cancelBtn').style.display = 'none';
                    }
                </script>

            <!-- SECTION: MANAGE FLIGHTS -->
            <?php elseif ($section === 'flights'): ?>
                <div class="grid-cols-3">
                    <!-- Add/Edit Flight Form -->
                    <div class="glass-panel" style="grid-column: span 1;">
                        <h3 id="flightFormTitle" style="margin-bottom: 20px;">Schedule Flight</h3>
                        <form id="flightForm" method="POST" action="admin_dashboard.php?section=flights">
                            <input type="hidden" id="flightID" name="flight_id">
                            
                            <div class="form-group">
                                <label class="form-label">Departure Airport</label>
                                <input type="text" id="flightDep" name="departure" class="form-control" placeholder="New York (JFK)" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Destination Airport</label>
                                <input type="text" id="flightDest" name="destination" class="form-control" placeholder="London (LHR)" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Departure Time</label>
                                <input type="datetime-local" id="flightDepTime" name="departure_time" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Arrival Time</label>
                                <input type="datetime-local" id="flightArrTime" name="arrival_time" class="form-control" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Assigned Aircraft</label>
                                <select id="flightAircraft" name="aircraft_id" class="form-control" required>
                                    <?php
                                    $acStmt = $pdo->query("SELECT AircraftID, Model FROM aircraft");
                                    while ($ac = $acStmt->fetch()) {
                                        echo "<option value='{$ac['AircraftID']}'>{$ac['Model']} (ID: {$ac['AircraftID']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 25px;">
                                <label class="form-label">Flight Status</label>
                                <select id="flightStatus" name="status" class="form-control" required>
                                    <option value="Scheduled">Scheduled</option>
                                    <option value="Delayed">Delayed</option>
                                    <option value="Departed">Departed</option>
                                    <option value="Arrived">Arrived</option>
                                    <option value="Cancelled">Cancelled</option>
                                </select>
                            </div>

                            <div style="display:flex; gap:10px;">
                                <button type="submit" id="flightSubmitBtn" name="add_flight" class="btn btn-primary" style="flex-grow:1;">Save Schedule</button>
                                <button type="button" id="flightCancelBtn" class="btn btn-secondary" onclick="resetFlightForm()" style="display:none;">Cancel</button>
                            </div>
                        </form>
                    </div>

                    <!-- Flight List -->
                    <div class="glass-panel" style="grid-column: span 2;">
                        <h3 style="margin-bottom: 20px;">Flight Schedule</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Route</th>
                                        <th>Departure Time</th>
                                        <th>Aircraft</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $ftsStmt = $pdo->query("SELECT f.*, a.Model FROM flights f JOIN aircraft a ON f.AircraftID = a.AircraftID ORDER BY f.Departure_Time ASC");
                                    $flights = $ftsStmt->fetchAll();
                                    if ($flights):
                                        foreach ($flights as $f): ?>
                                            <tr>
                                                <td>#<?php echo $f['FlightID']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($f['Departure']); ?></strong> &rarr;
                                                    <div><?php echo htmlspecialchars($f['Destination']); ?></div>
                                                </td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($f['Departure_Time'])); ?></td>
                                                <td><?php echo htmlspecialchars($f['Model']); ?></td>
                                                <td>
                                                    <?php
                                                    $st = strtolower($f['Status']);
                                                    echo "<span class='badge badge-{$st}'>{$f['Status']}</span>";
                                                    ?>
                                                </td>
                                                <td>
                                                    <div style="display:flex; gap:5px;">
                                                        <button class="btn btn-secondary btn-sm" onclick="populateFlightForm(<?php echo htmlspecialchars(json_encode($f)); ?>)" style="padding: 4px 8px; font-size:11px;">Edit</button>
                                                        <a href="admin_dashboard.php?section=flights&delete_flight=<?php echo $f['FlightID']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size:11px;" onclick="return confirm('Delete this flight schedule?')">Delete</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach;
                                    else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align:center; color:var(--text-secondary);">No flights scheduled.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <script>
                    function populateFlightForm(f) {
                        document.getElementById('flightFormTitle').innerText = "Edit Flight Schedule";
                        document.getElementById('flightID').value = f.FlightID;
                        document.getElementById('flightDep').value = f.Departure;
                        document.getElementById('flightDest').value = f.Destination;
                        
                        // Format date for input datetime-local: YYYY-MM-DDTHH:MM
                        var depDateStr = f.Departure_Time.replace(' ', 'T').substring(0, 16);
                        var arrDateStr = f.Arrival_Time.replace(' ', 'T').substring(0, 16);
                        document.getElementById('flightDepTime').value = depDateStr;
                        document.getElementById('flightArrTime').value = arrDateStr;
                        
                        document.getElementById('flightAircraft').value = f.AircraftID;
                        document.getElementById('flightStatus').value = f.Status;
                        
                        document.getElementById('flightSubmitBtn').name = "edit_flight";
                        document.getElementById('flightSubmitBtn').innerText = "Update Schedule";
                        document.getElementById('flightCancelBtn').style.display = 'block';
                    }

                    function resetFlightForm() {
                        document.getElementById('flightFormTitle').innerText = "Schedule Flight";
                        document.getElementById('flightID').value = "";
                        document.getElementById('flightForm').reset();
                        
                        document.getElementById('flightSubmitBtn').name = "add_flight";
                        document.getElementById('flightSubmitBtn').innerText = "Save Schedule";
                        document.getElementById('flightCancelBtn').style.display = 'none';
                    }
                </script>

            <!-- SECTION: ASSIGN TASKS -->
            <?php elseif ($section === 'tasks'): ?>
                <div class="grid-cols-3">
                    <!-- Assign Task Form -->
                    <div class="glass-panel" style="grid-column: span 1;">
                        <h3 style="margin-bottom: 20px;">Assign Employee Task</h3>
                        <form method="POST" action="admin_dashboard.php?section=tasks">
                            <div class="form-group">
                                <label class="form-label">Employee</label>
                                <select name="employee_id" class="form-control" required>
                                    <?php
                                    $empSelect = $pdo->query("SELECT UserID, Email, Employee_Role FROM users WHERE UserType = 'Employee'");
                                    while ($e = $empSelect->fetch()) {
                                        echo "<option value='{$e['UserID']}'>{$e['Email']} ({$e['Employee_Role']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 25px;">
                                <label class="form-label">Task Description</label>
                                <textarea name="task_description" class="form-control" rows="4" placeholder="Detail operations, flight preparations, safety check tasks..." required></textarea>
                            </div>
                            <button type="submit" name="assign_task" class="btn btn-primary" style="width: 100%;">Assign Task</button>
                        </form>
                    </div>

                    <!-- Assigned Tasks Table -->
                    <div class="glass-panel" style="grid-column: span 2;">
                        <h3 style="margin-bottom: 20px;">Assigned Tasks Operations</h3>
                        <div class="table-container">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>Task ID</th>
                                        <th>Employee</th>
                                        <th>Description</th>
                                        <th>Assigned Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $tskStmt = $pdo->query("SELECT t.*, u.Email FROM employee_tasks t JOIN users u ON t.EmployeeID = u.UserID ORDER BY t.Assigned_Date DESC");
                                    $tasks = $tskStmt->fetchAll();
                                    if ($tasks):
                                        foreach ($tasks as $t): ?>
                                            <tr>
                                                <td>#<?php echo $t['TaskID']; ?></td>
                                                <td><?php echo htmlspecialchars($t['Email']); ?></td>
                                                <td><?php echo htmlspecialchars($t['Task_Description']); ?></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($t['Assigned_Date'])); ?></td>
                                                <td>
                                                    <?php
                                                    $st = ($t['Status'] === 'Completed') ? 'badge-completed' : 'badge-pending';
                                                    echo "<span class='badge {$st}'>{$t['Status']}</span>";
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach;
                                    else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align:center; color:var(--text-secondary);">No tasks assigned yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <!-- SECTION: REVENUE -->
            <?php elseif ($section === 'revenue'): ?>
                <div class="glass-panel">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
                        <h3>Revenue Statement</h3>
                        <a href="generate_revenue_pdf.php" target="_blank" class="btn btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            Revenue (pdf)
                        </a>
                    </div>

                    <div class="table-container">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Transaction ID</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Source</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $revList = $pdo->query("SELECT * FROM revenue ORDER BY Transaction_Date DESC");
                                $transactions = $revList->fetchAll();
                                if ($transactions):
                                    foreach ($transactions as $tx): ?>
                                        <tr>
                                            <td><strong>#<?php echo $tx['RevenueID']; ?></strong></td>
                                            <td><?php echo $tx['Transaction_Date']; ?></td>
                                            <td style="color: #43e97b; font-weight:600;">$<?php echo number_format($tx['Amount'], 2); ?></td>
                                            <td><span class="badge badge-arrived"><?php echo htmlspecialchars($tx['Source']); ?></span></td>
                                            <td><?php echo htmlspecialchars($tx['Description']); ?></td>
                                        </tr>
                                    <?php endforeach;
                                else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center; color:var(--text-secondary);">No revenue transactions logged.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <!-- SECTION: VIEW FEEDBACK -->
            <?php elseif ($section === 'feedback'): ?>
                <div class="glass-panel">
                    <h3 style="margin-bottom: 20px;">Passenger Feedbacks & Enquiries</h3>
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
                                        <form method="POST" action="admin_dashboard.php?section=feedback" style="display:flex; gap:10px; border-top:1px solid rgba(255,255,255,0.05); padding-top:15px;">
                                            <input type="hidden" name="feedback_id" value="<?php echo $fb['FeedbackID']; ?>">
                                            <input type="text" name="response" class="form-control" placeholder="Write reply to resolve Passenger query..." style="flex-grow:1;" required>
                                            <button type="submit" name="resolve_feedback" class="btn btn-primary">Resolve & Reply</button>
                                        </form>
                                    <?php else: ?>
                                        <div style="margin-top: 15px; padding-top:15px; border-top: 1px solid rgba(255,255,255,0.05); font-size:13px; color:#00f2fe;">
                                            <strong>Response sent:</strong> <?php echo htmlspecialchars($fb['Response']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach;
                        else: ?>
                            <p style="color:var(--text-secondary); text-align:center; padding: 40px 0;">No passenger feedback found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>

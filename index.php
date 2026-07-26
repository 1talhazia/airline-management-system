<?php
// index.php - AMS Landing Page
session_start();
require_once 'db.php';

// Quick flight status check
$status_result = null;
$search_query = "";
if (isset($_GET['track_flight']) && !empty($_GET['flight_id'])) {
    $search_query = htmlspecialchars($_GET['flight_id']);
    try {
        $stmt = $pdo->prepare("SELECT f.*, a.Model FROM flights f JOIN aircraft a ON f.AircraftID = a.AircraftID WHERE f.FlightID = ?");
        $stmt->execute([$_GET['flight_id']]);
        $status_result = $stmt->fetch();
    } catch (PDOException $e) {
        $error = "Error checking flight status.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Airline Management System - AMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Top Nav -->
    <header style="padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-glass); background: rgba(6, 9, 19, 0.8); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
            <span style="font-family: var(--font-heading); font-weight: 700; font-size: 18px; letter-spacing: 0.05em; background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">AMS INTL</span>
        </div>
        <div style="display: flex; gap: 20px; align-items: center;">
            <a href="index.php" style="color: var(--text-primary); text-decoration: none; font-size: 14px; font-weight: 500;">Home</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php
                $dashboard = 'passenger_dashboard.php';
                if ($_SESSION['user_type'] === 'Admin') $dashboard = 'admin_dashboard.php';
                elseif ($_SESSION['user_type'] === 'Employee') $dashboard = 'employee_dashboard.php';
                ?>
                <a href="<?php echo $dashboard; ?>" class="btn btn-primary" style="padding: 8px 16px;">Dashboard</a>
                <a href="logout.php" class="btn btn-secondary" style="padding: 8px 16px;">Logout</a>
            <?php else: ?>
                <a href="login.php" style="color: var(--text-secondary); text-decoration: none; font-size: 14px; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='var(--text-secondary)'">Login</a>
                <a href="register.php" class="btn btn-primary" style="padding: 8px 16px;">Sign Up</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Main Container -->
    <main style="max-width: 1200px; margin: 0 auto; padding: 40px 20px;">
        <!-- Hero Section -->
        <section class="hero-section">
            <h1 class="hero-title">Experience Seamless Aviation Management</h1>
            <p class="hero-subtitle">The Airline Management System (AMS) coordinates ticketing, flight scheduling, crew assignments, baggage logistics, and aircraft maintenance, guaranteeing premium safety and passenger satisfaction.</p>
            <div class="hero-actions">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="<?php echo $dashboard; ?>" class="btn btn-primary">Go to Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">Get Started</a>
                    <a href="register.php" class="btn btn-secondary">Create Account</a>
                <?php endif; ?>
            </div>
        </section>

        <!-- Search Flight Status Section -->
        <section class="glass-panel" style="margin-bottom: 60px; max-width: 700px; margin-left: auto; margin-right: auto;">
            <h3 style="margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                Track Active Flight Status
            </h3>
            <form method="GET" action="index.php" style="display: flex; gap: 10px;">
                <input type="number" name="flight_id" class="form-control" placeholder="Enter Flight ID (e.g. 1)" value="<?php echo $search_query; ?>" style="flex-grow: 1;" required>
                <button type="submit" name="track_flight" class="btn btn-primary">Search</button>
            </form>

            <?php if (isset($_GET['track_flight'])): ?>
                <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--border-glass);">
                    <?php if ($status_result): ?>
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                            <div>
                                <span style="font-size: 12px; color: var(--text-secondary);">Flight Route</span>
                                <p style="font-size: 16px; font-weight: 600;"><?php echo $status_result['Departure']; ?> to <?php echo $status_result['Destination']; ?></p>
                            </div>
                            <div>
                                <span style="font-size: 12px; color: var(--text-secondary);">Status</span>
                                <div>
                                    <?php 
                                    $statusClass = strtolower($status_result['Status']);
                                    echo "<span class='badge badge-{$statusClass}'>{$status_result['Status']}</span>";
                                    ?>
                                </div>
                            </div>
                            <div>
                                <span style="font-size: 12px; color: var(--text-secondary);">Departure Time</span>
                                <p style="font-size: 14px;"><?php echo date('M d, Y h:i A', strtotime($status_result['Departure_Time'])); ?></p>
                            </div>
                            <div>
                                <span style="font-size: 12px; color: var(--text-secondary);">Aircraft Model</span>
                                <p style="font-size: 14px;"><?php echo $status_result['Model']; ?></p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger" style="margin-bottom: 0;">
                            No active flight schedule found for ID "<strong><?php echo $search_query; ?></strong>".
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- Feature Grid -->
        <section class="grid-cols-3">
            <div class="glass-panel" style="display: flex; flex-direction: column; gap: 12px;">
                <div style="background: rgba(0, 242, 254, 0.1); border-radius: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00f2fe" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </div>
                <h3>Ticket Reservations</h3>
                <p style="color: var(--text-secondary); font-size: 14px;">Passengers can browse schedules, reserve tickets, specify seating options, and get SMS notifications immediately.</p>
            </div>
            <div class="glass-panel" style="display: flex; flex-direction: column; gap: 12px;">
                <div style="background: rgba(245, 87, 108, 0.1); border-radius: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f5576c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </div>
                <h3>Aircraft Maintenance</h3>
                <p style="color: var(--text-secondary); font-size: 14px;">Track ongoing A-checks, avionics diagnostics, structural repairs, and associated safety costs for all fleet items.</p>
            </div>
            <div class="glass-panel" style="display: flex; flex-direction: column; gap: 12px;">
                <div style="background: rgba(67, 233, 123, 0.1); border-radius: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#43e97b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <h3>Crew and Operations</h3>
                <p style="color: var(--text-secondary); font-size: 14px;">Manage captains, cabin crew, ground staff, assign duty rosters, track qualifications, and optimize flight schedules.</p>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer style="margin-top: 80px; text-align: center; padding: 40px 20px; border-top: 1px solid var(--border-glass); color: var(--text-secondary); font-size: 13px;">
        <p>&copy; <?php echo date('Y'); ?> Airline Management System. Designed according to ERD specifications.</p>
        <p style="margin-top: 5px;">Project by 23P-0057 Ghulam Murtaza & 22P-9369 Abdul Wakeel | Submitted to Mr Muhammad Mehdi</p>
    </footer>
</body>
</html>

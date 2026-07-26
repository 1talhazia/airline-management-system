# ✈️ Airline Management System (AMS)

A role-based airline operations portal built with PHP and MySQL — handling ticket bookings, flight scheduling, crew and aircraft maintenance tracking, revenue reporting, and simulated SMS notifications, all wrapped in a custom glassmorphism UI.

---

## ✨ Features

- 🔐 **Role-based authentication** — separate experiences for **Admin**, **Employee** (Crew / Customer Support / Ticketing Agent), and **Passenger** accounts
- 🎟️ **Flight booking** — passengers can search flights, reserve seats, and track booking status
- 🛫 **Live flight status tracking** — public flight lookup by Flight ID on the homepage
- 🧳 **Baggage tracking** — check-in, transit, claimed, and lost baggage states
- 🛠️ **Aircraft maintenance logs** — A-checks, avionics diagnostics, and repair cost tracking per aircraft
- 👨‍✈️ **Crew management** — pilots, cabin crew, qualifications, and aircraft assignments
- 💵 **Revenue analytics & printable PDF statements** — auditable transaction ledger with print-to-PDF support
- 📋 **Employee task assignment** — admins assign and track tasks per employee
- 💬 **Passenger feedback system** — submit and resolve feedback tickets
- 🔔 **In-app notifications** — booking confirmations and task alerts
- 📱 **Simulated SMS gateway** — logs outbound SMS confirmations without needing a real SMS provider
- 🦺 **Safety & compliance logging** — incident tracking with severity levels

---

## 🛠️ Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP (vanilla, PDO for MySQL) |
| Database | MySQL / MariaDB |
| Frontend | HTML, custom CSS (glassmorphism design system) |
| Local Environment | [XAMPP](https://www.apachefriends.org/) |
| Auth | PHP sessions + `password_hash()` / `password_verify()` |

---

## 📂 Project Structure

```
airline-management-system/
├── index.php                  # Landing page + public flight status lookup
├── login.php                  # Unified role-based login
├── register.php                # Passenger self-registration
├── logout.php                  # Session teardown
├── admin_dashboard.php          # Admin views: revenue, maintenance, crew, tasks, safety
├── employee_dashboard.php       # Employee-specific views based on role
├── passenger_dashboard.php      # Passenger bookings, baggage, services, feedback
├── generate_revenue_pdf.php     # Printable revenue statement
├── sms_simulator.php            # Simulated SMS outbox viewer
├── db.php                       # PDO database connection
├── schema.sql                   # Full database schema + seed data
├── import_db.sh                  # One-command DB setup script (XAMPP)
└── style.css                     # Design system (glassmorphism UI)
```

---

## 🗄️ Database Schema

The system is backed by 15 relational tables:

`users` · `aircraft` · `flights` · `crew` · `maintenance` · `bookings` · `baggage` · `passenger_services` · `revenue` · `safety_compliance` · `reports_analytics` · `employee_tasks` · `feedback` · `notifications` · `sms_logs`

Full definitions, foreign keys, and seed data live in [`schema.sql`](./schema.sql).

---

## 🚀 Getting Started

### Prerequisites

- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL + PHP)
- PHP 8.x with the `pdo_mysql` extension enabled

### 1. Clone the repository

```bash
git clone https://github.com/<your-username>/airline-management-system.git
```

Place the project folder inside your XAMPP `htdocs` directory, e.g. `/Applications/XAMPP/xamppfiles/htdocs/airline` (macOS) or `C:\xampp\htdocs\airline` (Windows).

### 2. Start XAMPP

Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Import the database

**macOS / Linux:**

```bash
chmod +x import_db.sh
./import_db.sh
```

> ⚠️ `import_db.sh` currently points to a hardcoded path (`/Users/macbookpro/Downloads/airline/schema.sql`) and a hardcoded XAMPP binary location. Update these to match your local setup before running, or import manually:

**Manual import (any OS):**

```bash
mysql -u root < schema.sql
```

Or via phpMyAdmin: create/import `schema.sql` directly through the **Import** tab.

### 4. Configure the database connection

Check [`db.php`](./db.php) matches your local MySQL credentials (default XAMPP setup uses `root` with no password):

```php
$host = '127.0.0.1';
$db   = 'airline_management_system';
$user = 'root';
$pass = '';
```

### 5. Run the app

Visit `http://localhost/airline/` in your browser (adjust the path to match your project folder name inside `htdocs`).

---

## 🔑 Demo Accounts

All seeded accounts use the password: **`password`**

| Role | Email |
|---|---|
| Admin | `admin@ams.com` |
| Passenger | `passenger1@ams.com` |
| Crew | `crew1@ams.com` |
| Customer Support | `cs1@ams.com` |
| Ticketing Agent | `agent1@ams.com` |

---

## 📸 Screenshots

*(Add screenshots of the landing page, dashboards, and revenue report here.)*

---

## 🙋 Contributors

- Ghulam Murtaza (23P-0057)
- Abdul Wakeel (22P-9369)

*Project developed according to ERD specifications.*

---

## 📄 License

This project is intended for educational purposes. Add a license (e.g. MIT) here if you plan to distribute it publicly.

-- Airline Management System (AMS) Database Schema
-- Submitted By: 23P-0057 Ghulam Murtaza & 22P-9369 Abdul Wakeel

CREATE DATABASE IF NOT EXISTS `airline_management_system`;
USE `airline_management_system`;

-- 1. Users Table (Stores Admin, Passenger, and Employee information)
CREATE TABLE IF NOT EXISTS `users` (
    `UserID` INT AUTO_INCREMENT PRIMARY KEY,
    `UserType` ENUM('Passenger', 'Admin', 'Employee') NOT NULL,
    `Email` VARCHAR(100) UNIQUE NOT NULL,
    `Password` VARCHAR(255) NOT NULL,
    `Phone_Number` VARCHAR(20) NOT NULL,
    `CNIC` VARCHAR(20) NOT NULL,
    -- Employee specific attributes
    `Employee_Role` ENUM('Crew', 'Customer Support', 'Ticketing Agent') DEFAULT NULL,
    `Salary` DECIMAL(10,2) DEFAULT NULL,
    `Created_At` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Aircraft Table
CREATE TABLE IF NOT EXISTS `aircraft` (
    `AircraftID` INT AUTO_INCREMENT PRIMARY KEY,
    `Model` VARCHAR(50) NOT NULL,
    `Seats` INT NOT NULL,
    `Created_At` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Flights Table
CREATE TABLE IF NOT EXISTS `flights` (
    `FlightID` INT AUTO_INCREMENT PRIMARY KEY,
    `Departure` VARCHAR(100) NOT NULL,
    `Destination` VARCHAR(100) NOT NULL,
    `Departure_Time` DATETIME NOT NULL,
    `Arrival_Time` DATETIME NOT NULL,
    `AircraftID` INT NOT NULL,
    `Status` ENUM('Scheduled', 'Delayed', 'Departed', 'Arrived', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
    FOREIGN KEY (`AircraftID`) REFERENCES `aircraft`(`AircraftID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Crew Table (Crew details associated with Aircraft)
CREATE TABLE IF NOT EXISTS `crew` (
    `CrewID` INT AUTO_INCREMENT PRIMARY KEY,
    `Name` VARCHAR(100) NOT NULL,
    `Position` VARCHAR(50) NOT NULL,
    `Qualifications` VARCHAR(255) NOT NULL,
    `Contact_Number` VARCHAR(20) NOT NULL,
    `AircraftID` INT DEFAULT NULL,
    FOREIGN KEY (`AircraftID`) REFERENCES `aircraft`(`AircraftID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Maintenance Table
CREATE TABLE IF NOT EXISTS `maintenance` (
    `MaintenanceID` INT AUTO_INCREMENT PRIMARY KEY,
    `AircraftID` INT NOT NULL,
    `Task_Description` TEXT NOT NULL,
    `Start_Date` DATE NOT NULL,
    `End_Date` DATE NOT NULL,
    `Cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `Status` ENUM('Pending', 'In Progress', 'Completed') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (`AircraftID`) REFERENCES `aircraft`(`AircraftID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Bookings Table (Associative Entity for Passenger and Flight bookings)
CREATE TABLE IF NOT EXISTS `bookings` (
    `BookingID` INT AUTO_INCREMENT PRIMARY KEY,
    `PassengerID` INT NOT NULL,
    `FlightID` INT NOT NULL,
    `Seat_No` VARCHAR(10) NOT NULL,
    `Cost` DECIMAL(10,2) NOT NULL,
    `Booking_Date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Status` ENUM('Confirmed', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    FOREIGN KEY (`PassengerID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE,
    FOREIGN KEY (`FlightID`) REFERENCES `flights`(`FlightID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Baggage Table
CREATE TABLE IF NOT EXISTS `baggage` (
    `BaggageID` INT AUTO_INCREMENT PRIMARY KEY,
    `PassengerID` INT NOT NULL,
    `FlightID` INT NOT NULL,
    `Status` ENUM('Checked In', 'In Transit', 'Claimed', 'Lost') NOT NULL DEFAULT 'Checked In',
    `Location` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`PassengerID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE,
    FOREIGN KEY (`FlightID`) REFERENCES `flights`(`FlightID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Passenger Services Table
CREATE TABLE IF NOT EXISTS `passenger_services` (
    `ServiceID` INT AUTO_INCREMENT PRIMARY KEY,
    `PassengerID` INT NOT NULL,
    `FlightID` INT NOT NULL,
    `Service_Type` VARCHAR(50) NOT NULL,
    `Service_Details` TEXT NOT NULL,
    `Service_Time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`PassengerID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE,
    FOREIGN KEY (`FlightID`) REFERENCES `flights`(`FlightID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Revenue Table
CREATE TABLE IF NOT EXISTS `revenue` (
    `RevenueID` INT AUTO_INCREMENT PRIMARY KEY,
    `Transaction_Date` DATE NOT NULL,
    `Amount` DECIMAL(10,2) NOT NULL,
    `Source` VARCHAR(50) NOT NULL,
    `Description` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Safety and Compliance Table
CREATE TABLE IF NOT EXISTS `safety_compliance` (
    `SafetyID` INT AUTO_INCREMENT PRIMARY KEY,
    `Event_Date` DATE NOT NULL,
    `Description` TEXT NOT NULL,
    `Severity` ENUM('Low', 'Medium', 'High', 'Critical') NOT NULL,
    `Resolution` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Reports and Analytics Table
CREATE TABLE IF NOT EXISTS `reports_analytics` (
    `ReportID` INT AUTO_INCREMENT PRIMARY KEY,
    `Report_Type` VARCHAR(50) NOT NULL,
    `Generated_Date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Details` TEXT DEFAULT NULL,
    `Analysis` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. Employee Tasks Table (To assign tasks to employees)
CREATE TABLE IF NOT EXISTS `employee_tasks` (
    `TaskID` INT AUTO_INCREMENT PRIMARY KEY,
    `EmployeeID` INT NOT NULL,
    `Task_Description` TEXT NOT NULL,
    `Assigned_Date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Status` ENUM('Pending', 'Completed') NOT NULL DEFAULT 'Pending',
    FOREIGN KEY (`EmployeeID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 13. Feedback Table (Passenger feedback)
CREATE TABLE IF NOT EXISTS `feedback` (
    `FeedbackID` INT AUTO_INCREMENT PRIMARY KEY,
    `PassengerID` INT NOT NULL,
    `Message` TEXT NOT NULL,
    `Created_At` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `Status` ENUM('Pending', 'Resolved') NOT NULL DEFAULT 'Pending',
    `Response` TEXT DEFAULT NULL,
    FOREIGN KEY (`PassengerID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 14. Notifications Table (System alerts for flight changes)
CREATE TABLE IF NOT EXISTS `notifications` (
    `NotificationID` INT AUTO_INCREMENT PRIMARY KEY,
    `UserID` INT NOT NULL,
    `Message` TEXT NOT NULL,
    `Is_Read` TINYINT(1) NOT NULL DEFAULT 0,
    `Created_At` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`UserID`) REFERENCES `users`(`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 15. SMS Logs Table (Simulated SMS Confirmation)
CREATE TABLE IF NOT EXISTS `sms_logs` (
    `LogID` INT AUTO_INCREMENT PRIMARY KEY,
    `Phone_Number` VARCHAR(20) NOT NULL,
    `Message` TEXT NOT NULL,
    `Sent_Time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==========================================
-- SEED DATA (Passwords are all hashed 'password')
-- ==========================================

INSERT INTO `users` (`UserID`, `UserType`, `Email`, `Password`, `Phone_Number`, `CNIC`, `Employee_Role`, `Salary`) VALUES
(1, 'Admin', 'admin@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923001234567', '42101-1234567-1', NULL, NULL),
(2, 'Passenger', 'passenger1@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923339876543', '42101-7654321-2', NULL, NULL),
(3, 'Passenger', 'passenger2@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923124567890', '42101-4567890-3', NULL, NULL),
(4, 'Employee', 'crew1@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923211112222', '42101-1112222-4', 'Crew', 8500.00),
(5, 'Employee', 'cs1@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923453334444', '42101-3334444-5', 'Customer Support', 4000.00),
(6, 'Employee', 'agent1@ams.com', '$2y$10$DC9bfqTgCL20RcUJREqLA.IJIxX5BK3FUHRgamBAnh0Vt13ildf7C', '+923007778888', '42101-7778888-6', 'Ticketing Agent', 4500.00);

INSERT INTO `aircraft` (`AircraftID`, `Model`, `Seats`) VALUES
(1, 'Boeing 777-300ER', 368),
(2, 'Airbus A320neo', 186),
(3, 'Boeing 737 MAX 9', 220);

INSERT INTO `flights` (`FlightID`, `Departure`, `Destination`, `Departure_Time`, `Arrival_Time`, `AircraftID`, `Status`) VALUES
(1, 'New York (JFK)', 'London Heathrow (LHR)', '2026-06-01 10:00:00', '2026-06-01 22:00:00', 1, 'Scheduled'),
(2, 'London Heathrow (LHR)', 'Dubai International (DXB)', '2026-06-02 14:00:00', '2026-06-02 23:30:00', 2, 'Scheduled'),
(3, 'Dubai International (DXB)', 'Islamabad International (ISB)', '2026-06-03 08:00:00', '2026-06-03 13:00:00', 3, 'Scheduled');

INSERT INTO `crew` (`CrewID`, `Name`, `Position`, `Qualifications`, `Contact_Number`, `AircraftID`) VALUES
(1, 'Capt. John Smith', 'Captain (Pilot)', 'ATPL, Boeing 777 Type Rating, 12,000 Flying Hours', '+123456789', 1),
(2, 'F/O Sarah Jones', 'First Officer', 'CPL, Boeing 777 Type Rating, 4,500 Flying Hours', '+198765432', 1),
(3, 'Alice Robinson', 'Flight Purser', 'Lead Cabin Crew, Safety Management Certified', '+442079460192', 1),
(4, 'Capt. Ali Khan', 'Captain (Pilot)', 'ATPL, Airbus A320 Type Rating, 8,000 Flying Hours', '+923001234567', 2);

INSERT INTO `maintenance` (`MaintenanceID`, `AircraftID`, `Task_Description`, `Start_Date`, `End_Date`, `Cost`, `Status`) VALUES
(1, 1, 'Engine #2 Fuel Pump Replacement and Landing Gear Lubrication.', '2026-05-10', '2026-05-12', 14500.00, 'Completed'),
(2, 2, 'Routine A-Check, Avionics Software Update, and Cabin Clean.', '2026-05-20', '2026-05-22', 5200.00, 'Completed'),
(3, 3, 'Scheduled C-Check, Wing flap sensor diagnostics.', '2026-05-24', '2026-05-28', 25000.00, 'In Progress');

INSERT INTO `bookings` (`BookingID`, `PassengerID`, `FlightID`, `Seat_No`, `Cost`, `Status`) VALUES
(1, 2, 1, '14A', 750.00, 'Confirmed'),
(2, 3, 1, '14B', 750.00, 'Confirmed'),
(3, 2, 2, '08C', 620.00, 'Confirmed');

INSERT INTO `baggage` (`BaggageID`, `PassengerID`, `FlightID`, `Status`, `Location`) VALUES
(1, 2, 1, 'Checked In', 'JFK Terminal 4 Baggage Belt'),
(2, 3, 1, 'In Transit', 'Flight AMS-001 Cargo Bay'),
(3, 2, 2, 'Claimed', 'DXB Terminal 3 Baggage Claim');

INSERT INTO `passenger_services` (`ServiceID`, `PassengerID`, `FlightID`, `Service_Type`, `Service_Details`, `Service_Time`) VALUES
(1, 2, 1, 'Meal Request', 'Vegetarian Asian Meal (AVML) requested.', '2026-05-24 01:10:00'),
(2, 3, 1, 'Special Assistance', 'Wheelchair assistance requested at departure and arrival.', '2026-05-24 01:15:00');

INSERT INTO `revenue` (`RevenueID`, `Transaction_Date`, `Amount`, `Source`, `Description`) VALUES
(1, '2026-05-24', 750.00, 'Ticket Booking', 'Booking ID #1 (Passenger 2, Flight 1, Seat 14A)'),
(2, '2026-05-24', 750.00, 'Ticket Booking', 'Booking ID #2 (Passenger 3, Flight 1, Seat 14B)'),
(3, '2026-05-24', 620.00, 'Ticket Booking', 'Booking ID #3 (Passenger 2, Flight 2, Seat 08C)');

INSERT INTO `safety_compliance` (`SafetyID`, `Event_Date`, `Description`, `Severity`, `Resolution`) VALUES
(1, '2026-05-15', 'Flight AMS-102 reported minor turbulence near Greenland. No passenger injuries, but some cabin storage lockers unlatched.', 'Low', 'Cabin lockers inspected and latches reinforced by maintenance crew.'),
(2, '2026-05-18', 'JFK Gate bridge slightly touched aircraft fuselage during retraction.', 'Medium', 'Fuselages inspected, superficial paint scratches noted. Deemed airworthy after structural scan.');

INSERT INTO `reports_analytics` (`ReportID`, `Report_Type`, `Generated_Date`, `Details`, `Analysis`) VALUES
(1, 'Revenue Performance Report', '2026-05-24 02:00:00', 'Total sales for May 2026: $2,120.00. Load factor average: 65.3%.', 'Transatlantic routes show 80%+ load factor. Local feeder routes are operating at 50%. Recommend promotional fares for local routes.');

INSERT INTO `employee_tasks` (`TaskID`, `EmployeeID`, `Task_Description`, `Status`) VALUES
(1, 4, 'Complete flight route pre-briefing for Flight 1 (JFK to LHR).', 'Pending'),
(2, 5, 'Follow up with Passenger 2 regarding their feedback on seat choice.', 'Pending'),
(3, 6, 'Reconcile ticket cash register drawer for shift B.', 'Completed');

INSERT INTO `feedback` (`FeedbackID`, `PassengerID`, `Message`, `Status`, `Response`) VALUES
(1, 2, 'The boarding process at JFK was extremely fast, but the vegetarian meal was a bit plain. Overall good experience!', 'Resolved', 'Thank you for your feedback! We have passed your culinary request to our catering vendor to improve meal quality.'),
(2, 3, 'Seat 14B on Boeing 777 has slightly restricted legroom. Please update the seating layout warning.', 'Pending', NULL);

INSERT INTO `notifications` (`NotificationID`, `UserID`, `Message`, `Is_Read`) VALUES
(1, 2, 'Welcome to the Airline Management System! Your booking for Flight JFK-LHR is confirmed.', 0),
(2, 4, 'Task assigned: Complete flight route pre-briefing for Flight 1.', 0);

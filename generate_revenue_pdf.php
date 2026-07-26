<?php
// generate_revenue_pdf.php - Printable Revenue Statement
session_start();
require_once 'db.php';

// Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

try {
    $stmt = $pdo->query("SELECT * FROM revenue ORDER BY Transaction_Date DESC");
    $transactions = $stmt->fetchAll();
    
    $totalRevenue = 0;
    foreach ($transactions as $tx) {
        $totalRevenue += $tx['Amount'];
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Revenue Report - Airline Management System</title>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            color: #333;
            background-color: #fff;
            margin: 0;
            padding: 40px;
            line-height: 1.5;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #00f2fe;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #1565c0;
            text-transform: uppercase;
        }
        .report-info {
            text-align: right;
            font-size: 13px;
            color: #666;
        }
        .summary-box {
            background-color: #f5fafd;
            border: 1px solid #b3e5fc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .summary-title {
            font-size: 14px;
            color: #0277bd;
            text-transform: uppercase;
            font-weight: bold;
        }
        .summary-value {
            font-size: 28px;
            font-weight: bold;
            color: #2e7d32;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th {
            background-color: #f2f2f2;
            color: #333;
            text-align: left;
            padding: 12px;
            font-size: 13px;
            font-weight: bold;
            border-bottom: 2px solid #ccc;
        }
        td {
            padding: 12px;
            font-size: 13px;
            border-bottom: 1px solid #eee;
        }
        .no-print-btn {
            display: inline-block;
            background-color: #007bf5;
            color: #fff;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .no-print-btn:hover {
            background-color: #0056b3;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right;">
        <a href="#" onclick="window.print(); return false;" class="no-print-btn">Print Report / Save to PDF</a>
    </div>

    <div class="header">
        <div>
            <div class="logo">AMS INTL</div>
            <div style="font-size: 12px; color: #777; margin-top: 5px;">AIRLINE MANAGEMENT SYSTEM OPERATIONS</div>
        </div>
        <div class="report-info">
            <strong>Statement:</strong> Revenue Analytics<br>
            <strong>Date Generated:</strong> <?php echo date('M d, Y h:i A'); ?><br>
            <strong>Status:</strong> Audited Official
        </div>
    </div>

    <h2>Financial Performance Statement</h2>
    <p style="font-size: 14px; color: #555;">This document represents a comprehensive audited list of transaction records processed by the Airline Management System (AMS) portal.</p>

    <div class="summary-box">
        <div>
            <div class="summary-title">Total Operational Income</div>
            <div style="font-size: 12px; color: #777; margin-top: 4px;">Sum of ticketing, baggage, and service charges.</div>
        </div>
        <div class="summary-value">
            $<?php echo number_format($totalRevenue, 2); ?>
        </div>
    </div>

    <h3>Transaction Detail Ledger</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Transaction Date</th>
                <th>Transaction Source</th>
                <th>Description</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($transactions): ?>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td>#<?php echo $tx['RevenueID']; ?></td>
                        <td><?php echo $tx['Transaction_Date']; ?></td>
                        <td><strong><?php echo htmlspecialchars($tx['Source']); ?></strong></td>
                        <td><?php echo htmlspecialchars($tx['Description']); ?></td>
                        <td style="text-align: right; font-weight: bold; color: #2e7d32;">
                            $<?php echo number_format($tx['Amount'], 2); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #999;">No transaction ledger items exist.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div style="margin-top: 50px; border-top: 1px solid #ccc; padding-top: 20px; display: flex; justify-content: space-between; font-size: 11px; color: #888;">
        <div>Prepared by: System Autogenerated Ledger</div>
        <div>Authorized Signature: ___________________________</div>
    </div>

    <script>
        // Trigger print immediately on window load
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>

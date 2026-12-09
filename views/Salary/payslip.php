<?php
session_start();
require_once '../../config/config.php';
require_once '../../config/database.php';
require_once '../../classes/Database.php';
require_once '../../classes/Security.php';
require_once '../../classes/SalaryPayment.php';
require_once '../../classes/Employee.php';
require_once '../../classes/CompanyProfile.php';
require_once '../../classes/Attendance.php';

if (!isset($_SESSION['id'])) {
    die("Unauthorized Access");
}

$id = $_GET['id'] ?? null;
if (!$id) {
    die("Invalid Payment ID");
}

$companyId = $_SESSION['company_id'] ?? 1;

$db = new Database();

// Fetch Company Profile
$companyQuery = "SELECT name, address, mobile_number_1, email FROM company_profile WHERE company_id = ?";
$stmt = $db->prepareSelect($companyQuery, [$companyId]);
$company = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Salary Payment
$paymentObj = new SalaryPayment($id);
if (!$paymentObj->id || $paymentObj->company_id != $companyId) {
    die("Payment not found");
}

// Fetch Employee details
$empObj = new Employee($paymentObj->employee_id);
if (!$empObj->id) {
    die("Employee not found");
}

// Check if we can calculate OT Pay to show
$attendance = new Attendance();
$attSummary = $attendance->getEmployeeAttendanceSummary($companyId, $empObj->id, $paymentObj->month, $paymentObj->year);
$otHours = $attSummary['total_ot_hours'] ?? 0;
$otRate = $empObj->ot_rate ?? 0;
$otPay = $paymentObj->ot_amount !== null ? (float)$paymentObj->ot_amount : $otHours * $otRate;
$basicPay = $paymentObj->basic_amount !== null ? (float)$paymentObj->basic_amount : $paymentObj->gross_amount - $otPay; // rough estimate if it's daily or monthly
if ($basicPay < 0) $basicPay = $paymentObj->gross_amount;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip - <?= htmlspecialchars($empObj->name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', sans-serif;
        }
        .payslip-container {
            width: 148mm; /* Half A4 width */
            height: 210mm; /* Half A4 height */
            margin: 20px auto;
            background: #fff;
            padding: 20mm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .company-details {
            font-size: 12px;
            color: #7f8c8d;
        }
        .payslip-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0;
            text-transform: uppercase;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
        }
        .details-table, .salary-table {
            width: 100%;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .details-table td {
            padding: 5px;
        }
        .details-table .label {
            font-weight: bold;
            width: 30%;
        }
        .salary-table th {
            background-color: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
            padding: 10px;
            text-align: left;
        }
        .salary-table td {
            border-bottom: 1px solid #dee2e6;
            padding: 10px;
        }
        .total-row {
            font-weight: bold;
            font-size: 16px;
        }
        .total-row td {
            border-top: 2px solid #2c3e50;
            border-bottom: none;
        }
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            text-align: center;
            width: 45%;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 40px;
            padding-top: 5px;
            font-size: 12px;
        }
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
        }
        @media print {
            body { background: #fff; margin: 0; }
            .payslip-container {
                margin: 0;
                box-shadow: none;
                width: 100%;
                height: 100%;
            }
            .print-btn { display: none; }
            @page {
                size: A5;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <button class="btn btn-primary print-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Payslip
    </button>

    <div class="payslip-container">
        <!-- Header -->
        <div class="text-center">
            <div class="company-name"><?= htmlspecialchars($company['name'] ?? 'Company Name') ?></div>
            <div class="company-details">
                <?= htmlspecialchars($company['address'] ?? '') ?><br>
                Phone: <?= htmlspecialchars($company['mobile_number_1'] ?? '') ?> | Email: <?= htmlspecialchars($company['email'] ?? '') ?>
            </div>
        </div>

        <div class="payslip-title">Payslip for <?= htmlspecialchars($paymentObj->period_note) ?></div>

        <!-- Employee Details -->
        <table class="details-table">
            <tr>
                <td class="label">Employee Name:</td>
                <td><?= htmlspecialchars($empObj->name) ?></td>
            </tr>
            <tr>
                <td class="label">Employee ID:</td>
                <td>EMP-<?= str_pad($empObj->id, 4, '0', STR_PAD_LEFT) ?></td>
            </tr>
            <tr>
                <td class="label">Payment Date:</td>
                <td><?= htmlspecialchars($paymentObj->payment_date) ?></td>
            </tr>
        </table>

        <!-- Earnings -->
        <table class="salary-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="text-end">Amount (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Basic Pay (<?= htmlspecialchars($empObj->salary_type) ?>)</td>
                    <td class="text-end"><?= number_format($basicPay, 2) ?></td>
                </tr>
                <?php if ($otPay > 0): ?>
                <tr>
                    <td>Overtime (<?= $otHours ?> hrs @ Rs.<?= number_format($otRate, 2) ?>/hr)</td>
                    <td class="text-end"><?= number_format($otPay, 2) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td><strong>Gross Earnings</strong></td>
                    <td class="text-end"><strong><?= number_format($paymentObj->gross_amount, 2) ?></strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Deductions -->
        <?php if ($paymentObj->advance_deducted > 0 || ($paymentObj->other_deductions ?? 0) > 0): ?>
        <table class="salary-table">
            <thead>
                <tr>
                    <th>Deductions</th>
                    <th class="text-end">Amount (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <tr><td>Other deductions</td><td class="text-end">-<?= number_format($paymentObj->other_deductions ?? 0, 2) ?></td></tr>
                <tr>
                    <td>Advance Deducted</td>
                    <td class="text-end">-<?= number_format($paymentObj->advance_deducted, 2) ?></td>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Net Pay -->
        <table class="salary-table mt-4">
            <tr class="total-row">
                <td>NET PAYABLE</td>
                <td class="text-end text-success">Rs. <?= number_format($paymentObj->net_amount, 2) ?></td>
            </tr>
        </table>

        <table class="salary-table"><tr><td>Amount paid</td><td class="text-end">Rs. <?= number_format($paymentObj->amount,2) ?></td></tr><tr><td>Remaining payable</td><td class="text-end">Rs. <?= number_format($paymentObj->remaining_amount ?? 0,2) ?></td></tr></table>
        <!-- Signatures -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">Employer Signature</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Employee Signature</div>
            </div>
        </div>
    </div>

</body>
</html>

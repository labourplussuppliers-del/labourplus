<?php
include('../../backend/config.php');

$payment_id = mysqli_real_escape_string($conn, $_GET['payment_id'] ?? '');
if (!$payment_id) { die("Invalid Request: ID missing."); }

// Main Query
$query = "SELECT p.*, o.full_name, v.reg_no, v.lp_rent, d.district_name, t.tehsil_name,
          (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
           AND status = 'Present' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_presents,
          (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
           AND status = 'Absent' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_absents,
          (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
           AND status = 'Maintenance' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_maintenance
          FROM vehicle_owner_payments p
          JOIN vehicle_owners o ON p.owner_id = o.owner_id
          JOIN vehicles v ON p.vehicle_id = v.vehicle_id
          LEFT JOIN districts d ON p.district_id = d.district_id
          LEFT JOIN tehsils t ON v.tehsil_id = t.tehsil_id
          WHERE p.payment_id = '$payment_id'";

$res = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($res);

if (!$data) { die("Record not found!"); }

// --- LIVE CALCULATIONS ---
$billing_month = $data['billing_month'];
$days_in_month = (int)date('t', strtotime($billing_month . "-01"));
$fixed_rent = (float)($data['fixed_rent'] ?? 0);
$bonus = (float)($data['bonus'] ?? 0);
$paid_amount = (float)($data['paid_amount'] ?? 0);

$live_presents = (int)$data['live_presents'];
$total_absents = (int)$data['live_absents'] + (int)$data['live_maintenance'];

$per_day_rate = ($days_in_month > 0) ? ($fixed_rent / $days_in_month) : 0;
$live_deduction = round($total_absents * $per_day_rate);
$live_total_payable = ($fixed_rent + $bonus) - $live_deduction;
$live_remaining = $live_total_payable - $paid_amount;

// --- PREVIOUS REMAINING LOGIC ---
$owner_id = $data['owner_id'];
$prev_query = "SELECT 
                SUM((fixed_rent + bonus) - (ROUND(((SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id AND status IN ('Absent', 'Maintenance') AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) * (fixed_rent / DAY(LAST_DAY(STR_TO_DATE(CONCAT(p.billing_month, '-01'), '%Y-%m-%d')))))))) as total_payable_past,
                SUM(paid_amount) as total_paid_past
               FROM vehicle_owner_payments p
               WHERE owner_id = '$owner_id' 
               AND billing_month < '$billing_month'";

$prev_res = mysqli_query($conn, $prev_query);
$prev_data = mysqli_fetch_assoc($prev_res);
$previous_remaining = (float)($prev_data['total_payable_past'] ?? 0) - (float)($prev_data['total_paid_past'] ?? 0);
if($previous_remaining < 0) { $previous_remaining = 0; }

$grand_total_remaining = $live_remaining + $previous_remaining;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Slip - <?php echo $data['reg_no']; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .slip-container { max-width: 800px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #e0e0e0; }
        .slip-header { background: linear-gradient(135deg, #0d6efd 0%, #004dc0 100%); color: white; padding: 30px; text-align: center; }
        .slip-body { padding: 40px; }
        .info-label { color: #6c757d; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .info-value { color: #212529; font-weight: 600; font-size: 1.1rem; }
        .stats-card { background: #f8f9fa; border-radius: 8px; padding: 20px; border-left: 4px solid #0d6efd; margin-bottom: 30px; }
        .table-custom { margin-top: 20px; }
        .table-custom th { background-color: #f8f9fa; color: #495057; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 1px; border-top: none; }
        .amount-highlight { font-size: 1.5rem; font-weight: 700; color: #0d6efd; }
        .history-title { background: #f0f4ff; padding: 10px 15px; border-radius: 5px; border-left: 4px solid #0d6efd; font-weight: 600; margin-top: 30px; margin-bottom: 15px; font-size: 0.9rem; }
        .footer-note { border-top: 1px solid #eee; padding-top: 20px; margin-top: 30px; color: #999; font-size: 0.85rem; }
        @media print { .no-print { display: none; } .slip-container { margin: 0; box-shadow: none; border: none; } body { background: #fff; } }
    </style>
</head>
<body>

<div class="container text-end no-print mt-4">
    <button class="btn btn-dark shadow-sm" onclick="window.print()"><i class="ri-printer-line"></i> Print Slip</button>
</div>

<div class="slip-container">
    <div class="slip-header">
        <h2 class="mb-1 fw-bold">LABOUR PLUS</h2>
        <p class="mb-0 opacity-75">Professional Fleet Management System</p>
    </div>

    <div class="slip-body">
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="info-label">Owner Name</div>
                <div class="info-value"><?php echo ucwords($data['full_name']); ?></div>
            </div>
            <div class="col-md-4 text-center">
                <div class="info-label">Vehicle Reg No</div>
                <div class="info-value text-primary"><?php echo strtoupper($data['reg_no']); ?></div>
            </div>
            <div class="col-md-4 text-end">
                <div class="info-label">Billing Month</div>
                <div class="info-value"><?php echo date('F Y', strtotime($billing_month)); ?></div>
            </div>
        </div>

        <div class="stats-card">
            <div class="row text-center">
                <div class="col-4 border-end">
                    <div class="info-label">Presents</div>
                    <div class="text-success fw-bold h4 mb-0"><?php echo $live_presents; ?></div>
                </div>
                <div class="col-4 border-end">
                    <div class="info-label">Absents</div>
                    <div class="text-danger fw-bold h4 mb-0"><?php echo $total_absents; ?></div>
                </div>
                <div class="col-4">
                    <div class="info-label">Total Days</div>
                    <div class="text-dark fw-bold h4 mb-0"><?php echo $days_in_month; ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th class="text-center">Rate/Month</th>
                        <th class="text-center">Deductions</th>
                        <th class="text-end">Total Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="py-3">
                            <span class="fw-bold">Vehicle Rent</span><br>
                            <small class="text-muted">Monthly fixed rental charges</small>
                        </td>
                        <td class="text-center py-3">Rs. <?php echo number_format($fixed_rent); ?></td>
                        <td class="text-center py-3 text-danger">- Rs. <?php echo number_format($live_deduction); ?></td>
                        <td class="text-end py-3 fw-bold">Rs. <?php echo number_format($fixed_rent - $live_deduction); ?></td>
                    </tr>
                    <?php if($bonus > 0): ?>
                    <tr>
                        <td class="py-2">Bonus / Incentives</td>
                        <td class="text-center">--</td>
                        <td class="text-center">--</td>
                        <td class="text-end text-success">+ Rs. <?php echo number_format($bonus); ?></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <td colspan="3" class="text-end fw-bold py-3">NET PAYABLE (CURRENT):</td>
                        <td class="text-end py-3"><span class="amount-highlight">Rs. <?php echo number_format($live_total_payable); ?></span></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="history-title">Payment History (Dates)</div>
        <table class="table table-sm align-middle mb-4">
            <thead class="small text-muted">
                <tr>
                    <th>DATE</th>
                    <th class="text-center">METHOD / STATUS</th>
                    <th class="text-end">AMOUNT PAID</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo isset($data['payment_date']) ? date('d-M-Y', strtotime($data['payment_date'])) : date('d-M-Y', strtotime($data['updated_at'])); ?></td>
                    <td class="text-center text-muted">
                        <?php echo $data['payment_method'] ?? 'Cash'; ?> | 
                        <span class="small"><?php echo $data['status']; ?></span>
                    </td>
                    <td class="text-end fw-bold text-success">Rs. <?php echo number_format($paid_amount, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Summary Totals with Previous Remaining -->
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="p-3 border rounded bg-light shadow-sm">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Previous Remaining:</span>
                        <span class="fw-bold">Rs. <?php echo number_format($previous_remaining); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted small">Current Month Remaining:</span>
                        <span class="fw-bold">Rs. <?php echo number_format($live_remaining); ?></span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold text-dark">TOTAL OUTSTANDING:</span>
                        <span class="fw-bold text-danger fs-5">Rs. <?php echo number_format($grand_total_remaining); ?></span>
                    </div>
                </div>
            </div>
           
        </div>

        <div class="footer-note text-center">
            <p class="mb-1">This is a system-generated document and does not require a physical signature.</p>
            <p>Generated on: <?php echo date('d M, Y | h:i A'); ?></p>
        </div>
    </div>
</div>

</body>
</html>
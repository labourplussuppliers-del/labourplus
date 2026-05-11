<?php
include('../../backend/config.php');

// URL se payment_id uthayen
$id = mysqli_real_escape_string($conn, $_GET['payment_id'] ?? $_GET['id']);

if (!$id) { die("Invalid Request"); }

// --- STEP 1: FETCH DATA ---
$query = "SELECT p.*, o.full_name, v.reg_no, d.district_name, t.tehsil_name 
          FROM vehicle_owner_payments p
          JOIN vehicle_owners o ON p.owner_id = o.owner_id
          JOIN vehicles v ON p.vehicle_id = v.vehicle_id
          JOIN districts d ON p.district_id = d.district_id
          JOIN tehsils t ON v.tehsil_id = t.tehsil_id
          WHERE p.payment_id = '$id'";

$res = mysqli_query($conn, $query);
$data = mysqli_fetch_assoc($res); // Variable name changed from $d to $data

if (!$data) { die("Record not found!"); }

// --- STEP 2: DYNAMIC CALCULATIONS ---
$billing_month = $data['billing_month']; 
$total_days_in_month = date('t', strtotime($billing_month . "-01")); 
$fixed_rent = $data['fixed_rent'];

$per_day = ($total_days_in_month > 0) ? ($fixed_rent / $total_days_in_month) : 0; 

$presents = $data['total_presents'] ?? 0;
$earned_rent = $presents * $per_day;

$absents = $data['total_absents'] ?? 0;
$maintenance = $data['total_maintenance'] ?? 0;
$total_naga = $absents + $maintenance;

$prev_baqaya = $data['prev_baqaya'] ?? 0;
// Net Earnings = Earned Rent + Bonus (if any)
$net_earnings = $earned_rent + ($data['bonus_amount'] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $id; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .invoice-card { background: white; border-radius: 15px; max-width: 850px; margin: 30px auto; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .header-title { color: #2d3748; font-weight: 800; letter-spacing: -1px; }
        .info-box { background: #f8fafc; border-radius: 12px; padding: 20px; border-left: 5px solid #6366f1; }
        .table thead { background: #6366f1; color: white; }
        .table th { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; border: none; }
        .section-tag { border-left: 4px solid #6366f1; padding-left: 15px; color: #4a5568; font-weight: 700; margin-bottom: 20px; background: #eef2ff; padding-top: 8px; padding-bottom: 8px; border-radius: 0 8px 8px 0; }
        .total-row { font-size: 1.2rem; font-weight: 800; border-top: 2px solid #edf2f7; padding-top: 15px; }
        @media print { .no-print { display: none; } body { background: white; } .invoice-card { box-shadow: none; margin: 0; max-width: 100%; } }
    </style>
</head>
<body>

<div class="container no-print text-end mt-4" style="max-width: 850px;">
    <button onclick="window.print()" class="btn btn-primary shadow-sm"><i class="ri-printer-line"></i> Print Slip</button>
</div>

<div class="invoice-card">
    <div class="d-flex justify-content-between align-items-start mb-5">
        <div>
            <h1 class="header-title mb-0">LABOUR PLUS</h1>
            <p class="text-muted small">Vehicle Management System</p>
        </div>
        <div class="text-end">
            <h5 class="mb-0 fw-bold">Invoice #<?php echo $id; ?></h5>
            <p class="text-primary fw-bold mb-0"><?php echo date('F Y', strtotime($billing_month)); ?></p>
        </div>
    </div>

    <div class="info-box mb-5">
        <div class="row">
            <div class="col-6 border-end">
                <p class="mb-1 small text-muted text-uppercase fw-bold">Owner Details</p>
                <h6 class="mb-1 fw-bold"><?php echo ucwords($data['full_name']); ?></h6>
                <p class="mb-0 text-muted">Vehicle No: <span class="text-dark fw-bold"><?php echo $data['reg_no']; ?></span></p>
            </div>
            <div class="col-6 ps-4">
                <p class="mb-1 small text-muted text-uppercase fw-bold">Location</p>
                <h6 class="mb-1 fw-bold"><?php echo $data['district_name']; ?></h6>
                <p class="mb-0 text-muted">Tehsil/Site: <span class="text-dark fw-bold"><?php echo $data['tehsil_name']; ?></span></p>
            </div>
        </div>
    </div>

    <div class="section-tag">Rent & Attendance Calculation</div>
    <table class="table table-hover mb-5">
        <thead>
            <tr>
                <th class="ps-3">Description</th>
                <th class="text-center">Days / Units</th>
                <th class="text-end pe-3">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="ps-3">Monthly Fixed Rent (<?php echo $total_days_in_month; ?> Days)</td>
                <td class="text-center">-</td>
                <td class="text-end pe-3"><?php echo number_format($data['fixed_rent'], 2); ?></td>
            </tr>
            <tr>
                <td class="ps-3 text-muted">Earned Rent (Based on Presents)</td>
                <td class="text-center"><?php echo $presents; ?> Presents</td>
                <td class="text-end pe-3"><?php echo number_format($earned_rent, 2); ?></td>
            </tr>
            <tr class="text-danger">
                <td class="ps-3 fw-bold">Absent Deduction (-)</td>
                <td class="text-center"><?php echo $total_naga; ?> Absents</td>
                <td class="text-end pe-3">- <?php echo number_format($data['deduction'], 2); ?></td>
            </tr>
            <tr class="bg-light fw-bold">
                <td class="ps-3">Net Earnings This Month (Subtotal)</td>
                <td class="text-center">-</td>
                <td class="text-end pe-3">Rs. <?php echo number_format($net_earnings - $data['deduction'], 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="section-tag">Payment History (Dates)</div>
    <table class="table mb-5">
        <thead>
            <tr>
                <th class="ps-3">Date</th>
                <th class="text-center">Method / Status</th>
                <th class="text-end pe-3">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="ps-3"><?php echo date('d-M-Y', strtotime($data['created_at'])); ?></td>
                <td class="text-center">Cash | <span class="small text-muted"><?php echo $data['status']; ?></span></td>
                <td class="text-end pe-3 text-success fw-bold">Rs. <?php echo number_format($data['paid_amount'], 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-muted">This Month Net Earnings:</span>
                <span class="fw-bold">Rs. <?php echo number_format($net_earnings - $data['deduction'], 2); ?></span>
            </div>
            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                <span class="text-muted">Previous Arrears (Baqaya):</span>
                <span class="fw-bold">Rs. <?php echo number_format($prev_baqaya, 2); ?></span>
            </div>
            <div class="d-flex justify-content-between total-row mb-3">
                <span>Gross Total Payable:</span>
                <span class="text-dark">Rs. <?php echo number_format($data['total_payable'], 2); ?></span>
            </div>
            <div class="d-flex justify-content-between text-success fw-bold mb-2">
                <span>Total Paid (Month):</span>
                <span>Rs. <?php echo number_format($data['paid_amount'], 2); ?></span>
            </div>
            <div class="d-flex justify-content-between text-danger fw-bold fs-5">
                <span>Closing Balance (Remaining):</span>
                <span>Rs. <?php echo number_format($data['remaining_balance'], 2); ?></span>
            </div>
        </div>
    </div>
</div>

</body>
</html>
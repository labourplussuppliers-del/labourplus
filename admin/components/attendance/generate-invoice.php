<?php
if (!isset($conn)) {
    $config_path = dirname(__DIR__, 2) . '/backend/config.php';
    if (file_exists($config_path)) {
        include($config_path);
    } else {
        include('../../../backend/config.php');
    }
}

if (!$conn) {
    die("<div class='alert alert-danger'>Database Connection Failed.</div>");
}

// Filters URL se lena
$dist_id   = $_GET['district_id'] ?? '';
$teh_id    = $_GET['tehsil_id'] ?? '';
$fuel      = $_GET['fuel_type'] ?? '';
$reg_no    = $_GET['reg_no'] ?? '';
$start_dt  = $_GET['start_date'] ?? date('Y-m-01');
$end_dt    = $_GET['end_date'] ?? date('Y-m-t');

// Query: Company Rent fetch karne ke liye
$sql = "SELECT 
            v.vehicle_id, 
            v.reg_no, 
            v.fuel_type, 
            v.company_rent, 
            COUNT(CASE WHEN ra.status = 'Present' THEN 1 END) as total_presents
        FROM vehicles v
        LEFT JOIN rental_attendance ra ON v.vehicle_id = ra.vehicle_id 
             AND ra.attendance_date BETWEEN '$start_dt' AND '$end_dt'
        WHERE v.status = 'active'";

if (!empty($dist_id)) $sql .= " AND v.district_id = '$dist_id'";
if (!empty($teh_id))  $sql .= " AND v.tehsil_id = '$teh_id'";
if (!empty($fuel))    $sql .= " AND v.fuel_type = '$fuel'";
if (!empty($reg_no))  $sql .= " AND v.reg_no LIKE '%$reg_no%'";

$sql .= " GROUP BY v.vehicle_id ORDER BY v.reg_no ASC";
$result = $conn->query($sql);
?>

<div class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h5 class="fw-bold m-0 text-success">
            <i class="ri-file-list-3-line me-2"></i>Company Rental Invoice
        </h5>
        <div class="d-flex gap-2">
            <button type="button" onclick="loadContent('components/attendance/attendance-list.php')" class="btn btn-light border rounded-pill px-4 shadow-sm"
                style="transition: all 0.3s ease;">
                <i class="ri-arrow-left-line me-1"></i> Back to List
            </button>
            <button onclick="window.print()" class="btn btn-dark shadow-sm rounded-pill px-4">
                <i class="ri-printer-line"></i> Print
            </button>
        </div>
    </div>

    <div class="d-none d-print-block text-center mb-4">
        <h2 class="fw-bold">LABOUR PLUS</h2>
        <h5 class="text-uppercase border-bottom d-inline-block pb-1">Company Rent Invoice</h5>
        <p>Period: <?= $start_dt ?> to <?= $end_dt ?></p>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle text-center" id="invoiceTable">
            <thead class="bg-success text-white">
                <tr>
                    <th>S#</th>
                    <th>Reg Number</th>
                    <th>Fuel</th>
                    <th>Working Days</th>
                    <th>Rate/Month (Company)</th>
                    <th>Per Day Rent</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grand_total = 0;
                $sn = 1;
                while($row = $result->fetch_assoc()): 
                    $comp_monthly = (float)$row['company_rent'];
                    $presents     = (int)$row['total_presents'];
                    
                    // Calculation based on Company Rent
                    $per_day    = $comp_monthly / 30;
                    $line_total = $per_day * $presents;
                    $grand_total += $line_total;
                ?>
                <tr>
                    <td><?= $sn++ ?></td>
                    <td class="fw-bold text-dark"><?= $row['reg_no'] ?></td>
                    <td><?= $row['fuel_type'] ?></td>
                    <td class="fw-bold"><?= $presents ?></td>
                    <td><?= number_format($comp_monthly, 0) ?></td>
                    <td><?= number_format($per_day, 2) ?></td>
                    <td class="fw-bold text-success"><?= number_format($line_total, 2) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot class="bg-success text-white">
                <tr style="font-size: 1.15rem;">
                    <th colspan="6" class="text-end px-4" style="color: white !important; background-color: #198754 !important;">Total Amount Payable:</th>
                    <th class="text-center" style="color: white !important; background-color: #198754 !important;">
                        <?= number_format($grand_total, 2) ?>
                    </th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<style>
    @media print {
        .no-print { display: none !important; }
        
        /* Forcefully showing colors and text in print */
        .bg-success {
            background-color: #198754 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        
        th, td {
            border: 1px solid #000 !important; /* Print mein border clear nazar aye */
        }

        tfoot th {
            color: white !important;
            background-color: #198754 !important;
            -webkit-print-color-adjust: exact !important;
        }
        
        /* Ensuring text is not white-on-white */
        .text-white {
            color: white !important;
        }
    }
</style>
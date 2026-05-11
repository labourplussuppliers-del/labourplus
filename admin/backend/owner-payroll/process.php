<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../config.php');

$action = $_POST['action'] ?? '';

// --- Dropdowns Code (Tehsil, Owner, Vehicle) ---
if ($action == 'get_tehsils') {
    $dist_id = mysqli_real_escape_string($conn, $_POST['dist_id']);
    $query = "SELECT * FROM tehsils WHERE district_id = '$dist_id'";
    $res = mysqli_query($conn, $query);
    echo '<option value="">-- Select Tehsil --</option>';
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<option value='{$row['tehsil_id']}'>{$row['tehsil_name']}</option>";
    }
    exit;
}
if ($action == 'get_owners') {
    $teh_id = mysqli_real_escape_string($conn, $_POST['teh_id']);
    $query = "SELECT * FROM vehicle_owners WHERE tehsil_id = '$teh_id'";
    $res = mysqli_query($conn, $query);
    echo '<option value="">-- Select Owner --</option>';
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<option value='{$row['owner_id']}'>{$row['full_name']}</option>";
    }
    exit;
}
if ($action == 'get_vehicles') {
    $owner_id = mysqli_real_escape_string($conn, $_POST['owner_id']);
    $query = "SELECT vehicle_id, reg_no FROM vehicles WHERE owner_id = '$owner_id'";
    $res = mysqli_query($conn, $query);
    echo '<option value="">-- Select Vehicle --</option>';
    while ($row = mysqli_fetch_assoc($res)) {
        echo "<option value='{$row['vehicle_id']}'>{$row['reg_no']}</option>";
    }
    exit;
}

// --- 4. FETCH DETAILS (CRITICAL FIX: Added Absents in JSON) ---
if ($action == 'get_payroll_details') {
    header('Content-Type: application/json');
    $vehicle_id = mysqli_real_escape_string($conn, $_POST['vehicle_id']);
    $month = mysqli_real_escape_string($conn, $_POST['month']); // Format: '2026-02'

    // 1. Selected month ke total days nikalna (Dynamic: 28, 29, 30, 31)
    $total_days_in_month = date('t', strtotime($month . "-01"));

    // 2. Attendance Fetch
    $att_q = "SELECT 
                COUNT(CASE WHEN status = 'Present' THEN 1 END) as presents,
                COUNT(CASE WHEN status = 'Absent' THEN 1 END) as absents,
                COUNT(CASE WHEN status = 'Maintenance' THEN 1 END) as maintenance
              FROM rental_attendance 
              WHERE vehicle_id = '$vehicle_id' AND attendance_date LIKE '$month%'";
    $att_res = mysqli_query($conn, $att_q);
    $att = mysqli_fetch_assoc($att_res);

    // 3. Vehicle Rent Fetch
    $veh_res = mysqli_query($conn, "SELECT lp_rent FROM vehicles WHERE vehicle_id = '$vehicle_id'");
    $veh = mysqli_fetch_assoc($veh_res);
    $fixed_rent = $veh['lp_rent'] ?? 0;

    // 4. Dynamic Deduction Calculation
    // Ab ye 30 par divide nahi karega, balkey month ke actual dino par karega
    $per_day_rate = $fixed_rent / $total_days_in_month;

    $total_naga = ($att['absents'] ?? 0) + ($att['maintenance'] ?? 0);
    $auto_deduction = $per_day_rate * $total_naga;

    echo json_encode([
        'status' => 'success',
        'month_days' => $total_days_in_month, // JS ko batane ke liye
        'presents' => $att['presents'] ?? 0,
        'absents' => $att['absents'] ?? 0,
        'maintenance' => $att['maintenance'] ?? 0,
        'rent_amount' => $fixed_rent,
        'auto_deduction' => round($auto_deduction, 2)
    ]);
    exit;
}
    // --- 5. LIST PAYROLL (Cleaned: Sirf aik Remaining Balance) ---
if ($action == 'list_payroll') {
    $search = mysqli_real_escape_string($conn, $_POST['search_query'] ?? '');
    $month = mysqli_real_escape_string($conn, $_POST['billing_month'] ?? '');
    
    $where = " WHERE 1=1";
    if ($search) $where .= " AND (o.full_name LIKE '%$search%' OR v.reg_no LIKE '%$search%')";
    if ($month)  $where .= " AND p.billing_month = '$month'";

    // GROUP BY p.vehicle_id se duplicates khatam ho jayenge
    // SUM(p.paid_amount) se saari installments jama ho jayengi
    $query = "SELECT 
                p.payment_id, p.owner_id, p.vehicle_id, p.billing_month, 
                p.fixed_rent, p.bonus, p.deduction, p.total_payable,
                SUM(p.paid_amount) as total_paid_amount, 
                p.status, o.full_name, v.reg_no,
                (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
                 AND status = 'Present' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_presents,
                (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
                 AND status = 'Absent' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_absents,
                (SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id 
                 AND status = 'Maintenance' AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) as live_maintenance
              FROM vehicle_owner_payments p
              JOIN vehicle_owners o ON p.owner_id = o.owner_id
              JOIN vehicles v ON p.vehicle_id = v.vehicle_id
              $where 
              GROUP BY p.vehicle_id, p.billing_month
              ORDER BY p.payment_id DESC";

    $res = mysqli_query($conn, $query);

    if ($res && mysqli_num_rows($res) > 0) {
        while ($row = mysqli_fetch_assoc($res)) {
            // --- 1. CURRENT MONTH CALCULATIONS ---
            $billing_month = $row['billing_month'];
            $days_in_month = date('t', strtotime($billing_month . "-01")); 

            $live_presents = (int)($row['live_presents'] ?? 0);
            $total_naga = (int)($row['live_absents'] ?? 0) + (int)($row['live_maintenance'] ?? 0);

            $fixed_rent = (float)($row['fixed_rent'] ?? 0);
            $bonus = (float)($row['bonus'] ?? 0);
            $per_day_rate = ($days_in_month > 0) ? ($fixed_rent / $days_in_month) : 0;

            $live_deduction = round($total_naga * $per_day_rate);
            $live_net_payable = ($fixed_rent + $bonus) - $live_deduction;
            
            // Ab hum SUM wala paid amount use kar rahe hain
            $paid_amount = (float)($row['total_paid_amount'] ?? 0);
            $live_remaining = $live_net_payable - $paid_amount;

            // --- 2. PREVIOUS REMAINING LOGIC ---
            $owner_id = $row['owner_id'];
            $prev_query = "SELECT 
                            SUM((fixed_rent + bonus) - (ROUND(((SELECT COUNT(*) FROM rental_attendance WHERE vehicle_id = p.vehicle_id AND status IN ('Absent', 'Maintenance') AND DATE_FORMAT(attendance_date, '%Y-%m') = p.billing_month) * (fixed_rent / DAY(LAST_DAY(STR_TO_DATE(CONCAT(p.billing_month, '-01'), '%Y-%m-%d')))))))) as total_payable_past,
                            SUM(paid_amount) as total_paid_past
                           FROM vehicle_owner_payments p
                           WHERE owner_id = '$owner_id' 
                           AND billing_month < '$billing_month'";
            
            $prev_res = mysqli_query($conn, $prev_query);
            $prev_data = mysqli_fetch_assoc($prev_res);
            $prev_remaining = (float)($prev_data['total_payable_past'] ?? 0) - (float)($prev_data['total_paid_past'] ?? 0);
            if ($prev_remaining < 0) $prev_remaining = 0;

            // --- 3. FINAL TOTAL ---
            $grand_total_remaining = $live_remaining + $prev_remaining;

            // Badge aur Status Logic
            $st = $row['status'];
            if ($grand_total_remaining <= 0) {
                $badge = 'bg-success';
                $display_status = 'Full Paid';
            } elseif ($paid_amount > 0) {
                $badge = 'bg-warning text-dark';
                $display_status = "Pending: Rs. " . number_format($grand_total_remaining);
            } else {
                $badge = 'bg-danger';
                $display_status = "Unpaid: Rs. " . number_format($grand_total_remaining);
            }

            echo "<tr>
                <td class='ps-4'>
                    <div class='fw-bold text-dark'>" . ucwords($row['full_name']) . "</div>
                    <div class='small text-muted'>{$row['reg_no']}</div>
                </td>
                <td class='text-center'>
                    <span class='badge bg-light text-dark border'>P: $live_presents | A: $total_naga</span>
                </td>
                <td class='fw-bold text-dark text-center'>Rs. " . number_format($fixed_rent) . "</td>
                <td class='text-danger fw-bold text-center'>-Rs. " . number_format($live_deduction) . "</td>
                <td class='text-primary fw-bold text-center'>Rs. " . number_format($live_net_payable) . "</td>
                <td class='text-success fw-bold text-center text-decoration-underline' title='Sari installments ka total'>
                    Rs. " . number_format($paid_amount) . "
                </td>
                <td class='text-danger fw-bold text-center'>
                    <div class='mb-0'>Rs. " . number_format($grand_total_remaining) . "</div>
                    " . ($prev_remaining > 0 ? "<small class='text-muted' style='font-size:10px;'>Incl. Prev: ".number_format($prev_remaining)."</small>" : "") . "
                </td>
                <td class='text-center'><span class='badge $badge px-3'>$display_status</span></td>
                <td class='text-center pe-4'>
                    <div class='btn-group'>
                        <button class='btn btn-white btn-sm border shadow-sm' onclick=\"window.open('components/owner-payroll/print_slip.php?payment_id={$row['payment_id']}', '_blank')\">
                            <i class='ri-printer-line text-primary'></i>
                        </button>
                        <button class='btn btn-outline-warning btn-sm' onclick=\"loadContent('components/owner-payroll/add.php?id={$row['payment_id']}')\">
                            <i class='ri-edit-line'></i>
                        </button>
                        <button class='btn btn-outline-danger btn-sm' onclick=\"deletePayroll({$row['payment_id']})\">
                            <i class='ri-delete-bin-line'></i>
                        </button>
                    </div>
                </td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='9' class='text-center py-5 text-muted'>No records found for the selected criteria.</td></tr>";
    }
    exit;
}

// --- 6. SAVE OR UPDATE DATA ---
if ($action == 'save_payroll') {
    header('Content-Type: application/json');
    $payment_id      = mysqli_real_escape_string($conn, $_POST['payment_id'] ?? '');
    $owner_id        = mysqli_real_escape_string($conn, $_POST['owner_id'] ?? '');
    $vehicle_id      = mysqli_real_escape_string($conn, $_POST['vehicle_id'] ?? '');
    $district_id     = mysqli_real_escape_string($conn, $_POST['district_id'] ?? 0);
    $tehsil_id       = mysqli_real_escape_string($conn, $_POST['tehsil_id'] ?? 0);
    $billing_month   = mysqli_real_escape_string($conn, $_POST['billing_month'] ?? '');
    $fixed_rent      = mysqli_real_escape_string($conn, $_POST['fixed_rent'] ?? 0);
    $bonus           = mysqli_real_escape_string($conn, $_POST['bonus'] ?? 0);
    $deduction       = mysqli_real_escape_string($conn, $_POST['deduction'] ?? 0);
    $total_payable   = mysqli_real_escape_string($conn, $_POST['total_payable'] ?? 0);
    $paid_amount     = mysqli_real_escape_string($conn, $_POST['paid_amount'] ?? 0);
    $remaining_bal   = mysqli_real_escape_string($conn, $_POST['remaining_balance'] ?? 0);
    $status          = mysqli_real_escape_string($conn, $_POST['status'] ?? 'Pending');

    if (!empty($payment_id)) {
        // UPDATE LOGIC
        $sql = "UPDATE vehicle_owner_payments SET 
                fixed_rent='$fixed_rent', bonus='$bonus', deduction='$deduction', 
                total_payable='$total_payable', paid_amount='$paid_amount', 
                remaining_balance='$remaining_bal', status='$status' 
                WHERE payment_id='$payment_id'";
        $msg = "Payroll updated successfully!";
    } else {
        // INSERT LOGIC
        $sql = "INSERT INTO vehicle_owner_payments (owner_id, vehicle_id, district_id, tehsil_id, billing_month, fixed_rent, bonus, deduction, total_payable, paid_amount, remaining_balance, status) 
                VALUES ('$owner_id', '$vehicle_id', '$district_id', '$tehsil_id', '$billing_month', '$fixed_rent', '$bonus', '$deduction', '$total_payable', '$paid_amount', '$remaining_bal', '$status')";
        $msg = "Payroll processed successfully!";
    }

    if (mysqli_query($conn, $sql)) {
        echo json_encode(['status' => 'success', 'msg' => $msg]);
    } else {
        echo json_encode(['status' => 'error', 'msg' => mysqli_error($conn)]);
    }
    exit;
}

// --- 7. DELETE ---
if ($action == 'delete_payroll') {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    if (mysqli_query($conn, "DELETE FROM vehicle_owner_payments WHERE payment_id = '$id'")) {
        echo json_encode(['status' => 'success', 'msg' => 'Deleted!']);
    }
    exit;
}
if ($action == 'update_payroll') {
    // Form se data uthayen
    $payment_id = mysqli_real_escape_string($conn, $_POST['payment_id']);
    $fixed_rent = mysqli_real_escape_string($conn, $_POST['fixed_rent']);
    $bonus      = mysqli_real_escape_string($conn, $_POST['bonus']);
    $paid_amount = mysqli_real_escape_string($conn, $_POST['paid_amount']);
    $status     = mysqli_real_escape_string($conn, $_POST['status']);

    // SQL Query
    $sql = "UPDATE vehicle_owner_payments SET 
            fixed_rent = '$fixed_rent', 
            bonus = '$bonus', 
            paid_amount = '$paid_amount', 
            status = '$status' 
            WHERE payment_id = '$payment_id'";

    if (mysqli_query($conn, $sql)) {
        echo "success"; // AJAX isi 'success' ka intezar kar raha hai
    } else {
        echo "SQL Error: " . mysqli_error($conn);
    }
    exit;
}
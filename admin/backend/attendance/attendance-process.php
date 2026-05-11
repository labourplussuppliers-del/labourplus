<?php
include('../config.php');

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    // --- 1. GET TEHSILS ---
    if ($action == 'fetch_tehsils') {
        $district_id = mysqli_real_escape_string($conn, $_POST['district_id'] ?? '');
        echo '<option value="">-- All Tehsils --</option>';
        $query = "SELECT * FROM tehsils WHERE status='active'";
        if (!empty($district_id)) {
            $query .= " AND district_id = '$district_id'";
        }
        $query .= " ORDER BY tehsil_name ASC";
        $res = $conn->query($query);
        if ($res && $res->num_rows > 0) {
            while ($row = $res->fetch_assoc()) {
                echo "<option value='{$row['tehsil_id']}'>{$row['tehsil_name']}</option>";
            }
        }
        exit;
    }

    // --- 2. LOAD ATTENDANCE SHEET ---
    if ($action == 'load_attendance_sheet') {
        $date     = mysqli_real_escape_string($conn, $_POST['date']);
        $dist     = mysqli_real_escape_string($conn, $_POST['district_id'] ?? '');
        $teh      = mysqli_real_escape_string($conn, $_POST['tehsil_id'] ?? '');
        $veh_id   = mysqli_real_escape_string($conn, $_POST['vehicle_id'] ?? '');
        $fuel     = mysqli_real_escape_string($conn, $_POST['fuel_type'] ?? '');
        $comp     = mysqli_real_escape_string($conn, $_POST['company_id'] ?? '');
        $is_admin = (int)($_POST['is_admin'] ?? 0); // Role Check

        if ($is_admin == 0 && empty($dist) && empty($teh) && empty($veh_id) && empty($fuel) && empty($comp)) {
            echo "<tr><td colspan='10' class='text-center py-4 text-muted'>Please select a filter or ensure District/Tehsil is assigned.</td></tr>";
            exit;
        }

        $sql = "SELECT v.vehicle_id, v.reg_no, v.fuel_type, vt.description as v_type_desc, 
                    d.district_name, t.tehsil_name, c.company_name 
            FROM vehicles v
            LEFT JOIN vehicle_types vt ON v.v_type_id = vt.v_type_id
            INNER JOIN districts d ON v.district_id = d.district_id
            INNER JOIN tehsils t ON v.tehsil_id = t.tehsil_id
            LEFT JOIN companies c ON v.company_id = c.company_id
            WHERE v.status = 'active' AND d.status = 'active' AND t.status = 'active'";

        if (!empty($dist))   $sql .= " AND v.district_id = '$dist'";
        if (!empty($teh))    $sql .= " AND v.tehsil_id = '$teh'";
        if (!empty($veh_id)) $sql .= " AND v.vehicle_id = '$veh_id'";
        if (!empty($fuel))   $sql .= " AND v.fuel_type = '$fuel'";
        if (!empty($comp))   $sql .= " AND v.company_id = '$comp'";

        $sql .= ($is_admin == 1) ? " ORDER BY d.district_name ASC, v.reg_no ASC" : " ORDER BY v.reg_no ASC";

        $res = $conn->query($sql);
        if ($res && $res->num_rows > 0) {
            // Table Header: Action column sirf admin ko dikhayen (Ye logic HTML side par handle hoti hai wese, 
            // lekin yahan row ke andar button control karna zaroori hai)

            while ($row = $res->fetch_assoc()) {
                $check = $conn->query("SELECT status FROM rental_attendance WHERE vehicle_id='{$row['vehicle_id']}' AND attendance_date='$date' LIMIT 1");
                $is_saved = ($check && $check->num_rows > 0);
                $att = $check->fetch_assoc();
                $db_status = $att['status'] ?? 'Present';

                echo "<tr>
                <td class='text-center'>";
                if ($is_saved) {
                    echo "<i class='ri-checkbox-circle-fill text-success fs-5 status-icon'></i>";
                    echo "<input type='checkbox' value='{$row['vehicle_id']}' class='att-check form-check-input d-none'>";
                } else {
                    echo "<input type='checkbox' value='{$row['vehicle_id']}' class='att-check form-check-input'>";
                }
                echo "</td>
                <td class='text-start'>
                    <strong class='text-primary'>{$row['reg_no']}</strong><br>
                    <small class='text-muted'>" . ($row['v_type_desc'] ?? 'N/A') . " | <span class='badge bg-light text-dark p-0' style='font-size:10px;'>{$row['fuel_type']}</span></small>
                </td>
                <td>
                    <span class='badge bg-light text-dark border'>" . ($row['company_name'] ?? 'No Company') . "</span><br>
                    <small class='text-muted'>{$row['district_name']} > {$row['tehsil_name']}</small>
                </td>
                <td class='status-cell'>";
                if ($is_saved) {
                    $b_color = ($db_status == 'Present') ? 'bg-success' : (($db_status == 'Maintenance') ? 'bg-warning text-dark' : 'bg-danger');
                    echo "<span class='badge $b_color status-text' style='min-width:80px;'>$db_status</span>";
                } else {
                    echo "<select class='form-select form-select-sm row-status'>
                            <option value='Present' " . ($db_status == 'Present' ? 'selected' : '') . ">Present</option>
                            <option value='Absent' " . ($db_status == 'Absent' ? 'selected' : '') . ">Absent</option>
                            <option value='Maintenance' " . ($db_status == 'Maintenance' ? 'selected' : '') . ">Maintenance</option>
                        </select>";
                }
                echo "</td>";

                // --- ONLY ADMIN CAN SEE ACTION COLUMN CONTENT ---
                if ($is_admin == 1) {
                    echo "<td class='text-center action-cell'>";
                    if ($is_saved) {
                        echo "<button type='button' class='btn btn-sm btn-outline-primary edit-att-btn' title='Edit Attendance'>
                                <i class='ri-edit-line'></i>
                              </button>";
                    } else {
                        echo "-";
                    }
                    echo "</td>";
                }

                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='10' class='text-center py-4 text-danger text-uppercase fw-bold'>No Machinery Records Found</td></tr>";
        }
        exit;
    }

    // --- 3. SAVE BULK ATTENDANCE (Updateable) ---
    if ($action == 'save_bulk_attendance') {
        $att_date = mysqli_real_escape_string($conn, $_POST['att_date']);
        $data = $_POST['attendance_data'] ?? [];
        if (empty($data)) {
            echo "No data received";
            exit;
        }

        foreach ($data as $item) {
            $vid = mysqli_real_escape_string($conn, $item['id']);
            $status = mysqli_real_escape_string($conn, $item['status']);
            $check = $conn->query("SELECT vehicle_id FROM rental_attendance WHERE vehicle_id='$vid' AND attendance_date='$att_date' LIMIT 1");
            if ($check && $check->num_rows > 0) {
                $conn->query("UPDATE rental_attendance SET status='$status' WHERE vehicle_id='$vid' AND attendance_date='$att_date'");
            } else {
                $conn->query("INSERT INTO rental_attendance (vehicle_id, attendance_date, status) VALUES ('$vid', '$att_date', '$status')");
            }
        }
        echo "success";
        exit;
    }

    // --- 4. MONTHLY REPORT ---
    if ($action == 'generate_monthly_calendar_report') {
        error_reporting(0);
        if (ob_get_length()) ob_clean();
        $start = $_POST['start_date'] ?? date("Y-m-01");
        $end = $_POST['end_date'] ?? date("Y-m-t");
        $dist_id = $_POST['district_id'] ?? '';
        $te_id = $_POST['tehsil_id'] ?? '';
        $fuel = $_POST['fuel_type'] ?? '';

        $begin = new DateTime($start);
        $last = new DateTime($end);
        $last->modify('+1 day');
        $period = new DatePeriod($begin, new DateInterval('P1D'), $last);

        $header = "<tr><th rowspan='2' style='width:40px;'>S.No</th>
        <th rowspan='2' style='width:90px;'>Reg.No</th>
        <th rowspan='2' style='width:90px;'>Type</th>
        <th rowspan='2' style='width:90px;'>District</th>
        <th rowspan='2' style='width:90px;'>Tehsil</th>";
        foreach ($period as $dt) {
            $header .= "<th style='min-width:30px; font-size:10px;'>" . $dt->format('d') . "</th>";
        }
        $header .= "<th rowspan='2' style='width:45px;'>Total</th></tr><tr>";
        foreach ($period as $dt) {
            $dayName = substr($dt->format('D'), 0, 1);
            $bg = ($dayName == 'S') ? "background:#ffecb3;" : "background:#f9f9f9;";
            $header .= "<th style='font-size:8px; $bg'>$dayName</th>";
        }
        $header .= "</tr>";

        $where = " WHERE v.status='active'";
        if (!empty($dist_id)) $where .= " AND v.district_id='$dist_id'";
        if (!empty($te_id))   $where .= " AND v.tehsil_id='$te_id'";
        if (!empty($fuel))    $where .= " AND v.fuel_type='$fuel'";

        $vehicles = $conn->query("SELECT v.vehicle_id, v.reg_no, vt.description as v_type_name, d.district_name, t.tehsil_name 
                                  FROM vehicles v 
                                  LEFT JOIN vehicle_types vt ON v.v_type_id = vt.v_type_id 
                                  LEFT JOIN districts d ON v.district_id = d.district_id
                                  LEFT JOIN tehsils t ON v.tehsil_id = t.tehsil_id
                                  $where ORDER BY v.reg_no ASC");

        $body = "";
        $sr = 1;
        while ($v = $vehicles->fetch_assoc()) {
            $vid = $v['vehicle_id'];
            $totalPresent = 0;
            $body .= "<tr><td class='text-center'>" . $sr++ . "</td><td class='fw-bold'>" . $v['reg_no'] . "</td><td>" . $v['v_type_name'] . "</td><td>" . $v['district_name'] . "</td><td>" . $v['tehsil_name'] . "</td>";

            foreach ($period as $dt) {
                $curr = $dt->format('Y-m-d');
                $att = $conn->query("SELECT status FROM rental_attendance WHERE vehicle_id='$vid' AND attendance_date='$curr' LIMIT 1");
                $status = ($att && $att->num_rows > 0) ? $att->fetch_assoc()['status'] : '-';

                $char = '-';
                $bg = "";

                if ($status == 'Present') {
                    $char = 'P';
                    $totalPresent++;
                    // Light Green for Present
                    $bg = "background-color: #e8f5e9; color: #2e7d32;";
                } elseif ($status == 'Maintenance') {
                    $char = 'M';
                    // Light Yellow for Maintenance
                    $bg = "background-color: #fff9c4; color: #f57f17;";
                } elseif ($status == 'Absent' || (strtotime($curr) <= time() && $status == '-')) {
                    $char = ($status == '-') ? '-' : 'A';
                    // Light Red for Absent
                    $bg = "background-color: #ffebee; color: #c62828;";
                }

                $body .= "<td style='$bg font-weight:bold; text-align:center;'>$char</td>";
            }
            $body .= "<td class='fw-bold text-center'>$totalPresent</td></tr>";
        }
        echo json_encode(['header' => $header, 'body' => $body]);
        exit;
    }
}

<?php
include('../config.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    // 1. GET TEHSILS (Aapka purana logic)
    if ($_POST['action'] == 'get_tehsils') {
        $district_id = mysqli_real_escape_string($conn, $_POST['district_id']);
        $sql = "SELECT * FROM tehsils WHERE district_id = '$district_id' AND status = 'active' ORDER BY tehsil_name ASC";
        $res = $conn->query($sql);
        echo '<option value="">Select Tehsil</option>';
        while ($t = $res->fetch_assoc()) {
            echo "<option value='{$t['tehsil_id']}'>{$t['tehsil_name']}</option>";
        }
        exit;
    }

    // 2. GET COMPANIES (Aapka purana logic)
    if ($_POST['action'] == 'get_companies') {
        $tehsil_id = mysqli_real_escape_string($conn, $_POST['tehsil_id']);
        $sql = "SELECT * FROM companies WHERE tehsil_id = '$tehsil_id' AND status = 'Active' ORDER BY company_name ASC";
        $res = $conn->query($sql);
        echo '<option value="">Select Company</option>';
        while ($c = $res->fetch_assoc()) {
            echo "<option value='{$c['company_id']}'>{$c['company_name']}</option>";
        }
        exit;
    }

    // 3. SAVE/UPDATE VEHICLE (Aapka purana logic)
    if ($_POST['action'] == 'save_vehicle') {
        $v_id          = mysqli_real_escape_string($conn, $_POST['vehicle_id']);
        $district_id   = mysqli_real_escape_string($conn, $_POST['district_id']);
        $tehsil_id     = mysqli_real_escape_string($conn, $_POST['tehsil_id']);
        $owner_id      = mysqli_real_escape_string($conn, $_POST['owner_id']);
        $company_id    = mysqli_real_escape_string($conn, $_POST['company_id']);
        $v_type_id     = mysqli_real_escape_string($conn, $_POST['v_type_id']);
        $reg_no        = mysqli_real_escape_string($conn, $_POST['reg_no']);
        $fuel_type     = mysqli_real_escape_string($conn, $_POST['fuel_type']);
        $meter_type    = mysqli_real_escape_string($conn, $_POST['meter_type']);
        $rental_status = mysqli_real_escape_string($conn, $_POST['rental_status']);
        $company_rent  = !empty($_POST['company_rent']) ? $_POST['company_rent'] : 0;
        $lp_rent       = !empty($_POST['lp_rent']) ? $_POST['lp_rent'] : 0;
        $status        = mysqli_real_escape_string($conn, $_POST['status']);

        if (!empty($v_id)) {
            // UPDATE Logic
            $sql = "UPDATE vehicles SET 
                district_id='$district_id', 
                tehsil_id='$tehsil_id', 
                owner_id='$owner_id', 
                company_id='$company_id', 
                v_type_id='$v_type_id', 
                reg_no='$reg_no', 
                fuel_type='$fuel_type', 
                meter_type='$meter_type', 
                rental_status='$rental_status', 
                company_rent='$company_rent', 
                lp_rent='$lp_rent', 
                status='$status' 
                WHERE vehicle_id='$v_id'";
            $out = "updated";
        } else {
            // INSERT Logic
            $sql = "INSERT INTO vehicles (district_id, tehsil_id, owner_id, company_id, v_type_id, reg_no, fuel_type, meter_type, rental_status, company_rent, lp_rent, status) 
                VALUES ('$district_id', '$tehsil_id', '$owner_id', '$company_id', '$v_type_id', '$reg_no', '$fuel_type', '$meter_type', '$rental_status', '$company_rent', '$lp_rent', '$status')";
            $out = "success";
        }

        if ($conn->query($sql)) {
            echo $out;
        } else {
            echo "Database Error: " . $conn->error;
        }
        exit;
    }

    // 4. NEW IMPORT LOGIC (Isay end mein rakha hai)
if ($_POST['action'] == 'import_vehicles_csv') {
    if (isset($_FILES['csv_file']['tmp_name'])) {
        $file = fopen($_FILES['csv_file']['tmp_name'], "r");
        
        // Skip leading empty lines (Jo aapki file mein commas hain)
        while (($row = fgetcsv($file)) !== FALSE) {
            if (array_filter($row)) break; 
        }

        $successCount = 0;
        while (($data = fgetcsv($file, 10000, ",")) !== FALSE) {
            if (empty(trim($data[0]))) continue;

            $reg_no        = mysqli_real_escape_string($conn, $data[0]);
            $district_id   = (int)$data[1];
            $tehsil_id     = (int)$data[2];
            $owner_id      = (int)$data[3];
            $company_id    = (int)$data[4];
            $v_type_id     = (int)$data[5];
            $fuel_type     = mysqli_real_escape_string($conn, $data[6]);
            $meter_type    = mysqli_real_escape_string($conn, $data[7]);
            $rental_status = mysqli_real_escape_string($conn, $data[8]);
            $company_rent  = (float)$data[9];
            $lp_rent       = (float)$data[10];
            $status        = mysqli_real_escape_string($conn, $data[11]);

            $sql = "INSERT INTO vehicles (district_id, tehsil_id, owner_id, company_id, v_type_id, reg_no, fuel_type, meter_type, rental_status, company_rent, lp_rent, status) 
                    VALUES ('$district_id', '$tehsil_id', '$owner_id', '$company_id', '$v_type_id', '$reg_no', '$fuel_type', '$meter_type', '$rental_status', '$company_rent', '$lp_rent', '$status')";
            
            if ($conn->query($sql)) $successCount++;
        }
        fclose($file);
        echo "success";
    }
    exit;
}
// backend/owner-payroll/process.php mein ye section check karein
if ($action == 'get_payroll_details') {
    $att_q = "SELECT 
                COUNT(CASE WHEN status = 'Present' THEN 1 END) as presents,
                COUNT(CASE WHEN status = 'Absent' THEN 1 END) as absents
              FROM rental_attendance 
              WHERE vehicle_id = '$vehicle_id' AND attendance_date LIKE '$month%'";
    $att = mysqli_fetch_assoc(mysqli_query($conn, $att_q));

    echo json_encode([
        'status' => 'success',
        'presents' => $att['presents'] ?? 0,
        'absents' => $att['absents'] ?? 0,
        'rent_amount' => $veh['lp_rent'] ?? 0, // Jo vehicles/add.php se save hua tha
        'prev_baqaya' => $prev_data['remaining_balance'] ?? 0
    ]);
    exit;
}
}
?>
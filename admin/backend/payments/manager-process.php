<?php
include('../config.php');

if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Sanitize common inputs
    $p_id = mysqli_real_escape_string($conn, $_POST['payment_id'] ?? '');
    $m_id = mysqli_real_escape_string($conn, $_POST['manager_id'] ?? '');
    $date = mysqli_real_escape_string($conn, $_POST['payment_date'] ?? '');
    $amt  = mysqli_real_escape_string($conn, $_POST['amount'] ?? '');
    $meth = mysqli_real_escape_string($conn, $_POST['payment_method'] ?? '');
    $purp = mysqli_real_escape_string($conn, $_POST['purpose'] ?? '');

    // --- 1. SAVE OR UPDATE MANAGER PAYMENT ---
    if ($action == 'save_manager_payment') {
        $img_name = "";
        if (!empty($_FILES['proof_img']['name'])) {
            $upload_dir = "../../../uploads/payments/"; 
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['proof_img']['name'], PATHINFO_EXTENSION));
            $img_name = time() . "_" . uniqid() . "." . $ext;

            if (!move_uploaded_file($_FILES['proof_img']['tmp_name'], $upload_dir . $img_name)) {
                echo "Error: Upload failed.";
                exit;
            }
        }

        if (!empty($p_id)) {
            // Update existing record
            $img_sql = !empty($img_name) ? ", proof_img='$img_name'" : "";
            $sql = "UPDATE manager_payments SET 
                    manager_id='$m_id', payment_date='$date', amount='$amt', 
                    payment_method='$meth', purpose='$purp' $img_sql 
                    WHERE payment_id='$p_id'";
        } else {
            // Insert new record
            $sql = "INSERT INTO manager_payments (manager_id, amount, payment_date, purpose, payment_method, proof_img, status) 
                    VALUES ('$m_id', '$amt', '$date', '$purp', '$meth', '$img_name', 'Approved')";
        }
        echo ($conn->query($sql)) ? "success" : $conn->error;
    }

    // --- 2. DELETE MANAGER PAYMENT (Newly Added) ---
    if ($action == 'delete_manager_payment') {
        if (!empty($p_id)) {
            // Pehle image ka naam nikaalte hain taake folder se bhi delete ho jaye
            $img_res = $conn->query("SELECT proof_img FROM manager_payments WHERE payment_id = '$p_id'");
            $img_data = $img_res->fetch_assoc();
            
            if (!empty($img_data['proof_img'])) {
                $file_path = "../../../uploads/payments/" . $img_data['proof_img'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }

            $sql = "DELETE FROM manager_payments WHERE payment_id = '$p_id'";
            echo ($conn->query($sql)) ? "success" : $conn->error;
        } else {
            echo "Error: ID missing.";
        }
    }

    // --- 3. FETCH PAYMENTS FOR LIST ---
    if ($action == 'fetch_payments') {
        $search = mysqli_real_escape_string($conn, $_POST['search'] ?? '');
        $method = mysqli_real_escape_string($conn, $_POST['method'] ?? '');
        $start_date = mysqli_real_escape_string($conn, $_POST['start_date'] ?? '');
        $end_date = mysqli_real_escape_string($conn, $_POST['end_date'] ?? '');

        $query = "SELECT p.*, s.staff_name 
                  FROM manager_payments p 
                  LEFT JOIN staff s ON p.manager_id = s.staff_id 
                  WHERE 1=1";

        if (!empty($search)) $query .= " AND s.staff_name LIKE '%$search%'";
        if (!empty($method)) $query .= " AND p.payment_method = '$method'";
        if (!empty($start_date) && !empty($end_date)) {
            $query .= " AND p.payment_date BETWEEN '$start_date' AND '$end_date'";
        }

        $query .= " ORDER BY p.payment_date DESC";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $img_html = !empty($row['proof_img']) ? "<a href='../uploads/payments/{$row['proof_img']}' target='_blank' class='btn btn-sm btn-light border'><i class='ri-image-line text-primary'></i></a>" : "<span class='text-muted small'>No Img</span>";
                $formatted_date = date('d-M-Y', strtotime($row['payment_date']));
                
                echo "<tr>
                    <td>{$formatted_date}</td>
                    <td class='fw-bold'>{$row['staff_name']}</td>
                    <td class='text-success fw-bold'>Rs. " . number_format($row['amount']) . "</td>
                    <td><span class='badge bg-light text-dark border'>{$row['payment_method']}</span></td>
                    <td class='text-center'>$img_html</td>
                    <td class='text-end'>
                        <div class='btn-group'>
                            <button class='btn btn-sm btn-outline-primary border-0' onclick=\"loadContent('components/payments/manager-entry.php?id={$row['payment_id']}')\"><i class='ri-edit-line'></i></button>
                            <button class='btn btn-sm btn-outline-danger border-0' onclick=\"deleteManagerPayment('{$row['payment_id']}')\"><i class='ri-delete-bin-line'></i></button>
                        </div>
                    </td>
                </tr>";
            }
        } else {
            echo "<tr><td colspan='6' class='text-center py-4'>No records found.</td></tr>";
        }
    }

    // --- 4. FETCH TEHSILS FOR DROPDOWN ---
    if ($action == 'fetch_tehsils') {
        $d_id = mysqli_real_escape_string($conn, $_POST['district_id']);
        $res = $conn->query("SELECT * FROM tehsils WHERE district_id = '$d_id' AND status = 'active'");
        echo '<option value="">-- Select Tehsil --</option>';
        while ($t = $res->fetch_assoc()) {
            echo "<option value='{$t['tehsil_id']}'>{$t['tehsil_name']}</option>";
        }
    }

    // --- 5. FETCH MANAGERS FOR DROPDOWN ---
    if ($action == 'fetch_managers') {
        $t_id = mysqli_real_escape_string($conn, $_POST['tehsil_id']);
        $res = $conn->query("SELECT staff_id, staff_name FROM staff WHERE tehsil_id = '$t_id' AND staff_role = 'Manager' AND status = 'Active'");
        echo '<option value="">-- Select Manager --</option>';
        if($res && $res->num_rows > 0){
            while ($m = $res->fetch_assoc()) {
                echo "<option value='{$m['staff_id']}'>{$m['staff_name']}</option>";
            }
        } else {
            echo '<option value="">No Manager Found</option>';
        }
    }
    exit;
}
?>
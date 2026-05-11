<?php
include('../config.php');

// 1. FETCH TEHSILS LOGIC (By ID - For Forms)
if (isset($_POST['action']) && $_POST['action'] == 'fetch_tehsils') {
    $dist_id = mysqli_real_escape_string($conn, $_POST['district_id']);
    $sql = "SELECT tehsil_id, tehsil_name FROM tehsils WHERE district_id = '$dist_id' AND status = 'Active' ORDER BY tehsil_name ASC";
    $result = $conn->query($sql);
    $options = '<option value="">Select Tehsil</option>';
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $options .= '<option value="' . $row['tehsil_id'] . '">' . $row['tehsil_name'] . '</option>';
        }
    } else {
        $options = '<option value="">No Tehsils Found</option>';
    }
    echo $options;
    exit;
}

// 2. FETCH TEHSILS BY NAME (For List Filters)
if (isset($_POST['action']) && $_POST['action'] == 'fetch_tehsils_by_name') {
    $dist_name = mysqli_real_escape_string($conn, $_POST['district_name']);
    $sql = "SELECT t.tehsil_name FROM tehsils t 
            JOIN districts d ON t.district_id = d.district_id 
            WHERE d.district_name = '$dist_name' AND t.status = 'Active' 
            ORDER BY t.tehsil_name ASC";
    $result = $conn->query($sql);
    $options = '';
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $options .= '<option value="' . $row['tehsil_name'] . '">' . $row['tehsil_name'] . '</option>';
        }
    }
    echo $options;
    exit;
}

// 3. DELETE LOGIC
if (isset($_POST['action']) && $_POST['action'] == 'delete_staff') {
    $id = mysqli_real_escape_string($conn, $_POST['staff_id']);

    // Image delete karna server se
    $img_res = $conn->query("SELECT staff_image FROM staff WHERE staff_id = '$id'");
    if ($img_row = $img_res->fetch_assoc()) {
        $path = "../../assets/images/manager/" . $img_row['staff_image'];
        if (!empty($img_row['staff_image']) && file_exists($path)) {
            unlink($path);
        }
    }

    $sql = "DELETE FROM staff WHERE staff_id = '$id'";
    if ($conn->query($sql)) {
        echo "deleted";
    } else {
        echo "Error: " . $conn->error;
    }
    exit;
}

// 5. MANAGER PROFILE UPDATE (Settings Page Action)
if (isset($_POST['action']) && $_POST['action'] == 'update_manager_profile') {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $name     = mysqli_real_escape_string($conn, $_POST['staff_name']); // Naya Name
    $phone    = mysqli_real_escape_string($conn, $_POST['staff_phone']); // Naya Phone

    // 1. Image Upload Logic
    $image_sql = "";
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "../../assets/images/manager/";
        $extension = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
        $new_filename = "manager_" . time() . "_" . rand(1000, 9999) . "." . $extension;

        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_dir . $new_filename)) {
            $image_sql = ", staff_image = '$new_filename'";

            // Purani image delete karna
            $old_img_query = $conn->query("SELECT staff_image FROM staff WHERE staff_id = '$staff_id'");
            $old_img_data = $old_img_query->fetch_assoc();
            if (!empty($old_img_data['staff_image']) && file_exists($target_dir . $old_img_data['staff_image'])) {
                unlink($target_dir . $old_img_data['staff_image']);
            }
        }
    }

    // 2. Final SQL Query (Sirf Name, Phone aur Image update honge)
    // Password yahan se remove kar diya gaya hai kyunke uska table alag hai
    $sql = "UPDATE staff 
            SET staff_name = '$name', 
                staff_phone = '$phone' 
                $image_sql 
            WHERE staff_id = '$staff_id'";

    if ($conn->query($sql)) {
        // Session ko refresh karein taake UI foran update ho jaye
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user_name'] = $name;
        if (!empty($image_sql)) {
            $_SESSION['manager_img'] = $new_filename;
        }

        echo "success";
    } else {
        echo "Error: " . $conn->error;
    }
    exit;
}

// 4. INSERT / UPDATE LOGIC
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['action'])) {
    $role      = isset($_POST['staff_role']) ? mysqli_real_escape_string($conn, $_POST['staff_role']) : '';
    $name      = isset($_POST['staff_name']) ? mysqli_real_escape_string($conn, $_POST['staff_name']) : '';
    $phone     = isset($_POST['staff_phone']) ? mysqli_real_escape_string($conn, $_POST['staff_phone']) : '';
    $cnic      = isset($_POST['staff_cnic']) ? mysqli_real_escape_string($conn, $_POST['staff_cnic']) : '';
    $salary    = isset($_POST['fixed_salary']) ? mysqli_real_escape_string($conn, $_POST['fixed_salary']) : '';
    $date      = isset($_POST['joining_date']) ? mysqli_real_escape_string($conn, $_POST['joining_date']) : '';
    $status    = isset($_POST['status']) ? mysqli_real_escape_string($conn, $_POST['status']) : 'Active';
    $staff_id  = isset($_POST['staff_id']) ? mysqli_real_escape_string($conn, $_POST['staff_id']) : '';

    // CNIC Duplicate Check
    $check_sql = "SELECT staff_id FROM staff WHERE staff_cnic = '$cnic'";
    if (!empty($staff_id)) {
        $check_sql .= " AND staff_id != '$staff_id'";
    }
    $check_res = $conn->query($check_sql);
    if ($check_res && $check_res->num_rows > 0) {
        echo "duplicate";
        exit;
    }

    // Tehsil ID Handling
    $tehsil = "NULL";
    if (isset($_POST['tehsil_id']) && !empty($_POST['tehsil_id'])) {
        $val = mysqli_real_escape_string($conn, $_POST['tehsil_id']);
        $tehsil = "'$val'";
    }

    // --- Image Processing ---
    $image_sql = "";
    $image_name_final = "NULL";

    if (isset($_FILES['staff_image']) && $_FILES['staff_image']['error'] == 0) {
        $target_dir = "../../assets/images/manager/";
        $extension = pathinfo($_FILES["staff_image"]["name"], PATHINFO_EXTENSION);
        $new_filename = "staff_" . time() . "_" . rand(1000, 9999) . "." . $extension;

        if (move_uploaded_file($_FILES["staff_image"]["tmp_name"], $target_dir . $new_filename)) {
            $image_sql = ", staff_image = '$new_filename'";
            $image_name_final = "'$new_filename'";

            // Purani image remove karna agar update ho raha ho
            if (!empty($staff_id)) {
                $old_img_query = $conn->query("SELECT staff_image FROM staff WHERE staff_id = '$staff_id'");
                $old_img_data = $old_img_query->fetch_assoc();
                if (!empty($old_img_data['staff_image']) && file_exists($target_dir . $old_img_data['staff_image'])) {
                    unlink($target_dir . $old_img_data['staff_image']);
                }
            }
        }
    }

    if (!empty($staff_id)) {
        // UPDATE Query
        $sql = "UPDATE staff SET staff_role='$role', staff_name='$name', staff_phone='$phone', staff_cnic='$cnic', fixed_salary='$salary', joining_date='$date', status='$status', tehsil_id=$tehsil $image_sql WHERE staff_id='$staff_id'";
        $msg = "updated";
    } else {
        // INSERT Query
        $sql = "INSERT INTO staff (staff_role, staff_name, staff_phone, staff_cnic, fixed_salary, joining_date, status, tehsil_id, staff_image) VALUES ('$role', '$name', '$phone', '$cnic', '$salary', '$date', '$status', $tehsil, $image_name_final)";
        $msg = "success";
    }

    if ($conn->query($sql)) {
        echo $msg;
    } else {
        echo "Error: " . $conn->error;
    }
    exit;
}

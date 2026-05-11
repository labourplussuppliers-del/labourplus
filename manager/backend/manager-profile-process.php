<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include('../../admin/backend/config.php'); 

if (isset($_POST['action']) && $_POST['action'] == 'update_manager_profile') {
    
    // Login ke waqt session mein jo username hai usay base banayenge
    $current_username = $_SESSION['username'] ?? '';
    
    if (empty($current_username)) { 
        echo "Session Expired"; 
        exit; 
    }

    $name     = mysqli_real_escape_string($conn, $_POST['staff_name']);
    $phone    = mysqli_real_escape_string($conn, $_POST['staff_phone']);
    $new_pass = $_POST['new_password'] ?? '';

    // --- 1. IMAGE UPLOAD LOGIC (Adding to your working code) ---
    $image_sql = "";
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $target_dir = "../../admin/assets/images/manager/";
        
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $ext = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
        $new_filename = "manager_" . time() . "_" . rand(1000, 9999) . "." . $ext;

        if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_dir . $new_filename)) {
            // Purani image cleanup
            $old_img_res = $conn->query("SELECT staff_image FROM staff WHERE staff_name = '$current_username'");
            if ($old_row = $old_img_res->fetch_assoc()) {
                if (!empty($old_row['staff_image']) && file_exists($target_dir . $old_row['staff_image'])) {
                    @unlink($target_dir . $old_row['staff_image']);
                }
            }

            $image_sql = ", staff_image = '$new_filename'";
            $_SESSION['manager_img'] = $new_filename; // Instant update for UI
        }
    }

    // --- 2. UPDATE STAFF TABLE (Using Username filter) ---
    $sql_staff = "UPDATE staff SET staff_name = '$name', staff_phone = '$phone' $image_sql WHERE staff_name = '$current_username'";
    $conn->query($sql_staff);

    // --- 3. UPDATE AUTH TABLE (Using Username filter) ---
    if (!empty($new_pass)) {
        // Password update and sync new username
        $sql_auth = "UPDATE auth SET password = '$new_pass', username = '$name' WHERE username = '$current_username'";
        
        if ($conn->query($sql_auth)) {
            $_SESSION['username'] = $name; 
            echo "success_logout";
        } else {
            echo "Auth Error: " . $conn->error;
        }
    } else {
        // Sirf username sync karein auth table mein
        $conn->query("UPDATE auth SET username = '$name' WHERE username = '$current_username'");
        $_SESSION['username'] = $name;
        echo "success_reload";
    }
    exit;
}
?>
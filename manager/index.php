<?php
session_start();
// Path matching your login-process structure
include('../admin/backend/config.php');

// Session and Security Check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['district_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$manager_name = $_SESSION['username'];
$dist_id = $_SESSION['district_id'];
$teh_id = $_SESSION['tehsil_id'];

// --- FIX: Fetch Manager Image from Staff Table ---
$manager_img = "";
$img_query = "SELECT staff_image FROM staff WHERE staff_id = '$current_user_id' LIMIT 1";
$img_res = $conn->query($img_query);
if ($img_res && $img_res->num_rows > 0) {
    $img_row = $img_res->fetch_assoc();
    $manager_img = $img_row['staff_image'];
}

// Update session image name if found
if(!empty($manager_img)){
    $_SESSION['manager_img'] = $manager_img;
}

// Fetch Location Names professionally
$loc_data = ['district_name' => 'Unknown', 'tehsil_name' => 'Unknown'];
$loc_query = "SELECT d.district_name, t.tehsil_name 
              FROM districts d 
              JOIN tehsils t ON t.district_id = d.district_id
              WHERE d.district_id = '$dist_id' AND t.tehsil_id = '$teh_id'";

$loc_res = $conn->query($loc_query);
if ($loc_res && $loc_res->num_rows > 0) {
    $loc_data = $loc_res->fetch_assoc();
}

include('layout/header.php');
include('layout/navbar.php');
?>

<div id="main-content">
    <div class="container-fluid py-4">
        <div id="dynamic-container">
           </div>
    </div>
</div>

<?php
include('layout/footer.php');
?>
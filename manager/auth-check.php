<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Global Path (Database connection)
require_once __DIR__ . '/../admin/backend/config.php';

if (!isset($_SESSION['user_id'])) {
    die("Session expired. Please login again.");
}

$current_user_id = $_SESSION['user_id'];

// --- 1. FETCH LATEST MANAGER DATA FROM STAFF TABLE ---
// Hum staff table ko primary source maan rahe hain kyunki image aur details wahi hain
$staff_query = "SELECT * FROM staff WHERE staff_id = '$current_user_id' LIMIT 1";
$staff_res = $conn->query($staff_query);

if ($staff_res && $staff_res->num_rows > 0) {
    $manager_data = $staff_res->fetch_assoc();
    
    // Sync values with Session
    $_SESSION['username'] = $manager_data['staff_name'];
    $_SESSION['manager_img'] = $manager_data['staff_image'];
    $_SESSION['district_id'] = $manager_data['district_id'] ?? $_SESSION['district_id'];
    $_SESSION['tehsil_id'] = $manager_data['tehsil_id'] ?? $_SESSION['tehsil_id'];
} else {
    // Default data agar query fail ho jaye
    $manager_data = [
        'staff_cnic' => 'N/A',
        'staff_phone' => 'N/A',
        'staff_name' => $_SESSION['username'] ?? 'User',
        'staff_image' => '' 
    ];
}

// Variables for global use (Navbar aur profile card ke liye)
$manager_name = $_SESSION['username'];
$raw_img_name = $_SESSION['manager_img'];

// --- 2. IMAGE PATH LOGIC (CRITICAL FIX) ---
// Yahan hum path define kar rahe hain jo Manager panel se Admin folder tak jaye
if (!empty($raw_img_name)) {
    // Path: Manager folder se bahar -> admin folder -> assets -> images -> manager
    $display_img = "../admin/assets/images/manager/" . $raw_img_name;
} else {
    // Agar image na ho to initials avatar (Munazza -> M)
    $display_img = "https://api.dicebear.com/8.x/initials/svg?seed=" . urlencode($manager_name) . "&backgroundColor=6366f1";
}

// --- 3. LOCATION & REGION DETAILS ---
$dist_id = $_SESSION['district_id'] ?? 0;
$teh_id = $_SESSION['tehsil_id'] ?? 0;
$loc_data = ['district_name' => 'Unknown', 'tehsil_name' => 'Unknown'];

if ($dist_id > 0 && $teh_id > 0) {
    $loc_query = "SELECT d.district_name, t.tehsil_name 
                  FROM districts d 
                  JOIN tehsils t ON t.district_id = d.district_id
                  WHERE d.district_id = '$dist_id' AND t.tehsil_id = '$teh_id'";
    $loc_res = $conn->query($loc_query);
    if ($loc_res && $loc_res->num_rows > 0) {
        $loc_data = $loc_res->fetch_assoc();
    }
}
?>
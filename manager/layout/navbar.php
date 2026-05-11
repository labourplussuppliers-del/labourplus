<?php

/** @var mysqli $conn */
/** @var string $manager_name */
/** @var string $manager_img */ // Image ka path ya naam store karne ke liye
/** @var array $loc_data */
/** @var int $dist_id */
/** @var int $teh_id */

// Agar direct file access ho to wapis bhej do (Security)
if (!isset($conn)) {
    die("Direct access not allowed");
}
?>
<nav class="navbar navbar-expand-lg fixed-top shadow-sm bg-white">
    <div class="container-fluid">
        <button class="btn d-lg-none me-3 text-dark" id="sidebarToggle">
            <i class="ri-menu-2-line ri-xl"></i>
        </button>
        <a class="navbar-brand fw-bold text-primary" href="index.php">LABOUR PLUS</a>

        <div class="d-flex align-items-center ms-auto me-3">
            <!-- User Profile -->
            <div class="dropdown">
                <!-- Maine 'custom-dropdown-toggle' class add ki hai -->
                <button class="btn btn-link text-dark dropdown-toggle custom-dropdown-toggle text-decoration-none d-flex align-items-center p-0" type="button" data-bs-toggle="dropdown">
                    <?php
                    // Pehle check karein ke session mein image hai ya nahi
                    $m_img = $_SESSION['manager_img'] ?? '';

                    // Final Path (Chunkay aapka index root par hai, to rasta yehi banega)
                    $final_path = "../admin/assets/images/manager/" . $m_img;

                    // Agar image name khali hai to default avatar show karein
                    if (!empty($m_img)) {
                        $display_src = $final_path;
                    } else {
                        $display_src = "https://api.dicebear.com/8.x/notionists/svg?seed=" . urlencode($manager_name);
                    }
                    ?>

                    <img src="<?php echo $display_src; ?>"
                        alt="manager-photo"
                        class="rounded-circle me-2 shadow-sm"
                        width="35"
                        height="35"
                        style="object-fit: cover; border: 1px solid #ddd;">

                    <span class="fw-medium d-none d-sm-block pt-2"><?php echo $manager_name; ?></span>
                </button>

                <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2">
                    <li><a class="dropdown-item py-2" href="javascript:void(0)" onclick="loadContent('components/setting/setting.php')"><i class="ri-settings-3-line me-2 text-primary"></i> Settings</a></li>
                    <li>
                        <hr class="dropdown-divider opacity-50">
                    </li>
                    <li><a class="dropdown-item text-danger py-2" href="../auth/logout.php"><i class="ri-logout-box-r-line me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>


<!-- Sidebar Navigation -->
<div id="sidebar">
    <nav class="nav flex-column">
        <a href="javascript:void(0)" onclick="loadContent('components/m-dashboard/m_dashboard.php')" class="nav-link">
            <i class="ri-dashboard-line"></i> Dashboard
        </a>

        <!-- Expense Categories -->
        <a class="nav-link" href="javascript:void(0)" onclick="loadContent('components/expense-category/expense_category.php')">
            <i class="ri-stack-line me-2"></i> Expense Categories
        </a>

        <a class="nav-link" href="javascript:void(0)" onclick="loadContent('components/attendance/add-attendance.php')">
            <i class="ri-calendar-2-line me-2"></i> Attendance
        </a>
    </nav>
</div>
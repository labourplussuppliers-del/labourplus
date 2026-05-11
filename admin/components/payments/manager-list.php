<?php
// Database connection check
if (!isset($conn)) {
    include(file_exists('backend/config.php') ? 'backend/config.php' : '../../backend/config.php');
}

// Search aur Filter ki values pakarna
$search = mysqli_real_escape_string($conn, $_GET['mgr_search'] ?? '');
$method = mysqli_real_escape_string($conn, $_GET['mgr_filterMethod'] ?? '');
$s_date = mysqli_real_escape_string($conn, $_GET['mgr_start_date'] ?? '');
$e_date = mysqli_real_escape_string($conn, $_GET['mgr_end_date'] ?? '');
?>

<style>
    /* Table styling remains exactly as your original layout */
    .table {
        table-layout: auto;
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .table thead th {
        font-size: 12px;
        background: #f8fafc;
        white-space: nowrap;
        padding: 18px 15px !important;
        letter-spacing: 0.5px;
    }

    .table tbody td {
        white-space: nowrap;
        padding: 16px 15px !important;
        background-color: #fff;
    }

    .table tbody tr {
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        transition: all 0.2s ease;
    }

    .table tbody tr:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        background-color: #fcfdfe !important;
    }

    .table-responsive {
        border-radius: 15px;
        overflow-x: auto;
    }
    
    /* Professional Proof Button */
    .proof-btn {
        color: #6366f1;
        font-size: 18px;
        transition: 0.2s;
        display: inline-block;
    }
    .proof-btn:hover {
        color: #4338ca;
        transform: scale(1.2);
    }
</style>

<div class="mb-4">
    <h4 class="fw-bold m-0 text-dark">Manager Payments</h4>
</div>

<!-- Search aur Filter Section -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 20px;">
    <div class="card-body p-3">
        <form id="topFilterForm" onsubmit="event.preventDefault(); loadContent('components/payments/manager-list.php?' + $(this).serialize());" class="d-flex flex-wrap align-items-center justify-content-between gap-3">

            <div class="d-flex flex-wrap align-items-center gap-3">
                <!-- Search Bar -->
                <div class="position-relative">
                    <i class="ri-search-line position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" name="mgr_search" class="form-control border-0 shadow-sm ps-5 rounded-pill"
                        placeholder="Search Manager..." style="width: 250px; height: 45px;" value="<?php echo $search; ?>"
                        onkeyup="if(event.keyCode == 13) $(this).closest('form').submit();">
                </div>

                <!-- Start Date -->
                <div class="position-relative">
                    <input type="date" name="mgr_start_date" class="form-control border-0 shadow-sm rounded-pill px-4" 
                        style="height: 45px; cursor: pointer;" value="<?php echo $s_date; ?>" onchange="$(this).closest('form').submit();">
                </div>

                <!-- End Date -->
                <div class="position-relative">
                    <input type="date" name="mgr_end_date" class="form-control border-0 shadow-sm rounded-pill px-4" 
                        style="height: 45px; cursor: pointer;" value="<?php echo $e_date; ?>" onchange="$(this).closest('form').submit();">
                </div>

                <!-- Method Filter -->
                <div class="position-relative">
                    <select name="mgr_filterMethod" class="form-select border-0 shadow-sm rounded-pill px-4"
                        style="width: 180px; height: 45px; cursor: pointer;" onchange="$(this).closest('form').submit();">
                        <option value="">All Methods</option>
                        <option value="Cash" <?php echo ($method == 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="Bank Account" <?php echo ($method == 'Bank Account') ? 'selected' : ''; ?>>Bank Account</option>
                        <option value="Mobile Account" <?php echo ($method == 'Mobile Account') ? 'selected' : ''; ?>>Mobile Account</option>
                    </select>
                </div>
            </div>

            <!-- Apply Filter Button -->
            <button type="submit" class="btn btn-dark rounded-pill px-4" style="height: 45px;">Apply Filter</button>
        </form>
    </div>
</div>

<!-- Floating Add Button -->
<button class="btn btn-primary rounded-circle shadow-lg position-fixed"
    onclick="loadContent('components/payments/manager-entry.php')"
    onmouseover="this.style.transform='scale(1.1) rotate(90deg)';"
    onmouseout="this.style.transform='scale(1) rotate(0deg)';"
    style="bottom: 30px; right: 30px; width: 60px; height: 60px; z-index: 9999; border: none; transition: 0.3s; background: #6366f1;">
    <i class="ri-add-line fs-3"></i>
</button>

<div class="card border-0 shadow-sm" style="border-radius: 20px; overflow: hidden;">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4 text-muted fw-bold text-uppercase">Date</th>
                    <th class="ps-4 text-muted fw-bold text-uppercase">Manager</th>
                    <th class="py-3 text-muted fw-bold text-uppercase">Amount</th>
                    <th class="py-3 text-muted fw-bold text-uppercase">Method</th>
                    <th class="py-3 text-muted fw-bold text-uppercase text-center">Proof</th>
                    <th class="py-3 text-muted fw-bold text-uppercase">Purpose</th>
                    <th class="pe-5 py-3 text-muted fw-bold text-uppercase text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = "SELECT p.*, s.staff_name as manager_full_name 
                          FROM manager_payments p 
                          LEFT JOIN staff s ON p.manager_id = s.staff_id 
                          WHERE 1=1";

                if (!empty($search)) $query .= " AND s.staff_name LIKE '%$search%'";
                if (!empty($method)) $query .= " AND p.payment_method = '$method'";
                if (!empty($s_date) && !empty($e_date)) $query .= " AND p.payment_date BETWEEN '$s_date' AND '$e_date'";

                $query .= " ORDER BY p.payment_date DESC";
                $result = $conn->query($query);

                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        // Correct browser path for images saved in root uploads folder
                        $img_file = $row['proof_img'] ?? '';
                        $proof_url = !empty($img_file) ? '../uploads/payments/' . $img_file : '';
                ?>
                        <tr>
                            <td><i class="ri-calendar-line me-1 text-primary"></i> <?php echo date('d-M-Y', strtotime($row['payment_date'])); ?></td>
                            <td class="fw-bold"><?php echo $row['manager_full_name'] ?? 'N/A'; ?></td>
                            <td><span class="text-success fw-bold">Rs. <?php echo number_format($row['amount']); ?></span></td>
                            <td><span class="badge bg-light text-dark border rounded-pill px-3"><?php echo $row['payment_method']; ?></span></td>
                            
                            <!-- Proof Column -->
                            <td class="text-center">
                                <?php if (!empty($img_file)): ?>
                                    <a href="<?php echo $proof_url; ?>" target="_blank" class="proof-btn" title="View Proof">
                                        <i class="ri-image-fill"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 10px;">No Proof</span>
                                <?php endif; ?>
                            </td>

                            <td class="small text-muted"><?php echo $row['purpose']; ?></td>
                            <td class="text-end">
                                <div class="btn-group pe-4">
                                    <button class="btn btn-sm btn-light rounded-circle border shadow-sm" onclick="loadContent('components/payments/manager-entry.php?id=<?php echo $row['payment_id']; ?>')" title="Edit">
                                        <i class="ri-pencil-line text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-light rounded-circle border shadow-sm ms-1" onclick="deleteManagerPayment('<?php echo $row['payment_id']; ?>')" title="Delete">
                                        <i class="ri-delete-bin-line text-danger"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='7' class='text-center py-5 text-muted'>No payment records found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>
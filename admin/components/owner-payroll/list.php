<?php
if (!isset($conn)) {
    $config_path = '../../backend/config.php';
    if (file_exists($config_path)) {
        include($config_path);
    }
}
?>

<button class="btn btn-primary rounded-circle shadow-lg position-fixed"
    onclick="loadContent('components/owner-payroll/add.php')"
    onmouseover="this.style.transform='scale(1.1) rotate(90deg)';"
    onmouseout="this.style.transform='scale(1) rotate(0deg)';"
    style="bottom: 30px; right: 30px; width: 60px; height: 60px; z-index: 9999; border: none; transition: 0.3s; background: #6366f1;">
    <i class="ri-add-line fs-3"></i>
</button>

<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 15px;">
        <div class="card-body p-4">
            <form id="owner_payroll_filter_form" class="row g-3">
                <div class="col-md-3">
                    <label class="small fw-bold text-muted text-uppercase">Search Owner / Vehicle</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0"><i class="ri-search-line text-primary"></i></span>
                        <input type="text" name="search_query" id="search_owner" class="form-control border-start-0 shadow-none" placeholder="Name or Reg No...">
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="small fw-bold text-muted text-uppercase">District</label>
                    <select name="district_id" id="filter_dist" class="form-select shadow-none">
                        <option value="">All Districts</option>
                        <?php
                        $dists = $conn->query("SELECT * FROM districts WHERE status='active'");
                        while ($d = $dists->fetch_assoc()) {
                            echo "<option value='{$d['district_id']}'>{$d['district_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="small fw-bold text-muted text-uppercase">Billing Month</label>
                    <input type="month" name="billing_month" id="filter_month" class="form-control shadow-none" value="<?= date('Y-m') ?>">
                </div>

                <div class="col-md-3">
                    <label class="small fw-bold text-muted text-uppercase">Status</label>
                    <select name="status" id="filter_status" class="form-select shadow-none">
                        <option value="">All Status</option>
                        <option value="Full Paid">Full Paid</option>
                        <option value="Partial Paid">Partial Paid</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background: #f8f9fc; border-bottom: 2px solid #edf2f7;">
                    <tr>
                        <th class="ps-4">OWNER & CONTACT</th>
        <th class="text-center">ATTENDANCE</th> <!-- Isko 'MONTH' ki jagah 'ATTENDANCE' kar dein -->
        <th class="text-center">RENT</th>
        <th class="text-center">DEDUCTIONS</th>
        <th class="text-center">NET PAYABLE</th>
        <th class="text-center">PAID AMOUNT</th>
        <th class="text-center">REMAINING</th>
        <th class="text-center">STATUS</th>
        <th class="text-center pe-4">ACTION</th>
                    </tr>
                </thead>
                <tbody id="owner_payroll_list_body">

                </tbody>
            </table>
        </div>
    </div>
</div>

<script>

</script>
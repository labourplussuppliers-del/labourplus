<?php
if (!isset($conn)) {
    $config_path = '../../backend/config.php';
    if (file_exists($config_path)) {
        include($config_path);
    }
}

// Edit Mode Check
$id = $_GET['id'] ?? '';
$is_edit = !empty($id);
$p = [];

if ($is_edit) {
    $res = $conn->query("SELECT * FROM vehicle_owner_payments WHERE payment_id = '$id'");
    $p = $res->fetch_assoc();
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold m-0 text-dark">
        <i class="ri-money-dollar-circle-line me-2 text-primary"></i> 
        <?= $is_edit ? 'Edit' : 'Pay' ?> Owner Rental / Payroll
    </h4>
    <button class="btn btn-light border rounded-pill px-4 shadow-sm"
        onclick="loadContent('components/owner-payroll/list.php')">
        <i class="ri-arrow-left-line me-1"></i> Back
    </button>
</div>

<div class="card border-0 shadow-sm p-4" style="border-radius: 20px;">
    <form id="ownerPayrollForm" enctype="multipart/form-data">
        <input type="hidden" name="payment_id" value="<?= $p['payment_id'] ?? '' ?>">
        <input type="hidden" name="old_proof" value="<?= $p['payment_proof'] ?? '' ?>">
        
        <div class="row g-3">
            
            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Select District</label>
                <select id="pay_dist" name="district_id" class="form-select py-2 shadow-sm" required style="border-radius: 12px; background-color: #f8fafc;">
                    <option value="">-- Select District --</option>
                    <?php
                    $dists = $conn->query("SELECT * FROM districts WHERE status='active'");
                    while ($d = $dists->fetch_assoc()) {
                        $sel = (isset($p['district_id']) && $p['district_id'] == $d['district_id']) ? 'selected' : '';
                        echo "<option value='{$d['district_id']}' $sel>{$d['district_name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Select Tehsil</label>
                <select id="pay_teh" name="tehsil_id" class="form-select py-2 shadow-sm" required style="border-radius: 12px; background-color: #f8fafc;">
                    <option value="">-- Select Tehsil --</option>
                    <?php if($is_edit): 
                        $tehs = $conn->query("SELECT * FROM tehsils WHERE district_id = '".$p['district_id']."'");
                        while($t = $tehs->fetch_assoc()){
                            $sel = ($p['tehsil_id'] == $t['tehsil_id']) ? 'selected' : '';
                            echo "<option value='{$t['tehsil_id']}' $sel>{$t['tehsil_name']}</option>";
                        }
                    endif; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Vehicle Owner Name</label>
                <select name="owner_id" id="pay_owner" class="form-select py-2 shadow-sm" required style="border-radius: 12px; background-color: #f8fafc;">
                    <option value="">-- Select Owner --</option>
                    <?php if($is_edit): 
                        $owns = $conn->query("SELECT * FROM vehicle_owners WHERE tehsil_id = '".$p['tehsil_id']."'");
                        while($o = $owns->fetch_assoc()){
                            $sel = ($p['owner_id'] == $o['owner_id']) ? 'selected' : '';
                            echo "<option value='{$o['owner_id']}' $sel>{$o['full_name']}</option>";
                        }
                    endif; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Select Vehicle (Reg No.)</label>
                <select name="vehicle_id" id="pay_vehicle" class="form-select py-2 shadow-sm" required style="border-radius: 12px; background-color: #f8fafc;">
                    <option value="">-- Select Vehicle --</option>
                    <?php if($is_edit): 
                        $vehs = $conn->query("SELECT * FROM vehicles WHERE owner_id = '".$p['owner_id']."'");
                        while($v = $vehs->fetch_assoc()){
                            $sel = ($p['vehicle_id'] == $v['vehicle_id']) ? 'selected' : '';
                            echo "<option value='{$v['vehicle_id']}' $sel>{$v['reg_no']}</option>";
                        }
                    endif; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Payroll Month</label>
                <input type="month" name="billing_month" id="pay_month" class="form-control py-2 shadow-sm" required style="border-radius: 12px;" value="<?= $p['billing_month'] ?? '' ?>">
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Date of Payment</label>
                <input type="date" name="payment_date" id="payment_date" class="form-control py-2 shadow-sm" required style="border-radius: 12px; background-color: #fffdec;" value="<?= $p['payment_date'] ?? date('Y-m-d') ?>">
            </div>

            <div class="col-12 mt-4 border-bottom pb-2">
                <h6 class="fw-bold text-primary"><i class="ri-calculator-line me-2"></i>Attendance & Rent Details</h6>
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-muted">Total Presents</label>
                <input type="text" id="total_presents" name="total_presents" class="form-control py-2 shadow-sm bg-light" readonly value="<?= $p['total_presents'] ?? 0 ?>">
            </div>
            
            <div class="col-md-2">
                <label class="small fw-bold text-muted text-warning">Maintenance</label>
                <input type="text" id="total_maintenance" class="form-control bg-light" readonly value="0">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-muted">Total Absents</label>
                <input type="text" id="total_absents" class="form-control py-2 shadow-sm bg-light" readonly value="0">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-muted">Fixed Rent (lp_rent)</label>
                <input type="text" id="fixed_rent" name="fixed_rent" class="form-control py-2 shadow-sm bg-light" readonly value="<?= $p['fixed_rent'] ?? 0 ?>">
            </div>
            
            <div class="col-md-3">
                <label class="small fw-bold text-muted text-uppercase">Month Days</label>
                <input type="text" id="month_days_display" class="form-control py-2 shadow-sm bg-light" readonly style="border-radius: 12px; color: #6366f1; font-weight: bold;" value="0">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-muted">Bonus Amount</label>
                <input type="number" id="bonus" name="bonus" class="form-control py-2 shadow-sm" value="<?= $p['bonus'] ?? 0 ?>" style="border-radius: 12px;">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-muted text-danger">Absent Deduction (Auto)</label>
                <input type="number" id="deduction" name="deduction" class="form-control py-2 shadow-sm fw-bold text-danger" readonly style="background-color: #fff5f5; border: 1px solid #feb2b2;" value="<?= $p['deduction'] ?? 0 ?>">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-success">Total Payable</label>
                <input type="text" id="total_payable" name="total_payable" class="form-control py-2 shadow-sm fw-bold text-success" readonly style="background-color: #f0fff4;" value="<?= $p['total_payable'] ?? '0.00' ?>">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-primary">Amount Paid Now</label>
                <input type="number" id="paid_amount" name="paid_amount" class="form-control py-2 shadow-sm" required style="border-radius: 12px; border: 2px solid #6366f1;" value="<?= $p['paid_amount'] ?? '' ?>">
            </div>

            <div class="col-md-3">
                <label class="small fw-bold text-danger">Remaining Balance</label>
                <input type="text" id="remaining_balance" name="remaining_balance" class="form-control py-2 shadow-sm bg-light fw-bold text-danger" readonly value="<?= $p['remaining_balance'] ?? '0.00' ?>">
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Payment Method</label>
                <select name="payment_method" class="form-select py-2 shadow-sm" style="border-radius: 12px;">
                    <option value="Cash" <?= (isset($p['payment_method']) && $p['payment_method'] == 'Cash') ? 'selected' : '' ?>>Cash</option>
                    <option value="Bank Transfer" <?= (isset($p['payment_method']) && $p['payment_method'] == 'Bank Transfer') ? 'selected' : '' ?>>Bank Transfer</option>
                    <option value="JazzCash/EasyPaisa" <?= (isset($p['payment_method']) && $p['payment_method'] == 'JazzCash/EasyPaisa') ? 'selected' : '' ?>>JazzCash/EasyPaisa</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Status</label>
                <select name="status" id="payment_status" class="form-select py-2 shadow-sm" style="border-radius: 12px;">
                    <option value="Pending" <?= (isset($p['status']) && $p['status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="Partial Paid" <?= (isset($p['status']) && $p['status'] == 'Partial Paid') ? 'selected' : '' ?>>Partial Paid</option>
                    <option value="Full Paid" <?= (isset($p['status']) && $p['status'] == 'Full Paid') ? 'selected' : '' ?>>Full Paid</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="small fw-bold text-muted text-uppercase">Payment Proof (Image)</label>
                <input type="file" name="payment_proof" class="form-control py-2 shadow-sm" accept="image/*" style="border-radius: 12px;">
                <?php if($is_edit && !empty($p['payment_proof'])): ?>
                    <small class="text-success">Proof already uploaded.</small>
                <?php endif; ?>
            </div>

            <div class="col-12 text-end mt-4">
                <button type="submit" class="btn btn-primary px-5 shadow-lg" style="background-color:#6366f1; border:none; border-radius:12px; height: 50px;">
                    <i class="ri-check-double-line me-1"></i> <?= $is_edit ? 'Update Payroll' : 'Process Payroll' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    // Edit mode mein calculation aur details trigger karne ke liye
    $(document).ready(function() {
        <?php if($is_edit): ?>
            // Thora delay taake dropdowns bind ho jayen
            setTimeout(function() {
                $('#pay_month').trigger('change');
            }, 800);
        <?php endif; ?>
    });
</script>
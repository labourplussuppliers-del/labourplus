<?php
if (!isset($conn)) {
    if (file_exists('backend/config.php')) {
        include('backend/config.php');
    } else {
        include('../../backend/config.php');
    }
}

// Check karein agar URL ya POST mein machine_id hai
$edit_id = isset($_POST['id']) ? $_POST['id'] : (isset($_GET['id']) ? $_GET['id'] : '');
$row = [];

if (!empty($edit_id)) {
    $res = mysqli_query($conn, "SELECT * FROM machinery_registration WHERE machine_id = '$edit_id'");
    $row = mysqli_fetch_assoc($res);
}
?>

<!-- Hidden Input for Edit Tracking (JS use karegi) -->
<input type="hidden" id="edit_district_id" value="<?php echo @$row['district_id']; ?>">
<input type="hidden" id="edit_tehsil_id" value="<?php echo @$row['tehsil_id']; ?>">
<input type="hidden" id="edit_type_id" value="<?php echo @$row['type_id']; ?>">
<input type="hidden" id="edit_cat_id" value="<?php echo @$row['category_id']; ?>">
<input type="hidden" id="edit_sub_id" value="<?php echo @$row['sub_id']; ?>">

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold m-0 text-dark"><?php echo !empty($row) ? 'Edit Machinery' : 'Register New Machinery'; ?></h4>
        <p class="text-muted small m-0 pt-1">Manage machinery details and assignment.</p>
    </div>
    <button class="btn btn-light border rounded-pill px-4 shadow-sm" onclick="loadContent('components/machinery/machinery-list.php')">
        <i class="ri-history-line me-1"></i> View Inventory
    </button>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4 p-md-5">
        <form id="machineryForm">
            <input type="hidden" name="action" value="save_machinery">
            <input type="hidden" name="machine_id" id="machine_id" value="<?php echo @$row['machine_id']; ?>">

            <div class="row g-4">
                <!-- District -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Select District</label>
                    <select name="district_id" id="district_id" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Choose District</option>
                        <?php
                        $d_query = mysqli_query($conn, "SELECT * FROM districts WHERE status='Active'");
                        while ($d = mysqli_fetch_assoc($d_query)) {
                            $selected = (@$row['district_id'] == $d['district_id']) ? 'selected' : '';
                            echo "<option value='" . $d['district_id'] . "' $selected>" . $d['district_name'] . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Tehsil (AJAX) -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Select Tehsil</label>
                    <select name="tehsil_id" id="tehsil_id" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Select District First</option>
                    </select>
                </div>

                <!-- Category Type -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Category Type</label>
                    <select name="type_id" id="type_id" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Select Type</option>
                        <?php
                        $t_query = mysqli_query($conn, "SELECT * FROM expense_category_types WHERE status='Active'");
                        while ($t = mysqli_fetch_assoc($t_query)) {
                            $selected = (@$row['type_id'] == $t['type_id']) ? 'selected' : '';
                            echo "<option value='" . $t['type_id'] . "' $selected>" . $t['type_name'] . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Category (AJAX) -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Category</label>
                    <select name="category_id" id="expense_category" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Select Type First</option>
                    </select>
                </div>

                <!-- Sub Category (AJAX) -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Sub Category</label>
                    <select name="sub_id" id="sub_category" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Select Category First</option>
                    </select>
                </div>

                <!-- Registration Number -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Registration Number</label>
                    <select name="registration_no" id="registration_no" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;" required>
                        <option value="">Select Registration No</option>
                        <?php
                        $v_query = mysqli_query($conn, "SELECT * FROM vehicles WHERE status='Active'");
                        while ($v = mysqli_fetch_assoc($v_query)) {
                            $selected = (@$row['registration_no'] == $v['reg_no']) ? 'selected' : '';
                            echo "<option value='" . $v['reg_no'] . "' $selected>" . $v['reg_no'] . "</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Status -->
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Status</label>
                    <select name="status" id="status" class="form-select border-0 shadow-sm bg-light" style="height: 50px; border-radius: 12px;">
                        <option value="Active" <?php echo (@$row['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?php echo (@$row['status'] == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-12 text-end pt-3">
                    <hr class="opacity-5">
                    <button type="submit" id="submitBtn" class="btn <?php echo !empty($row) ? 'btn-success' : 'btn-primary'; ?> px-5 py-2 rounded-pill shadow" style="border:none;">
                        <i class="<?php echo !empty($row) ? 'ri-edit-line' : 'ri-save-line'; ?> me-1"></i>
                        <?php echo !empty($row) ? 'Update Machinery' : 'Save Machinery'; ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
include_once('../../auth-check.php');

/** @var mysqli $conn */
/** @var int $dist_id */
/** @var int $teh_id */

// Aaj ki date nikalne ke liye
$today = date('Y-m-d');
?>

<input type="hidden" id="f_dist" value="<?= (int)$dist_id ?>">
<input type="hidden" id="f_teh" value="<?= (int)$teh_id ?>">

<div class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="fw-bold mb-0 text-primary">
            <i class="ri-calendar-check-line me-2"></i>New Machinery Attendance
        </h5>
    </div>

    <div class="row g-2 mb-4 bg-light p-3 border shadow-sm" style="border-radius: 10px;">

        <div class="col-md-2">
            <label class="small fw-bold">Date</label>
            <input type="date" id="att_date" class="form-control shadow-none"
                value="<?= $today ?>"
                min="<?= $today ?>"
                max="<?= $today ?>"
                style="height: 45px; border-radius: 12px;">
        </div>

        <div class="col-md-3">
            <label class="small fw-bold">Reg Number</label>
            <select id="f_reg" class="form-control shadow-none" style="height: 45px; border-radius: 12px;">
                <option value="">All Vehicles</option>
                <?php
                $vehs = $conn->query("SELECT vehicle_id, reg_no FROM vehicles WHERE status='active' AND tehsil_id = '$teh_id' ORDER BY reg_no ASC");
                while ($v = $vehs->fetch_assoc()) {
                    echo "<option value='{$v['vehicle_id']}'>{$v['reg_no']}</option>";
                }
                ?>
            </select>
        </div>

        <div class="col-md-2">
            <label class="small fw-bold">Fuel Type</label>
            <select id="f_fuel" class="form-select shadow-none" style="height: 45px; border-radius: 12px;">
                <option value="">All Types</option>
                <?php
                $fuel_qry = $conn->query("SELECT DISTINCT fuel_type FROM vehicles WHERE tehsil_id = '$teh_id' ORDER BY fuel_type ASC");
                while ($ft = $fuel_qry->fetch_assoc()) {
                    echo "<option value='{$ft['fuel_type']}'>{$ft['fuel_type']}</option>";
                }
                ?>
            </select>
        </div>

        <div class="col-md-3">
            <label class="small fw-bold">Company</label>
            <select id="f_comp" class="form-control shadow-none" style="height: 45px; border-radius: 12px;">
                <option value="">All Companies</option>
                <?php
                $comps = $conn->query("SELECT company_id, company_name FROM companies WHERE status='Active' AND district_id = '$dist_id' ORDER BY company_name ASC");
                while ($c = $comps->fetch_assoc()) {
                    echo "<option value='{$c['company_id']}'>{$c['company_name']}</option>";
                }
                ?>
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button type="button" onclick="resetAttendanceFilters()" class="btn btn-outline-danger w-100 shadow-sm" style="height: 45px; border-radius: 12px;">
                <i class="ri-refresh-line"></i> Reset
            </button>
        </div>
    </div>

    <form id="attendanceForm">
        <div class="table-responsive">
            <table class="table table-hover align-middle border">
                <thead class="bg-primary text-white">
                    <tr>
                        <th width="40" class="text-center">
                            <input type="checkbox" id="selectAll" class="form-check-input">
                        </th>
                        <th>Machinery Details</th>
                        <th>Company & Location</th>
                        <th width="180" class="text-center">Attendance Status</th>
                    </tr>
                </thead>
                <tbody id="attendanceSheet">
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-4">
            <button type="submit" id="saveAttBtn" class="btn btn-success px-5 shadow-sm" style="height: 45px; border-radius: 12px;">
                <i class="ri-save-line me-1"></i> Save Attendance
            </button>
        </div>
    </form>
</div>

<div data-page-script="/labour/manager/assets/js/attendance.js"></div>
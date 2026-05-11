<?php

include_once('../../auth-check.php');

/** @var mysqli $conn */
/** @var string $manager_name */
/** @var array $loc_data */
/** @var int $dist_id */
/** @var int $teh_id */
?>

<div class="card border-0 shadow-sm" style="border-radius: 20px;">
    <div class="card-body p-4 p-md-5">
        <form id="managerExpenseForm" enctype="multipart/form-data">
            <!-- Hidden context data -->
            <input type="hidden" name="action" value="save_manager_expense">
            <input type="hidden" name="district_id" value="<?php echo $dist_id; ?>">
            <input type="hidden" name="tehsil_id" value="<?php echo $teh_id; ?>">

            <!-- 2. Category Hierarchy Section -->
            <h6 class="section-title pb-3"><i class="ri-stack-line"></i> Expense Categorization</h6>
            <div class="row g-4">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Category Type</label>
                    <select name="type_id" id="type_id" class="form-select" required>
                        <option value="">Select Type</option>
                        <?php
                        // Corrected table name as per your previous code
                        $types = $conn->query("SELECT * FROM expense_category_types WHERE status = 'Active'");
                        while ($t = $types->fetch_assoc()) {
                            echo "<option value='{$t['type_id']}'>{$t['type_name']}</option>";
                        }
                        ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Category</label>
                    <select name="category_id" id="category_id" class="form-select" required>
                        <option value="">Choose Type First</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Sub-Category</label>
                    <select name="sub_id" id="sub_id" class="form-select">
                        <option value="">Choose Category First</option>
                    </select>
                </div>

                <!-- Registration Container (Dynamic for Machinery) -->
                <div class="col-md-12" id="reg_no_container"></div>
            </div>

            <!-- 3. Financials -->
            <h6 class="section-title mt-5"><i class="ri-wallet-3-line"></i> Transaction Details</h6>
            <div class="row g-4">
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Amount (PKR)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">Rs.</span>
                        <input type="number" name="amount" class="form-control border-start-0" placeholder="0.00" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Expense Date</label>
                    <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-bold text-muted text-uppercase">Payment Method</label>
                    <select name="payment_method" id="pay_method" class="form-select">
                        <option value="Cash">Cash</option>
                        <option value="Mobile Acc">Mobile Account</option>
                        <option value="Bank Account">Bank Transfer</option>
                    </select>
                </div>

                <!-- Extra Payment Fields (Hidden by default) -->
                <div class="col-md-12" id="payment_details_extra" style="display:none;">
                    <div class="card card-body bg-light border-0 rounded-4">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <input type="text" name="pay_owner_name" class="form-control" placeholder="Account Title">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="pay_acc_no" class="form-control" placeholder="Account / Phone No">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="bank_name" class="form-control" placeholder="Bank / Platform Name">
                            </div>
                            <div class="col-md-3">
                                <input type="text" name="pay_contact" class="form-control" placeholder="Contact Person">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted text-uppercase">Bill/Receipt</label>
                    <input type="file" name="bill_attachment" class="form-control" accept="image/*,.pdf">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-bold text-muted text-uppercase">Transfer Proof</label>
                    <input type="file" name="transaction_attachment" class="form-control" accept="image/*,.pdf">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-bold text-muted text-uppercase">Description / Remarks</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Enter details about this expense..."></textarea>
                </div>
            </div>

            <div class="text-end mt-5">
                <button type="submit" class="btn btn-primary shadow-lg" id="submitBtn">
                    <i class="ri-checkbox-circle-line me-2"></i> Submit for Approval
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    //---------------- Manager Expense Form --------------
    $(document).ready(function() {
        // Sahi path constant mein rakh letay hain taake mistake na ho
        const backendPath = '../admin/backend/expenses/manager-expense-process.php';

        // 1. Fetch Categories based on Type
        $('#type_id').on('change', function() {
            let type_id = $(this).val();
            if (!type_id) return;

            $('#category_id').html('<option>Loading...</option>');

            $.ajax({
                url: backendPath,
                type: 'POST',
                data: {
                    action: 'fetch_categories',
                    type_id: type_id
                },
                success: function(data) {
                    console.log("Categories Loaded");
                    $('#category_id').html(data);
                    $('#sub_id').html('<option value="">Choose Category First</option>');
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error:", status, error);
                    alert("File not found! Path check karein: " + backendPath);
                    $('#category_id').html('<option>Error loading data</option>');
                }
            });
        });

        // 2. Fetch Sub-Categories based on Category
        $('#category_id').on('change', function() {
            let cat_id = $(this).val();
            if (!cat_id) return;

            $('#sub_id').html('<option>Loading...</option>');
            $.post(backendPath, {
                action: 'fetch_subcategories',
                category_id: cat_id
            }, function(data) {
                $('#sub_id').html(data);
            });
        });

        // 3. Fetch Registration Numbers (Machinery check)
        $('#sub_id').on('change', function() {
            let sub_id = $(this).val();
            if (!sub_id) return;

            $.post(backendPath, {
                action: 'fetch_reg_numbers',
                sub_id: sub_id
            }, function(data) {
                if (data.trim() !== "") {
                    $('#reg_no_container').html(data).hide().slideDown();
                } else {
                    $('#reg_no_container').slideUp().html('');
                }
            });
        });

        // 4. Toggle Extra Payment Fields
        $('#pay_method').on('change', function() {
            if ($(this).val() !== 'Cash') {
                $('#payment_details_extra').slideDown();
            } else {
                $('#payment_details_extra').slideUp();
            }
        });

        // 5. AJAX Form Submission
        $('#managerExpenseForm').on('submit', function(e) {
            e.preventDefault();

            let btn = $('#submitBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Submitting...');

            let formData = new FormData(this);
            $.ajax({
                url: backendPath,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(res) {
                    if (res.trim() === 'success') {
                        alert('Success! Expense record has been sent for approval.');
                        location.reload();
                    } else {
                        alert('Response: ' + res);
                        btn.prop('disabled', false).html('<i class="ri-checkbox-circle-line me-2"></i> Submit for Approval');
                    }
                },
                error: function() {
                    alert("Critical Error: Could not connect to server.");
                    btn.prop('disabled', false).html('<i class="ri-checkbox-circle-line me-2"></i> Submit for Approval');
                }
            });
        });
    });
</script>
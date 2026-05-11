$(document).ready(function() {
    console.log("Owner Payroll System Initialized...");

    // 1. Initial Load: Agar list body mojood hai to data load karo
    if ($('#owner_payroll_list_body').length > 0) {
        loadPayrollList(); 
    }

    // 2. Filters Change hone par auto-load
    $(document).on('change keyup', '#owner_payroll_filter_form input, #owner_payroll_filter_form select', function() {
        loadPayrollList();
    });
    
    // 3. District -> Tehsil Fetch
    $(document).on('change', '#pay_dist', function() {
        var dist_id = $(this).val();
        if (dist_id) {
            $.post('backend/owner-payroll/process.php', { action: 'get_tehsils', dist_id: dist_id }, function(data) {
                $('#pay_teh').html(data);
                $('#pay_owner, #pay_vehicle').html('<option value="">-- Select --</option>');
            });
        }
    });

    // 4. Tehsil -> Owner Fetch
    $(document).on('change', '#pay_teh', function() {
        var teh_id = $(this).val();
        if (teh_id) {
            $.post('backend/owner-payroll/process.php', { action: 'get_owners', teh_id: teh_id }, function(data) {
                $('#pay_owner').html(data);
                $('#pay_vehicle').html('<option value="">-- Select --</option>');
            });
        }
    });

    // 5. Owner -> Vehicle Fetch
    $(document).on('change', '#pay_owner', function() {
        var owner_id = $(this).val();
        if (owner_id) {
            $.post('backend/owner-payroll/process.php', { action: 'get_vehicles', owner_id: owner_id }, function(data) {
                $('#pay_vehicle').html(data);
            });
        }
    });

    // 6. Fetch Attendance, Rent & Prev Baqaya (CRITICAL FIX)
$(document).on('change', '#pay_vehicle, #pay_month', function() {
    let v_id = $('#pay_vehicle').val();
    let month = $('#pay_month').val();
    
    if(v_id && month) {
        $.post('backend/owner-payroll/process.php', { action: 'get_payroll_details', vehicle_id: v_id, month: month }, function(d) {
            // Data filling
            $('#total_presents').val(d.presents);
            $('#total_absents').val(d.absents);
            $('#total_maintenance').val(d.maintenance);
            $('#fixed_rent').val(d.rent_amount);
            $('#month_days_display').val(d.month_days);
            // AUTOMATED DEDUCTION
            $('#deduction').val(d.auto_deduction); 
            
            $('body').data('prev_baqaya', d.prev_baqaya);
            
            // Call calculation to update Total Payable
            calculateOwnerPayroll(); 
        }, 'json');
    }
});

    // Live Calculation
    $(document).on('input', '#bonus, #deduction, #paid_amount', function() {
        calculateOwnerPayroll();
    });

    // 8. Form Submit
    $(document).off('submit', '#ownerPayrollForm').on('submit', '#ownerPayrollForm', function(e) {
        e.preventDefault();
        let formData = new FormData(this);
        formData.append('action', 'save_payroll'); // Backend ab ID dekh kar khud faisla karega

        let btn = $(this).find('button[type="submit"]');
        btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Processing...');

        $.ajax({
            url: 'backend/owner-payroll/process.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                try {
                    let data = typeof res === 'object' ? res : JSON.parse(res);
                    if (data.status === 'success') {
                        Swal.fire('Success!', data.msg, 'success').then(() => {
                            loadContent('components/owner-payroll/list.php');
                        });
                    } else {
                        Swal.fire('Error', data.msg, 'error');
                        btn.prop('disabled', false).text('Try Again');
                    }
                } catch (e) {
                    console.error("Parse Error:", res);
                    btn.prop('disabled', false).text('Process Payroll');
                }
            },
            error: function() {
                Swal.fire('Error', 'Server error occurred', 'error');
                btn.prop('disabled', false).text('Process Payroll');
            }
        });
    });
});

// --- GLOBAL FUNCTIONS (Unique Names) ---
function calculateOwnerPayroll() {
    let rent = parseFloat($('#fixed_rent').val()) || 0;
    let bonus = parseFloat($('#bonus').val()) || 0;
    let deduction = parseFloat($('#deduction').val()) || 0; // Ye ab auto-filled hai
    let prev_baqaya = parseFloat($('body').data('prev_baqaya')) || 0;
    let paid = parseFloat($('#paid_amount').val()) || 0;

    // PROFESSIONAL FORMULA
    // Total Payable = (Monthly Rent + Bonus + Old Balance) - (Absent/Maintenance Deduction)
    let total_payable = (rent + bonus + prev_baqaya) - deduction;
    let remaining = total_payable - paid;

    $('#total_payable').val(total_payable.toFixed(2));
    $('#remaining_balance').val(remaining.toFixed(2));
}
function loadPayrollList() {
    let formData = $('#owner_payroll_filter_form').serialize();
    $('#owner_payroll_list_body').html('<tr><td colspan="9" class="text-center py-5">Loading records...</td></tr>');
    
    $.post('backend/owner-payroll/process.php', formData + '&action=list_payroll', function(res) {
        $('#owner_payroll_list_body').html(res);
    });
}

// --- ACTION BUTTON FUNCTIONS ---

// --- Global Function for Update ---
function updateOwnerPayroll(formElement) {
    console.log("Update Function Triggered!"); // Ye line console mein nazar aani chahiye

    let formData = $(formElement).serialize();
    console.log("Data being sent:", formData);

    $.ajax({
        url: 'backend/owner-payroll/process.php',
        type: 'POST',
        data: formData + '&action=update_payroll',
        success: function(response) {
            console.log("Server Response:", response);
            if (response.trim() == 'success') {
                Swal.fire('Updated!', 'Payment record updated successfully.', 'success');
                loadContent('components/owner-payroll/list.php');
            } else {
                Swal.fire('Error!', response, 'error');
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX Error:", error);
            Swal.fire('Error!', 'Could not reach the server.', 'error');
        }
    });
}
// --- Delete Logic Fix ---
function deletePayroll(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#6366f1',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('backend/owner-payroll/process.php', { action: 'delete_payroll', id: id }, function(res) {
                // List refresh
                loadPayrollList();
                Swal.fire('Deleted!', 'Record has been removed.', 'success');
            });
        }
    });
}
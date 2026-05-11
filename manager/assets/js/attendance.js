$(document).ready(function () {
    const ADMIN_BACKEND = '/labour/admin/backend/attendance/attendance-process.php';

    // 1. Page load hotay hi data load karein
    loadAttendanceSheet();

    // 2. Filters change honay par reload karein
    $(document).on('change', '#f_reg, #f_fuel, #f_comp, #att_date', function () {
        loadAttendanceSheet();
    });

    function loadAttendanceSheet() {
        // Hidden inputs se values uthayein
        let dist = $('#f_dist').val();
        let teh = $('#f_teh').val();



        $('#attendanceSheet').html('<tr><td colspan="4" class="text-center py-4"><i class="ri-loader-4-line ri-spin"></i> Loading machinery...</td></tr>');

        $.ajax({
            url: ADMIN_BACKEND,
            type: 'POST',
            data: {
                action: 'load_attendance_sheet',
                date: $('#att_date').val(),
                district_id: dist, // FIXED: Pehle yahan 'd' likha tha
                tehsil_id: teh,    // FIXED: Pehle yahan 't' likha tha
                vehicle_id: $('#f_reg').val(),
                fuel_type: $('#f_fuel').val(),
                company_id: $('#f_comp').val()
            },
            success: function (response) {
                $('#attendanceSheet').html(response);
            },
            error: function () {
                $('#attendanceSheet').html('<tr><td colspan="4" class="text-center py-4 text-danger">Connection Error. Please try again.</td></tr>');
            }
        });
    }

    // --- SAVE BULK ATTENDANCE ---
    $(document).on('submit', '#attendanceForm', function (e) {
        e.preventDefault();
        let btn = $('#saveAttBtn');
        let attendanceData = [];

        // Sirf wahi checkboxes uthayein jo checked hain
        let selectedCheckboxes = $('.att-check:checked');

        if (selectedCheckboxes.length === 0) {
            Swal.fire('Info', 'Kam az kam aik gari select karein.', 'info');
            return;
        }

        selectedCheckboxes.each(function () {
            attendanceData.push({
                id: $(this).val(),
                status: $(this).closest('tr').find('.row-status').val()
            });
        });

        btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Saving...');

        $.post(ADMIN_BACKEND, {
            action: 'save_bulk_attendance',
            att_date: $('#att_date').val(),
            attendance_data: attendanceData
        }, function (res) {
            btn.prop('disabled', false).html('<i class="ri-save-line me-1"></i> Save Attendance');
            if (res.trim() === 'success') {
                Swal.fire('Success', 'Attendance lag chuki hai.', 'success');
                loadAttendanceSheet();
            } else {
                Swal.fire('Notice', 'Kuch gariyon ki attendance pehle hi lag chuki thi.', 'info');
                loadAttendanceSheet();
            }
        });
    });

    // Select All Checkbox Logic
    $(document).on('change', '#selectAll', function () {
        $('.att-check').prop('checked', this.checked);
    });
});

// Reset Function
function resetAttendanceFilters() {
    $('#f_reg').val('');
    $('#f_fuel').val('');
    $('#f_comp').val('');
    // Re-trigger load
    const event = new Event('change');
    document.getElementById('f_reg').dispatchEvent(event);
}


// 1. Toastr Configurations
toastr.options = {
    "closeButton": true,
    "progressBar": true,
    "positionClass": "toast-top-right",
    "timeOut": "3000",
};

// 2. Sidebar Toggle & Accordion Logic
document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('active');
        });
    }

    const dropdownLinks = document.querySelectorAll('#sidebar .nav-link[data-bs-toggle="collapse"]');
    dropdownLinks.forEach(link => {
        link.addEventListener('click', function () {
            const targetId = this.getAttribute('data-bs-target');
            const allCollapses = document.querySelectorAll('#sidebar .collapse');
            allCollapses.forEach(collapse => {
                if ('#' + collapse.id !== targetId) {
                    const bsCollapse = bootstrap.Collapse.getInstance(collapse);
                    if (bsCollapse) bsCollapse.hide();
                }
            });
        });
    });
});

$(document).ready(function () {
    console.log("Attendance System Initialized");

    // --- INITIAL LOAD ---
    // Delay isliye diya hai taake SPA elements properly render ho jayen
    setTimeout(function () {
        if ($('#attendanceSheet').length > 0) {
            loadAttendanceSheet();
        }
        if ($('#reportData').length > 0) {
            loadMonthlyReport();
        }
    }, 100);

    // --- 1. ADD ATTENDANCE FILTERS (Live) ---
    $(document).off('change', '#f_dist').on('change', '#f_dist', function () {
        let dist_id = $(this).val();
        $('#f_teh').html('<option>Loading Tehsils...</option>');
        $.post('backend/attendance/attendance-process.php', {
            action: 'fetch_tehsils',
            district_id: dist_id
        }, function (data) {
            $('#f_teh').html(data);
            loadAttendanceSheet();
        });
    });

    $(document).on('change', '#f_teh, #f_reg, #f_fuel, #f_vtype, #f_comp, #att_date', function () {
        loadAttendanceSheet();
    });

    // --- 2. REPORT FILTERS (Live & Date Range) ---
    $(document).off('change', '#r_dist').on('change', '#r_dist', function () {
        let dist_id = $(this).val();
        $('#r_tehsil').html('<option>Loading...</option>');
        $.post('backend/attendance/attendance-process.php', {
            action: 'fetch_tehsils',
            district_id: dist_id
        }, function (data) {
            $('#r_tehsil').html(data);
            loadMonthlyReport();
        });
    });

    $(document).on('change', '#start_date, #end_date, #r_tehsil, #r_fuel, #r_reg', function () {
        loadMonthlyReport();
    });

    // --- 3. SAVE / UPDATE ATTENDANCE ---
    $(document).on('submit', '#attendanceForm', function (e) {
        e.preventDefault();
        let btn = $('#saveAttBtn');
        let attendanceData = [];

        // Select only checked rows (including the ones being edited)
        $('.att-check:checked').each(function () {
            let row = $(this).closest('tr');
            let statusVal = row.find('.row-status').val();

            // Agar dropdown nahi hai (matlab text mode mein hai), to badge ka text lein
            if (!statusVal) {
                statusVal = row.find('.status-text').text().trim();
            }

            attendanceData.push({
                id: $(this).val(),
                status: statusVal
            });
        });

        if (attendanceData.length === 0) {
            Swal.fire('Error!', 'Please select at least one machinery or edit a record', 'error');
            return false;
        }

        btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Saving...');
        $.post('backend/attendance/attendance-process.php', {
            action: 'save_bulk_attendance',
            att_date: $('#att_date').val(),
            attendance_data: attendanceData
        }, function (res) {
            btn.prop('disabled', false).html('Save Attendance');
            if (res.trim() === 'success') {
                Swal.fire('Success!', 'Attendance recorded/updated.', 'success');
                loadAttendanceSheet();
            } else {
                Swal.fire('Response', res, 'info');
            }
        });
    });

    $(document).on('change', '#selectAll', function () {
        $('.att-check').prop('checked', this.checked);
    });

    // --- 4. EDIT ATTENDANCE ROW LOGIC ---
    $(document).on('click', '.edit-att-btn', function () {
        let row = $(this).closest('tr');
        let statusCell = row.find('.status-cell');
        let currentStatus = row.find('.status-text').text().trim();

        // 1. Checkbox wapis show/check karein taake submit mein count ho
        row.find('.att-check').removeClass('d-none').prop('checked', true);
        row.find('.status-icon').addClass('d-none'); // Success icon hide karein

        // 2. Status badge ki jagah dropdown dikhayen
        let dropdownHtml = `
            <select class="form-select form-select-sm row-status">
                <option value="Present" ${currentStatus == 'Present' ? 'selected' : ''}>Present</option>
                <option value="Absent" ${currentStatus == 'Absent' ? 'selected' : ''}>Absent</option>
                <option value="Maintenance" ${currentStatus == 'Maintenance' ? 'selected' : ''}>Maintenance</option>
            </select>
        `;
        statusCell.html(dropdownHtml);

        // 3. Edit button ko temporary hide kar dein
        $(this).fadeOut(200);
    });
});

/**
 * SPA Content Loader
 */
function loadContent(fileName, e = null) {
    if (e) e.preventDefault();
    if (!fileName || fileName === "#" || fileName === "") return;

    const newUrl = window.location.pathname + "?p=" + fileName;
    window.history.pushState({ path: fileName }, '', newUrl);
    sessionStorage.setItem('last_active_page', fileName);

    const mainContent = document.getElementById('main-content');
    fetch(fileName)
        .then(response => response.text())
        .then(html => {
            $(".dynamic-script").remove();
            mainContent.innerHTML = html;

            if (document.getElementById('attendanceSheet')) {
                loadAttendanceSheet();
            }
            if (document.getElementById('reportData')) {
                loadMonthlyReport();
            }

            const scriptTag = mainContent.querySelector('[data-page-script]');
            if (scriptTag) {
                const scriptPath = scriptTag.getAttribute('data-page-script');
                const newScript = document.createElement('script');
                newScript.src = scriptPath + "?v=" + Math.random();
                newScript.className = "dynamic-script";
                document.body.appendChild(newScript);
            }
        });
}

/**
 * Admin Attendance Sheet Loader
 */
function loadAttendanceSheet() {
    let sheet = $('#attendanceSheet');
    if (sheet.length === 0) return;

    let formData = {
        action: 'load_attendance_sheet',
        is_admin: 1,
        date: $('#att_date').val() || new Date().toISOString().split('T')[0],
        district_id: $('#f_dist').val() || '',
        tehsil_id: $('#f_teh').val() || '',
        vehicle_id: $('#f_reg').val() || '',
        fuel_type: $('#f_fuel').val() || '',
        v_type_id: $('#f_vtype').val() || '',
        company_id: $('#f_comp').val() || ''
    };

    $.post('backend/attendance/attendance-process.php', formData, function (res) {
        sheet.html(res);
    }).fail(function () {
        sheet.html('<tr><td colspan="10" class="text-center text-danger">Connection Error</td></tr>');
    });
}

/**
 * Monthly/Date-Range Report Loader (Report Page)
 */
function loadMonthlyReport() {
    let start = $('#start_date').val();
    let end = $('#end_date').val();
    let dist = $('#r_dist').val();
    let teh = $('#r_tehsil').val();
    let fuel = $('#r_fuel').val();

    if (!start || !end) return;

    if ($('#reportData').length) {
        $('#reportData').html('<tr><td colspan="50" class="py-5 text-center text-primary"><i class="ri-loader-4-line ri-spin"></i> Generating Report...</td></tr>');
    }

    $.ajax({
        url: 'backend/attendance/attendance-process.php',
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'generate_monthly_calendar_report',
            start_date: start,
            end_date: end,
            district_id: dist,
            tehsil_id: teh,
            fuel_type: fuel
        },
        success: function (data) {
            if ($('#calendarHeader').length) $('#calendarHeader').html(data.header);
            if ($('#reportData').length) $('#reportData').html(data.body);

            if ($('#monthHeader').length) {
                $('#monthHeader').html("Period: " + start + " to " + end);
            }
        },
        error: function (xhr) {
            $('#reportData').html('<tr><td colspan="50" class="text-danger text-center">Error: ' + xhr.status + '</td></tr>');
        }
    });
}

/**
 * Delete Row Function
 */
function deleteRowAttendance(vid, month) {
    Swal.fire({
        title: 'Delete Records?',
        text: "Remove all attendance for this vehicle in " + month + "?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('backend/attendance/attendance-process.php', {
                action: 'delete_monthly_row',
                vehicle_id: vid,
                month: month
            }, function () {
                Swal.fire('Deleted!', '', 'success');
                loadMonthlyReport();
            });
        }
    });
}

/**
 * Resets
 */
function resetAttendanceFilters() {
    $('#att_date').val(new Date().toISOString().split('T')[0]);
    $('#f_dist, #f_reg, #f_fuel, #f_comp').val('');
    $('#f_teh').html('<option value="">-- All Tehsils --</option>');
    loadAttendanceSheet();
}

/**
 * Reset Report Filters and Reload Monthly View
 */
function resetReport() {
    // 1. Aaj ki date se month ki pehli aur aakhri date nikalna
    let now = new Date();
    let firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
    let lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);

    // 2. Format: YYYY-MM-DD
    let startDateStr = firstDay.toISOString().split('T')[0];
    let endDateStr = lastDay.toISOString().split('T')[0];

    // 3. Inputs ki values wapis set karein
    $('#start_date').val(startDateStr);
    $('#end_date').val(endDateStr);

    // 4. Dropdowns reset karein
    $('#r_dist, #r_fuel, #r_reg').val('');
    $('#r_tehsil').html('<option value="">-- All Tehsils --</option>');

    // 5. Wapis report load karein (Jo ab puray mahiny ki hogi)
    console.log("Resetting to Monthly View:", startDateStr, "to", endDateStr);
    loadMonthlyReport();
}
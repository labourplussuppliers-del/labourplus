$(document).ready(function () {
    console.log("Manager Payment System Initialized");

    // Sabhi requests ke liye ek hi path use karein
    const processPath = 'backend/payments/manager-process.php';

    // 1. DATA FETCH FUNCTION (Table refresh karne ke liye)
    function fetchManagerPayments() {
        let search = $('#mgr_search').val();
        let method = $('#mgr_filterMethod').val();

        $.ajax({
            url: processPath,
            type: 'POST',
            data: {
                action: 'fetch_payments',
                search: search,
                method: method
            },
            success: function (response) {
                $('#managerPaymentTableBody').html(response);
            },
            error: function () {
                console.log("Error fetching payments.");
            }
        });
    }

    // Page load par list load karein
    if ($('#managerPaymentTableBody').length > 0) {
        fetchManagerPayments();
    }

    // 2. SEARCH & FILTER TRIGGERS
    $(document).on('keyup', '#mgr_search', function () {
        fetchManagerPayments();
    });

    $(document).on('change', '#mgr_filterMethod', function () {
        fetchManagerPayments();
    });

    // 3. DISTRICT CHANGE -> TEHSIL LOAD
    $(document).on('change', '#salary_district', function () {
        let dist_id = $(this).val();
        if (dist_id) {
            $.post(processPath, {
                action: 'fetch_tehsils',
                district_id: dist_id
            }, function (data) {
                $('#salary_tehsil').html(data);
                $('#staff_name_list').html('<option value="">-- Select Tehsil First --</option>');
            });
        }
    });

    // 4. TEHSIL CHANGE -> MANAGERS LOAD (Role Based)
    $(document).on('change', '#salary_tehsil', function () {
        let teh_id = $(this).val();
        if (teh_id) {
            $.post(processPath, {
                action: 'fetch_managers',
                tehsil_id: teh_id
            }, function (data) {
                $('#staff_name_list').html(data);
            });
        }
    });

    // 5. FORM SUBMISSION (Save & Update)
    $(document).on('submit', '#managerPaymentForm', function (e) {
        e.preventDefault();

        let formData = new FormData(this);
        formData.append('action', 'save_manager_payment');

        let btn = $(this).find('button[type="submit"]');
        let originalBtnHtml = btn.html();

        btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Saving...');

        $.ajax({
            url: processPath,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (response) {
                if (response.trim() === "success") {
                    Swal.fire({
                        title: 'Success!',
                        text: 'Payment record has been saved.',
                        icon: 'success',
                        confirmButtonColor: '#6366f1'
                    }).then(() => {
                        loadContent('components/payments/manager-list.php');
                    });
                } else {
                    Swal.fire('Failed!', 'Server Error: ' + response, 'error');
                    btn.prop('disabled', false).html(originalBtnHtml);
                }
            },
            error: function () {
                Swal.fire('Error!', 'Could not connect to the server.', 'error');
                btn.prop('disabled', false).html(originalBtnHtml);
            }
        });
    });
});

// 6. DELETE PAYMENT FUNCTION (Global scope mein rakha hai)
function deleteManagerPayment(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6366f1',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: 'backend/payments/manager-process.php',
                type: 'POST',
                data: {
                    action: 'delete_manager_payment',
                    payment_id: id
                },
                success: function (response) {
                    if (response.trim() === "success") {
                        Swal.fire('Deleted!', 'Record removed.', 'success').then(() => {
                            loadContent('components/payments/manager-list.php');
                        });
                    } else {
                        Swal.fire('Error!', response, 'error');
                    }
                }
            });
        }
    });
}
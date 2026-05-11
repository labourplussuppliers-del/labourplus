$(document).ready(function () {
    // 1. SweetAlert Toast Configuration
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });

    // 2. DEPENDENT DROPDOWNS (Real-time Change Logic)

    // District change hone par Tehsil load karein
    $(document).on('change', '#district_id', function () {
        let districtId = $(this).val();
        let tehsilDropdown = $('#tehsil_id');

        if (districtId) {
            tehsilDropdown.html('<option value="">-- Loading... --</option>');
            $.post('backend/machinery/machinery-process.php', { action: 'fetch_tehsils', district_id: districtId }, function (data) {
                tehsilDropdown.html(data);
            });
        } else {
            tehsilDropdown.html('<option value="">Select District First</option>');
        }
    });

    // Type change hone par Category load karein
    $(document).on('change', '#type_id', function () {
        let typeId = $(this).val();
        let catDropdown = $('#expense_category');

        if (typeId) {
            catDropdown.html('<option value="">-- Loading... --</option>');
            $.post('backend/machinery/machinery-process.php', { action: 'fetch_categories', type_id: typeId }, function (data) {
                catDropdown.html(data);
                $('#sub_category').html('<option value="">Select Category First</option>'); // Reset sub-cat
            });
        }
    });

    // Category change hone par Sub-Category load karein
    $(document).on('change', '#expense_category', function () {
        let catId = $(this).val();
        let subDropdown = $('#sub_category');

        if (catId) {
            subDropdown.html('<option value="">-- Loading... --</option>');
            $.post('backend/machinery/machinery-process.php', { action: 'fetch_subcategories', category_id: catId }, function (data) {
                subDropdown.html(data);
            });
        } else {
            subDropdown.html('<option value="">Select Category First</option>');
        }
    });

    // 3. FORM SUBMISSION (Vehicle Style)
    $(document).on('submit', '#machineryForm', function (e) {
        e.preventDefault();
        let btn = $('#submitBtn');
        let originalHtml = btn.html();

        btn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Saving...');

        let formData = new FormData(this);

        $.ajax({
            url: 'backend/machinery/machinery-process.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            cache: false,
            success: function (response) {
                let res = response.trim();
                if (res.includes('success') || res.includes('updated')) {
                    Toast.fire({ icon: 'success', title: 'Machinery Added Successfully!' });

                    // Sab se important: Form reset aur list load karein
                    $('#machineryForm')[0].reset();
                    loadContent('components/machinery/machinery-list.php');
                } else {
                    Toast.fire({ icon: 'error', title: 'Error: ' + res });
                    btn.prop('disabled', false).html(originalHtml);
                }
            },
            error: function () {
                btn.prop('disabled', false).html(originalHtml);
                Toast.fire({ icon: 'error', title: 'Connection Failed!' });
            }
        });
    });
});
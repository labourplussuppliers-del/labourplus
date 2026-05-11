$(document).ready(function() {

    // ==========================================
    // 1. FILTERS & SEARCH LOGIC (Vehicle Type)
    // ==========================================
    $(document).on('keyup change', '#vt_search, #vt_fuelFilter, #vt_statusFilter', function() {
        let searchText = $('#vt_search').val().toLowerCase().trim();
        let fuelFilter = $('#vt_fuelFilter').val().toLowerCase().trim();
        let statusFilter = $('#vt_statusFilter').val().toLowerCase().trim();

        $('#vehicleTypeTable tr').not('#no-results-row').each(function() {
            let row = $(this);
            let typeName = row.find('td:nth-child(2)').text().toLowerCase();
            let fuelType = row.find('td:nth-child(3)').text().toLowerCase().trim();
            let status   = row.find('td:nth-child(4)').text().toLowerCase().trim();

            let matchSearch = (searchText === "") || (typeName.indexOf(searchText) > -1);
            let matchFuel   = (fuelFilter === "") || (fuelType === fuelFilter);
            let matchStatus = (statusFilter === "") || (status === statusFilter);

            if (matchSearch && matchFuel && matchStatus) {
                row.show();
            } else {
                row.hide();
            }
        });

        $('#no-results-row').remove();
        if ($('#vehicleTypeTable tr:visible').length === 0) {
            $('#vehicleTypeTable').append('<tr id="no-results-row"><td colspan="5" class="text-center py-4 text-muted">No matching records found.</td></tr>');
        }
    });

    // ==========================================
    // 2. VEHICLE TYPE FORM SUBMISSION
    // ==========================================
    $(document).on('submit', '#vTypeForm', function(e) {
        e.preventDefault();
        let btn = $('#saveBtn');
        let btnText = $('#btnText');
        btn.prop('disabled', true).css('opacity', '0.7');
        btnText.text('Saving...');

        $.ajax({
            url: 'backend/vehicle_type/vehicle-type-process.php',
            type: 'POST',
            data: $(this).serialize() + '&action=save_vtype',
            success: function(res) {
                let response = res.trim();
                if(response === 'success' || response === 'updated') {
                    alert('Success: Data saved successfully!');
                    loadContent('components/vehicle_type/vehicle-type.php');
                } else {
                    alert('Server Error: ' + response);
                    btn.prop('disabled', false).css('opacity', '1');
                    btnText.text('Save Vehicle Type');
                }
            }
        });
    });

    // ==========================================
    // 3. VEHICLE FORM (MAIN) & DEPENDENCIES
    // ==========================================
    $(document).on('change', '#v_dist', function() {
        let district_id = $(this).val();
        if(district_id) {
            $.post('backend/vehicle/vehicle-process.php', { action: 'get_tehsils', district_id: district_id }, function(html) {
                $('#v_teh').html(html);
                $('#v_comp').html('<option value="">Select Company</option>');
            });
        }
    });

    $(document).on('change', '#v_teh', function() {
        let tehsil_id = $(this).val();
        if(tehsil_id) {
            $.post('backend/vehicle/vehicle-process.php', { action: 'get_companies', tehsil_id: tehsil_id }, function(html) {
                $('#v_comp').html(html);
            });
        }
    });

    $(document).on('change', '#rent_cat', function() {
        if($(this).val() !== 'Non-Rental') {
            $('#rental_fields').slideDown().css('display', 'flex');
        } else {
            $('#rental_fields').slideUp();
            $('input[name="company_rent"], input[name="lp_rent"]').val(0);
        }
    });

    $(document).on('submit', '#vehicleForm', function(e) {
        e.preventDefault();
        let formData = $(this).serialize() + '&action=save_vehicle';
        $.ajax({
            url: 'backend/vehicle/vehicle-process.php',
            type: 'POST',
            data: formData,
            success: function(res) {
                if(res.trim() == 'success' || res.trim() == 'updated') {
                    $('#vehicleModal').modal('hide');
                    alert('Data saved successfully!');
                    loadContent('components/vehicle/vehicle.php');
                } else {
                    alert('Error: ' + res);
                }
            }
        });
    });

}); // End of Ready

// ==========================================
// 4. GLOBAL FUNCTIONS (Window Scope)
// ==========================================

window.deleteVType = function(id) {
    if(confirm('Are you sure you want to delete this vehicle type?')) {
        $.post('backend/vehicle_type/vehicle-type-process.php', { action: 'delete_vtype', v_type_id: id }, function(res) {
            if(res.trim() === 'deleted') {
                loadContent('components/vehicle_type/vehicle-type.php');
            } else {
                alert('Error deleting: ' + res);
            }
        });
    }
};

window.deleteVehicle = function(id) {
    if(confirm('Remove this vehicle?')) {
        $.post('backend/vehicle/vehicle-process.php', {action:'delete_vehicle', vehicle_id:id}, function(res) {
            if(res.trim()=='deleted') loadContent('components/vehicle/vehicle.php');
        });
    }
};

window.openVehicleModal = function(id = '') {
    $('#modalBody').load('components/vehicle/add-vehicle.php?id=' + id, function() {
        $('#vehicleModal').modal('show');
    });
};

// 5. IMPORT FUNCTIONS
window.importVehicles = function() {
    let fileInput = $('#importFile')[0].files[0];
    if (!fileInput) {
        alert("Please select a CSV file first.");
        return;
    }

    let formData = new FormData();
    formData.append('csv_file', fileInput);
    formData.append('action', 'import_vehicles_csv');

    $('#importStatus').html('<span class="text-primary fw-bold">Importing... Please wait.</span>');

    $.ajax({
        url: 'backend/vehicle/vehicle-process.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(res) {
            if (res.trim() === 'success') {
                alert('Bulk Data Imported Successfully!');
                loadContent('components/vehicle/vehicle.php');
            } else {
                alert('Error: ' + res);
                $('#importStatus').html('<span class="text-danger">' + res + '</span>');
            }
        }
    });
};

window.runBulkImport = function() {
    let fileInput = document.getElementById('importFile').files[0];
    if (!fileInput) {
        alert("Pehle CSV file select karein.");
        return;
    }

    let formData = new FormData();
    formData.append('csv_file', fileInput);
    formData.append('action', 'import_vehicles_csv');

    document.getElementById('importStatus').innerHTML = '<span class="text-primary fw-bold">Importing data... Please wait.</span>';

    fetch('backend/vehicle/vehicle-process.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(res => {
        console.log("Server Response:", res);
        if (res.trim() === 'success') {
            alert('Zabardast! Bulk Data Import Ho Gaya.');
            loadContent('components/vehicle/vehicle.php');
        } else {
            alert('Error: ' + res);
            document.getElementById('importStatus').innerHTML = '<span class="text-danger">' + res + '</span>';
        }
    })
    .catch(err => {
        alert('Server connection error!');
        console.error(err);
    });
};
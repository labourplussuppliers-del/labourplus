<?php
include_once('../../auth-check.php');
/** @var mysqli $conn */
/** @var string $manager_name */
/** @var array $loc_data */
/** @var array $manager_data */

// 1. Logic Update: Using the same path as Navbar for consistency
$m_img = $_SESSION['manager_img'] ?? '';
if (!empty($m_img)) {
    // Navbar wala path rasta use kiya hai
    $display_img = "../admin/assets/images/manager/" . $m_img;
} else {
    $display_img = "https://api.dicebear.com/8.x/notionists/svg?seed=" . urlencode($manager_name);
}
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-8">
            <div class="card border-0 shadow-lg overflow-hidden position-relative" style="border-radius: 30px;" id="settingsCard">

                <button type="button" id="enableEdit" class="btn btn-light shadow-sm position-absolute" style="top: 20px; right: 20px; z-index: 10; border-radius: 12px;">
                    <i class="ri-pencil-line me-1"></i> <span id="btnText">Edit Profile</span>
                </button>

                <div class="bg-primary p-5 text-center" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;">
                    <div class="position-relative d-inline-block">
                        <div class="profile-img-wrapper position-relative" id="profileImgClick" style="cursor: default;">
                            <img src="<?php echo $display_img; ?>" 
                                 id="profileDisplay" 
                                 class="rounded-circle shadow-lg border border-4 border-white" 
                                 style="width: 130px; height: 130px; object-fit: cover; transition: all 0.3s ease;">
                            
                            <div id="imgOverlay" class="position-absolute top-50 start-50 translate-middle text-white d-none">
                                <i class="ri-camera-switch-line fs-1"></i>
                            </div>
                        </div>
                    </div>
                    <h4 class="text-white fw-bold mt-3 mb-1"><?php echo $manager_name; ?></h4>
                    <p class="text-white-50 small mb-0">Manager Account Control</p>
                </div>

                <div class="card-body p-4 p-md-5 bg-white">
                    <form id="settingsForm" enctype="multipart/form-data">
                        <input type="file" id="profile_upload" name="profile_pic" class="d-none" accept="image/*">
                        <input type="hidden" name="action" value="update_manager_profile">

                        <div class="row">
                            <div class="col-12 mb-4">
                                <h6 class="text-uppercase ls-1 fw-bold text-primary small"><i class="ri-user-settings-line me-2"></i> Personal Information</h6>
                                <hr class="opacity-10">
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label small fw-bold text-muted">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0" id="nameIcon"><i class="ri-user-line"></i></span>
                                    <input type="text" name="staff_name" id="staff_name" class="form-control bg-light border-0" value="<?php echo $manager_name; ?>" readonly disabled required>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label small fw-bold text-muted">CNIC Number</label>
                                <input type="text" class="form-control bg-light border-0" value="<?php echo $manager_data['staff_cnic'] ?? 'N/A'; ?>" readonly disabled>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label small fw-bold text-muted">Contact Number</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0" id="phoneIcon"><i class="ri-phone-line"></i></span>
                                    <input type="text" name="staff_phone" id="contact_no" class="form-control bg-light border-0" value="<?php echo $manager_data['staff_phone'] ?? 'N/A'; ?>" readonly disabled required>
                                </div>
                            </div>

                            <div class="col-md-6 mb-4">
                                <label class="form-label small fw-bold text-muted">Region</label>
                                <input type="text" class="form-control bg-light border-0" value="<?php echo ($loc_data['district_name'] ?? 'N/A') . ' / ' . ($loc_data['tehsil_name'] ?? 'N/A'); ?>" readonly disabled>
                            </div>

                            <div id="passwordSection" style="display: none;" class="col-12 mt-2">
                                <div class="p-4 rounded-4" style="background-color: #f8f9ff; border: 1px dashed #cbd5e0;">
                                    <h6 class="text-uppercase fw-bold text-dark small mb-3"><i class="ri-lock-password-line me-2 text-primary"></i> Change Password (Optional)</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <input type="password" name="new_password" id="new_password" class="form-control" placeholder="New Password">
                                        </div>
                                        <div class="col-md-6">
                                            <input type="password" id="confirm_password" class="form-control" placeholder="Confirm Password">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="saveAction" class="mt-4" style="display: none;">
                            <div class="d-grid gap-2">
                                <button type="submit" id="submitBtn" class="btn btn-primary btn-lg rounded-pill shadow-lg py-3 fw-bold">
                                    <i class="ri-save-3-line me-2"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-link btn-sm text-muted" onclick="location.reload()">Discard Changes</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 1. Edit Mode Toggle Logic
$(document).off('click', '#enableEdit').on('click', '#enableEdit', function() {
    let isEditing = $(this).hasClass('btn-danger');
    if (!isEditing) {
        $(this).removeClass('btn-light').addClass('btn-danger').html('<i class="ri-close-line"></i> Cancel');
        $('#staff_name, #contact_no').removeAttr('readonly').removeAttr('disabled').removeClass('bg-light').addClass('bg-white border-primary shadow-sm');
        $('#nameIcon, #phoneIcon').removeClass('bg-light').addClass('bg-primary text-white');
        $('#passwordSection, #saveAction').fadeIn(400);
        $('#imgOverlay').removeClass('d-none');
        $('#profileDisplay').css({'cursor': 'pointer', 'filter': 'brightness(0.6)'});
        $('#profileImgClick').css('cursor', 'pointer');
    } else {
        location.reload();
    }
});

// 2. Image Selection & Preview
$(document).on('click', '#profileImgClick', function() {
    if ($('#enableEdit').hasClass('btn-danger')) { $('#profile_upload').click(); }
});

$('#profile_upload').on('change', function() {
    if (this.files && this.files[0]) {
        let reader = new FileReader();
        reader.onload = function(e) { $('#profileDisplay').attr('src', e.target.result); }
        reader.readAsDataURL(this.files[0]);
    }
});

// 3. Form Submission
$(document).off('submit', '#settingsForm').on('submit', '#settingsForm', function(e) {
    e.preventDefault();
    let pass = $('#new_password').val().trim();
    let confirm = $('#confirm_password').val().trim();

    if (pass !== "" && pass !== confirm) {
        Swal.fire('Error', 'Passwords do not match!', 'error');
        return false;
    }

    let formData = new FormData(this);
    $('#submitBtn').prop('disabled', true).html('<i class="ri-loader-4-line ri-spin"></i> Saving...');

    $.ajax({
        url: 'backend/manager-profile-process.php?v=' + Math.random(),
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        success: function(res) {
            let response = res.trim();
            if (response === 'success_logout') {
                Swal.fire('Success', 'Security updated! Logging out...', 'success')
                .then(() => { window.location.href = '../auth/logout.php'; });
            } else if (response === 'success_reload') {
                Swal.fire('Success', 'Profile updated!', 'success')
                .then(() => { location.reload(); });
            } else {
                Swal.fire('Error', response, 'error');
                $('#submitBtn').prop('disabled', false).html('<i class="ri-save-3-line me-2"></i> Save Changes');
            }
        }
    });
});
</script>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard | Expense Management</title>

    <!-- CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<style>
    .section-title {
        border-bottom: 2px solid #f1f4f8;
        padding-bottom: 12px;
        margin-bottom: 25px;
        color: #2d3748;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .section-title i {
        margin-right: 10px;
        color: #4a90e2;
    }

    .form-control,
    .form-select {
        border-radius: 12px;
        padding: 12px 15px;
        border: 1px solid #e2e8f0;
        background-color: #fdfdfd;
        transition: all 0.3s ease;
    }

    .form-control:focus,
    .form-select:focus {
        box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.15);
        border-color: #4299e1;
        outline: none;
    }

    .location-badge {
        background: #ebf4ff;
        color: #2b6cb0;
        padding: 10px 15px;
        border-radius: 12px;
        display: inline-block;
        font-weight: 600;
    }

    .btn-primary {
        border-radius: 12px;
        padding: 8px 22px;
        font-weight: 600;
        background: #3182ce;
        border: none;
        transition: transform 0.2s;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        background: #2b6cb0;
    }

    /* 1. Default Arrow ko hatane ke liye */
    .custom-dropdown-toggle::after {
        display: none !important;
    }

    /* 2. Apna Custom Modern Arrow lagane ke liye */
    .custom-dropdown-toggle::before {
        content: '\ea4e';
        /* Remix Icon ka arrow-down-s-line code */
        font-family: 'remixicon';
        order: 3;
        /* Name ke baad show karne ke liye */
        margin-left: 2px;
        /* padding-bottom: -5px; */
        font-size: 18px;
        color: #94a3b8;
        display: inline-block;
        margin-top: 8px;
        transition: transform 0.3s ease;
    }

    /* 3. Dropdown khulne par arrow rotate hoga */
    .dropdown .show.custom-dropdown-toggle::before {
        transform: rotate(180deg);
    }

    /* 4. Dropdown Menu ki thori mazeed styling */
    .dropdown-menu {
        min-width: 180px;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<body>
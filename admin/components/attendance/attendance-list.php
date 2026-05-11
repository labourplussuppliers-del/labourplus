<?php
if (!isset($conn)) {
    if (file_exists('backend/config.php')) {
        include('backend/config.php');
    } else {
        include('../../backend/config.php');
    }
}
?>

<style>
    /* Scrollbar ki overall width/height */
    ::-webkit-scrollbar {
        height: 8px;
        /* Horizontal scrollbar ki motai (height) km kr di */
        width: 8px;
        /* Vertical scrollbar ke liye */
    }

    /* Scrollbar ka track (background) */
    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    /* Scrollbar ka handle (jo chalta hai) */
    ::-webkit-scrollbar-thumb {
        background: #6366f1;
        border-radius: 10px;
    }

    /* Handle hover krny pr rang tabdeel */
    ::-webkit-scrollbar-thumb:hover {
        background: #4f46e5;
    }

    @media print {

        /* 1. Container ki padding aur margins zero karein */
        .table-responsive,
        div[class*="table-responsive"] {
            overflow: visible !important;
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            height: auto !important;
        }

        /* 2. Table ke end par jo empty space bachti hai usay block karein */
        table {
            margin-bottom: 0 !important;
            border-spacing: 0 !important;
            width: 100% !important;
        }

        /* 3. Scrollbar gutter ko forcefully remove karein */
        * {
            scrollbar-width: none !important;
            /* Firefox ke liye */
            -ms-overflow-style: none !important;
            /* IE ke liye */
        }

        /* 4. Sab se important: Webkit browsers mein scrollbar ki space zero karein */
        ::-webkit-scrollbar {
            width: 0px !important;
            height: 0px !important;
            display: none !important;
        }

        /* 5. Agar neechay koi footer ya extra whitespace hai to usay hide karein */
        .no-print,
        footer,
        .card-footer {
            display: none !important;
            height: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        table,
        table th,
        table td {
            border: 1px solid #dee2e6 !important;
            /* Barik border aur halka rang */
            border-collapse: collapse !important;
        }

        /* Outer border jo box jaisa lagta hai usay set karein */
        .table-bordered {
            border: 1px solid #dee2e6 !important;
        }

        /* Header ke borders ko set karein */
        table thead th {
            border-bottom-width: 1px !important;
            border-top-width: 1px !important;
        }

        /* Agar abhi b dark lag raha ho to ye property use karein */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        table th.day-col,
        table td:nth-child(n+6) {
            /* 6th column se aage saari dates hain */
            min-width: 22px !important;
            /* Width ko itna rakhein ke 'P' ya 'A' fit aa jaye */
            padding: 1px 0 !important;
            /* Side ki padding zero kar di */
            font-size: 8px !important;
            /* Text size chota rakha taake tng na ho */
            text-align: center !important;
        }

        /* 2. Reg No aur Type wale columns ko thoda narrow karein taake dates ko jagah mile */
        .reg-col {
            width: 80px !important;
        }

        .type-col {
            width: 90px !important;
        }

        /* 3. Table ko force karein ke wo page ki puri width use kare */
        table {
            width: 100% !important;
            table-layout: fixed !important;
            /* Fixed layout se columns barabar rehte hain */
        }

        /* 4. Text hide hone se bachane ke liye overflow control */
        table td,
        table th {
            overflow: visible !important;
            text-overflow: clip !important;
            white-space: nowrap !important;
        }
    }
</style>

<div id="attendance-list-wrapper" class="card border-0 shadow-sm p-4" style="border-radius: 15px;">
    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h5 class="fw-bold m-0 text-primary">
            <i class="ri-file-chart-line me-2"></i>Monthly Machinery Attendance Report
        </h5>
        <div class="d-flex gap-2">
            <button class="btn btn-primary rounded-circle shadow-lg position-fixed"
                onclick="loadContent('components/attendance/add-attendance.php')" onmouseover="this.style.transform='scale(1.1) rotate(90deg)';"
                onmouseout="this.style.transform='scale(1) rotate(0deg)';"
                style="bottom: 30px; right: 30px; width: 60px; height: 60px; z-index: 9999; border: none; transition: 0.3s; background: #6366f1;">
                <i class="ri-add-line fs-3"></i>
            </button>
            <button onclick="loadContent('components/attendance/generate-invoice.php')" 
                class="btn btn-success">
                <i class="fas fa-print"></i> Generate Monthly Invoice
            </button>
            <button onclick="window.print()" class="btn btn-success btn-sm shadow-sm" style="height: 40px;width: 100px; border-radius: 12px; border: none;">
                <i class="ri-printer-line"></i> Print
            </button>
        </div>
    </div>

    <!-- Professional Filters -->
    <div class="row g-2 mb-4 p-3 bg-light border no-print shadow-sm" style="border-radius: 12px;">
        <div class="col-md-3">
            <label class="small fw-bold">Start Date</label>
            <!-- report_month ko hata kar start_date karein -->
            <input type="date" id="start_date" class="form-control border-0" style="height: 45px; border-radius: 12px; width: 100%;" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="col-md-3">
            <label class="small fw-bold">End Date</label>
            <input type="date" id="end_date" class="form-control border-0" style="height: 45px; border-radius: 12px; width: 100%;" value="<?= date('Y-m-t') ?>">
        </div>
        <div class="col-md-3">
            <label class="small fw-bold">District</label>
            <select id="r_dist" class="form-select shadow-none" style="height: 45px; border-radius: 12px;">
                <option value="">All Destrict</option>
                <?php
                $dists = $conn->query("SELECT * FROM districts WHERE status='active' ORDER BY district_name ASC");
                while ($d = $dists->fetch_assoc()) echo "<option value='{$d['district_id']}'>{$d['district_name']}</option>";
                ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="small fw-bold">Tehseel</label>
            <select id="r_tehsil" class="form-select shadow-none" style="height: 45px; border-radius: 12px;">
                <option value=""> All Tehsils</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="small fw-bold">Fuel Type</label>
            <select id="r_fuel" class="form-select shadow-none" style="height: 45px; border-radius: 12px;">
                <option value="">All Type</option>
                <option value="Diesel">Diesel</option>
                <option value="Petrol">Petrol</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end ms-auto">
            <button onclick="resetReport()" class="btn btn-outline-danger w-75 shadow-sm">
                <i class="ri-restart-line"></i> Reset Filters
            </button>
        </div>
    </div>

    <!-- Monthly Report Print Area -->
    <div id="printArea">
        <!-- Top Info Bar (NTN & Mobile) -->
        <div class="d-none d-print-block">
            <div class="ntn-bar text-center py-1 border-bottom border-dark mb-2">
                NTN No: G045096-6 | Reg No: 3620376465971 | Mobile: 0309-6389030 , 0303-9027357
            </div>

            <div class="text-center mb-3">
                <!-- Main Title Bar -->
                <div class="main-title-box d-inline-block px-5 py-2 mb-2">
                    <h1 class="fw-bold m-0" style="letter-spacing: 2px; font-size: 28px;">LABOUR PLUS</h1>
                    <div class="small fw-bold border-top border-dark mt-1">General Order Suppliers</div>
                </div>

                <!-- Dynamic Heading -->
                <h5 class="fw-bold text-uppercase mt-2" id="locationHeader" style="text-decoration: underline;">
                    ATTENDANCE REPORT FOR RENTAL VEHICLES
                </h5>
                <p class="fw-bold small mb-1" id="dateRangeDisplay" style="font-size: 12px;"></p>
            </div>
        </div>

        <!-- Table Container -->
        <div class="report-scroll-wrapper">
            <table class="table table-bordered align-middle" id="reportTable">
                <thead class="text-center" id="calendarHeader">
                    <!-- JS se dynamic dates aur days ayenge -->
                </thead>
                <tbody id="reportData" class="align-middle" style="text-align: center !important;">
                    <tr>
                        <td colspan="40" class="py-5 text-center">Loading Records...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Professional Blue Footer Bar -->
        <div class="print-footer-bar d-none d-print-flex">
            <div class="footer-left">Address: Behind Albadar Hospital, Khanewal Road, Lodhran</div>
            <div class="footer-right">Page 1 / 1</div>
        </div>
    </div>
</div>
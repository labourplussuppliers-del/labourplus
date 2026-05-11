/**
 * Project: Labour Management System
 * Description: SPA Logic with Clean URLs, Role-Based Security & Reload Persistence
 * Updated: Dashboard-first on new start, persistence on reload, and Chart Logic included.
 */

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
                    if (bsCollapse) {
                        bsCollapse.hide();
                    }
                }
            });
        });
    });
});

/**
 * 3. Main Content Loader (SPA Logic)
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

            // --- IMMEDIATE DATA TRIGGER ---
            // Jaise hi HTML load ho, foran function call karein bina kisi spinner ke
            if (document.getElementById('attendanceSheet')) {
                loadAttendanceSheet();
            }
            if (document.getElementById('reportData')) {
                loadMonthlyReport();
            }

            // Script Handling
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
 * 4. Browser Navigation Support
 */
window.addEventListener('popstate', function (event) {
    const urlParams = new URLSearchParams(window.location.search);
    const page = urlParams.get('p');
    if (page) loadContent(page);
    else loadContent('components/dashboard/dashboard.php');
});

/**
 * 5. RELOAD PERSISTENCE & DEFAULT PAGE LOGIC
 */
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    const urlPage = urlParams.get('p');

    // Agar URL khali hai (Naya session), to seedha Dashboard.
    // Agar URL mein ?p=... hai (Reload case), to wahi page load hoga.
    let pageToLoad = urlPage || 'components/dashboard/dashboard.php';

    loadContent(pageToLoad);
});

/**
 * 6. Dashboard Chart Logic (The missing part)
 */
function initializeDashboardChart() {
    const chartCanvas = document.getElementById('fuelTrendChart');
    if (!chartCanvas) return;

    // Purana chart destroy karein taake memory leak na ho
    if (window.myFuelChart instanceof Chart) {
        window.myFuelChart.destroy();
    }

    const ctx = chartCanvas.getContext('2d');
    window.myFuelChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['10 Apr', '12 Apr', '15 Apr', '18 Apr'],
            datasets: [{
                label: 'Fuel Expense',
                data: [45000, 12000, 85000, 30000],
                backgroundColor: '#3b82f6',
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) { return 'Rs ' + value; }
                    }
                }
            }
        }
    });
}
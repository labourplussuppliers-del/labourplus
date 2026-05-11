  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  <script src="assets/js/attendance.js"></script>
  <script src="assets/js/script.js"></script>
  <script>
    // --------------- JS FOR PAGE CHANGE AND DEFAULT DASHBAORD PAGE ---------------
    function loadContent(pageUrl) {
      // 1. Browser ki memory (localStorage) mein page URL save karein
      localStorage.setItem('lastPage', pageUrl);

      // Container ko khali karke loading spinner dikhayen
      $('#dynamic-container').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');

      // AJAX call se page fetch karein
      $.ajax({
        url: pageUrl,
        method: 'GET',
        success: function(response) {
          $('#dynamic-container').html(response);
        },
        error: function() {
          $('#dynamic-container').html('<div class="alert alert-danger">Page load karne mein masla hua hai.</div>');
        }
      });
    }

    // Page Reload Handle karne wali logic
    $(document).ready(function() {
      // 2. Check karein ke kya localStorage mein koi purana page save hai?
      let lastSavedPage = localStorage.getItem('lastPage');

      if (lastSavedPage) {
        // Agar koi page save tha, to wahi load karein
        loadContent(lastSavedPage);
      } else {
        // Agar pehli baar khul raha hai, to default dashboard
        loadContent('components/m-dashboard/m_dashboard.php');
      }
    });
  </script>

  </body>

  </html>
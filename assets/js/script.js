// assets/js/script.js

$(document).ready(function() {
    // Initialize all DataTables
    if ($.fn.DataTable) {
        $('.datatable').DataTable({
            "pageLength": 25,
            "responsive": true
        });
    }

    // Auto-dismiss flash messages after 5 seconds
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow');
    }, 5000);
});

<!-- Core JS Files -->
<script src="<?php echo asset('js/core/jquery-3.7.1.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/popper.min.js'); ?>"></script>
<script src="<?php echo asset('js/core/bootstrap.min.js'); ?>"></script>

<!-- jQuery Scrollbar -->
<script src="<?php echo asset('js/plugin/jquery-scrollbar/jquery.scrollbar.min.js'); ?>"></script>

<!-- Optional Plugins (Only loaded on specific pages like Dashboard) -->
<?php if (isset($loadDashboardScripts) && $loadDashboardScripts === true): ?>
    <!-- Chart JS -->
    <script src="<?php echo asset('js/plugin/chart.js/chart.min.js'); ?>"></script>

    <!-- jQuery Sparkline -->
    <script src="<?php echo asset('js/plugin/jquery.sparkline/jquery.sparkline.min.js'); ?>"></script>

    <!-- Chart Circle -->
    <script src="<?php echo asset('js/plugin/chart-circle/circles.min.js'); ?>"></script>

    <!-- jQuery Vector Maps -->
    <script src="<?php echo asset('js/plugin/jsvectormap/jsvectormap.min.js'); ?>"></script>
    <script src="<?php echo asset('js/plugin/jsvectormap/world.js'); ?>"></script>
<?php endif; ?>

<!-- Datatables -->
<script src="<?php echo asset('js/plugin/datatables/datatables.min.js'); ?>"></script>

<!-- Bootstrap Notify -->
<script src="<?php echo asset('js/plugin/bootstrap-notify/bootstrap-notify.min.js'); ?>"></script>

<!-- SweetAlert2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/limonte-sweetalert2/11.10.1/sweetalert2.all.min.js"></script>

<!-- Admin JS -->
<script src="<?php echo asset('js/admin.min.js'); ?>"></script>

<!-- Initialize components -->
<script>
    // Define BASE_URL for JavaScript
    const BASE_URL = '<?php echo BASE_URL; ?>';

    /**
     * Global Utility: Escape HTML to prevent XSS
     * Use this wherever user-supplied data is placed into the DOM via innerHTML / jQuery .html().
     */
    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Make Swal globally available if it exists
    if (typeof Swal !== 'undefined') {
        window.Swal = Swal;
    }

    /**
     * Global Utility: Show Alert
     * Uses SweetAlert2 toast notification.
     */
    window.showAlert = function(type, message) {
        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: "top-end",
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true,
            });
            Toast.fire({ icon: type, title: message });
        } else {
            alert(message);
        }
    };

    // Global AJAX Preloader & CSRF Handling
    if (typeof jQuery !== 'undefined') {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const preloader = jQuery('#global-preloader');

        jQuery.ajaxSetup({
            beforeSend: function (xhr, settings) {
                if (!/^(GET|HEAD|OPTIONS|TRACE)$/i.test(settings.type)) {
                    xhr.setRequestHeader('X-CSRF-Token', csrfToken);
                }
            }
        });

        // Global Preloader for AJAX operations
        jQuery(document).ajaxStart(function () {
            preloader.removeClass('fade-out');
        }).ajaxStop(function () {
            setTimeout(function () {
                preloader.addClass('fade-out');
            }, 300);
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Bootstrap collapse
        var collapseElements = document.querySelectorAll('[data-bs-toggle="collapse"]');
        collapseElements.forEach(function (element) {
            new bootstrap.Collapse(element, {
                toggle: false
            });
        });

        // Initialize sparklines if elements exist
        if (typeof jQuery !== 'undefined' && jQuery.fn.sparkline) {
            $("#lineChart").sparkline([102, 109, 120, 99, 110, 105, 115], {
                type: "line",
                height: "70",
                width: "100%",
                lineWidth: "2",
                lineColor: "#177dff",
                fillColor: "rgba(23, 125, 255, 0.14)",
            });

            $("#lineChart2").sparkline([99, 125, 122, 105, 110, 124, 115], {
                type: "line",
                height: "70",
                width: "100%",
                lineWidth: "2",
                lineColor: "#f3545d",
                fillColor: "rgba(243, 84, 93, .14)",
            });

            $("#lineChart3").sparkline([105, 103, 123, 100, 95, 105, 115], {
                type: "line",
                height: "70",
                width: "100%",
                lineWidth: "2",
                lineColor: "#ffa534",
                fillColor: "rgba(255, 165, 52, .14)",
            });
        }

        /**
         * Global Table-to-Cards Transformation (Mobile Responsive)
         * Automatically adds .dt-mobile-cards to all tables and sets data-label
         */
        function initResponsiveTables() {
            if (window.innerWidth > 767) return;

            const tables = document.querySelectorAll('table:not(.no-card)');
            tables.forEach(table => {
                // Add the card-style class
                table.classList.add('dt-mobile-cards');
                
                // Get headers
                const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText.trim());
                
                // Add data-label to each td
                const rows = table.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    cells.forEach((cell, index) => {
                        if (headers[index]) {
                            cell.setAttribute('data-label', headers[index]);
                        }
                    });

                    // Premium Feature: Make card clickable if it has an primary action button
                    const actionBtn = row.querySelector('.add-modal-item, .select-modal-customer, .btn-select-item');
                    if (actionBtn && !row.dataset.clickableSet) {
                        row.style.cursor = 'pointer';
                        row.addEventListener('click', function(e) {
                            if (!e.target.closest('button') && !e.target.closest('a')) {
                                actionBtn.click();
                            }
                        });
                        row.dataset.clickableSet = "true";
                        
                        // Hide the original button on mobile to fulfill "remove action button" request
                        actionBtn.style.display = 'none';
                    }
                });
            });
        }

        initResponsiveTables();
        window.addEventListener('resize', initResponsiveTables);

        // Re-run for dynamic tables (DataTables redraws)
        $(document).on('draw.dt', function() {
            setTimeout(initResponsiveTables, 50);
        });
    });
</script>
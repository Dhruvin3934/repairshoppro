$(document).ready(function() {
    // Toggle sidebar on mobile
    $('#sidebarToggle').on('click', function() {
        $('.sidebar').toggleClass('active');
    });
    
    // Auto-hide toast notifications
    setTimeout(function() {
        $('.toast').fadeOut();
    }, 5000);
    
    // Confirmation dialogs for delete actions
    $('.delete-btn').on('click', function(e) {
        e.preventDefault();
        const url = $(this).attr('href');
        
        if (confirm('Are you sure you want to delete this item?')) {
            window.location.href = url;
        }
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        const form = $(this);
        const requiredFields = form.find('[required]');
        let isValid = true;
        
        requiredFields.each(function() {
            const field = $(this);
            if (!field.val().trim()) {
                field.addClass('is-invalid');
                isValid = false;
            } else {
                field.removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }
    });
    
    // Remove validation feedback on input
    $('.form-control, .form-select').on('input', function() {
        $(this).removeClass('is-invalid');
    });
    
    // Search functionality
    $('#searchInput').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#dataTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
    
    // Date picker initialization
    if ($('.date-picker').length) {
        $('.date-picker').datepicker({
            format: 'yyyy-mm-dd',
            autoclose: true,
            todayHighlight: true
        });
    }
    
    // WhatsApp message preview
    if ($('#whatsappPreview').length && $('#messageTemplate').length) {
        $('#messageTemplate').on('input', function() {
            const template = $(this).val();
            const preview = template;
            $('#whatsappPreview').text(preview);
        });
    }
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });
});
$(document).ready(function() {
    $('#dataTable').DataTable({
        ajax: {
            url: '../../Ajax/php/salary_payment.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: 'employee_name', defaultContent: '-' },
            { data: 'project_name', defaultContent: '-' },
            { 
                data: 'amount', 
                render: function(data) { 
                    return '<span class="text-danger fw-bold">Rs. ' + parseFloat(data).toFixed(2) + '</span>'; 
                } 
            },
            { data: 'payment_date' },
            { 
                data: 'payment_method',
                render: function(data) { return '<span class="badge bg-secondary">' + (data || 'cash').toUpperCase() + '</span>'; }
            }
        ]
    });
});
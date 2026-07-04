<?php
$pages = [
    'Income' => [
        'title' => 'Incomes',
        'desc' => 'Manage all project incomes',
        'icon' => 'fas fa-hand-holding-usd',
        'ajax' => 'income.js',
        'table_headers' => '<th>Project</th><th>Amount (Rs)</th><th>Date</th><th>Method</th><th>Reference</th>'
    ],
    'Expense' => [
        'title' => 'Expenses',
        'desc' => 'Manage all project expenses',
        'icon' => 'fas fa-money-bill-wave',
        'ajax' => 'expense.js',
        'table_headers' => '<th>Project</th><th>Category</th><th>Amount (Rs)</th><th>Date</th><th>Reference</th>'
    ],
    'Salary' => [
        'title' => 'Salaries',
        'desc' => 'Manage all salary payments',
        'icon' => 'fas fa-money-check-alt',
        'ajax' => 'salary.js',
        'table_headers' => '<th>Employee</th><th>Project</th><th>Amount (Rs)</th><th>Date</th><th>Method</th>'
    ]
];

foreach ($pages as $folder => $info) {
    if (!is_dir("C:/xampp/htdocs/construction/views/$folder")) {
        mkdir("C:/xampp/htdocs/construction/views/$folder", 0777, true);
    }
    
    $indexCode = <<<PHP
<?php
session_start();
require_once '../../classes/Includes.php';
requirePagePermission('View');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$info['title']} - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #059669;
            --primary-hover: #047857;
            --secondary-color: #64748b;
            --success-color: #059669;
            --warning-color: #d97706;
            --danger-color: #dc2626;
            --info-color: #0891b2;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem; } }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .page-header-content { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .page-header .title-section h1 { font-size: 1.5rem; font-weight: 700; margin: 0; }
        .page-header .title-section p { font-size: 0.9rem; opacity: 0.9; margin: 0.25rem 0 0; }
        .data-card { background: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; }
        .data-card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); background-color: #fff; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 1rem; font-weight: 600; color: var(--text-dark); }
        .table { margin-bottom: 0; font-size: 0.875rem; }
        .table thead th { background-color: var(--bg-light); border-bottom: 2px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 1rem; white-space: nowrap; }
        .table tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color); color: var(--text-dark); }
        .table tbody tr:hover { background-color: var(--bg-light); }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid p-0">
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="{$info['icon']} me-2"></i>{$info['title']}</h1>
                                <p class="text-white-50 mb-0 mt-1">{$info['desc']}</p>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-body p-3">
                                    <div class="table-responsive">
                                        <table id="dataTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    {$info['table_headers']}
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php include '../../includes/footer.php'; ?>
        </div>
    </div>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/{$info['ajax']}'); ?>"></script>
</body>
</html>
PHP;

    file_put_contents("C:/xampp/htdocs/construction/views/$folder/index.php", $indexCode);
}

$incomeJs = <<<JS
$(document).ready(function() {
    $('#dataTable').DataTable({
        ajax: {
            url: '../../Ajax/php/income.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: 'project_name', defaultContent: '-' },
            { 
                data: 'amount', 
                render: function(data) { 
                    return '<span class="text-success fw-bold">Rs. ' + parseFloat(data).toFixed(2) + '</span>'; 
                } 
            },
            { data: 'payment_date' },
            { 
                data: 'payment_method',
                render: function(data) { return '<span class="badge bg-secondary">' + (data || 'cash').toUpperCase() + '</span>'; }
            },
            { data: 'reference_no', defaultContent: '-' }
        ]
    });
});
JS;
file_put_contents("C:/xampp/htdocs/construction/Ajax/js/income.js", $incomeJs);

$expenseJs = <<<JS
$(document).ready(function() {
    $('#dataTable').DataTable({
        ajax: {
            url: '../../Ajax/php/expense.php',
            type: 'POST',
            data: { action: 'list' }
        },
        columns: [
            { data: 'project_name', defaultContent: '-' },
            { data: 'category', render: function(data) { return '<span class="badge bg-info">' + data + '</span>'; } },
            { 
                data: 'amount', 
                render: function(data) { 
                    return '<span class="text-danger fw-bold">Rs. ' + parseFloat(data).toFixed(2) + '</span>'; 
                } 
            },
            { data: 'expense_date' },
            { data: 'reference_no', defaultContent: '-' }
        ]
    });
});
JS;
file_put_contents("C:/xampp/htdocs/construction/Ajax/js/expense.js", $expenseJs);

$salaryJs = <<<JS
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
JS;
file_put_contents("C:/xampp/htdocs/construction/Ajax/js/salary.js", $salaryJs);

echo "Pages created successfully.\n";

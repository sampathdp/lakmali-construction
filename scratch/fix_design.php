<?php
$file = 'C:/xampp/htdocs/construction/views/Project/view.php';
$content = file_get_contents($file);

// 1. Replace the entire style block
$newStyle = <<<'CSS'
    <style>
        :root {
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #0ea5e9;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2.5rem; } }
        
        .page-header { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); border-radius: 16px; box-shadow: var(--shadow-md); margin-bottom: 2rem; padding: 2.5rem; color: #fff; position: relative; overflow: hidden; }
        .page-header::after { content: ''; position: absolute; top: 0; right: 0; bottom: 0; left: 0; background: url('data:image/svg+xml;utf8,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><path d="M0 100 Q 50 50 100 100 Z" fill="rgba(255,255,255,0.03)"/></svg>') no-repeat right bottom/cover; pointer-events: none; }
        
        /* Table / Data Card styling */
        .data-card { background: #fff; border: 1px solid rgba(226, 232, 240, 0.8); border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden; transition: transform 0.2s, box-shadow 0.2s; }
        .data-card:hover { box-shadow: var(--shadow-md); }
        .data-card-header { padding: 1.5rem 1.75rem; border-bottom: 1px solid rgba(226, 232, 240, 0.8); background-color: #fff; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-dark); letter-spacing: -0.01em; display: flex; align-items: center; }
        
        /* Modern Tables */
        .table { margin-bottom: 0; font-size: 0.875rem; border-collapse: separate; border-spacing: 0; }
        .table thead th { background-color: #f8fafc; border-bottom: 1px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 1rem 1.5rem; white-space: nowrap; border-top: none; }
        .table tbody td { padding: 1.25rem 1.5rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: var(--text-dark); }
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover { background-color: #f8fafc; }
        
        /* Modals and forms */
        .modal-header { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); color: #fff; border: none; border-radius: 16px 16px 0 0; padding: 1.5rem 2rem; }
        .modal-header .btn-close { filter: brightness(0) invert(1); opacity: 0.8; }
        .modal-content { border-radius: 16px; border: none; box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1); }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); border-radius: 0 0 16px 16px; padding: 1.25rem 2rem; }
        .form-label { font-size: 0.8125rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; letter-spacing: 0.01em; }
        .form-control, .form-select { font-size: 0.9rem; border-color: #cbd5e1; border-radius: 10px; padding: 0.625rem 1rem; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        
        /* Buttons */
        .btn { font-size: 0.875rem; font-weight: 600; padding: 0.625rem 1.25rem; border-radius: 10px; transition: all 0.2s; letter-spacing: 0.01em; }
        .btn-primary { background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.3); }
        .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white; }
        .btn-success:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3); }
        .btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; color: white; }
        .btn-danger:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.3); }
        .btn-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border: none; color: white; }
        .btn-warning:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(245, 158, 11, 0.3); }
        .btn-info { background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); border: none; color: white; }
        .btn-info:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(14, 165, 233, 0.3); }
        
        /* DataTables Customization */
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: 1.25rem 1.5rem; font-size: 0.875rem; color: var(--text-muted); }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.5rem 1rem; margin-left: 0.5rem; outline: none; }
        .dataTables_wrapper .dataTables_filter input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #4f46e5 !important; border-color: #4f46e5 !important; color: #fff !important; border-radius: 8px; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2); }
        
        /* Project View Specifics */
        .detail-card { background: #fff; border: 1px solid rgba(226, 232, 240, 0.8); border-radius: 16px; padding: 1.75rem; box-shadow: var(--shadow-sm); height: 100%; transition: box-shadow 0.2s; }
        .detail-card:hover { box-shadow: var(--shadow-md); }
        .detail-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; font-weight: 700; margin-bottom: 0.4rem; }
        .detail-value { font-size: 1.05rem; color: var(--text-dark); font-weight: 600; margin-bottom: 1rem; }
        .badge-status { font-size: 0.75rem; padding: 0.5em 1em; border-radius: 20px; font-weight: 700; letter-spacing: 0.05em; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        
        .icon-circle { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 12px; margin-right: 12px; font-size: 1.2rem; }
        .bg-primary-subtle { background-color: #e0e7ff !important; color: #4338ca !important; }
        .bg-success-subtle { background-color: #d1fae5 !important; color: #047857 !important; }
        .bg-danger-subtle { background-color: #fee2e2 !important; color: #b91c1c !important; }
        .bg-warning-subtle { background-color: #fef3c7 !important; color: #b45309 !important; }
        .bg-info-subtle { background-color: #e0f2fe !important; color: #0369a1 !important; }
        
        .stat-label { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 0.25rem; }
        .stat-value { font-size: 1.25rem; font-weight: 700; }
    </style>
CSS;

$content = preg_replace('/<style>[\s\S]*?<\/style>/', $newStyle, $content);

// 2. Remove hard borders from data-cards
$content = str_replace('class="data-card border-danger"', 'class="data-card"', $content);
$content = str_replace('class="data-card border-info"', 'class="data-card"', $content);
$content = str_replace('class="data-card border-warning"', 'class="data-card"', $content);

// 3. Remove hard border-starts from summary cards
$content = preg_replace('/class="detail-card border-0 bg-white shadow-sm border-start border-4 border-<\?php echo \$profitColor; \?>"/', 'class="detail-card border-0 bg-white shadow-sm"', $content);
$content = preg_replace('/class="detail-card border-0 bg-white shadow-sm border-start border-4 border-<\?php echo \$cashColor; \?>"/', 'class="detail-card border-0 bg-white shadow-sm"', $content);

// 4. Update Project Information Header Icon
$content = str_replace('<h5 class="fw-bold mb-4 border-bottom pb-2"><i class="fas fa-info-circle me-2 text-primary"></i>Project Information</h5>', 
                       '<h5 class="fw-bold mb-4 border-bottom pb-3 d-flex align-items-center"><div class="icon-circle bg-primary-subtle"><i class="fas fa-info-circle"></i></div>Project Information</h5>', $content);

// 5. Update Profit & Loss Header Icon
$content = str_replace('<h5 class="fw-bold mb-3"><i class="fas fa-chart-pie me-2 text-<?php echo $profitColor; ?>"></i>Profit & Loss (Accrual)</h5>', 
                       '<h5 class="fw-bold mb-4 d-flex align-items-center"><div class="icon-circle bg-<?php echo $profitColor; ?>-subtle"><i class="fas fa-chart-pie"></i></div>Profit & Loss (Accrual)</h5>', $content);

// 6. Update Cash Position Header Icon
$content = str_replace('<h5 class="fw-bold mb-3"><i class="fas fa-wallet me-2 text-<?php echo $cashColor; ?>"></i>Cash Position</h5>', 
                       '<h5 class="fw-bold mb-4 d-flex align-items-center"><div class="icon-circle bg-<?php echo $cashColor; ?>-subtle"><i class="fas fa-wallet"></i></div>Cash Position</h5>', $content);

// 7. Update Income Tracking Header Icon & Stats
$content = str_replace('<h5 class="mb-0 fw-bold"><i class="fas fa-hand-holding-usd me-2 text-success"></i>Income Tracking</h5>', 
                       '<h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-success-subtle"><i class="fas fa-hand-holding-usd"></i></div>Income Tracking</h5>', $content);

$content = str_replace('<small class="text-muted d-block" style="font-size:0.75rem;">Total Received</small>', '<span class="stat-label">Total Received</span>', $content);
$content = str_replace('<small class="text-muted d-block" style="font-size:0.75rem;">Pending Balance</small>', '<span class="stat-label">Pending Balance</span>', $content);
$content = str_replace('<small class="text-muted d-block" style="font-size:0.75rem;">Total Expenses</small>', '<span class="stat-label">Total Expenses</span>', $content);

// 8. Update Expense Tracking Header Icon
$content = str_replace('<h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar me-2 text-danger"></i>Expense Tracking</h5>', 
                       '<h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-danger-subtle"><i class="fas fa-file-invoice-dollar"></i></div>Expense Tracking</h5>', $content);

// 9. Update Material Purchases Header Icon
$content = str_replace('<h5 class="mb-0 fw-bold"><i class="fas fa-truck-loading me-2 text-info"></i>Material Purchases</h5>', 
                       '<h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-info-subtle"><i class="fas fa-truck-loading"></i></div>Material Purchases</h5>', $content);

// 10. Update Salary Payments Header Icon
$content = str_replace('<h5 class="mb-0 fw-bold"><i class="fas fa-users me-2 text-warning"></i>Salary Payments</h5>', 
                       '<h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-warning-subtle"><i class="fas fa-users"></i></div>Salary Payments</h5>', $content);

// 11. Update Buttons to use shadows and padding
$content = str_replace('class="btn btn-sm btn-primary"', 'class="btn btn-sm btn-primary px-3 shadow-sm rounded-pill"', $content);
$content = str_replace('class="btn btn-sm btn-danger"', 'class="btn btn-sm btn-danger px-3 shadow-sm rounded-pill"', $content);
$content = str_replace('class="btn btn-sm btn-info text-white"', 'class="btn btn-sm btn-info text-white px-3 shadow-sm rounded-pill"', $content);
$content = str_replace('class="btn btn-sm btn-warning text-dark"', 'class="btn btn-sm btn-warning text-dark px-3 shadow-sm rounded-pill"', $content);

// Write back
file_put_contents($file, $content);
echo "Design updated successfully.\n";
?>

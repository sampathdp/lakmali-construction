<?php
session_start();
require_once '../../classes/Includes.php';


requirePagePermission('View');

$reportSections = [
    'projects' => [
        'title' => 'Project Reports', 'icon' => 'fa-hard-hat', 'color' => '#0891b2',
        'desc' => 'Profit/loss, budget use, cost breakdown and project receipts.',
        'filters' => ['project'],
        'reports' => ['pnl' => 'Profit / loss', 'project_budget' => 'Budget utilization', 'project_cost_breakdown' => 'Cost breakdown', 'project_expense' => 'All project costs', 'project_income' => 'Project receipts'],
    ],
    'suppliers' => [
        'title' => 'Supplier Reports', 'icon' => 'fa-truck', 'color' => '#d97706',
        'desc' => 'Ledgers, outstanding invoices, purchases, payments and cheques.',
        'filters' => ['project', 'supplier'],
        'reports' => ['supplier_ledger' => 'Supplier ledger', 'supplier_outstanding' => 'Outstanding', 'purchase' => 'Purchase history', 'supplier_payments' => 'Payments', 'outgoing_cheques' => 'Outgoing cheques'],
    ],
    'employees' => [
        'title' => 'Employee Reports', 'icon' => 'fa-users', 'color' => '#7c3aed',
        'desc' => 'Attendance, labour costs, monthly payroll and advances.',
        'filters' => ['project', 'employee'],
        'reports' => ['attendance' => 'Attendance', 'labour' => 'Labour costs', 'salary' => 'Monthly payroll', 'employee_advances' => 'Advances'],
    ],
    'subcontractors' => [
        'title' => 'Subcontractor Reports', 'icon' => 'fa-people-carry', 'color' => '#db2777',
        'desc' => 'Ledgers, advances, payments, bills and outstanding balances.',
        'filters' => ['project', 'subcontractor'],
        'reports' => ['subcontractor_ledger' => 'Ledger', 'subcontractor_advances' => 'Advance history', 'subcontractor_payments' => 'Payment history', 'subcontractor_bills' => 'Bill summaries', 'subcontractor_outstanding' => 'Outstanding'],
    ],
    'financial' => [
        'title' => 'Financial Reports', 'icon' => 'fa-coins', 'color' => '#059669',
        'desc' => 'Receipts, other expenses, cheques, retention and summaries.',
        'filters' => ['project', 'date_basis'],
        'reports' => ['overall_summary' => 'Overall summary', 'monthly' => 'Monthly income & costs', 'income' => 'Realized receipts', 'expense' => 'Other expenses', 'incoming_cheques' => 'Incoming cheques', 'retention' => 'Retention'],
    ],
];

$section = $_GET['section'] ?? '';
if (!isset($reportSections[$section])) $section = '';
$current = $section ? $reportSections[$section] : null;
$activeReport = '';
if ($current) {
    $activeReport = $_GET['report'] ?? '';
    if (!isset($current['reports'][$activeReport])) $activeReport = array_key_first($current['reports']);
}
$hasFilter = fn($f) => $current && in_array($f, $current['filters'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        .badge { font-size: 0.75rem; font-weight: 500; padding: 0.4rem 0.75rem; border-radius: 6px; }
        .btn { font-size: 0.875rem; font-weight: 500; padding: 0.625rem 1.25rem; border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .btn-icon { width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: 1rem 1.5rem; font-size: 0.875rem; }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid var(--border-color); border-radius: 8px; padding: 0.5rem 0.75rem; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #0f172a !important; border-color: #0f172a !important; color: #fff !important; border-radius: 8px; }
        .modal-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #fff; border: none; border-radius: 12px 12px 0 0; }
        .modal-header .btn-close { filter: brightness(0) invert(1); }
        .modal-content { border-radius: 12px; border: none; }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); }
        .form-label { font-size: 0.8125rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; }
        .form-control, .form-select { font-size: 0.875rem; border-color: var(--border-color); border-radius: 8px; padding: 0.625rem 0.875rem; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.15); }
        .section-card { display: block; background: #fff; border: 1px solid var(--border-color); border-radius: 12px; padding: 1.5rem; height: 100%; color: var(--text-dark); text-decoration: none; transition: transform .15s, box-shadow .15s; }
        .section-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgb(0 0 0 / 0.08); color: var(--text-dark); }
        .section-card .icon { width: 48px; height: 48px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: 1.25rem; margin-bottom: 1rem; }
        .section-card h5 { font-weight: 700; font-size: 1.05rem; margin-bottom: .35rem; }
        .section-card p { color: var(--text-muted); font-size: .85rem; margin-bottom: .75rem; }
        .section-card .count { font-size: .75rem; font-weight: 600; color: var(--secondary-color); }
        .section-nav { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 1rem; }
        .section-nav a { padding: .45rem .9rem; border-radius: 8px; border: 1px solid var(--border-color); background: #fff; color: var(--text-dark); font-size: .85rem; font-weight: 500; text-decoration: none; }
        .section-nav a.active { background: #0f172a; border-color: #0f172a; color: #fff; }
        .report-tabs { border-bottom: 1px solid var(--border-color); margin-bottom: 1rem; flex-wrap: wrap; }
        .report-tabs .nav-link { color: var(--text-muted); font-size: .875rem; font-weight: 500; border: none; border-bottom: 2px solid transparent; padding: .6rem 1rem; background: none; }
        .report-tabs .nav-link.active { color: var(--text-dark); border-bottom-color: var(--primary-color); font-weight: 600; }
        .report-sheet { background: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; }
        .report-sheet-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); }
        .report-kicker { font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--primary-color); }
        .report-title { font-size: 1.25rem; font-weight: 700; color: var(--text-dark); margin: .15rem 0 .35rem; }
        .report-meta { display: flex; flex-wrap: wrap; gap: .4rem; font-size: .78rem; color: var(--text-muted); }
        .report-meta .chip { background: var(--bg-light); border: 1px solid var(--border-color); border-radius: 999px; padding: .15rem .6rem; }
        .report-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1px; background: var(--border-color); border-bottom: 1px solid var(--border-color); }
        .report-kpis:empty { display: none; }
        .report-kpis .kpi { background: #fff; padding: 1rem 1.5rem; }
        .report-kpis .kpi-label { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted); }
        .report-kpis .kpi-value { font-size: 1.15rem; font-weight: 700; color: var(--text-dark); font-variant-numeric: tabular-nums; margin-top: .2rem; }
        .report-body { padding: .5rem 0; position: relative; }
        .report-loading { padding: 2rem; text-align: center; color: var(--text-muted); }
        .report-footnote { padding: .85rem 1.5rem; font-size: .75rem; color: var(--text-muted); background: var(--bg-light); border-top: 1px solid var(--border-color); }
        #reportsTable td.num, #reportsTable th.num { text-align: right; font-variant-numeric: tabular-nums; }
        #reportsTable tfoot th { background: #f1f5f9; border-top: 2px solid #cbd5e1; font-weight: 700; padding: .85rem 1rem; font-size: .85rem; color: var(--text-dark); }
        .amt-neg { color: var(--danger-color); }
        #exportButtons .btn { padding: .5rem 1rem; }
    </style>
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>

            <div class="content">
                <div class="container-fluid p-0">
                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100 flex-wrap gap-2">
                            <div class="title-section">
                                <?php if ($current): ?>
                                    <h1><i class="fas <?php echo $current['icon']; ?> me-2"></i><?php echo htmlspecialchars($current['title']); ?></h1>
                                    <p class="text-white-50 mb-0 mt-1"><?php echo htmlspecialchars($current['desc']); ?></p>
                                <?php else: ?>
                                    <h1><i class="fas fa-chart-line me-2"></i>Reports</h1>
                                    <p class="text-white-50 mb-0 mt-1">Choose a report group.</p>
                                <?php endif; ?>
                            </div>
                            <?php if ($current): ?>
                                <a href="index.php" class="btn btn-sm btn-light"><i class="fas fa-th-large me-1"></i> All report groups</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!$current): ?>
                    <!-- Report groups -->
                    <div class="row g-3">
                        <?php foreach ($reportSections as $key => $s): ?>
                        <div class="col-sm-6 col-xl-4">
                            <a class="section-card" href="index.php?section=<?php echo $key; ?>">
                                <span class="icon" style="background: <?php echo $s['color']; ?>"><i class="fas <?php echo $s['icon']; ?>"></i></span>
                                <h5><?php echo htmlspecialchars($s['title']); ?></h5>
                                <p><?php echo htmlspecialchars($s['desc']); ?></p>
                                <span class="count"><?php echo count($s['reports']); ?> reports <i class="fas fa-arrow-right ms-1"></i></span>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <!-- Group navigation -->
                    <div class="section-nav">
                        <?php foreach ($reportSections as $key => $s): ?>
                            <a href="index.php?section=<?php echo $key; ?>" class="<?php echo $key === $section ? 'active' : ''; ?>"><i class="fas <?php echo $s['icon']; ?> me-1"></i><?php echo htmlspecialchars(str_replace(' Reports', '', $s['title'])); ?></a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Reports in this group -->
                    <ul class="nav report-tabs" id="reportTabs" data-section="<?php echo $section; ?>">
                        <?php foreach ($current['reports'] as $key => $label): ?>
                            <li class="nav-item"><button type="button" class="nav-link <?php echo $key === $activeReport ? 'active' : ''; ?>" data-report="<?php echo $key; ?>"><?php echo htmlspecialchars($label); ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                    <input type="hidden" id="report_type" value="<?php echo $activeReport; ?>">

                    <!-- Filters -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body bg-light rounded">
                            <div class="row g-3 align-items-end">
                                <?php if ($hasFilter('project')): ?>
                                <div class="col-md-3">
                                    <label class="form-label">Project</label>
                                    <select class="form-select" id="filter_project"><option value="">All Projects</option></select>
                                </div>
                                <?php endif; ?>
                                <?php if ($hasFilter('supplier')): ?>
                                <div class="col-md-3"><label class="form-label">Supplier</label><select id="filter_supplier" class="form-select"><option value="">All suppliers</option></select></div>
                                <?php endif; ?>
                                <?php if ($hasFilter('subcontractor')): ?>
                                <div class="col-md-3"><label class="form-label">Subcontractor</label><select id="filter_subcontractor" class="form-select"><option value="">All subcontractors</option></select></div>
                                <?php endif; ?>
                                <?php if ($hasFilter('employee')): ?>
                                <div class="col-md-3"><label class="form-label">Employee</label><select id="filter_employee" class="form-select"><option value="">All employees</option></select></div>
                                <?php endif; ?>
                                <?php if ($hasFilter('date_basis')): ?>
                                <div class="col-md-2"><label class="form-label">Cheque date basis</label><select id="filter_date_basis" class="form-select"><option value="received">Received date</option><option value="realized">Realized date</option></select></div>
                                <?php endif; ?>
                                <div class="col-md-2">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="filter_start_date">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="filter_end_date">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-primary w-100" id="generateReportBtn">
                                        <i class="fas fa-sync me-1"></i> Generate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="reportNotice" class="alert alert-info d-none"></div>

                    <!-- Report -->
                    <div class="report-sheet" id="reportSheet">
                        <div class="report-sheet-header">
                            <div>
                                <div class="report-kicker"><?php echo htmlspecialchars($current['title']); ?></div>
                                <h4 class="report-title" id="reportTitle"><?php echo htmlspecialchars($current['reports'][$activeReport]); ?></h4>
                                <div class="report-meta" id="reportMeta"></div>
                            </div>
                            <div class="btn-group" id="exportButtons">
                                <button type="button" class="btn btn-danger" data-export="pdf"><i class="fas fa-file-pdf me-1"></i> PDF</button>
                                <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false"><span class="visually-hidden">More exports</span></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><button class="dropdown-item" data-export="excel"><i class="fas fa-file-excel text-success me-2"></i>Excel</button></li>
                                    <li><button class="dropdown-item" data-export="csv"><i class="fas fa-file-csv text-primary me-2"></i>CSV</button></li>
                                    <li><button class="dropdown-item" data-export="print"><i class="fas fa-print text-secondary me-2"></i>Print</button></li>
                                </ul>
                            </div>
                        </div>
                        <div class="report-kpis" id="reportKpis"></div>
                        <div class="report-body">
                            <div id="reportLoading" class="report-loading d-none"><div class="spinner-border spinner-border-sm me-2"></div>Loading report…</div>
                            <div class="table-responsive">
                                <table id="reportsTable" class="table table-hover nowrap" style="width:100%">
                                    <thead></thead>
                                    <tbody></tbody>
                                    <tfoot></tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="report-footnote">Project profit uses recorded approved bills less defect deductions and recognized costs. Received payments are shown separately. Payroll and advance payments do not add project costs.</div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <?php if ($current): ?>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
    <script>window.REPORT_COMPANY = <?php echo json_encode(APP_NAME); ?>;</script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
    <script src="<?php echo ajax_asset('js/reports.js'); ?>"></script>
    <?php endif; ?>
</body>
</html>

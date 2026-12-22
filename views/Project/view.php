<?php
require_once __DIR__ . '/../../classes/Includes.php';

// Enforce permission check
requirePagePermission('View');

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('../../views/Dashboard/');
}

$project = new Project($id);
$sessionCompanyId = $_SESSION['company_id'] ?? 1;

if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId || !$project->is_active) {
    redirect('../../views/Dashboard/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Project Details</title>
    <?php include '../../includes/main-css.php'; ?>
        <style>
        :root {
            --pv-primary: #4f46e5;
            --pv-primary-soft: #eef2ff;
            --pv-ink: #0f172a;
            --pv-muted: #64748b;
            --pv-line: #e5e9f0;
            --pv-bg: #f5f7fb;
            --pv-green: #059669; --pv-green-soft: #ecfdf5;
            --pv-red: #dc2626;   --pv-red-soft: #fef2f2;
            --pv-amber: #d97706; --pv-amber-soft: #fffbeb;
            --pv-blue: #0369a1;  --pv-blue-soft: #f0f9ff;
        }
        body { background: var(--pv-bg); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: var(--pv-ink); }
        .content { margin-top: 70px; padding: 1.25rem; }
        @media (min-width: 768px) { .content { padding: 2rem 2.5rem; } }

        /* Hero */
        .pv-hero { background: #fff; border: 1px solid var(--pv-line); border-radius: 18px; padding: 1.5rem 1.75rem; margin-bottom: 1.25rem; }
        .pv-back { color: var(--pv-muted); text-decoration: none; font-size: .85rem; font-weight: 500; }
        .pv-back:hover { color: var(--pv-primary); }
        .pv-title { font-size: 1.6rem; font-weight: 800; letter-spacing: -.02em; margin: .35rem 0 .6rem; }
        .pv-meta { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; color: var(--pv-muted); font-size: .875rem; }
        .pv-meta span i { width: 16px; color: #94a3b8; margin-right: .35rem; }
        .pv-meta b { color: var(--pv-ink); font-weight: 600; }
        .pv-status { font-size: .72rem; font-weight: 700; letter-spacing: .06em; padding: .45rem .9rem; border-radius: 999px; }
        .pv-status.s-ongoing { background: #e0e7ff; color: #3730a3; }
        .pv-status.s-completed { background: #d1fae5; color: #065f46; }
        .pv-status.s-on_hold { background: #fef3c7; color: #92400e; }
        .pv-status.s-other { background: #e2e8f0; color: #334155; }
        .pv-budget { margin-top: 1.1rem; }
        .pv-budget .bar { height: 8px; background: #eef1f6; border-radius: 99px; overflow: hidden; }
        .pv-budget .bar > i { display: block; height: 100%; border-radius: 99px; background: var(--pv-primary); }
        .pv-budget .bar > i.warn { background: var(--pv-amber); }
        .pv-budget .bar > i.over { background: var(--pv-red); }
        .pv-budget .lbl { display: flex; justify-content: space-between; font-size: .8rem; color: var(--pv-muted); margin-bottom: .4rem; }

        /* KPI tiles */
        .pv-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .pv-kpi { background: #fff; border: 1px solid var(--pv-line); border-radius: 16px; padding: 1.1rem 1.25rem; }
        .pv-kpi .k-label { font-size: .75rem; font-weight: 600; color: var(--pv-muted); text-transform: uppercase; letter-spacing: .05em; display: flex; align-items: center; gap: .5rem; }
        .pv-kpi .k-label i { width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; }
        .pv-kpi .k-value { font-size: 1.4rem; font-weight: 800; letter-spacing: -.02em; margin-top: .55rem; }
        .pv-kpi .k-sub { font-size: .78rem; color: var(--pv-muted); margin-top: .15rem; }
        .ic-blue { background: var(--pv-blue-soft); color: var(--pv-blue); }
        .ic-green { background: var(--pv-green-soft); color: var(--pv-green); }
        .ic-red { background: var(--pv-red-soft); color: var(--pv-red); }
        .ic-amber { background: var(--pv-amber-soft); color: var(--pv-amber); }
        .ic-indigo { background: var(--pv-primary-soft); color: var(--pv-primary); }
        .t-green { color: var(--pv-green); } .t-red { color: var(--pv-red); } .t-amber { color: var(--pv-amber); }

        /* Tabs */
        .pv-tabs { position: sticky; top: 64px; z-index: 20; background: var(--pv-bg); padding: .4rem 0 .9rem; margin-bottom: .25rem; }
        .pv-tabs .nav { background: #fff; border: 1px solid var(--pv-line); border-radius: 14px; padding: .35rem; gap: .25rem; flex-wrap: nowrap; overflow-x: auto; }
        .pv-tabs .nav-link { border: 0; border-radius: 10px; color: var(--pv-muted); font-weight: 600; font-size: .875rem; padding: .6rem 1.05rem; white-space: nowrap; display: flex; align-items: center; gap: .5rem; }
        .pv-tabs .nav-link:hover { background: #f1f5f9; color: var(--pv-ink); }
        .pv-tabs .nav-link.active { background: var(--pv-primary); color: #fff; box-shadow: 0 4px 10px rgba(79,70,229,.25); }

        /* Panels */
        .pv-panel { background: #fff; border: 1px solid var(--pv-line); border-radius: 16px; margin-bottom: 1.25rem; overflow: hidden; }
        .pv-panel-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem 1rem; padding: 1.1rem 1.4rem; border-bottom: 1px solid var(--pv-line); }
        .pv-panel-head h5, .pv-panel-head h6 { margin: 0; font-size: 1.02rem; font-weight: 700; display: flex; align-items: center; gap: .65rem; }
        .pv-panel-head h5 .ico, .pv-panel-head h6 .ico { width: 34px; height: 34px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; }
        .pv-panel-head small { color: var(--pv-muted); font-weight: 400; }
        .pv-panel-body { padding: 1.25rem 1.4rem; }
        .pv-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .pv-inline-stat { text-align: right; padding-right: .75rem; }
        .pv-inline-stat .l { display: block; font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; color: var(--pv-muted); font-weight: 600; }
        .pv-inline-stat .v { font-weight: 800; font-size: 1.05rem; }

        /* Statement rows */
        .pv-line { display: flex; justify-content: space-between; align-items: baseline; padding: .6rem 0; border-bottom: 1px dashed var(--pv-line); font-size: .9rem; }
        .pv-line span:first-child { color: var(--pv-muted); }
        .pv-line b { font-weight: 700; }
        .pv-total { display: flex; justify-content: space-between; align-items: center; margin-top: .85rem; padding: .9rem 1.1rem; border-radius: 12px; font-weight: 700; }
        .pv-total .amt { font-size: 1.35rem; font-weight: 800; }
        .pv-total.pos { background: var(--pv-green-soft); color: #065f46; }
        .pv-total.neg { background: var(--pv-red-soft); color: #991b1b; }
        .pv-note { font-size: .78rem; color: var(--pv-muted); margin-top: .6rem; }

        /* Facts grid */
        .pv-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem 1.5rem; }
        .pv-fact .l { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #94a3b8; font-weight: 700; }
        .pv-fact .v { font-weight: 600; margin-top: .15rem; }
        .pv-fact a { text-decoration: none; }
        .pv-fact a:hover .v { color: var(--pv-primary); }

        /* Mini stat tiles (retention / cheques) */
        .pv-panel .border.rounded-3 { border-color: var(--pv-line) !important; background: #fafbfd; }

        /* Tables */
        .table { margin-bottom: 0; font-size: .875rem; border-collapse: separate; border-spacing: 0; }
        .table thead th { background: #f8fafc; border-bottom: 1px solid var(--pv-line); font-weight: 600; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--pv-muted); padding: .8rem 1.1rem; white-space: nowrap; border-top: none; }
        .table tbody td { padding: .9rem 1.1rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; }
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover { background: #f8fafc; }
        .pv-panel .pv-panel-body > .table-responsive { margin: 0 -1.4rem -1.25rem; }
        .pv-panel > .table-responsive { margin: 0; }
        .table th.num, .table td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .table td.muted { color: var(--pv-muted); }
        .table td.strong { font-weight: 600; color: var(--pv-ink); }
        .table .pv-badge { display: inline-block; padding: .25rem .65rem; border-radius: 999px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .pv-badge.pos { background: var(--pv-green-soft); color: #065f46; }
        .pv-badge.neg { background: var(--pv-red-soft); color: #991b1b; }
        .pv-badge.zero { background: #f1f5f9; color: var(--pv-muted); }
        .pv-badge.info { background: #eef2ff; color: #4338ca; }
        .pv-avatar { width: 34px; height: 34px; border-radius: 50%; background: #eef2ff; color: #4338ca; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .85rem; flex: none; }
        .pv-who { display: flex; align-items: center; gap: .7rem; font-weight: 600; }
        .pv-panel .pv-panel-body > .table-responsive:first-child { margin-top: 0; }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: .9rem 1.1rem; font-size: .85rem; color: var(--pv-muted); }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid #cbd5e1; border-radius: 10px; padding: .4rem .85rem; margin-left: .5rem; outline: none; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--pv-primary) !important; border-color: var(--pv-primary) !important; color: #fff !important; border-radius: 8px; }

        /* Filters */
        .pv-filters { display: flex; flex-wrap: wrap; gap: .75rem; align-items: flex-end; background: #f8fafc; border: 1px solid var(--pv-line); border-radius: 12px; padding: .85rem 1rem; margin-bottom: 1rem; }
        .pv-filters > div { flex: 1 1 160px; }
        .pv-filters .form-label { font-size: .72rem; margin-bottom: .25rem; }

        /* Buttons / forms */
        .btn { font-size: .85rem; font-weight: 600; padding: .5rem 1rem; border-radius: 10px; transition: all .15s; }
        .btn-sm { padding: .4rem .8rem; font-size: .8rem; }
        .btn-primary { background: var(--pv-primary); border-color: var(--pv-primary); }
        .btn-primary:hover { background: #4338ca; border-color: #4338ca; }
        .btn-success { background: var(--pv-green); border-color: var(--pv-green); }
        .btn-danger { background: var(--pv-red); border-color: var(--pv-red); }
        .btn-warning { background: #f59e0b; border-color: #f59e0b; color: #1f2937; }
        .btn-info { background: #0ea5e9; border-color: #0ea5e9; color: #fff; }
        .form-label { font-size: .8rem; font-weight: 600; margin-bottom: .4rem; }
        .form-control, .form-select { font-size: .9rem; border-color: #cbd5e1; border-radius: 10px; padding: .55rem .9rem; }
        .form-control:focus, .form-select:focus { border-color: var(--pv-primary); box-shadow: 0 0 0 4px rgba(79,70,229,.1); }

        /* Modals: clean light header */
        .modal-header { background: #fff; color: var(--pv-ink); border-bottom: 1px solid var(--pv-line); border-radius: 16px 16px 0 0; padding: 1.1rem 1.5rem; }
        .modal-title { font-weight: 700; }
        .modal-content { border-radius: 16px; border: none; box-shadow: 0 24px 48px -12px rgba(15,23,42,.25); }
        .modal-footer { background: #f8fafc; border-top: 1px solid var(--pv-line); border-radius: 0 0 16px 16px; padding: 1rem 1.5rem; }

        /* Site stock / machines */
        .site-list { padding: .5rem .9rem; max-height: 360px; overflow: auto; }
        .site-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: .7rem .5rem; border-radius: 10px; }
        .site-row + .site-row { border-top: 1px solid #f1f5f9; }
        .site-row:hover { background: #f8fafc; }
        .site-row-main { min-width: 0; }
        .site-row-name { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .site-row-sub { font-size: .78rem; color: var(--pv-muted); }
        .site-qty { font-weight: 700; white-space: nowrap; }
        .site-qty small { font-weight: 500; color: var(--pv-muted); }
        .site-pill { font-size: .75rem; font-weight: 600; padding: .25rem .7rem; border-radius: 999px; white-space: nowrap; }
        .site-pill-ok { background: #dcfce7; color: #166534; }
        .site-pill-bad { background: #fee2e2; color: #991b1b; }
        .site-empty { text-align: center; padding: 2.5rem .75rem; color: #94a3b8; }
        .site-empty i { font-size: 1.8rem; display: block; margin-bottom: .5rem; opacity: .7; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid">
                    <?php
                        $pnl = $project->getPnL();
                        $netProfit = $pnl['net_profit'] ?? 0;
                        $cashPos = $pnl['cash_position'] ?? 0;
                        $statusKey = in_array($project->status, ['ongoing', 'completed', 'on_hold'], true) ? $project->status : 'other';
                        $util = $pnl['budget_utilization'];
                        $utilPct = $util === null ? 0 : max(0, min(100, (float)$util));
                        $utilClass = $util === null ? '' : ($util > 100 ? 'over' : ($util > 85 ? 'warn' : ''));
                        $rs = fn($n) => 'Rs. ' . number_format((float)$n, 2);
                    ?>

                    <!-- Hero -->
                    <div class="pv-hero">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <a href="index.php" class="pv-back"><i class="fas fa-arrow-left me-1"></i> All projects</a>
                                <h1 class="pv-title"><?php echo escHtml($project->name); ?></h1>
                            </div>
                            <span class="pv-status s-<?php echo $statusKey; ?>"><?php echo strtoupper(str_replace('_', ' ', $project->status)); ?></span>
                        </div>
                        <div class="pv-meta">
                            <span><i class="fas fa-user-tie"></i>Client: <b><?php echo $project->client_name ? escHtml($project->client_name) : 'N/A'; ?></b></span>
                            <span><i class="fas fa-calendar-day"></i>Start: <b><?php echo $project->start_date ? date('M d, Y', strtotime($project->start_date)) : 'N/A'; ?></b></span>
                            <span><i class="fas fa-flag-checkered"></i>Expected end: <b><?php echo $project->expected_end_date ? date('M d, Y', strtotime($project->expected_end_date)) : 'N/A'; ?></b></span>
                            <span><i class="fas fa-coins"></i>Budget: <b><?php echo $rs($project->budget); ?></b></span>
                        </div>
                        <div class="pv-budget">
                            <div class="lbl"><span>Budget used (recognized cost)</span><span><b><?php echo $util === null ? 'No budget set' : number_format($util, 1) . '%'; ?></b></span></div>
                            <div class="bar"><i class="<?php echo $utilClass; ?>" style="width:<?php echo $utilPct; ?>%"></i></div>
                        </div>
                    </div>

                    <!-- KPIs -->
                    <div class="pv-kpis">
                        <div class="pv-kpi"><div class="k-label"><i class="fas fa-file-contract ic-indigo"></i>Contract value</div><div class="k-value"><?php echo $rs($pnl['contract_value']); ?></div><div class="k-sub">Approved bills <?php echo $rs($pnl['approved_bills']); ?></div></div>
                        <div class="pv-kpi"><div class="k-label"><i class="fas fa-hand-holding-dollar ic-green"></i>Received</div><div class="k-value t-green"><?php echo $rs($pnl['total_income']); ?></div><div class="k-sub">Receivable <?php echo $rs($pnl['outstanding_receivables']); ?></div></div>
                        <div class="pv-kpi"><div class="k-label"><i class="fas fa-receipt ic-red"></i>Total cost</div><div class="k-value t-red"><?php echo $rs($pnl['total_costs_accrual']); ?></div><div class="k-sub">Materials, labour, subs, other</div></div>
                        <div class="pv-kpi"><div class="k-label"><i class="fas fa-chart-line <?php echo $netProfit >= 0 ? 'ic-green' : 'ic-red'; ?>"></i>Gross profit</div><div class="k-value <?php echo $netProfit >= 0 ? 't-green' : 't-red'; ?>"><?php echo ($netProfit < 0 ? '- ' : '') . $rs(abs($netProfit)); ?></div><div class="k-sub">Accrual basis</div></div>
                        <div class="pv-kpi"><div class="k-label"><i class="fas fa-wallet <?php echo $cashPos >= 0 ? 'ic-blue' : 'ic-red'; ?>"></i>Recorded cash</div><div class="k-value <?php echo $cashPos >= 0 ? '' : 't-red'; ?>"><?php echo ($cashPos < 0 ? '- ' : '') . $rs(abs($cashPos)); ?></div><div class="k-sub">Cheques pending <?php echo $rs($pnl['pending_incoming_cheques']); ?></div></div>
                    </div>

                    <!-- Tabs -->
                    <div class="pv-tabs">
                        <ul class="nav" id="pvTabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-overview" type="button"><i class="fas fa-gauge-high"></i>Overview</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-income" type="button"><i class="fas fa-hand-holding-dollar"></i>Income &amp; billing</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-expenses" type="button"><i class="fas fa-file-invoice-dollar"></i>Expenses</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-materials" type="button"><i class="fas fa-truck-ramp-box"></i>Materials</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-subs" type="button"><i class="fas fa-people-carry-box"></i>Subcontractors</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-site" type="button"><i class="fas fa-warehouse"></i>Site stock &amp; machines</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attendance" type="button"><i class="fas fa-user-check"></i>Attendance</button></li>
                        </ul>
                    </div>

                    <div class="tab-content">

                        <!-- OVERVIEW -->
                        <div class="tab-pane fade show active" id="tab-overview">
                            <div class="row g-4 mb-4">
                                <div class="col-lg-6">
                                    <div class="pv-panel h-100 mb-0">
                                        <div class="pv-panel-head"><h5><span class="ico <?php echo $netProfit >= 0 ? 'ic-green' : 'ic-red'; ?>"><i class="fas fa-chart-pie"></i></span>Profit &amp; loss <small>accrual</small></h5></div>
                                        <div class="pv-panel-body">
                                            <div class="pv-line"><span>Approved bills less defect deductions</span><b class="t-green"><?php echo $rs($pnl['recognized_revenue']); ?></b></div>
                                            <div class="pv-line"><span>General expenses</span><b class="t-red">- <?php echo $rs($pnl['total_expenses']); ?></b></div>
                                            <div class="pv-line"><span>Material purchases</span><b class="t-red">- <?php echo $rs($pnl['total_materials']); ?></b></div>
                                            <div class="pv-line"><span>Labour (attendance)</span><b class="t-red">- <?php echo $rs($pnl['total_labour']); ?></b></div>
                                            <div class="pv-line"><span>Subcontractor costs</span><b class="t-red">- <?php echo $rs($pnl['total_sub_orders']); ?></b></div>
                                            <div class="pv-total <?php echo $netProfit >= 0 ? 'pos' : 'neg'; ?>"><span>Gross profit / loss</span><span class="amt"><?php echo ($netProfit < 0 ? '- ' : '') . $rs(abs($netProfit)); ?></span></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="pv-panel h-100 mb-0">
                                        <div class="pv-panel-head"><h5><span class="ico <?php echo $cashPos >= 0 ? 'ic-blue' : 'ic-red'; ?>"><i class="fas fa-wallet"></i></span>Recorded project cash</h5></div>
                                        <div class="pv-panel-body">
                                            <div class="pv-line"><span>Cash received</span><b class="t-green"><?php echo $rs($pnl['total_income']); ?></b></div>
                                            <div class="pv-line"><span>Paid: expenses</span><b class="t-red">- <?php echo $rs($pnl['total_expenses']); ?></b></div>
                                            <div class="pv-line"><span>Paid: materials</span><b class="t-red">- <?php echo $rs($pnl['materials_paid']); ?></b></div>
                                            <div class="pv-line"><span>Paid: subcontractors</span><b class="t-red">- <?php echo $rs($pnl['subcontractor_paid']); ?></b></div>
                                            <div class="pv-total <?php echo $cashPos >= 0 ? 'pos' : 'neg'; ?>"><span>Net recorded cash</span><span class="amt"><?php echo ($cashPos < 0 ? '- ' : '') . $rs(abs($cashPos)); ?></span></div>
                                            <div class="pv-note">Excludes payroll and historical subcontractor payments without payment records.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="pv-panel">
                                <div class="pv-panel-head"><h5><span class="ico ic-indigo"><i class="fas fa-list-check"></i></span>Financial breakdown <small>click a figure to jump to its details</small></h5></div>
                                <div class="pv-panel-body">
                                    <div class="pv-facts">
                                        <div class="pv-fact"><div class="l">Budget</div><div class="v"><?php echo $rs($project->budget); ?></div></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-income"><div class="l">Submitted / approved bills</div><div class="v"><?php echo $rs($pnl['approved_bills']); ?></div></a></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-income"><div class="l">Payments received</div><div class="v"><?php echo $rs($pnl['total_income']); ?></div></a></div>
                                        <div class="pv-fact"><div class="l">Client receivables</div><div class="v"><?php echo $rs($pnl['outstanding_receivables']); ?></div></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-income"><div class="l">Retention receivable</div><div class="v"><?php echo $rs($pnl['retention_held']); ?></div></a></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-income"><div class="l">Pending incoming cheques</div><div class="v"><?php echo $rs($pnl['pending_incoming_cheques']); ?></div></a></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-materials"><div class="l">Material cost</div><div class="v"><?php echo $rs($pnl['total_materials']); ?></div></a></div>
                                        <div class="pv-fact"><a href="../Employee/attendance.php?project_id=<?= $project->id ?>"><div class="l">Labour cost <i class="fas fa-arrow-up-right-from-square ms-1"></i></div><div class="v"><?php echo $rs($pnl['total_labour']); ?></div></a></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-subs"><div class="l">Subcontractor cost</div><div class="v"><?php echo $rs($pnl['total_sub_orders']); ?></div></a></div>
                                        <div class="pv-fact"><a href="#" data-goto="tab-expenses"><div class="l">Other cost</div><div class="v"><?php echo $rs($pnl['total_expenses']); ?></div></a></div>
                                        <div class="pv-fact"><div class="l">Total recognized cost</div><div class="v"><?php echo $rs($pnl['total_costs_accrual']); ?></div></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- INCOME & BILLING -->
                        <div class="tab-pane fade" id="tab-income">
                            <div class="pv-panel">
                                <div class="pv-panel-head">
                                    <h5><span class="ico ic-green"><i class="fas fa-hand-holding-dollar"></i></span>Income</h5>
                                    <div class="pv-actions">
                                        <div class="pv-inline-stat"><span class="l">Total received</span><span class="v t-green" id="stat-total-income">Rs. 0.00</span></div>
                                        <div class="pv-inline-stat"><span class="l">Pending balance</span><span class="v" id="stat-pending-val">Rs. 0.00</span></div>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#incomeModal"><i class="fas fa-plus me-1"></i>Record income</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="incomesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead><tr><th>#</th><th>Date</th><th>Amount</th><th>Method</th><th>Ref. No</th><th>Notes</th><th class="text-end">Actions</th></tr></thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="row g-4 mb-4"><div class="col-12"><div class="pv-panel"><div class="pv-panel-head d-flex justify-content-between align-items-center"><h5>Retention management</h5><div><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#retentionSettingsModal">Contract terms</button> <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#retentionBillModal">Add bill</button></div></div><div class="pv-panel-body"><div class="row g-3 mb-3"><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Held</div><div class="fs-5 fw-bold " id="projectRetentionHeld">Rs. 0.00</div></div></div><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Received</div><div class="fs-5 fw-bold text-success" id="projectRetentionReceived">Rs. 0.00</div></div></div><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Remaining</div><div class="fs-5 fw-bold text-danger" id="projectRetentionRemaining">Rs. 0.00</div></div></div></div><div class="table-responsive"><table class="table align-middle text-nowrap"><thead><tr><th>Bill</th><th>Date</th><th class="text-end">Gross</th><th class="text-end">Retained</th><th class="text-end">Net</th><th>Expected release</th><th class="text-end">Released</th><th class="text-end">Deducted</th><th class="text-end">Remaining</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody id="retentionBillRows"></tbody></table></div></div></div></div></div>
                            <div class="row g-4 mb-4"><div class="col-12"><div class="pv-panel"><div class="pv-panel-head d-flex justify-content-between align-items-center"><h5>Incoming client cheques</h5><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#incomingChequeModal">Register cheque</button></div><div class="pv-panel-body"><div class="row g-3 mb-3"><div class="col-sm-6"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Pending incoming</div><div class="fs-5 fw-bold text-warning" id="projectPendingCheques">Rs. 0.00</div></div></div><div class="col-sm-6"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Realized</div><div class="fs-5 fw-bold text-success" id="projectRealizedCheques">Rs. 0.00</div></div></div></div><div class="table-responsive"><table class="table align-middle text-nowrap"><thead><tr><th>Client</th><th>Cheque</th><th>Bank</th><th>Received</th><th>Expected</th><th>Realized on</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody id="incomingChequeRows"></tbody></table></div></div></div></div></div>
                        </div>

                        <!-- EXPENSES -->
                        <div class="tab-pane fade" id="tab-expenses">
                            <div class="pv-panel">
                                <div class="pv-panel-head">
                                    <h5><span class="ico ic-red"><i class="fas fa-file-invoice-dollar"></i></span>Expenses</h5>
                                    <div class="pv-actions">
                                        <div class="pv-inline-stat"><span class="l">Total expenses</span><span class="v t-red" id="stat-total-expense">Rs. 0.00</span></div>
                                        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#expenseModal"><i class="fas fa-plus me-1"></i>Record expense</button>
                                    </div>
                                </div>
                                <div class="pv-panel-body pb-0">
                                    <div class="pv-filters">
                                        <div><label class="form-label">Category</label><select class="form-select form-select-sm" id="expenseCategoryFilter"><option value="">All categories</option></select></div>
                                        <div><label class="form-label">From</label><input type="date" class="form-control form-control-sm" id="expenseDateStart"></div>
                                        <div><label class="form-label">To</label><input type="date" class="form-control form-control-sm" id="expenseDateEnd"></div>
                                        <div style="flex:0 0 auto"><button class="btn btn-sm btn-outline-secondary" id="clearExpenseFilters"><i class="fas fa-xmark me-1"></i>Clear</button></div>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="expensesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead><tr><th>#</th><th>Date</th><th>Category</th><th>Amount</th><th>Description</th><th>Attachment</th><th class="text-end">Actions</th></tr></thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- MATERIALS -->
                        <div class="tab-pane fade" id="tab-materials">
                            <div class="pv-panel">
                                <div class="pv-panel-head">
                                    <h5><span class="ico ic-blue"><i class="fas fa-truck-ramp-box"></i></span>Material purchases</h5>
                                    <div class="pv-actions">
                                        <button type="button" class="btn btn-outline-primary" id="openChequeBtn"><i class="fas fa-money-check-dollar me-1"></i>Add payment</button>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#purchaseModal"><i class="fas fa-plus me-1"></i>Record purchase</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="purchasesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                        <thead><tr><th>#</th><th>Date</th><th>Supplier</th><th>Invoice No</th><th>Total</th><th>Paid</th><th>Pending</th><th class="text-end">Actions</th></tr></thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- SUBCONTRACTORS -->
                        <div class="tab-pane fade" id="tab-subs">
                            <div class="pv-panel mb-4"><div class="pv-panel-head"><h5>Subcontractor reconciliation</h5><small>Outstanding = sub orders minus advances and payments.</small></div><div class="table-responsive"><table class="table"><thead><tr><th>Subcontractor</th><th class="num">Sub orders</th><th class="num">Advances</th><th class="num">Payments</th><th class="num">Outstanding</th><th class="text-end">Actions</th></tr></thead><tbody id="subOverviewRows"></tbody></table></div></div>
                            <div class="pv-panel">
                                <div class="pv-panel-head">
                                    <h5><span class="ico ic-amber"><i class="fas fa-people-carry-box"></i></span>Subcontractor orders &amp; bills</h5>
                                    <div class="pv-actions">
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#contractorModal"><i class="fas fa-user-plus me-1"></i>Subcontractor</button>
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#subPaymentModal"><i class="fas fa-money-bill-transfer me-1"></i>Advance / payment</button>
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#subLedgerModal"><i class="fas fa-book me-1"></i>Ledger</button>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#subOrderModal"><i class="fas fa-plus me-1"></i>Add sub order / bill</button>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table id="subOrdersTable" class="table table-hover" style="width:100%">
                                        <thead><tr><th>#</th><th>Date</th><th>Contractor</th><th>Order details</th><th class="num">Amount</th><th class="text-end">Status</th></tr></thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- ATTENDANCE -->
                        <div class="tab-pane fade" id="tab-attendance">
                            <div class="pv-panel">
                                <div class="pv-panel-head">
                                    <h6><span class="ico ic-blue"><i class="fas fa-user-check"></i></span><span>Attendance sheet<br><small>This project only</small></span></h6>
                                    <div class="d-flex gap-2 align-items-center flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="paPrev"><i class="fas fa-chevron-left"></i></button>
                                        <input type="month" id="paMonth" class="form-control form-control-sm" style="width:auto">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="paNext"><i class="fas fa-chevron-right"></i></button>
                                        <?php if (hasPagePermission('Edit')): ?><button type="button" class="btn btn-sm btn-primary" id="paMarkBtn"><i class="fas fa-plus me-1"></i>Mark attendance / advance</button><?php endif; ?>
                                    </div>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm text-center align-middle mb-0" style="font-size:.82rem">
                                        <thead id="paHead"></thead>
                                        <tbody id="paBody"><tr><td class="py-4 text-muted">Loading...</td></tr></tbody>
                                    </table>
                                </div>
                                <div class="px-3 py-2 small text-muted"><i class="fas fa-check text-success"></i> Present &nbsp; <b>&frac12;</b> Half day &nbsp; <i class="fas fa-times text-danger"></i> Absent &nbsp; <i class="fas fa-coins text-primary"></i> Advance paid &nbsp; <span class="badge bg-light text-dark border">ABC</span> Worked on another project that day <span id="paOtherLegend" class="ms-2"></span></div>
                            </div>
                        </div>

                        <!-- SITE -->
                        <div class="tab-pane fade" id="tab-site">
                            <div class="row g-4 mb-4">
                                <div class="col-lg-6">
                                    <div class="pv-panel h-100 mb-0">
                                        <div class="pv-panel-head">
                                            <h6><span class="ico ic-blue"><i class="fas fa-boxes-stacked"></i></span><span>Stock at this site<br><small><span id="siteStockCount">0</span> items</small></span></h6>
                                            <a href="../Stock/" class="btn btn-sm btn-outline-secondary">Manage stock <i class="fas fa-arrow-right ms-1"></i></a>
                                        </div>
                                        <div class="site-list" id="siteStockRows"></div>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="pv-panel h-100 mb-0">
                                        <div class="pv-panel-head">
                                            <h6><span class="ico ic-amber"><i class="fas fa-trowel-bricks"></i></span><span>Machines at this site<br><small><span id="siteMachineCount">0</span> machines</small></span></h6>
                                            <?php if (hasPagePermission('Create') || hasPagePermission('Edit')): ?><button type="button" class="btn btn-sm btn-primary" id="addSiteMachineBtn"><i class="fas fa-plus me-1"></i>Add machine</button><?php endif; ?>
                                        </div>
                                        <div class="site-list" id="siteMachineRows"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Income Modal -->
    <div class="modal fade" id="incomeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="incomeForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="incomeModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Income
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="income_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="income_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-success" id="income_amount" required placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="income_payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="income_payment_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="income_payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" id="income_payment_method" required>
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="online">Online/Card</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="income_reference_no" class="form-label">Reference / Cheque No.</label>
                                <input type="text" class="form-control" id="income_reference_no" placeholder="Optional">
                            </div>
                            <div class="col-md-12">
                                <label for="income_notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="income_notes" rows="2" placeholder="Any additional details..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="saveIncomeBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Expense Modal -->
    <div class="modal fade" id="expenseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="expenseForm" class="needs-validation" novalidate enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="expenseModalLabel">
                            <i class="fas fa-minus-circle me-2"></i>Record Expense
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="expense_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="expense_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-danger" id="expense_amount" name="amount" required placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="expense_date" class="form-label">Expense Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="expense_date" name="expense_date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="expense_category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <!-- Populated via JS -->
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_description" class="form-label">Description</label>
                                <textarea class="form-control" id="expense_description" name="description" rows="2" placeholder="What was this expense for?"></textarea>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_attachment" class="form-label">Attachment / Bill</label>
                                <input class="form-control" type="file" id="expense_attachment" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="form-text">Optional. Max 5MB. Accepted formats: JPG, PNG, PDF.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="saveExpenseBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Material Purchase Modal -->
    <div class="modal fade" id="purchaseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="purchaseForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="purchaseModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Material Purchase
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="purchase_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="purchase_supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                                <select class="form-select" id="purchase_supplier_id" required>
                                    <option value="">Select Supplier</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="purchase_date" class="form-label">Purchase Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="purchase_date" required>
                            </div>
                            
                            <div class="col-md-6"><label class="form-label">Invoice number *</label><input id="purchase_invoice_number" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Invoice / receipt</label><input type="file" id="purchase_invoice_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png"></div>
                            <div class="col-md-12">
                                <label for="purchase_material_name" class="form-label">Material Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="purchase_material_name" required placeholder="e.g. Cement (Ambuja)">
                            </div>
                            
                            <div class="col-md-4">
                                <label for="purchase_quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="purchase_quantity" required>
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_unit" class="form-label">Unit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="purchase_unit" required placeholder="Bags, Tons, etc.">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_unit_price" class="form-label">Unit Price (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="purchase_unit_price" required>
                            </div>
                            
                            <div class="col-12"><button type="button" id="addPurchaseItem" class="btn btn-outline-primary btn-sm">Add item</button><div id="extraPurchaseItems"></div></div>
                            <hr class="my-4">
                            <div class="col-md-4">
                                <label for="purchase_total_amount" class="form-label">Total Amount</label>
                                <input type="text" class="form-control fw-bold bg-light" id="purchase_total_amount" readonly value="0.00">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_advance_paid" class="form-label">Amount Paid Now <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="purchase_advance_paid" required value="0">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_pending_amount" class="form-label">Pending Amount</label>
                                <input type="text" class="form-control fw-bold text-danger bg-light" id="purchase_pending_amount" readonly value="0.00">
                            </div>
                            
                            <div class="col-md-6"><label class="form-label">Payment method</label><select id="purchase_payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div id="purchaseChequeFields" class="col-12 d-none"><div class="row g-2"><div class="col-md-6"><label class="form-label">Cheque number</label><input id="purchase_cheque_number" class="form-control"></div><div class="col-md-6"><label class="form-label">Cheque type</label><select id="purchase_cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div><div class="col-md-6"><label class="form-label">Cheque date</label><input type="date" id="purchase_cheque_date" class="form-control"></div><div class="col-md-6"><label class="form-label">Expected realization</label><input type="date" id="purchase_expected_realization_date" class="form-control"></div></div></div>
                            <div class="col-md-12">
                                <label for="purchase_notes" class="form-label">Remarks</label>
                                <textarea class="form-control" id="purchase_notes" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info text-white" id="savePurchaseBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Cheque to Purchase Invoice Modal -->
    <div class="modal fade" id="addChequeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="addChequeForm">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-money-check-alt me-2"></i>Add Payment to Purchase Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Payment method</label><select id="chq_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div class="col-md-6"><label class="form-label">Total amount (Rs.) <span class="text-danger">*</span></label><input type="number" step="0.01" min="0.01" id="chq_total" class="form-control fw-bold text-success" placeholder="0.00" required></div>
                            <div class="col-md-6"><label class="form-label">Date <span class="text-danger">*</span></label><input type="date" id="chq_payment_date" class="form-control" required></div>
                            <div class="col-12 chq-only d-none"><div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Cheque number <span class="text-danger">*</span></label><input id="chq_number" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Cheque type</label><select id="chq_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div>
                            <div class="col-md-6"><label class="form-label">Cheque date <span class="text-danger">*</span></label><input type="date" id="chq_date" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Expected realization <span class="text-danger">*</span></label><input type="date" id="chq_expected" class="form-control"></div>
                            </div></div>
                            <div class="col-md-6"><label class="form-label">Supplier <span class="text-danger">*</span></label><select id="chq_supplier" class="form-select" required><option value="">Select supplier</option></select></div>
                            <div class="col-md-6"><label class="form-label">Outstanding balance</label><div class="form-control bg-light fw-bold text-danger" id="chq_outstanding">Rs. 0.00</div></div>
                            <div class="col-12 small text-muted" id="chq_after"></div>
                            <div class="col-12"><label class="form-label">Notes</label><textarea id="chq_notes" class="form-control" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveChequeBtn"><i class="fas fa-check me-1"></i>Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Supplier Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="paymentForm" class="needs-validation" novalidate>
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title" id="paymentModalLabel">
                            <i class="fas fa-hand-holding-usd me-2"></i>Make Payment
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="payment_purchase_id">
                        
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>Pending Balance: Rs. <span id="payment_max_amount" class="fw-bold">0.00</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="payment_amount" class="form-label">Payment Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-success" id="payment_amount" required>
                            </div>
                            <div class="col-md-12">
                                <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="payment_date" required>
                            </div>
                            <div class="col-md-12"><label class="form-label">Method</label><select id="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div id="chequeFields" class="col-12 d-none"><div class="row g-2"><div class="col-md-6"><input id="cheque_number" class="form-control" placeholder="Cheque number"></div><div class="col-md-6"><select id="cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div><div class="col-md-6"><label>Cheque date</label><input type="date" id="cheque_date" class="form-control"></div><div class="col-md-6"><label>Expected realization</label><input type="date" id="expected_realization_date" class="form-control"></div></div></div>
                            <div class="col-md-12">
                                <label for="payment_notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="payment_notes" rows="2" placeholder="Cheque no, transfer ref..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="savePaymentBtn">
                            <i class="fas fa-check me-1"></i>Confirm Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Invoice Payments Modal (view / edit / delete) -->
    <div class="modal fade" id="paymentsListModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-list me-2"></i>Payments &mdash; <span id="pl_invoice"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="pl_summary"></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>Status</th><th>Notes</th><th class="text-end">Actions</th></tr></thead>
                            <tbody id="pl_rows"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editPaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="editPaymentForm" novalidate>
                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <input type="hidden" id="ep_id">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Amount (Rs.)</label><input type="number" step="0.01" min="0.01" id="ep_amount" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Payment date</label><input type="date" id="ep_date" class="form-control" required></div>
                            <div id="ep_cheque" class="col-12 d-none"><div class="row g-2">
                                <div class="col-md-6"><label class="form-label">Cheque number</label><input id="ep_cheque_number" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label">Type</label><select id="ep_cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div>
                                <div class="col-md-6"><label class="form-label">Cheque date</label><input type="date" id="ep_cheque_date" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label">Expected realization</label><input type="date" id="ep_expected" class="form-control"></div>
                            </div></div>
                            <div class="col-12"><label class="form-label">Notes</label><textarea id="ep_notes" class="form-control" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="saveEditPaymentBtn">Save</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contractorModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="contractorForm"><div class="modal-header"><h5 class="modal-title">Subcontractor details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-2"><label>Edit existing</label><select id="contractorManageSelect" class="form-select contractor-select"></select></div><input type="hidden" name="id" id="contractorEditId"><div class="mb-2"><label>Name</label><input name="name" class="form-control" required></div><div class="mb-2"><label>Phone</label><input name="phone" class="form-control"></div><div class="mb-2"><label>Address</label><textarea name="address" class="form-control"></textarea></div><div class="mb-2"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div><div class="mb-2"><label>Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Save subcontractor</button></div></form></div></div></div>
    <div class="modal fade" id="subPaymentModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="subPaymentForm"><input type="hidden" name="payment_id" id="subPaymentId"><div class="modal-header"><h5 class="modal-title" id="subPaymentTitle">Subcontractor advance / payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-2"><label>Subcontractor</label><select name="subcontractor_id" class="form-select contractor-select" required></select></div><div class="mb-2"><label>Type</label><select name="action" class="form-select"><option value="advance">Advance</option><option value="payment">Other payment</option></select></div><div class="mb-2"><label>Date</label><input type="date" name="payment_date" class="form-control" required></div><div class="mb-2"><label>Amount</label><input type="number" name="amount" min="0.01" step="0.01" class="form-control" required></div><div class="mb-2"><label>Method</label><select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option></select></div><div class="mb-2"><label>Reference</label><input name="reference_number" class="form-control"></div><div class="mb-2"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div><div class="mb-2"><label>Attachment</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div></div><div class="modal-footer"><button class="btn btn-primary">Record payment</button></div></form></div></div></div>
    <div class="modal fade" id="subLedgerModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Subcontractor ledger</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-3"><select id="ledgerContractor" class="form-select contractor-select"></select></div><div class="col-md-3"><select id="ledgerProject" class="form-select"><option value="">All projects</option></select></div><div class="col-md-2"><input type="date" id="ledgerFrom" class="form-control"></div><div class="col-md-2"><input type="date" id="ledgerTo" class="form-control"></div><div class="col-md-2"><button id="loadSubLedger" class="btn btn-primary">Filter</button></div></div><p class="mt-3">Sub orders: Rs. <b id="subBillTotal">0.00</b> &middot; Advances: Rs. <b id="subAdvanceTotal">0.00</b> &middot; Payments: Rs. <b id="subOtherTotal">0.00</b> &middot; Outstanding: Rs. <b id="subOutstanding">0.00</b></p><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Project</th><th>Type</th><th>Reference</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Attachment</th></tr></thead><tbody id="subLedgerRows"></tbody></table></div></div></div></div></div>


    <div class="modal fade" id="retentionSettingsModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="retentionSettingsForm"><div class="modal-header"><h5>Project retention terms</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-6"><label>Client</label><input name="client_name" class="form-control" required></div><div class="col-md-6"><label>Original project value</label><input name="original_value" type="number" min="0" step="0.01" class="form-control"></div><div class="col-md-6"><label>Project start</label><input name="project_start_date" type="date" class="form-control"></div><div class="col-md-6"><label>Completion date</label><input name="completion_date" type="date" class="form-control"></div><div class="col-md-6"><label>Default retention %</label><input name="default_percentage" type="number" min="0" max="100" step="0.0001" class="form-control" required></div><div class="col-md-6"><label>Defects period (months)</label><input name="default_defects_months" type="number" min="0" max="240" class="form-control" required></div><div class="col-12"><label>Release conditions</label><textarea name="release_conditions" class="form-control"></textarea></div><div class="col-12"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div></div></div><div class="modal-footer"><button class="btn btn-primary">Save terms</button></div></form></div></div></div>
    <div class="modal fade" id="retentionBillModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="retentionBillForm"><div class="modal-header"><h5>Submitted bill retention</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-6"><label>Bill reference</label><input name="bill_reference" class="form-control" required></div><div class="col-md-6"><label>Bill label</label><input name="bill_label" class="form-control" placeholder="First, second, final?"></div><div class="col-md-4"><label>Bill date</label><input name="bill_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Gross amount</label><input name="gross_amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-md-4"><label>Retention %</label><input name="retention_percentage" type="number" min="0" max="100" step="0.0001" class="form-control" required></div><div class="col-md-4"><label>Retained</label><input id="retentionCalculated" class="form-control" readonly></div><div class="col-md-4"><label>Net before other deductions</label><input id="retentionNet" class="form-control" readonly></div><div class="col-md-4"><label>Defects period (months)</label><input name="defects_months" type="number" min="0" max="240" class="form-control" required></div><div class="col-md-6"><label>Expected release date</label><input name="expected_release_date" type="date" class="form-control"></div><div class="col-md-6"><label>Remarks</label><input name="remarks" class="form-control"></div></div><small>Expected date defaults to project completion plus the selected defects period.</small></div><div class="modal-footer"><button class="btn btn-primary">Save bill retention</button></div></form></div></div></div>
    <div class="modal fade" id="retentionEventModal"><div class="modal-dialog"><div class="modal-content"><form id="retentionEventForm"><div class="modal-header"><h5>Retention release / defect deduction</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="retention_bill_id"><div class="mb-2"><label>Type</label><select name="event_type" class="form-select"><option value="release">Cash received</option><option value="deduction">Defect deduction</option></select></div><div class="mb-2"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="mb-2"><label>Receipt method</label><select name="payment_method" class="form-select"><option value="bank">Bank</option><option value="cash">Cash</option></select></div><div class="mb-2"><label>Actual received / deduction date</label><input name="event_date" type="date" class="form-control" required></div><div class="mb-2"><label>Description</label><textarea name="description" class="form-control"></textarea></div><div class="mb-2"><label>Supporting document</label><input name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div></div><div class="modal-footer"><button class="btn btn-primary">Record event</button></div></form></div></div></div>
    <div class="modal fade" id="incomingChequeModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="incomingChequeForm"><div class="modal-header"><h5>Incoming client cheque</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-info">A received cheque is pending money. Project income updates only when marked realized.</div><div class="row g-2"><div class="col-md-6"><label>Client</label><input name="client_name" class="form-control" required></div><div class="col-md-6"><label>Retention bill (optional)</label><select name="retention_bill_id" id="chequeRetentionBill" class="form-select"><option value="">Regular project payment</option></select></div><div class="col-md-6"><label>Cheque number</label><input name="cheque_number" class="form-control" required></div><div class="col-md-6"><label>Bank</label><input name="bank_name" class="form-control" required></div><div class="col-md-6"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-md-4"><label>Cheque date</label><input name="cheque_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Received date</label><input name="received_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Expected realization</label><input name="expected_realization_date" type="date" class="form-control" required></div><div class="col-12"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div><div class="col-12"><label>Cheque image</label><input name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control"></div></div></div><div class="modal-footer"><button class="btn btn-primary">Register cheque</button></div></form></div></div></div>

    <!-- Sub Order Modal -->
    <div class="modal fade" id="subOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="subOrderForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="subOrderModalLabel">
                            <i class="fas fa-truck-loading me-2"></i>Add Sub Order / Bill
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="suborder_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="suborder_contractor_id" class="form-label">Subcontractor <span class="text-danger">*</span></label>
                                <select class="form-select contractor-select" id="suborder_contractor_id" name="subcontractor_id" required><option value="">Select subcontractor</option></select>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold" id="suborder_amount" name="amount" required>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_date" class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="suborder_date" name="date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="suborder_details" class="form-label">Order Details / Notes</label>
                                <textarea class="form-control" id="suborder_details" name="order_details" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_bill_ref" class="form-label">Bill / invoice no.</label>
                                <input type="text" class="form-control" id="suborder_bill_ref" name="reference_number" maxlength="100" placeholder="Optional">
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_attachment" class="form-label">Bill copy</label>
                                <input type="file" class="form-control" id="suborder_attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="col-12 form-text">Saves the project cost and the subcontractor bill together. Outstanding = this amount minus advances and payments.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark" id="saveSubOrderBtn">
                            <i class="fas fa-save me-1"></i>Save Sub Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add machine to this site: bring an existing one here, or register a new one at this site -->
    <div class="modal fade" id="siteMachineModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="siteMachineForm">
                <div class="modal-header"><h5 class="modal-title">Add machine to this project</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="mode" id="siteMachineModeMove" value="move" checked><label class="btn btn-outline-primary" for="siteMachineModeMove">Existing machine</label>
                        <input type="radio" class="btn-check" name="mode" id="siteMachineModeNew" value="new"><label class="btn btn-outline-primary" for="siteMachineModeNew">New machine</label>
                    </div>
                    <div id="siteMachineMoveFields">
                        <div class="mb-3"><label class="form-label">Machine *</label><select name="machine_id" class="form-select"></select></div>
                        <div class="row g-2">
                            <div class="col"><label class="form-label">Date *</label><input type="date" name="move_date" class="form-control"></div>
                            <div class="col"><label class="form-label">Notes</label><input name="notes" maxlength="255" class="form-control" placeholder="Optional"></div>
                        </div>
                    </div>
                    <div id="siteMachineNewFields" style="display:none">
                        <div class="row g-2 mb-3">
                            <div class="col-4"><label class="form-label">Code *</label><input name="code" maxlength="50" class="form-control" placeholder="MX-01"></div>
                            <div class="col-8"><label class="form-label">Name *</label><input name="name" maxlength="150" class="form-control" placeholder="Concrete mixer"></div>
                        </div>
                        <label class="form-label">Status</label><select name="status" class="form-select"><option value="working">Working</option><option value="repair">Under repair</option></select>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Add to project</button></div>
            </form>
        </div></div>
    </div>

    <!-- Attendance + advance modal -->
    <div class="modal fade" id="paModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Mark attendance / advance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-7"><label class="form-label">Employee</label><select id="paEmp" class="form-select"></select></div>
                    <div class="col-md-5"><label class="form-label">Date</label><input type="date" id="paDate" class="form-control"></div>
                </div>
                <div id="paOtherWarn" class="alert alert-warning py-2 d-none">Already marked on another project this day. Saving will move it to this project.</div>
                <div class="row g-4">
                    <div class="col-md-7">
                        <h6 class="fw-bold mb-3">Attendance</h6>
                        <div class="row g-3">
                            <div class="col-4"><label class="form-label">Daily rate</label><input id="paRate" type="number" step="0.01" min="0" class="form-control"></div>
                            <div class="col-4"><label class="form-label">OT rate</label><input id="paOtRate" type="number" step="0.01" min="0" class="form-control"></div>
                            <div class="col-4"><label class="form-label">OT hours</label><input id="paOtHours" type="number" step="0.5" min="0" value="0" class="form-control"></div>
                            <div class="col-12"><label class="form-label">Remarks</label><input id="paNotes" class="form-control"></div>
                            <div class="col-4 d-grid"><button type="button" class="btn btn-outline-success" data-pa-status="present"><i class="fas fa-check-circle me-1"></i>Present</button></div>
                            <div class="col-4 d-grid"><button type="button" class="btn btn-outline-warning" data-pa-status="half_day"><i class="fas fa-adjust me-1"></i>Half day</button></div>
                            <div class="col-4 d-grid"><button type="button" class="btn btn-outline-danger" data-pa-status="absent"><i class="fas fa-times-circle me-1"></i>Absent</button></div>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <h6 class="fw-bold mb-3">Advance payment</h6>
                        <div class="row g-3">
                            <div class="col-6"><label class="form-label">Amount</label><input id="paAdvAmount" type="number" step="0.01" min="0" class="form-control" placeholder="0.00"></div>
                            <div class="col-6"><label class="form-label">Method</label><select id="paAdvMethod" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option></select></div>
                            <div class="col-12"><label class="form-label">Reference</label><input id="paAdvRef" class="form-control"></div>
                            <div class="col-12"><label class="form-label">Notes</label><input id="paAdvNotes" class="form-control"></div>
                            <div class="col-12 d-grid"><button type="button" class="btn btn-outline-primary" id="paAdvSave"><i class="fas fa-hand-holding-usd me-1"></i><span id="paAdvBtnText">Save advance</span></button></div>
                            <div class="col-12 d-none" id="paAdvCancel"><button type="button" class="btn btn-sm btn-link p-0" id="paAdvCancelBtn">Cancel edit</button></div>
                            <div class="col-12"><div class="small text-muted mb-1">Outstanding advance: <strong id="paOutstanding">Rs. 0.00</strong></div><div id="paAdvList" class="small"></div></div>
                        </div>
                    </div>
                </div>
            </div>
        </div></div>
    </div>

    <input type="hidden" id="current_project_id" value="<?php echo $project->id; ?>">
    <script>window.PROJECT_STOCK_CAN = { create: <?php echo hasPagePermission('Create') ? 'true' : 'false'; ?>, edit: <?php echo hasPagePermission('Edit') ? 'true' : 'false'; ?> };</script>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/income.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/expense.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/material_purchase.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/project_suborder.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/project_stock.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/receivables.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/project_attendance.js'); ?>"></script>
<script>
    (function(){
        document.addEventListener('click',function(e){
            var a=e.target.closest('[data-goto]'); if(!a) return; e.preventDefault();
            var b=document.querySelector('[data-bs-target="#'+a.dataset.goto+'"]'); if(b) bootstrap.Tab.getOrCreateInstance(b).show();
            window.scrollTo({top:0,behavior:'smooth'});
        });
        document.querySelectorAll('#pvTabs [data-bs-toggle="tab"]').forEach(function(b){
            b.addEventListener('shown.bs.tab',function(){
                try{ $.fn.dataTable.tables({visible:true,api:true}).columns.adjust(); }catch(_){}
                history.replaceState(null,'','#'+b.dataset.bsTarget.slice(1));
            });
        });
        var h=location.hash.slice(1), t=h&&document.querySelector('[data-bs-target="#'+h+'"]');
        if(t) bootstrap.Tab.getOrCreateInstance(t).show();
    })();
    </script>
</body>
</html>

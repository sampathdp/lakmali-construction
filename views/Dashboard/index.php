<?php
session_start();
require_once '../../classes/Includes.php';


requirePagePermission('View');
$loadDashboardScripts = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Dashboard - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #12202b;
            --ink-soft: #3d4f5c;
            --muted: #6b7c88;
            --line: #e2e8ec;
            --canvas: #f3f5f7;
            --surface: #ffffff;
            --brand: #0f766e;
            --brand-deep: #0b3d3a;
            --brand-tint: #e3f2f0;
            --success-color: #15803d;
            --warning-color: #b7791f;
            --danger-color: #c2410c;
            --info-color: #1d6fa5;
            --radius: 12px;
            --shadow: 0 1px 2px rgba(18, 32, 43, .05), 0 4px 16px -6px rgba(18, 32, 43, .08);
        }

        body { background: var(--canvas); font-family: 'Manrope', 'Inter', system-ui, sans-serif; color: var(--ink); }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem 2.25rem; } }

        /* ---------- Layout overrides (unchanged from original: keep sidebar + charts working) ---------- */
        @media (max-width: 991.98px) {
            .main-panel { width: 100% !important; float: none !important; }
            .content { padding: 1rem !important; }
        }
        .dashboard-page .wrapper { height: auto !important; min-height: 100vh; overflow-x: hidden; }
        .dashboard-page .main-panel { box-sizing: border-box !important; width: calc(100% - 265px) !important; max-width: none !important; height: auto !important; min-height: 100vh; float: right !important; transform: none !important; margin: 0 !important; left: auto !important; }
        .dashboard-page .content, .dashboard-page .container-fluid { box-sizing: border-box !important; width: 100% !important; max-width: none !important; }
        .dashboard-page .row { width: 100%; }
        @media (max-width: 991.98px) { .dashboard-page .main-panel { width: 100% !important; float: none !important; } }

        .dashboard-chart-host { position: relative; height: 260px !important; min-height: 260px !important; max-height: 260px !important; overflow: hidden; }
        .dashboard-chart-host.tall { height: 320px !important; min-height: 320px !important; max-height: 320px !important; }
        .dashboard-chart-host canvas { display: block !important; width: 100% !important; height: 100% !important; max-height: 100% !important; }
        .dashboard-page .card:has(> .card-body > .dashboard-chart-host),
        .dashboard-page .card:has(.dashboard-chart-host) { height: auto !important; min-height: 0 !important; align-self: flex-start; }
        .dashboard-page .dashboard-chart-host.card-body { flex: none !important; }

        /* ---------- Page header ---------- */
        .page-top { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; margin-bottom: 1.75rem; }
        .page-top h1 { font-size: 1.65rem; font-weight: 800; letter-spacing: -.02em; margin: 0; color: var(--ink); }
        .page-top p { margin: .25rem 0 0; color: var(--muted); font-size: .92rem; }
        .page-top .stamp { font-size: .85rem; color: var(--ink-soft); background: var(--surface); border: 1px solid var(--line); border-radius: 999px; padding: .4rem .9rem; font-weight: 600; }

        /* ---------- Section titles ---------- */
        .section-head { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; margin: 2.25rem 0 .9rem; }
        .section-head h2 { font-size: 1.05rem; font-weight: 800; margin: 0; letter-spacing: -.01em; }
        .section-head span { font-size: .85rem; color: var(--muted); }

        /* ---------- Panels ---------- */
        .card, .panel {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .card-header { background: transparent !important; border-bottom: 1px solid var(--line) !important; padding: 1.1rem 1.35rem !important; }
        .card-title, .panel h5, .card-body > h5 { font-weight: 800; font-size: 1rem; color: var(--ink); margin: 0; letter-spacing: -.01em; }
        .card-body { padding: 1.35rem; }
        .card-body > h5 { margin-bottom: 1rem; }
        .panel { padding: 1.35rem; }
        .panel h5 { margin-bottom: 1rem; }

        /* ---------- Hero KPI strip: one connected panel, hero figure first ---------- */
        .kpi-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
        .kpi-strip > [class*="col-"] { width: auto; max-width: none; padding: 0; }
        .kpi-card { height: 100%; padding: 1.5rem 1.6rem; border-right: 1px solid var(--line); position: relative; background: transparent; }
        .kpi-strip > [class*="col-"]:last-child .kpi-card { border-right: 0; }
        .kpi-card::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px; background: var(--brand); }
        .kpi-card.border-primary::before { background: var(--info-color); }
        .kpi-card.border-success::before { background: var(--success-color); }
        .kpi-card.border-danger::before { background: var(--danger-color); }
        .kpi-card.border-warning::before { background: var(--warning-color); }
        .kpi-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex: none; }
        .kpi-icon.bg-primary { background: var(--info-color) !important; }
        .kpi-icon.bg-success { background: var(--success-color) !important; }
        .kpi-icon.bg-danger { background: var(--danger-color) !important; }
        .kpi-icon.bg-warning { background: var(--warning-color) !important; }
        .kpi-label { font-size: .82rem; color: var(--muted); font-weight: 600; margin-bottom: .3rem; line-height: 1.3; }
        .kpi-value { font-size: 1.6rem; font-weight: 800; letter-spacing: -.03em; color: var(--ink); font-variant-numeric: tabular-nums; line-height: 1.15; }
        @media (max-width: 1199.98px) {
            .kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .kpi-strip > [class*="col-"]:nth-child(2) .kpi-card { border-right: 0; }
            .kpi-strip > [class*="col-"]:nth-child(-n+2) .kpi-card { border-bottom: 1px solid var(--line); }
        }
        @media (max-width: 575.98px) {
            .kpi-strip { grid-template-columns: 1fr; }
            .kpi-card { border-right: 0 !important; border-bottom: 1px solid var(--line); }
            .kpi-strip > [class*="col-"]:last-child .kpi-card { border-bottom: 0; }
        }

        /* ---------- Finance summary cards (filled by dashboard.js) ---------- */
        #financeSummaryCards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin: 1rem 0 0; }
        #financeSummaryCards > [class*="col-"] { width: auto; max-width: none; padding: 0; }
        #financeSummaryCards .card, #financeSummaryCards .summary-card { padding: 1rem 1.2rem; height: 100%; }
        #financeSummaryCards:empty { display: none; }
        @media (max-width: 1100px) { #financeSummaryCards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 575.98px) { #financeSummaryCards { grid-template-columns: 1fr; } }

        /* ---------- Alerts ---------- */
        #financeAlerts:empty::before { content: 'No alerts right now.'; color: var(--muted); font-size: .9rem; }
        #financeAlerts .alert { border-radius: 10px; border: 1px solid var(--line); border-left-width: 4px; font-size: .9rem; margin-bottom: .6rem; padding: .75rem 1rem; }
        #financeAlerts .alert:last-child { margin-bottom: 0; }

        /* ---------- Payables callout ---------- */
        .alert-card { background: var(--brand-deep); color: #fff; border-radius: var(--radius); padding: 2rem 1.75rem; box-shadow: var(--shadow); }
        .alert-card h4 { font-size: 1rem; font-weight: 700; margin: 0 0 .25rem; }
        .alert-card p { color: #b9d4d1 !important; font-size: .88rem; margin-bottom: 1.5rem !important; }
        .alert-card h2 { font-size: 2.1rem !important; font-weight: 800; letter-spacing: -.03em; font-variant-numeric: tabular-nums; }
        .alert-card i { color: #7fd1c7 !important; opacity: 1 !important; font-size: 2rem !important; }

        /* ---------- Retention stats ---------- */
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: .75rem; margin-bottom: 1.5rem; }
        .stat-grid > div { background: var(--canvas); border-radius: 10px; padding: .85rem 1rem; font-size: .82rem; color: var(--muted); font-weight: 600; display: flex; flex-direction: column; gap: .2rem; }
        .stat-grid b { font-size: 1.15rem; color: var(--ink); font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
        .stat-grid .is-warn b { color: var(--danger-color); }
        .panel h6 { font-weight: 800; font-size: .9rem; margin: 0 0 .6rem; }
        #retentionReminders:empty::before { content: 'No releases due soon.'; color: var(--muted); font-size: .88rem; }

        /* ---------- Cheque filters ---------- */
        .filter-bar { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: .6rem; margin-bottom: 1rem; }
        .filter-bar .form-select, .filter-bar .form-control { border-radius: 8px; border-color: var(--line); font-size: .88rem; }
        .filter-bar .btn-primary { background: var(--brand); border-color: var(--brand); border-radius: 8px; font-weight: 700; }
        .filter-bar .btn-primary:hover { background: var(--brand-deep); border-color: var(--brand-deep); }
        .cheque-totals { display: flex; flex-wrap: wrap; gap: .75rem 2rem; margin-bottom: 1rem; font-size: .9rem; color: var(--muted); font-weight: 600; }
        .cheque-totals b { color: var(--ink); font-weight: 800; font-variant-numeric: tabular-nums; }

        /* ---------- Tables ---------- */
        .table { margin: 0; font-size: .9rem; }
        .table thead th { font-size: .8rem; font-weight: 700; color: var(--muted); border-bottom: 1px solid var(--line); background: transparent; white-space: nowrap; padding: .7rem .85rem; }
        .table td { padding: .75rem .85rem; border-color: var(--line); font-variant-numeric: tabular-nums; vertical-align: middle; }
        .table-hover tbody tr:hover { background: var(--brand-tint); }
        .table-responsive { max-height: 420px; overflow: auto; }

        .btn-primary { --bs-btn-bg: var(--brand); --bs-btn-border-color: var(--brand); --bs-btn-hover-bg: var(--brand-deep); --bs-btn-hover-border-color: var(--brand-deep); }
        :focus-visible { outline: 2px solid var(--brand); outline-offset: 2px; }
    </style>
</head>
<body class="dashboard-page">
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>

            <div class="content">
                <div class="container-fluid p-0">

                    <!-- Page header -->
                    <div class="page-top">
                        <div>
                            <h1>Financial Dashboard</h1>
                            <p>Cash, costs, retention and cheques across all projects</p>
                        </div>
                        <div class="stamp"><i class="far fa-calendar me-2"></i><span id="dashDate"></span></div>
                    </div>

                    <!-- Headline KPIs -->
                    <div class="kpi-strip">
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-primary">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="kpi-icon bg-primary text-white"><i class="fas fa-brush"></i></div>
                                    <div>
                                        <div class="kpi-label">Active projects</div>
                                        <div class="kpi-value" id="kpi-active-projects">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-success">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="kpi-icon bg-success text-white"><i class="fas fa-arrow-down"></i></div>
                                    <div>
                                        <div class="kpi-label">Realized payments this month</div>
                                        <div class="kpi-value" id="kpi-total-income">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-danger">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="kpi-icon bg-danger text-white"><i class="fas fa-arrow-up"></i></div>
                                    <div>
                                        <div class="kpi-label">Recognized costs this month</div>
                                        <div class="kpi-value" id="kpi-total-expenses">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-warning" id="kpi-profit-card">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="kpi-icon bg-warning text-white" id="kpi-profit-icon"><i class="fas fa-chart-pie"></i></div>
                                    <div>
                                        <div class="kpi-label">Recognized gross profit</div>
                                        <div class="kpi-value" id="kpi-net-profit">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary cards (filled by script) -->
                    <div class="row g-3" id="financeSummaryCards"></div>

                    <!-- Trend + alerts -->
                    <div class="section-head"><h2>Cash flow</h2><span>Last 6 months</span></div>
                    <div class="row g-4">
                        <div class="col-12 col-xl-8">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Receipts vs recognized costs</h5>
                                </div>
                                <div class="card-body dashboard-chart-host tall">
                                    <canvas id="trendLineChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-4 d-flex flex-column gap-4">
                            <div class="alert-card d-flex flex-column justify-content-center align-items-center text-center flex-grow-1">
                                <i class="fas fa-exclamation-circle mb-3"></i>
                                <h4>Pending supplier payments</h4>
                                <p>Total outstanding balance to suppliers</p>
                                <h2 class="mb-0" id="alert-pending-payables">Rs. 0.00</h2>
                            </div>
                            <div class="card">
                                <div class="card-body">
                                    <h5>Financial alerts</h5>
                                    <div id="financeAlerts"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Projects -->
                    <div class="section-head"><h2>Projects</h2><span>Budget, spend and profitability</span></div>
                    <div class="row g-4">
                        <div class="col-12 col-xl-7">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h5 class="card-title mb-0">Ongoing projects snapshot</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Project</th>
                                                    <th>Budget</th>
                                                    <th>Spent</th>
                                                    <th>Income</th>
                                                    <th>P&amp;L</th>
                                                </tr>
                                            </thead>
                                            <tbody id="ongoing-projects-tbody">
                                                <tr><td colspan="5" class="text-center text-muted">Loading projects...</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-xl-5">
                            <div class="card">
                                <div class="card-header"><h5 class="card-title mb-0">Budget vs spent (ongoing)</h5></div>
                                <div class="card-body dashboard-chart-host">
                                    <canvas id="projectsBarChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card">
                                <div class="card-header"><h5 class="card-title mb-0">Project profitability</h5></div>
                                <div class="card-body dashboard-chart-host">
                                    <canvas id="projectProfitChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card">
                                <div class="card-header"><h5 class="card-title mb-0">Monthly labour cost</h5></div>
                                <div class="card-body dashboard-chart-host">
                                    <canvas id="labourMonthlyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Costs -->
                    <div class="section-head"><h2>Costs</h2><span>Where the money goes</span></div>
                    <div class="row g-4">
                        <div class="col-12 col-lg-6">
                            <div class="card">
                                <div class="card-header"><h5 class="card-title mb-0">Global expense breakdown</h5></div>
                                <div class="card-body dashboard-chart-host">
                                    <canvas id="expensePieChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="card">
                                <div class="card-header"><h5 class="card-title mb-0">Incoming and outgoing cheques</h5></div>
                                <div class="card-body dashboard-chart-host">
                                    <canvas id="chequeSummaryChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Retention -->
                    <div class="section-head"><h2>Retention</h2><span>Held, due and received</span></div>
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="panel">
                                <div class="stat-grid">
                                    <div>Total held <b id="globalRetentionHeld">Rs. 0.00</b></div>
                                    <div>Upcoming (30 days) <b id="globalRetentionUpcoming">Rs. 0.00</b></div>
                                    <div>Eligible (incl. overdue) <b id="globalRetentionEligible">Rs. 0.00</b></div>
                                    <div class="is-warn">Overdue <b id="globalRetentionOverdue">Rs. 0.00</b></div>
                                    <div>Claims submitted <b id="globalRetentionClaims">Rs. 0.00</b></div>
                                    <div>Received <b id="globalRetentionReceived">Rs. 0.00</b></div>
                                    <div>Remaining <b id="globalRetentionRemaining">Rs. 0.00</b></div>
                                </div>

                                <div class="row g-4">
                                    <div class="col-12 col-xl-4">
                                        <h6>Upcoming release reminders</h6>
                                        <div id="retentionReminders" class="mb-3"></div>
                                        <div class="dashboard-chart-host mt-3">
                                            <canvas id="retentionOverviewChart"></canvas>
                                        </div>
                                    </div>
                                    <div class="col-12 col-xl-8">
                                        <h6>By project</h6>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr><th>Project</th><th>Held</th><th>Received</th><th>Remaining</th></tr>
                                                </thead>
                                                <tbody id="retentionProjectRows"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cheques -->
                    <div class="section-head"><h2>Incoming cheque register</h2><span>Filter by project, status and date</span></div>
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="panel">
                                <div class="filter-bar">
                                    <select id="chequeReportProject" class="form-select"><option value="">All projects</option></select>
                                    <select id="chequeReportStatus" class="form-select">
                                        <option value="">All statuses</option>
                                        <option value="Open">Pending incoming</option>
                                        <option>Received</option>
                                        <option>Deposited</option>
                                        <option>Pending</option>
                                        <option>Realized</option>
                                        <option>Bounced</option>
                                        <option>Cancelled</option>
                                    </select>
                                    <select id="chequeReportBasis" class="form-select">
                                        <option value="received">Received date</option>
                                        <option value="realized">Realized date</option>
                                    </select>
                                    <input id="chequeReportFrom" type="date" class="form-control" aria-label="From date">
                                    <input id="chequeReportTo" type="date" class="form-control" aria-label="To date">
                                    <button id="filterChequeReport" class="btn btn-primary">Filter</button>
                                </div>

                                <div class="cheque-totals">
                                    <span>Pending incoming <b id="globalChequePending">Rs. 0.00</b></span>
                                    <span>Realized in selection <b id="globalChequeRealized">Rs. 0.00</b></span>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr><th>Project</th><th>Client</th><th>Cheque</th><th>Bank</th><th>Received</th><th>Realized</th><th>Amount</th><th>Status</th></tr>
                                        </thead>
                                        <tbody id="chequeReportRows"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/receivables_dashboard.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/dashboard.js'); ?>"></script>
    <script>
        (function () {
            var el = document.getElementById('dashDate');
            if (el) el.textContent = new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        })();
    </script>
</body>
</html>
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
    <style>
        :root {
            --primary-color: #3b82f6;
            --primary-hover: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #0ea5e9;
            --border-color: rgba(226, 232, 240, 0.8);
            --bg-light: #f1f5f9;
            --card-bg: rgba(255, 255, 255, 0.85);
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 10px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.01);
            --shadow-glow: 0 0 15px rgba(59, 130, 246, 0.3);
            --glass-border: 1px solid rgba(255, 255, 255, 0.4);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', 'Outfit', sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem; } }
        
        .page-header { 
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); 
            border-radius: 16px; 
            box-shadow: 0 10px 30px -10px rgba(15, 23, 42, 0.5); 
            margin-bottom: 2rem; 
            padding: 2rem 2.5rem; 
            color: #fff; 
            position: relative;
            overflow: hidden;
        }
        .page-header::after {
            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
            opacity: 0.5; pointer-events: none;
        }
        .page-header .title-section h1 { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.025em; margin: 0; }
        .page-header .title-section p { font-size: 0.95rem; color: #cbd5e1; margin: 0.5rem 0 0; font-weight: 400; }
        
        .kpi-card { 
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 16px; 
            padding: 1.75rem; 
            border: var(--glass-border); 
            box-shadow: var(--shadow-sm); 
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .kpi-card::before {
            content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 4px;
            background: var(--primary-color); opacity: 0.8; transition: width 0.3s ease;
        }
        .kpi-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); }
        .kpi-card:hover::before { width: 6px; }
        
        .kpi-card.border-primary::before { background: var(--primary-color); }
        .kpi-card.border-success::before { background: var(--success-color); }
        .kpi-card.border-danger::before { background: var(--danger-color); }
        .kpi-card.border-warning::before { background: var(--warning-color); }
        
        .kpi-icon { 
            width: 52px; height: 52px; border-radius: 14px; 
            display: flex; align-items: center; justify-content: center; font-size: 1.4rem; 
            transition: transform 0.3s ease;
        }
        .kpi-card:hover .kpi-icon { transform: scale(1.1) rotate(5deg); }
        
        .kpi-label { font-size: 0.8rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.5rem; }
        .kpi-value { font-size: 1.85rem; font-weight: 800; color: var(--text-dark); margin-bottom: 0; letter-spacing: -0.025em; }
        
        .card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            border: var(--glass-border);
            box-shadow: var(--shadow-sm);
            transition: box-shadow 0.3s ease;
        }
        .card:hover { box-shadow: var(--shadow-md); }
        .card-header { background: transparent !important; padding: 1.5rem 1.5rem 1rem; border-bottom: 1px solid var(--border-color) !important; }
        .card-title { font-weight: 700; color: var(--text-dark); font-size: 1.1rem; }
        
        .alert-card {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
            color: white; border-radius: 16px; padding: 2rem;
            box-shadow: 0 10px 25px -5px rgba(239, 68, 68, 0.4);
            transition: transform 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .alert-card::after {
            content: ''; position: absolute; top: -50%; right: -50%; width: 200%; height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 60%);
            pointer-events: none;
        }
        .alert-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px -5px rgba(239, 68, 68, 0.5); }
    </style>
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
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="fas fa-chart-line me-2"></i>Financial Dashboard</h1>
                                <p class="text-white-50 mb-0 mt-1">Global view of financial health and project status</p>
                            </div>
                        </div>
                    </div>


                    <div class="row g-4 mb-4"><div class="col-12"><div class="data-card p-3"><h5>Retention dashboard</h5><div class="row g-2 mb-3"><div class="col-md-3">Total held: <b id="globalRetentionHeld">Rs. 0.00</b></div><div class="col-md-3">Upcoming (30 days): <b id="globalRetentionUpcoming">Rs. 0.00</b></div><div class="col-md-3">Eligible (incl. overdue): <b id="globalRetentionEligible">Rs. 0.00</b></div><div class="col-md-3">Overdue: <b id="globalRetentionOverdue">Rs. 0.00</b></div><div class="col-md-3">Claims submitted: <b id="globalRetentionClaims">Rs. 0.00</b></div><div class="col-md-3">Received: <b id="globalRetentionReceived">Rs. 0.00</b></div><div class="col-md-3">Remaining: <b id="globalRetentionRemaining">Rs. 0.00</b></div></div><h6>Upcoming release reminders</h6><div id="retentionReminders" class="mb-3"></div><div class="table-responsive"><table class="table"><thead><tr><th>Project</th><th>Held</th><th>Received</th><th>Remaining</th></tr></thead><tbody id="retentionProjectRows"></tbody></table></div></div></div></div>
                    <div class="row g-4 mb-4"><div class="col-12"><div class="data-card p-3"><h5>Incoming cheque register</h5><div class="row g-2 mb-3"><div class="col-md-2"><select id="chequeReportProject" class="form-select"><option value="">All projects</option></select></div><div class="col-md-2"><select id="chequeReportStatus" class="form-select"><option value="">All statuses</option><option value="Open">Pending incoming</option><option>Received</option><option>Deposited</option><option>Pending</option><option>Realized</option><option>Bounced</option><option>Cancelled</option></select></div><div class="col-md-2"><select id="chequeReportBasis" class="form-select"><option value="received">Received date</option><option value="realized">Realized date</option></select></div><div class="col-md-2"><input id="chequeReportFrom" type="date" class="form-control"></div><div class="col-md-2"><input id="chequeReportTo" type="date" class="form-control"></div><div class="col-md-2"><button id="filterChequeReport" class="btn btn-primary">Filter</button></div></div><p>Pending incoming: <b id="globalChequePending">Rs. 0.00</b> &middot; Realized in selection: <b id="globalChequeRealized">Rs. 0.00</b></p><div class="table-responsive"><table class="table"><thead><tr><th>Project</th><th>Client</th><th>Cheque</th><th>Bank</th><th>Received</th><th>Realized</th><th>Amount</th><th>Status</th></tr></thead><tbody id="chequeReportRows"></tbody></table></div></div></div></div>

                    <div class="row g-3 mb-4" id="financeSummaryCards"></div>
                    <div class="card border-0 shadow-sm mb-4"><div class="card-body"><h5>Financial alerts</h5><div id="financeAlerts"></div></div></div>
                    <div class="row g-4 mb-4"><div class="col-lg-6"><div class="card h-100"><div class="card-body"><h5>Monthly labour cost</h5><div style="height:260px"><canvas id="labourMonthlyChart"></canvas></div></div></div><div class="col-lg-6"><div class="card h-100"><div class="card-body"><h5>Project profitability</h5><div style="height:260px"><canvas id="projectProfitChart"></canvas></div></div></div></div>
                    <div class="row g-4 mb-4"><div class="col-lg-6"><div class="card h-100"><div class="card-body"><h5>Retention overview</h5><div style="height:260px"><canvas id="retentionOverviewChart"></canvas></div></div></div><div class="col-lg-6"><div class="card h-100"><div class="card-body"><h5>Incoming and outgoing cheques</h5><div style="height:260px"><canvas id="chequeSummaryChart"></canvas></div></div></div></div>
                    <!-- KPI Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-primary">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-primary text-white me-3">
                                        <i class="fas fa-brush"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Active Projects</div>
                                        <div class="kpi-value" id="kpi-active-projects">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-success">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-success text-white me-3">
                                        <i class="fas fa-arrow-down"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Realized Payments (This Month)</div>
                                        <div class="kpi-value" id="kpi-total-income">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-danger">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-danger text-white me-3">
                                        <i class="fas fa-arrow-up"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Recognized Costs (This Month)</div>
                                        <div class="kpi-value" id="kpi-total-expenses">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-warning" id="kpi-profit-card">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-warning text-white me-3" id="kpi-profit-icon">
                                        <i class="fas fa-chart-pie"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Recognized Gross Profit</div>
                                        <div class="kpi-value" id="kpi-net-profit">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <!-- Revenue vs Expense Line Chart -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom pt-4 pb-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-chart-line me-2 text-primary"></i>Receipts vs Recognized Costs (Last 6 Months)</h5>
                                </div>
                                <div class="card-body" style="position: relative; height: 320px; width: 100%;">
                                    <canvas id="trendLineChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4 mb-4">
                        <!-- Expense Breakdown Pie Chart -->
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom pt-4 pb-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-chart-pie me-2 text-warning"></i>Global Expense Breakdown</h5>
                                </div>
                                <div class="card-body" style="position: relative; height: 260px; width: 100%;">
                                    <canvas id="expensePieChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Ongoing Projects Budget vs Spent Bar Chart -->
                        <div class="col-12 col-lg-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom pt-4 pb-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-chart-bar me-2 text-info"></i>Budget vs Spent (Ongoing)</h5>
                                </div>
                                <div class="card-body" style="position: relative; height: 260px; width: 100%;">
                                    <canvas id="projectsBarChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Ongoing Projects Table -->
                        <div class="col-12 col-lg-8">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom pt-4 pb-3">
                                    <h5 class="card-title mb-0 fw-bold"><i class="fas fa-building me-2 text-primary"></i>Ongoing Projects Snapshot</h5>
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
                                                    <th>P&L</th>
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

                        <!-- Alert Card: Pending Supplier Payments -->
                        <div class="col-12 col-lg-4">
                            <div class="alert-card h-100 d-flex flex-column justify-content-center align-items-center text-center">
                                <i class="fas fa-exclamation-circle fa-3x mb-3 text-white opacity-75"></i>
                                <h4 class="text-white fw-bold mb-1">Pending Supplier Payments</h4>
                                <p class="text-white-50 mb-4">Total outstanding balance to suppliers</p>
                                <h2 class="display-5 fw-bold text-white mb-0" id="alert-pending-payables">Rs. 0.00</h2>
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
</body>
</html>

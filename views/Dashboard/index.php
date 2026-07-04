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
    <title>Financial Dashboard - <?php echo APP_NAME; ?></title>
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
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem; } }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .page-header-content { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .page-header .title-section h1 { font-size: 1.5rem; font-weight: 700; margin: 0; }
        .page-header .title-section p { font-size: 0.9rem; opacity: 0.9; margin: 0.25rem 0 0; }
        .kpi-card { 
            background: #fff; border-radius: 12px; padding: 1.5rem; 
            border: 1px solid #e2e8f0; box-shadow: var(--shadow-sm); 
            transition: transform 0.2s; height: 100%;
        }
        .kpi-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-md); }
        .kpi-icon { 
            width: 48px; height: 48px; border-radius: 12px; 
            display: flex; align-items: center; justify-content: center; font-size: 1.5rem; 
        }
        .kpi-label { font-size: 0.875rem; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.5rem; }
        .kpi-value { font-size: 1.75rem; font-weight: 700; color: #1e293b; margin-bottom: 0; }
        
        .alert-card {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white; border-radius: 12px; padding: 1.5rem;
            box-shadow: 0 10px 15px -3px rgba(220, 38, 38, 0.3);
        }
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

                    <!-- KPI Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-bottom border-4 border-primary">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-primary bg-opacity-10 text-primary me-3">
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
                            <div class="kpi-card border-bottom border-4 border-success">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-success bg-opacity-10 text-success me-3">
                                        <i class="fas fa-arrow-down"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Income (This Month)</div>
                                        <div class="kpi-value" id="kpi-total-income">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-bottom border-4 border-danger">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-danger bg-opacity-10 text-danger me-3">
                                        <i class="fas fa-arrow-up"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Expenses (This Month)</div>
                                        <div class="kpi-value" id="kpi-total-expenses">Rs. 0.00</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="kpi-card border-bottom border-4" id="kpi-profit-card">
                                <div class="d-flex align-items-center">
                                    <div class="kpi-icon bg-light text-dark me-3" id="kpi-profit-icon">
                                        <i class="fas fa-chart-pie"></i>
                                    </div>
                                    <div>
                                        <div class="kpi-label">Overall Profit/Loss</div>
                                        <div class="kpi-value" id="kpi-net-profit">Rs. 0.00</div>
                                    </div>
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
    <script src="<?php echo ajax_asset('js/dashboard.js'); ?>"></script>
</body>
</html>

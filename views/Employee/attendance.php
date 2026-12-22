<?php
session_start();
require_once '../../classes/Includes.php';
requirePagePermission('View');

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Attendance - <?php echo APP_NAME; ?></title>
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

        .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .attendance-table th, .attendance-table td { text-align: center; vertical-align: middle; padding: 0.5rem; min-width: 40px; }
        .attendance-table th.emp-name { text-align: left; position: sticky; left: 0; background: #fff; z-index: 10; min-width: 150px; box-shadow: 2px 0 5px rgba(0,0,0,0.05); }
        .attendance-table td.emp-name { text-align: left; position: sticky; left: 0; background: #fff; z-index: 10; font-weight: 500; box-shadow: 2px 0 5px rgba(0,0,0,0.05); }
        .attendance-cell { cursor: pointer; border-radius: 4px; transition: all 0.2s; }
        .attendance-cell:hover { background-color: #f1f5f9; }
        .att-present { color: var(--success-color); font-weight: bold; }
        .att-half { color: var(--warning-color); font-weight: bold; }
        .att-absent { color: var(--danger-color); font-weight: bold; }
        .att-none { color: #cbd5e1; }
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
                        <div class="page-header-content">
                            <div class="title-section">
                                <h1>Employee Attendance</h1>
                                <p>Mark daily attendance for all employees</p>
                            </div>
                            <div class="action-section">
                                <form method="GET" class="d-flex align-items-center gap-2">
                                    <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <?php for($i=1; $i<=12; $i++): ?>
                                            <option value="<?= $i ?>" <?= $i == $month ? 'selected' : '' ?>><?= date("F", mktime(0, 0, 0, $i, 1)) ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                                        <?php for($i=date('Y')-2; $i<=date('Y')+1; $i++): ?>
                                            <option value="<?= $i ?>" <?= $i == $year ? 'selected' : '' ?>><?= $i ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="data-card mb-3 p-3"><h5>Labour report</h5><div class="row g-2"><div class="col-md-2"><input type="date" id="reportFrom" class="form-control" value="<?= sprintf('%04d-%02d-01',$year,$month) ?>"></div><div class="col-md-2"><input type="date" id="reportTo" class="form-control" value="<?= sprintf('%04d-%02d-%02d',$year,$month,$daysInMonth) ?>"></div><div class="col-md-3"><select id="reportProject" class="form-select"><option value="">All projects</option></select></div><div class="col-md-3"><select id="reportEmployee" class="form-select"><option value="">All employees</option></select></div><div class="col-md-2"><button id="loadLabourReport" class="btn btn-primary">Show</button></div></div><div class="mt-2"><label>Group totals by </label><select id="labourGroup" class="form-select form-select-sm d-inline-block w-auto"><option value="day">Day</option><option value="week">Week</option><option value="month">Month</option><option value="employee">Employee</option><option value="project">Project</option></select></div><div id="labourGrouped" class="mt-2"></div><p class="mt-2">Total labour cost: Rs. <strong id="reportTotal">0.00</strong></p><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Employee</th><th>Project</th><th>Type</th><th>Rate</th><th>OT</th><th>Cost</th></tr></thead><tbody id="labourReportRows"></tbody></table></div></div>
                    <div class="data-card">
                        <div class="data-card-body p-0 table-responsive">
                            <table class="table attendance-table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th class="emp-name">Employee</th>
                                        <?php for($d=1; $d<=$daysInMonth; $d++): ?>
                                            <th><?= $d ?></th>
                                        <?php endfor; ?>
                                    </tr>
                                </thead>
                                <tbody id="attendanceGrid">
                                    <tr><td colspan="<?= $daysInMonth + 1 ?>" class="text-center py-4">Loading attendance data...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Modal -->
    <div class="modal fade" id="attendanceModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mark Attendance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="attModalDate" class="text-muted text-center mb-3 fs-5"></p>
                    <input type="hidden" id="attEmpId">
                    <input type="hidden" id="attDate">
                    <div class="row g-4">
                        <div class="col-md-7">
                            <h6 class="fw-bold mb-3">Attendance</h6>
                            <div class="row g-3">
                                <div class="col-md-12"><label class="form-label">Project</label><select id="attProject" class="form-select"><option value="">Select project</option></select></div>
                                <div class="col-md-4"><label class="form-label">Daily rate</label><input id="attDailyRate" type="number" step="0.01" min="0" class="form-control"></div>
                                <div class="col-md-4"><label class="form-label">OT rate</label><input id="attOtRate" type="number" step="0.01" min="0" class="form-control"></div>
                                <div class="col-md-4"><label for="attOtHours" class="form-label">OT Hours</label><input type="number" step="0.5" min="0" class="form-control" id="attOtHours" value="0"></div>
                                <div class="col-md-12"><label class="form-label">Remarks</label><input id="attNotes" class="form-control"></div>
                                <div class="col-md-4 d-grid"><button type="button" class="btn btn-outline-success" onclick="saveAttendance('present')"><i class="fas fa-check-circle me-2"></i> Present</button></div>
                                <div class="col-md-4 d-grid"><button type="button" class="btn btn-outline-warning" onclick="saveAttendance('half_day')"><i class="fas fa-adjust me-2"></i> Half Day</button></div>
                                <div class="col-md-4 d-grid"><button type="button" class="btn btn-outline-danger" onclick="saveAttendance('absent')"><i class="fas fa-times-circle me-2"></i> Absent</button></div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <h6 class="fw-bold mb-3">Give advance</h6>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label">Advance amount</label><input id="advAmount" type="number" step="0.01" min="0" class="form-control" placeholder="0.00"></div>
                                <div class="col-md-6"><label class="form-label">Payment method</label><select id="advMethod" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option></select></div>
                                <div class="col-md-12"><label class="form-label">Reference</label><input id="advRef" class="form-control"></div>
                                <div class="col-md-12"><label class="form-label">Advance notes</label><input id="advNotes" class="form-control"></div>
                                <div class="col-md-12 d-grid"><button type="button" class="btn btn-outline-primary" onclick="saveAdvance()"><i class="fas fa-hand-holding-usd me-2"></i> <span id="advBtnText">Save Advance</span></button></div>
                                <div class="col-md-12 d-none" id="advCancelEdit"><button type="button" class="btn btn-sm btn-link p-0" onclick="resetAdvanceForm()">Cancel edit</button></div>
                                <div class="col-md-12"><div class="small text-muted mb-1">Outstanding advance: <strong id="advOutstanding">Rs. 0.00</strong></div><div id="advList" class="small"></div></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?= BASE_URL ?>Ajax/js/attendance.js?v=<?= time() ?>"></script>
    <script>
        const CURRENT_MONTH = <?= $month ?>;
        const CURRENT_YEAR = <?= $year ?>;
        const DAYS_IN_MONTH = <?= $daysInMonth ?>;
    </script>
</body>
</html>

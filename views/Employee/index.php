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
    <title>Employees - <?php echo APP_NAME; ?></title>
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
                                <h1><i class="fas fa-users me-2"></i>Employees</h1>
                                <p class="text-white-50 mb-0 mt-1">Manage workforce, roles, and wage rates</p>
                            </div>
                            <div class="action-section">
                                <?php if(hasPagePermission('Create')): ?>
                                <button class="btn btn-light text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#employeeModal">
                                    <i class="fas fa-plus me-2"></i>Add Employee
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-body">
                                    <div class="table-responsive">
                                        <table id="employeesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Name & Status</th>
                                                    <th>Role</th>
                                                    <th>Phone</th>
                                                    <th>Salary Details</th>
                                                    <th class="text-end">Actions</th>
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

        </div>
    </div>

    <!-- Employee Modal -->
    <div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="employeeForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="employeeModalLabel">
                            <i class="fas fa-user-plus me-2"></i>Add Employee
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="employee_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="emp_name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="emp_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="emp_phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="emp_phone">
                            </div>
                            <div class="col-md-6">
                                <label for="emp_nic" class="form-label">NIC / ID No</label>
                                <input type="text" class="form-control" id="emp_nic">
                            </div>
                            <div class="col-md-12">
                                <label for="emp_role" class="form-label">Role / Designation</label>
                                <input type="text" class="form-control" id="emp_role" placeholder="e.g. Mason, Helper, Supervisor">
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="col-md-6">
                                <label for="emp_salary_type" class="form-label">Salary Type</label>
                                <select class="form-select" id="emp_salary_type">
                                    <option value="daily">Daily Wage</option>
                                    <option value="monthly">Monthly Salary</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="emp_rate" class="form-label">Rate / Amount (Rs.)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="emp_rate" value="0.00">
                            </div>
                            <div class="col-md-6"><label class="form-label">Category</label><select id="emp_category" class="form-select"><option value="skilled">Skilled</option><option value="unskilled">Unskilled</option><option value="other">Other</option></select></div><div class="col-md-6"><label class="form-label">Daily rate</label><input type="number" id="emp_daily_rate" class="form-control" step="0.01" min="0"></div>
                            <div class="col-md-6">
                                <label for="emp_ot_rate" class="form-label">OT Rate (Rs./Hr)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="emp_ot_rate" value="0.00">
                            </div>
                            
                            <div class="col-md-6 mt-3">
                                <label for="emp_status" class="form-label">Status</label>
                                <select class="form-select" id="emp_status">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveEmployeeBtn">
                            <i class="fas fa-save me-1"></i>Save Employee
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/employee.js'); ?>"></script>
</body>
</html>

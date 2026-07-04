<?php
require_once __DIR__ . '/../../classes/Includes.php';
requirePagePermission('View');

// Get user counts
$companyId = $_SESSION['company_id'] ?? 1;
$user = new User();
$stats = $user->getStatistics($companyId);
$totalUsers = $stats['total_users'] ?? 0;
$activeUsers = $stats['active_users'] ?? 0;
$inactiveUsers = $stats['inactive_users'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - User Management</title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #dc2626;
            --primary-hover: #b91c1c;
            --secondary-color: #64748b;
            --success-color: #059669;
            --danger-color: #dc2626;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem; } }
        .page-header { background: #fff; border-radius: 8px; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; padding: 1.25rem 1.5rem; border-left: 4px solid var(--primary-color); }
        .page-header-content { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .page-header .title-section h1 { font-size: 1.25rem; font-weight: 600; color: var(--text-dark); margin: 0; }
        .page-header .title-section p { font-size: 0.875rem; color: var(--text-muted); margin: 0.25rem 0 0; }
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: #fff; border-radius: 8px; padding: 1.25rem; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem; }
        .stat-card .icon { width: 48px; height: 48px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
        .stat-card .icon.primary { background: rgba(220, 38, 38, 0.1); color: var(--primary-color); }
        .stat-card .icon.success { background: rgba(5, 150, 105, 0.1); color: var(--success-color); }
        .stat-card .icon.secondary { background: rgba(100, 116, 139, 0.1); color: var(--secondary-color); }
        .stat-card .details h3 { font-size: 1.5rem; font-weight: 700; margin: 0; color: var(--text-dark); }
        .stat-card .details p { font-size: 0.8125rem; color: var(--text-muted); margin: 0; }
        .data-card { background: #fff; border: 1px solid var(--border-color); border-radius: 8px; box-shadow: var(--shadow-sm); overflow: hidden; }
        .data-card-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); background-color: var(--bg-light); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 0.9375rem; font-weight: 600; color: var(--text-dark); }
        .table { margin-bottom: 0; font-size: 0.875rem; }
        .table thead th { background-color: var(--bg-light); border-bottom: 2px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 0.875rem 1rem; white-space: nowrap; }
        .table tbody td { padding: 0.875rem 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color); color: var(--text-dark); }
        .table tbody tr:hover { background-color: var(--bg-light); }
        .badge { font-size: 0.75rem; font-weight: 500; padding: 0.375rem 0.75rem; border-radius: 50px; }
        .badge-active { background-color: rgba(5, 150, 105, 0.1); color: var(--success-color); }
        .badge-inactive { background-color: rgba(100, 116, 139, 0.1); color: var(--secondary-color); }
        .btn { font-size: 0.875rem; font-weight: 500; padding: 0.5rem 1rem; border-radius: 6px; }
        .btn-primary { background-color: var(--primary-color); border-color: var(--primary-color); }
        .btn-primary:hover { background-color: var(--primary-hover); border-color: var(--primary-hover); }
        .btn-action { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px solid var(--border-color); background: #fff; color: var(--text-muted); }
        .btn-action:hover { border-color: var(--primary-color); color: var(--primary-color); background: rgba(220, 38, 38, 0.05); }
        .btn-action.danger:hover { border-color: var(--danger-color); color: var(--danger-color); background: rgba(220, 38, 38, 0.05); }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: 1rem 1.5rem; font-size: 0.875rem; }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid var(--border-color); border-radius: 6px; padding: 0.5rem 0.75rem; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--primary-color) !important; border-color: var(--primary-color) !important; color: #fff !important; border-radius: 6px; }
        .modal-header { background-color: var(--bg-light); border-bottom: 1px solid var(--border-color); }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); }
        .form-label { font-size: 0.8125rem; font-weight: 500; color: var(--text-dark); margin-bottom: 0.375rem; }
        .form-control, .form-select { font-size: 0.875rem; border-color: var(--border-color); border-radius: 6px; padding: 0.5rem 0.75rem; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid">
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="fas fa-users-cog me-2"></i>User Management</h1>
                                <p class="text-muted mb-0 mt-1">Manage system users and their access</p>
                            </div>
                            <div class="action-section">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal">
                                    <i class="fas fa-plus me-2"></i>Add New User
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="stats-row">
                        <div class="stat-card"><div class="icon primary"><i class="fas fa-users"></i></div><div class="details"><h3><?php echo $totalUsers; ?></h3><p>Total Users</p></div></div>
                        <div class="stat-card"><div class="icon success"><i class="fas fa-user-check"></i></div><div class="details"><h3><?php echo $activeUsers; ?></h3><p>Active</p></div></div>
                        <div class="stat-card"><div class="icon secondary"><i class="fas fa-user-slash"></i></div><div class="details"><h3><?php echo $inactiveUsers; ?></h3><p>Inactive</p></div></div>
                    </div>
                    <div class="data-card">
                        <div class="data-card-header">
                            <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Users List</h5>
                        </div>
                        <div class="data-card-body">
                            <div class="table-responsive">
                                <table id="usersTable" class="table table-hover" style="width:100%">
                                    <thead><tr><th>#</th><th>Username</th><th>Role</th><th>Status</th><th>Last Login</th><th>Created At</th><th class="text-end">Actions</th></tr></thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="userModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <form id="userForm" class="needs-validation" novalidate>
                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="user_id" name="user_id">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" class="form-control border-start-0 ps-0" id="username" name="username" required placeholder="Enter username">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="role_id" class="form-label">User Role</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-user-shield text-muted"></i></span>
                                <select class="form-select border-start-0 ps-0" id="role_id" name="role_id">
                                    <option value="">Select Role (Optional)</option>
                                </select>
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size: 0.75rem;">Determines user access levels</small>
                        </div>

                        <div class="mb-3" id="passwordField">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fas fa-key text-muted"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="Min 8 characters">
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size: 0.75rem;">Leave blank to keep current password when editing</small>
                        </div>

                        <div class="card p-3 border-light shadow-none bg-light mt-4">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" checked>
                                <label class="form-check-label fw-bold" for="is_active">
                                    <i class="fas fa-toggle-on text-success me-1"></i>Active User Account
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save</button></div>
                </form>
            </div>
        </div>
    </div>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/user.js'); ?>"></script>
</body>
</html>


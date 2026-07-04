<?php

require_once __DIR__ . '/../../classes/Includes.php';

// Check if user is logged in and has permission to view this page
// requirePagePermission('View');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token']; ?>">
    <title><?php echo APP_NAME; ?> - User Permissions Management</title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #f6f8fb;
            --text-main: #2b3674;
            --text-muted: #a3aed0;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
            --transition: all 0.25s ease;
        }

        body {
            background-color: #f4f7fe;
            color: var(--text-main);
            font-family: 'Outfit', sans-serif;
        }

        .content {
            margin-top: 70px;
            padding: 1.5rem;
        }

        .page-header {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1);
            margin-bottom: 2rem;
            padding: 1.5rem;
            border-left: 5px solid var(--primary-color);
        }

        .page-header h1 {
            font-size: 1.5rem;
            font-weight: 800;
            margin: 0;
            color: var(--text-main);
        }

        .filter-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            padding: 1.5rem;
        }

        .form-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 0.5rem;
            text-transform: none;
        }

        .form-select, .form-control {
            border-radius: 12px;
            border: 1px solid #e0e5f2;
            padding: 0.65rem 1rem;
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--text-main);
            background-color: #fff;
        }

        .form-select:focus, .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.1);
        }

        .input-group-text {
            background-color: transparent;
            border: 1px solid #e0e5f2;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: var(--text-muted);
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-icon-only {
            padding: 0.65rem;
            border-radius: 12px;
            border: 1px solid #e0e5f2;
            background: #fff;
            color: var(--text-main);
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-save {
            background: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 0.65rem 1.5rem;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .btn-save:hover:not(:disabled) {
            background: #3a56d4;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2);
        }

        /* Matrix Card Styles */
        .matrix-card {
            background: #fff;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
        }

        .matrix-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f4f7fe;
        }

        .matrix-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .matrix-info {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        /* Toggle Switches */
        .form-switch .form-check-input {
            width: 2.8em;
            height: 1.5em;
            cursor: pointer;
            border-color: #cbd5e0;
        }

        .form-switch .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        /* Table Styling */
        .table {
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background: #ffffff;
            border-bottom: 1px solid #e0e5f2;
            padding: 1rem;
            color: var(--text-muted);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            text-align: center;
        }

        .table thead th:first-child, .table thead th:nth-child(2) {
            text-align: left;
        }

        .table thead th .th-badge {
            display: block;
            font-size: 0.55rem;
            color: var(--text-muted);
            font-weight: 600;
            padding: 3px 10px;
            background: #f4f7fe;
            border: 1px solid #e0e5f2;
            border-radius: 6px;
            width: fit-content;
            margin: 6px auto 0;
            text-transform: capitalize;
        }

        .table thead th:nth-child(2) .th-badge {
            margin-left: 0;
        }

        .category-row {
            background: #fff !important;
            cursor: pointer;
        }

        .category-row:hover {
            background: #f8fafd !important;
        }

        .category-header {
            font-size: 0.85rem;
            font-weight: 800;
            color: var(--text-main);
            padding: 1.2rem 1rem !important;
            border-bottom: 1px solid #f4f7fe !important;
        }

        .category-header i {
            font-size: 0.7rem;
            transition: var(--transition);
        }

        .category-row.collapsed i {
            transform: rotate(-90deg);
        }

        .page-row td {
            padding: 1.2rem 1rem !important;
            border-bottom: 1px solid #f4f7fe;
            transition: var(--transition);
        }

        .page-row:hover td {
            background-color: #fcfdfe;
        }

        .page-name {
            font-weight: 700;
            color: var(--text-main);
            display: block;
            margin-bottom: 0.1rem;
        }

        .page-module {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .sticky-top {
            top: -1px;
            z-index: 100;
        }

        .empty-state {
            padding: 5rem 2rem;
            text-align: center;
        }
    </style>
</head>

<body class="animate-fade-in">
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid">
                    <!-- Header Card -->
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="fas fa-user-lock me-2"></i>User Permissions Management</h1>
                                <p class="text-muted mb-0 mt-1">Select a user to manage their permissions across pages</p>
                            </div>
                        </div>
                    </div>

                    <!-- Alert Container -->
                    <div id="alert-container" class="mb-3"></div>

                    <!-- Filter Bar -->
                    <div class="filter-card animate__animated animate__fadeInUp">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-2">
                                <label for="user_type" class="form-label">User Type</label>
                                <select class="form-select" id="user_type">
                                    <option value="0">All Roles</option>
                                    <?php
                                    $role = new Role();
                                    $roles = $role->all();
                                    foreach ($roles as $r) {
                                        echo '<option value="' . $r['id'] . '">' . htmlspecialchars($r['role_name']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="selected_user" class="form-label">Select User <span class="text-danger">*</span></label>
                                <select class="form-select" id="selected_user" required>
                                    <option value="">-- Select User --</option>
                                    <?php
                                    $user = new User();
                                    $users = $user->all($_SESSION['company_id'] ?? null);
                                    foreach ($users as $u) {
                                        $role_id = $u['role_id'] ?? 0;
                                        echo '<option value="' . $u['id'] . '" data-role="' . $role_id . '">' . htmlspecialchars($u['username']) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="search_pages" class="form-label">Search Pages</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search_pages" placeholder="Quick find page or module...">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-icon-only" id="refresh" title="Reload">
                                        <i class="fas fa-sync-alt"></i>
                                    </button>
                                    <button type="button" class="btn btn-save" id="savePermissionsBtn" disabled>
                                        <i class="fas fa-save"></i> Save Changes
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Access Matrix Card -->
                    <div class="matrix-card animate__animated animate__fadeInUp">
                        <div class="matrix-header">
                            <div class="matrix-title">
                                <i class="fas fa-key text-primary"></i> Access Matrix
                            </div>
                            <div class="d-flex align-items-center gap-4">
                                <span class="matrix-info" id="pagesCount">Showing 0 pages</span>
                                <div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
                                    <label class="form-check-label matrix-info" for="select_all">Grant All</label>
                                    <input class="form-check-input" type="checkbox" id="select_all">
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive" style="max-height: 70vh;">
                            <table id="permissionsMatrix" class="table align-middle">
                                <thead class="sticky-top">
                                    <tr>
                                        <th width="5%">ID</th>
                                        <th width="20%">PAGE & MODULE</th>
                                        <!-- ALL and Dynamic columns added by JS -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td colspan="2" class="text-center py-5">
                                            <div class="empty-state">
                                                <div class="icon-shape bg-light rounded-circle p-4 d-inline-block mb-3">
                                                    <i class="fas fa-user-lock fa-3x text-muted"></i>
                                                </div>
                                                <h5 class="text-dark fw-bold">No User Selected</h5>
                                                <p class="text-muted">Please select a user type and user to manage their permissions.</p>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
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
                </div>
            </div>
        </div>
    </div>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/user_permission.js'); ?>"></script>
</body>

</html>
<?php
require_once __DIR__ . '/../../classes/Includes.php';

// Enforce permission check for all users
requirePagePermission('View');

// Get project statistics
$companyId = $_SESSION['company_id'] ?? 1;
$project = new Project();
$stats = $project->getStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Project Management</title>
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
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: #fff; border-radius: 12px; padding: 1.25rem; border: 1px solid var(--border-color); box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 1rem; transition: transform 0.2s, box-shadow 0.2s; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgb(0 0 0 / 0.1); }
        .stat-card .icon { width: 52px; height: 52px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
        .stat-card .icon.primary { background: rgba(5, 150, 105, 0.1); color: var(--primary-color); }
        .stat-card .icon.success { background: rgba(5, 150, 105, 0.1); color: var(--success-color); }
        .stat-card .icon.secondary { background: rgba(100, 116, 139, 0.1); color: var(--secondary-color); }
        .stat-card .icon.warning { background: rgba(217, 119, 6, 0.1); color: var(--warning-color); }
        .stat-card .icon.info { background: rgba(8, 145, 178, 0.1); color: var(--info-color); }
        .stat-card .details h3 { font-size: 1.5rem; font-weight: 700; margin: 0; color: var(--text-dark); }
        .stat-card .details p { font-size: 0.8125rem; color: var(--text-muted); margin: 0; }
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
        .project-actions { display: flex; gap: 0.5rem; justify-content: flex-end; }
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
                <div class="container-fluid">
                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="fas fa-brush me-2"></i>Project Management</h1>
                                <p class="text-white-50 mb-0 mt-1">Manage construction projects, budgets, and status</p>
                            </div>
                            <div class="action-section">
                                <?php if(hasPagePermission('Create')): ?>
                                <button class="btn btn-light text-dark fw-bold" data-bs-toggle="modal" data-bs-target="#projectModal">
                                    <i class="fas fa-plus me-2"></i>Add Project
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Row -->
                    <div class="stats-row">
                        <div class="stat-card">
                            <div class="icon primary"><i class="fas fa-layer-group"></i></div>
                            <div class="details">
                                <h3 id="stat-total"><?php echo $stats['total']; ?></h3>
                                <p>Total Projects</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="icon info"><i class="fas fa-tools"></i></div>
                            <div class="details">
                                <h3 id="stat-ongoing"><?php echo $stats['ongoing']; ?></h3>
                                <p>Ongoing</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="icon success"><i class="fas fa-check-circle"></i></div>
                            <div class="details">
                                <h3 id="stat-completed"><?php echo $stats['completed']; ?></h3>
                                <p>Completed</p>
                            </div>
                        </div>
                        <div class="stat-card">
                            <div class="icon warning"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="details">
                                <h3 id="stat-budget">Rs. <?php echo $stats['total_budget']; ?></h3>
                                <p>Total Budget</p>
                            </div>
                        </div>
                    </div>

                    <!-- Data Table Card -->
                    <div class="data-card">
                        <div class="data-card-header">
                            <h5 class="mb-0 fw-bold"><i class="fas fa-list me-2"></i>Projects List</h5>
                            <div class="d-flex gap-2">
                                <select id="statusFilter" class="form-select form-select-sm" style="width: 150px;">
                                    <option value="">All Statuses</option>
                                    <option value="planned">Planned</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="completed">Completed</option>
                                    <option value="on_hold">On Hold</option>
                                </select>
                            </div>
                        </div>
                        <div class="data-card-body">
                            <div class="table-responsive">
                                <table id="projectsTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Project Name</th>
                                            <th>Client Name</th>
                                            <th>Location</th>
                                            <th>Budget</th>
                                            <th>Status</th>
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

    <!-- Project Modal -->
    <div class="modal fade" id="projectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="projectForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="projectModalLabel">
                            <i class="fas fa-brush me-2"></i>Add New Project
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="project_id" name="id">
                        
                        <div class="section-title mb-3">
                            <h6 class="text-primary fw-bold text-uppercase mb-0" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                                <i class="fas fa-info-circle me-2"></i>Project Details
                            </h6>
                            <hr class="mt-2 mb-3">
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-12">
                                <label for="name" class="form-label">Project Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" required placeholder="e.g., Downtown Commercial Complex">
                            </div>
                            <div class="col-md-6">
                                <label for="client_name" class="form-label">Client Name</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-user text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="client_name" placeholder="Client or Company">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="client_phone" class="form-label">Client Phone</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-phone text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="client_phone" placeholder="Phone Number">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label">Site Location</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-map-marker-alt text-muted"></i></span>
                                    <input type="text" class="form-control border-start-0 ps-0" id="location" placeholder="City or Address">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="budget" class="form-label">Project Budget (Rs.)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white">Rs.</span>
                                    <input type="number" step="0.01" class="form-control" id="budget" placeholder="0.00">
                                </div>
                            </div>
                        </div>

                        <div class="section-title mb-3">
                            <h6 class="text-primary fw-bold text-uppercase mb-0" style="font-size: 0.75rem; letter-spacing: 0.05em;">
                                <i class="fas fa-calendar-alt me-2"></i>Schedule & Status
                            </h6>
                            <hr class="mt-2 mb-3">
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date">
                            </div>
                            <div class="col-md-4">
                                <label for="expected_end_date" class="form-label">Expected End Date</label>
                                <input type="date" class="form-control" id="expected_end_date">
                            </div>
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" required>
                                    <option value="planned">Planned</option>
                                    <option value="ongoing">Ongoing</option>
                                    <option value="completed">Completed</option>
                                    <option value="on_hold">On Hold</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="notes" rows="3" placeholder="Any additional details..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveProjectBtn">
                            <i class="fas fa-save me-1"></i>Save Project
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/project.js'); ?>"></script>
</body>
</html>

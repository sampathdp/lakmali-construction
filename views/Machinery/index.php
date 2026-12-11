<?php
session_start();
require_once '../../classes/Includes.php';

requirePagePermission('View');
$canCreate = hasPagePermission('Create');
$canEdit = hasPagePermission('Edit');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Machinery - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .data-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .data-card-header { padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; }
        .data-card-header h5 { margin: 0; font-size: 1rem; font-weight: 600; }
        .table { margin-bottom: 0; font-size: .875rem; }
        .table thead th { background: #f8fafc; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; white-space: nowrap; }
        .table td.num, .table th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .table td.zero { color: #cbd5e1; }
        .nav-tabs .nav-link { font-weight: 600; color: #64748b; }
        .nav-tabs .nav-link.active { color: #0f172a; }
        .modal-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #fff; }
        .modal-header .btn-close { filter: brightness(0) invert(1); }
        .form-label { font-size: .8125rem; font-weight: 600; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid p-0">
                    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h1 class="h3 fw-bold mb-0 text-white"><i class="fas fa-tractor me-2"></i>Machinery</h1>
                            <p class="text-white-50 mb-0 mt-1">Where each machine is and whether it is working</p>
                        </div>
                        <?php if ($canCreate): ?><button class="btn btn-primary" id="addMachineBtn"><i class="fas fa-plus me-1"></i>Add machine</button><?php endif; ?>
                    </div>

                        <div>
                            <div class="data-card">
                                <div class="data-card-header">
                                    <h5>All machines</h5>
                                    <div class="d-flex gap-2"><select id="machineSiteFilter" class="form-select form-select-sm"><option value="">All sites</option></select><input type="search" id="machineSearch" class="form-control form-control-sm" placeholder="Search code or name"></div>
                                </div>
                                <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Code</th><th>Name</th><th>Now at</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody id="machineRows"></tbody></table></div>
                            </div>
                        </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Machine -->
    <div class="modal fade" id="machineModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="machineForm">
                <div class="modal-header"><h5 class="modal-title">Machine</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id">
                    <div class="row g-2 mb-3">
                        <div class="col-4"><label class="form-label">Code *</label><input name="code" maxlength="50" class="form-control" required placeholder="MX-01"></div>
                        <div class="col-8"><label class="form-label">Name *</label><input name="name" maxlength="150" class="form-control" required placeholder="Concrete mixer"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col" id="machineSiteWrap"><label class="form-label">Now at *</label><select name="site" class="form-select site-select"></select></div>
                        <div class="col"><label class="form-label">Status</label><select name="status" class="form-select"><option value="working">Working</option><option value="repair">Under repair</option></select></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save machine</button></div>
            </form>
        </div></div>
    </div>

    <!-- Machine move -->
    <div class="modal fade" id="machineMoveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="machineMoveForm">
                <div class="modal-header"><h5 class="modal-title">Move <span id="machineMoveName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="machine_id">
                    <div class="row g-2 mb-3">
                        <div class="col"><label class="form-label">To *</label><select name="to_site" class="form-select site-select" required></select></div>
                        <div class="col"><label class="form-label">Date *</label><input type="date" name="move_date" class="form-control" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Notes</label><input name="notes" maxlength="255" class="form-control" placeholder="Optional"></div>
                    <h6 class="fw-semibold small text-muted">Past moves</h6>
                    <ul class="list-unstyled small mb-0" id="machineMoveHistory"></ul>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Move</button></div>
            </form>
        </div></div>
    </div>

    <script>window.STOCK_CAN = { create: <?php echo $canCreate ? 'true' : 'false'; ?>, edit: <?php echo $canEdit ? 'true' : 'false'; ?> };</script>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/machinery.js'); ?>"></script>
</body>
</html>

<?php
session_start();
require_once '../../classes/Includes.php';

requirePagePermission('View');
$canCreate = hasPagePermission('Create');
$canEdit = hasPagePermission('Edit');
$canDelete = hasPagePermission('Delete');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drivers &amp; Fuel - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .data-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin-bottom: 1.5rem; }
        .data-card-header { padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem; }
        .data-card-header h5 { margin: 0; font-size: 1rem; font-weight: 600; }
        .stat { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem 1.25rem; }
        .stat small { color: #64748b; font-weight: 600; }
        .stat div { font-size: 1.4rem; font-weight: 700; }
        .table { margin-bottom: 0; font-size: .875rem; }
        .table thead th { background: #f8fafc; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; white-space: nowrap; }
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
                            <h1 class="h3 fw-bold mb-0 text-white"><i class="fas fa-gas-pump me-2"></i>Drivers &amp; Fuel</h1>
                            <p class="text-white-50 mb-0 mt-1">Total = KM &times; fuel rate per KM</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-light" id="savedDriversBtn"><i class="fas fa-id-card me-1"></i>Saved drivers</button>
                            <?php if ($canCreate): ?><button type="button" class="btn btn-primary" id="addDriverBtn"><i class="fas fa-plus me-1"></i>Add driver KM</button><?php endif; ?>
                        </div>
                    </div>

                    <div class="data-card p-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4"><label class="form-label" for="driverFilter">Driver</label><select id="driverFilter" class="form-select form-select-sm"><option value="">All drivers</option></select></div>
                            <div class="col-md-3"><label class="form-label" for="driverFrom">From</label><input type="date" id="driverFrom" class="form-control form-control-sm"></div>
                            <div class="col-md-3"><label class="form-label" for="driverTo">To</label><input type="date" id="driverTo" class="form-control form-control-sm"></div>
                            <div class="col-md-2 d-grid"><button type="button" class="btn btn-sm btn-outline-secondary" id="driverClear">Clear</button></div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6"><div class="stat"><small>Total distance</small><div id="driverTotalKm">0.00 KM</div></div></div>
                        <div class="col-md-6"><div class="stat"><small>Total fuel cost</small><div id="driverTotalCost">Rs. 0.00</div></div></div>
                    </div>

                    <div class="data-card">
                        <div class="data-card-header"><h5>Total by driver</h5></div>
                        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Driver</th><th class="num">Records</th><th class="num">KM</th><th class="num">Total</th></tr></thead><tbody id="driverSummary"></tbody></table></div>
                    </div>

                    <div class="data-card">
                        <div class="data-card-header"><h5>All records</h5></div>
                        <div class="table-responsive"><table class="table table-hover"><thead><tr><th>#</th><th>Date</th><th>Driver</th><th class="num">KM</th><th class="num">Fuel rate / KM</th><th class="num">Total</th><th>Notes</th><th class="text-end">Actions</th></tr></thead><tbody id="driverRows"></tbody></table></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="driverModal" tabindex="-1" aria-labelledby="driverModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="driverForm">
                <div class="modal-header"><h5 class="modal-title" id="driverModalLabel">Add driver KM</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id">
                    <div class="row g-3">
                        <div class="col-md-7"><label class="form-label" for="driver_id">Driver *</label><select id="driver_id" name="driver_id" class="form-select" required></select><div class="form-text d-none" id="noDriversHint">Add a driver under Saved drivers first.</div></div>
                        <div class="col-md-5"><label class="form-label" for="driver_date">Date *</label><input type="date" id="driver_date" name="date" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label" for="driver_km">KM *</label><input type="number" id="driver_km" name="km" min="0.01" max="99999999.99" step="0.01" class="form-control" placeholder="0.00" required></div>
                        <div class="col-md-6"><label class="form-label" for="driver_rate">Fuel rate (Rs. per KM) *</label><input type="number" id="driver_rate" name="rate" min="0.01" max="99999999.99" step="0.01" class="form-control" placeholder="0.00" required></div>
                        <div class="col-12"><label class="form-label" for="driverCalcTotal">Total</label><input id="driverCalcTotal" class="form-control fw-bold bg-light" readonly value="Rs. 0.00"></div>
                        <div class="col-12"><label class="form-label" for="driver_notes">Notes</label><input id="driver_notes" name="notes" maxlength="255" class="form-control" placeholder="Optional"></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="savedDriversModal" tabindex="-1" aria-labelledby="savedDriversLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="savedDriversLabel">Saved drivers</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?php if ($canCreate || $canEdit): ?>
                <form id="savedDriverForm" class="row g-2 mb-3">
                    <input type="hidden" name="id">
                    <div class="col-7"><label class="form-label" for="saved_name">Name *</label><input id="saved_name" name="name" maxlength="150" class="form-control" autocomplete="off" required></div>
                    <div class="col-5"><label class="form-label" for="saved_rate">Usual rate / KM</label><input type="number" id="saved_rate" name="rate" min="0.01" max="99999999.99" step="0.01" class="form-control" placeholder="Optional"></div>
                    <div class="col-12 text-end"><button type="button" class="btn btn-sm btn-outline-secondary d-none" id="savedDriverCancel">Cancel edit</button> <button type="submit" class="btn btn-sm btn-primary" id="savedDriverSave">Save driver</button></div>
                </form>
                <?php endif; ?>
                <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Name</th><th class="num">Usual rate / KM</th><th class="text-end">Actions</th></tr></thead><tbody id="savedDriverRows"></tbody></table></div>
            </div>
        </div></div>
    </div>

    <script>window.DRIVER_CAN = { create: <?php echo $canCreate ? 'true' : 'false'; ?>, edit: <?php echo $canEdit ? 'true' : 'false'; ?>, delete: <?php echo $canDelete ? 'true' : 'false'; ?> };</script>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/driver.js'); ?>"></script>
</body>
</html>

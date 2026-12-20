<?php
session_start();
require_once '../../classes/Includes.php';

requirePagePermission('View');
$canEdit = hasPagePermission('Edit');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subcontractors - <?php echo APP_NAME; ?></title>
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
        .stat { border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; padding: 1rem 1.25rem; }
        .stat small { color: #64748b; }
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
                            <h1 class="h3 fw-bold mb-0 text-white"><i class="fas fa-hard-hat me-2"></i>Subcontractors</h1>
                            <p class="text-white-50 mb-0 mt-1">Work done, payments and balance across all projects</p>
                        </div>
                        <?php if ($canEdit): ?>
                        <button class="btn btn-primary" id="addContractorBtn"><i class="fas fa-plus me-1"></i>Add subcontractor</button>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4"><div class="stat"><small>Total sub orders</small><div class="fs-5 fw-bold" id="totSubOrders">Rs. 0.00</div></div></div>
                        <div class="col-sm-4"><div class="stat"><small>Total paid</small><div class="fs-5 fw-bold text-success" id="totPaid">Rs. 0.00</div></div></div>
                        <div class="col-sm-4"><div class="stat"><small>Total outstanding</small><div class="fs-5 fw-bold text-danger" id="totOutstanding">Rs. 0.00</div></div></div>
                    </div>

                    <div class="data-card">
                        <div class="data-card-header">
                            <h5>All subcontractors</h5>
                            <input type="search" id="contractorSearch" class="form-control form-control-sm" style="max-width:240px" placeholder="Search name or phone">
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle text-nowrap">
                                <thead><tr><th>Name</th><th>Phone</th><th class="text-end">Projects</th><th class="text-end">Sub orders</th><th class="text-end">Advances</th><th class="text-end">Payments</th><th class="text-end">Outstanding</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                                <tbody id="contractorRows"></tbody>
                            </table>
                        </div>
                    </div>
                    <p class="small text-muted mt-2">Add sub orders and payments from each project's page.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contractorModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="contractorForm">
                <div class="modal-header"><h5 class="modal-title">Subcontractor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="id">
                    <div class="row g-2 mb-2">
                        <div class="col-7"><label class="form-label">Name *</label><input name="name" maxlength="255" class="form-control" required></div>
                        <div class="col-5"><label class="form-label">Phone</label><input name="phone" maxlength="50" class="form-control"></div>
                    </div>
                    <div class="mb-2"><label class="form-label">Address</label><textarea name="address" rows="2" class="form-control"></textarea></div>
                    <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" rows="2" class="form-control"></textarea></div>
                    <div><label class="form-label">Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="ledgerModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Ledger: <span id="ledgerName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-sm-3"><div class="stat"><small>Sub orders</small><div class="fw-bold" id="ledSubOrders"></div></div></div>
                    <div class="col-sm-3"><div class="stat"><small>Advances</small><div class="fw-bold" id="ledAdvances"></div></div></div>
                    <div class="col-sm-3"><div class="stat"><small>Payments</small><div class="fw-bold" id="ledPayments"></div></div></div>
                    <div class="col-sm-3"><div class="stat"><small>Outstanding</small><div class="fw-bold text-danger" id="ledOutstanding"></div></div></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle text-nowrap">
                        <thead><tr><th>Date</th><th>Project</th><th>Type</th><th>Reference</th><th class="text-end">Amount</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th></th><th class="text-end">Actions</th></tr></thead>
                        <tbody id="ledgerRows"></tbody>
                    </table>
                </div>
            </div>
        </div></div>
    </div>

    <div class="modal fade" id="payEditModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="payEditForm">
                <div class="modal-header"><h5 class="modal-title">Edit advance / payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id">
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Type</label><select name="payment_type" class="form-select"><option value="advance">Advance</option><option value="payment">Other payment</option></select></div>
                        <div class="col-6"><label class="form-label">Method</label><select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option></select></div>
                        <div class="col-6"><label class="form-label">Date</label><input type="date" name="payment_date" class="form-control" required></div>
                        <div class="col-6"><label class="form-label">Amount</label><input type="number" name="amount" min="0.01" step="0.01" class="form-control" required></div>
                        <div class="col-12"><label class="form-label">Reference</label><input name="reference_number" class="form-control"></div>
                        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" rows="2" class="form-control"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Update</button></div>
            </form>
        </div></div>
    </div>

    <script>window.SUB_CAN_EDIT = <?php echo $canEdit ? 'true' : 'false'; ?>;</script>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/subcontractor.js'); ?>"></script>
</body>
</html>

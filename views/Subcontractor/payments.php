<?php
session_start();
require_once '../../classes/Includes.php';

requirePagePermission('View');
$canEdit = hasPagePermission('Edit');
$canDelete = hasPagePermission('Delete');
$contractorId = (int)($_GET['id'] ?? 0);
$projectId = (int)($_GET['project_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subcontractor Payments - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .data-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .data-card-header { padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; }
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
                            <h1 class="h3 fw-bold mb-0 text-white"><i class="fas fa-money-bill-wave me-2"></i>Payments: <span id="contractorName"></span></h1>
                            <p class="text-white-50 mb-0 mt-1">Edit or delete advances and payments</p>
                        </div>
                        <a href="<?php echo $projectId ? '../Project/view.php?id=' . $projectId : 'index.php'; ?>" class="btn btn-outline-light"><i class="fas fa-arrow-left me-1"></i>Back</a>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-3"><div class="stat"><small>Sub orders</small><div class="fw-bold" id="ledSubOrders"></div></div></div>
                        <div class="col-sm-3"><div class="stat"><small>Advances</small><div class="fw-bold" id="ledAdvances"></div></div></div>
                        <div class="col-sm-3"><div class="stat"><small>Payments</small><div class="fw-bold" id="ledPayments"></div></div></div>
                        <div class="col-sm-3"><div class="stat"><small>Outstanding</small><div class="fw-bold text-danger" id="ledOutstanding"></div></div></div>
                    </div>

                    <div class="data-card">
                        <div class="data-card-header"><h5>Advances &amp; payments</h5></div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle text-nowrap">
                                <thead><tr><th>Date</th><th>Project</th><th>Type</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>File</th><th class="text-end">Actions</th></tr></thead>
                                <tbody id="payRows"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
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

    <script>
        window.PAY_CONTRACTOR = <?php echo $contractorId; ?>;
        window.PAY_PROJECT = <?php echo $projectId; ?>;
        window.PAY_CAN_EDIT = <?php echo $canEdit ? 'true' : 'false'; ?>;
        window.PAY_CAN_DELETE = <?php echo $canDelete ? 'true' : 'false'; ?>;
    </script>
    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/subcontractor_payments.js'); ?>"></script>
</body>
</html>

<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../classes/Includes.php';

$response = ['status' => 'error', 'message' => 'Unauthorized access'];

if (!isset($_SESSION['id'])) {
    echo json_encode($response);
    exit;
}

$sessionCompanyId = $_SESSION['company_id'] ?? 1;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create':
            $payment = new SupplierPayment();
            $payment->company_id = $sessionCompanyId;
            $payment->material_purchase_id = (int)($_POST['material_purchase_id'] ?? 0);
            $payment->amount = (float)($_POST['amount'] ?? 0);
            $payment->payment_date = trim($_POST['payment_date'] ?? '');
            $payment->notes = trim($_POST['notes'] ?? '') ?: null;
            
            if (!$payment->material_purchase_id || $payment->amount <= 0 || empty($payment->payment_date)) {
                $response['message'] = 'Valid purchase, amount, and date are required.';
                break;
            }

            // Verify purchase exists and has enough pending amount
            $purchase = new MaterialPurchase($payment->material_purchase_id);
            if (!$purchase->id || (int)$purchase->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Invalid purchase record.';
                break;
            }
            
            if ($payment->amount > $purchase->pending_amount) {
                $response['message'] = 'Payment amount (Rs. ' . $payment->amount . ') exceeds the pending balance (Rs. ' . $purchase->pending_amount . ').';
                break;
            }

            if ($payment->create()) {
                // Update pending amount on the purchase record
                $purchase->updatePendingAmount($payment->amount);
                
                AuditLog::logCreate($sessionCompanyId, 'supplier_payments', $payment->id, 'Payment of ' . $payment->amount . ' made against purchase ID: ' . $purchase->id);
                $response = ['status' => 'success', 'message' => 'Payment recorded successfully', 'id' => $payment->id];
            } else {
                $response['message'] = 'Failed to record payment.';
            }
            break;

        // Simplified for this phase: Not implementing edit/delete of payments to avoid complex recalculation of pending amounts.
        // In a full ERP, edit/delete payment would restore the pending amount on the purchase record first.

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Supplier Payment AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>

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
            $purchase = new MaterialPurchase();
            $purchase->company_id = $sessionCompanyId;
            $purchase->project_id = (int)($_POST['project_id'] ?? 0);
            $purchase->supplier_id = (int)($_POST['supplier_id'] ?? 0);
            $purchase->material_name = trim($_POST['material_name'] ?? '');
            $purchase->quantity = (float)($_POST['quantity'] ?? 0);
            $purchase->unit = trim($_POST['unit'] ?? '');
            $purchase->unit_price = (float)($_POST['unit_price'] ?? 0);
            $purchase->purchase_date = trim($_POST['purchase_date'] ?? '');
            $purchase->notes = trim($_POST['notes'] ?? '') ?: null;
            
            // Backend calculations for safety
            $purchase->total_amount = $purchase->quantity * $purchase->unit_price;
            $purchase->advance_paid = (float)($_POST['advance_paid'] ?? 0);
            
            // Ensure advance doesn't exceed total
            if ($purchase->advance_paid > $purchase->total_amount) {
                $purchase->advance_paid = $purchase->total_amount;
            }
            $purchase->pending_amount = $purchase->total_amount - $purchase->advance_paid;

            if (!$purchase->project_id || !$purchase->supplier_id || empty($purchase->material_name) || $purchase->quantity <= 0 || $purchase->unit_price <= 0) {
                $response['message'] = 'Please fill all required fields correctly.';
                break;
            }

            if ($purchase->create()) {
                AuditLog::logCreate($sessionCompanyId, 'material_purchases', $purchase->id, 'Material Purchase created for project ID: ' . $purchase->project_id);
                $response = ['status' => 'success', 'message' => 'Purchase recorded successfully', 'id' => $purchase->id];
            } else {
                $response['message'] = 'Failed to record purchase.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid purchase ID';
                break;
            }
            $purchase = new MaterialPurchase($id);
            if (!$purchase->id || (int)$purchase->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Purchase record not found';
                break;
            }

            // Only allow updating basic details. Financials shouldn't easily change if there are payments linked.
            // But for this simple implementation, we allow it.
            $purchase->supplier_id = (int)($_POST['supplier_id'] ?? $purchase->supplier_id);
            $purchase->material_name = trim($_POST['material_name'] ?? $purchase->material_name);
            $purchase->quantity = (float)($_POST['quantity'] ?? $purchase->quantity);
            $purchase->unit = trim($_POST['unit'] ?? $purchase->unit);
            $purchase->unit_price = (float)($_POST['unit_price'] ?? $purchase->unit_price);
            $purchase->purchase_date = trim($_POST['purchase_date'] ?? $purchase->purchase_date);
            $purchase->notes = trim($_POST['notes'] ?? '') ?: null;

            // Recalculate totals
            $purchase->total_amount = $purchase->quantity * $purchase->unit_price;
            
            // If they change advance_paid, we need to carefully recalculate pending_amount
            // We'll trust the requested advance_paid for this update.
            $newAdvance = (float)($_POST['advance_paid'] ?? $purchase->advance_paid);
            if ($newAdvance > $purchase->total_amount) $newAdvance = $purchase->total_amount;
            
            // Pending amount = Total - Advance - (sum of supplier_payments)
            // To do this perfectly, we should fetch sum of supplier_payments, but to keep it simple, 
            // we will just set it based on advance. (In a real ERP, we'd query supplier_payments here).
            $purchase->advance_paid = $newAdvance;
            
            $db = new Database();
            $paymentCheck = $db->prepareSelect("SELECT COALESCE(SUM(amount), 0) as paid FROM supplier_payments WHERE material_purchase_id = ?", [$purchase->id]);
            $additionalPaid = 0;
            if ($paymentCheck && $row = $paymentCheck->fetch()) {
                $additionalPaid = (float)$row['paid'];
            }
            
            $purchase->pending_amount = $purchase->total_amount - $purchase->advance_paid - $additionalPaid;
            
            if ($purchase->pending_amount < 0) $purchase->pending_amount = 0;

            if ($purchase->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'material_purchases', $purchase->id, 'Material Purchase updated');
                $response = ['status' => 'success', 'message' => 'Purchase updated successfully'];
            } else {
                $response['message'] = 'Failed to update purchase record.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid purchase ID';
                break;
            }
            $purchase = new MaterialPurchase($id);
            if ($purchase->id && (int)$purchase->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $purchase->getData()
                ];
            } else {
                $response['message'] = 'Purchase record not found';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid purchase ID';
                break;
            }
            $purchase = new MaterialPurchase($id);

            if (!$purchase->id || (int)$purchase->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Purchase record not found';
                break;
            }
            
            // Delete payments first or let ON DELETE CASCADE handle it (but schema says RESTRICT/CASCADE? It's RESTRICT in DB usually for financial)
            // We should manually delete payments to be safe, or just attempt deletion.
            $db = new Database();
            $db->prepareExecute("DELETE FROM supplier_payments WHERE material_purchase_id = ?", [$purchase->id]);
            
            if ($purchase->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'material_purchases', $purchase->id, 'Material Purchase deleted');
                $response = ['status' => 'success', 'message' => 'Purchase record deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete purchase record.';
            }
            break;

        case 'list_by_project':
            $projectId = (int)($_GET['project_id'] ?? 0);
            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            
            $purchase = new MaterialPurchase();
            $purchases = $purchase->getByProject($projectId);
            $response = ['status' => 'success', 'data' => $purchases];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Material Purchase AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>

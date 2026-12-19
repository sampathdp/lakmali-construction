<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $service = new SupplierFinance();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    if ($action === 'create') {
        requirePagePermission('Create');
        $id = $service->purchase($_POST, $_FILES['invoice_file'] ?? null);
        AuditLog::logCreate($_SESSION['company_id']??1,'material_purchases',$id,'Supplier purchase invoice recorded');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Invoice recorded.']);
    } elseif ($action === 'update') {
        requirePagePermission('Edit');
        $r = $service->updatePurchase($_POST, $_FILES['invoice_file'] ?? null);
        AuditLog::logUpdate($_SESSION['company_id']??1,'material_purchases',(int)$_POST['id'],'total_amount',(string)$r['old_total'],(string)$r['new_total'],'Supplier purchase invoice edited');
        echo json_encode(['status'=>'success','message'=>'Invoice updated.']);
    } elseif ($action === 'list_by_project') {
        requirePagePermission('View');
        $project=(int)($_GET['project_id']??0);
        $db=new Database();
        $q=$db->prepareSelect('SELECT m.*,s.name supplier_name FROM material_purchases m JOIN suppliers s ON s.id=m.supplier_id AND s.company_id=m.company_id WHERE m.company_id=? AND m.project_id=? ORDER BY m.purchase_date DESC,m.id DESC', [$_SESSION['company_id']??1,$project]);
        echo json_encode(['status'=>'success','data'=>$q->fetchAll()]);
    } elseif ($action === 'attachment') {
        requirePagePermission('View');
        $db=new Database();
        $q=$db->prepareSelect('SELECT invoice_file FROM material_purchases WHERE id=? AND company_id=?',[(int)($_GET['id']??0),$_SESSION['company_id']??1]);
        $row=$q->fetch();
        if (!$row || !$row['invoice_file']) throw new RuntimeException('Attachment not found.');
        $path=BASE_PATH.'/uploads/supplier_invoices/'.basename($row['invoice_file']);
        if (!is_file($path)) throw new RuntimeException('Attachment not found.');
        header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($path));
        header('Content-Disposition: attachment; filename="invoice.'.pathinfo($path,PATHINFO_EXTENSION).'"');
        readfile($path); exit;
    } elseif ($action === 'get') {
        requirePagePermission('View');
        $db=new Database();
        $q=$db->prepareSelect('SELECT m.*,s.name supplier_name FROM material_purchases m LEFT JOIN suppliers s ON s.id=m.supplier_id AND s.company_id=m.company_id WHERE m.id=? AND m.company_id=?',[(int)($_GET['id']??0),$_SESSION['company_id']??1]);
        $p=$q->fetch();
        if (!$p) throw new RuntimeException('Purchase not found.');
        $q=$db->prepareSelect('SELECT * FROM material_purchase_items WHERE material_purchase_id=? AND company_id=?',[$p['id'],$_SESSION['company_id']??1]);
        $p['items']=$q->fetchAll();
        echo json_encode(['status'=>'success','data'=>$p]);
    } else throw new RuntimeException('Unsupported action. Financial invoices cannot be deleted.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e instanceof PDOException ? 'Duplicate invoice or submission.' : $e->getMessage()]);
}

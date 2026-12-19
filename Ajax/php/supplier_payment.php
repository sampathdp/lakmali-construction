<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $service=new SupplierFinance();
    $action=$_POST['action']??$_GET['action']??'';
    if ($action==='create') {
        requirePagePermission('Create');
        $id=$service->payment($_POST);AuditLog::logCreate($_SESSION['company_id']??1,'supplier_payments',$id,'Supplier payment recorded');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Payment recorded.']);
    } elseif ($action==='create_multi') {
        requirePagePermission('Create');
        $ids=$service->chequeMulti($_POST);
        foreach ($ids as $pid) AuditLog::logCreate($_SESSION['company_id']??1,'supplier_payments',$pid,'Supplier payment recorded');
        echo json_encode(['status'=>'success','message'=>'Payment recorded.']);
    } elseif ($action==='status') {
        requirePagePermission('Edit');
        $service->chequeStatus((int)($_POST['id']??0),$_POST['status']??'',$_POST['actual_realization_date']??null);AuditLog::logUpdate($_SESSION['company_id']??1,'supplier_payments',(int)($_POST['id']??0),'Outgoing cheque status changed');
        echo json_encode(['status'=>'success','message'=>'Cheque status updated.']);
    } elseif ($action==='list') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->listPayments((int)($_GET['purchase_id']??0))]);
    } elseif ($action==='update') {
        requirePagePermission('Edit');
        $r=$service->updatePayment($_POST);
        AuditLog::logUpdate($_SESSION['company_id']??1,'supplier_payments',(int)$_POST['id'],'amount',(string)$r['old'],(string)$r['new'],'Supplier payment edited');
        echo json_encode(['status'=>'success','message'=>'Payment updated.']);
    } elseif ($action==='delete') {
        requirePagePermission('Delete');
        $id=(int)($_POST['id']??0);
        $r=$service->deletePayment($id);
        AuditLog::logDelete($_SESSION['company_id']??1,'supplier_payments',$id,'Supplier payment deleted (Rs. '.$r['amount'].', '.$r['payment_method'].')');
        echo json_encode(['status'=>'success','message'=>'Payment deleted.']);
    } elseif ($action==='ledger') {
        requirePagePermission('View');
        $data=$service->ledger((int)($_GET['supplier_id']??0),(int)($_GET['project_id']??0),$_GET['from']??'',$_GET['to']??'');
        echo json_encode(['status'=>'success','data'=>$data]);
    } else throw new RuntimeException('Invalid action.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e instanceof PDOException ? 'Duplicate payment or cheque.' : $e->getMessage()]);
}

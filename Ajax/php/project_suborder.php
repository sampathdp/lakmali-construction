<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $service=new SubcontractorFinance();
    $action=$_POST['action']??$_GET['action']??'';
    if ($action==='get') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->project((int)($_GET['project_id']??0))]);
    } elseif ($action==='summary') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->summary()]);
    } elseif ($action==='contractors') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->listContractors()]);
    } elseif ($action==='contractor') {
        requirePagePermission('Edit');
        $id=$service->contractor($_POST);
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Subcontractor saved.']);
    } elseif ($action==='save') {
        requirePagePermission('Edit');
        $id=$service->cost($_POST,$_FILES['attachment']??null);AuditLog::logCreate($_SESSION['company_id']??1,'project_sub_orders',$id,'Subcontractor cost recorded');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Project subcontractor cost recorded.']);
    } elseif ($action==='advance' || $action==='payment') {
        requirePagePermission('Edit');
        $_POST['payment_type']=$action;
        $id=$service->payment($_POST,$_FILES['attachment']??null);AuditLog::logCreate($_SESSION['company_id']??1,'subcontractor_payments',$id,'Subcontractor payment recorded');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Payment recorded.']);
    } elseif ($action==='update_payment') {
        requirePagePermission('Edit');
        $id=$service->updatePayment($_POST,$_FILES['attachment']??null);AuditLog::logUpdate($_SESSION['company_id']??1,'subcontractor_payments',$id,'payment',null,null,'Subcontractor payment updated');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Payment updated.']);
    } elseif ($action==='delete_payment') {
        requirePagePermission('Delete');
        $old=$service->deletePayment((int)($_POST['id']??0));AuditLog::logDelete($_SESSION['company_id']??1,'subcontractor_payments',(int)$old['id'],'Subcontractor payment deleted');
        echo json_encode(['status'=>'success','message'=>'Payment deleted.']);
    } elseif ($action==='delete_bill') {
        requirePagePermission('Delete');
        $old=$service->deleteBill((int)($_POST['id']??0));AuditLog::logDelete($_SESSION['company_id']??1,'subcontractor_bills',(int)$old['id'],'Subcontractor sub order deleted');
        echo json_encode(['status'=>'success','message'=>'Sub order deleted.']);
    } elseif ($action==='overview') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->overview((int)($_GET['project_id']??0),$_GET['from']??'',$_GET['to']??'')]);
    } elseif ($action==='ledger') {
        requirePagePermission('View');
        echo json_encode(['status'=>'success','data'=>$service->ledger((int)($_GET['subcontractor_id']??0),(int)($_GET['project_id']??0),$_GET['from']??'',$_GET['to']??'')]);
    } elseif ($action==='attachment') {
        requirePagePermission('View');
        $path=$service->attachment($_GET['table']??'',(int)($_GET['id']??0));
        header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($path));
        header('Content-Disposition: attachment; filename="subcontractor.'.pathinfo($path,PATHINFO_EXTENSION).'"');
        readfile($path);exit;
    } else throw new InvalidArgumentException('Unsupported action.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e instanceof PDOException?'Duplicate reference or submission.':$e->getMessage()]);
}

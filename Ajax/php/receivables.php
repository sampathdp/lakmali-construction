<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $service=new ProjectReceivables();$action=$_POST['action']??$_GET['action']??'';
    if ($action==='settings') {requirePagePermission('View');echo json_encode(['status'=>'success','data'=>$service->settings((int)($_GET['project_id']??0))]);}
    elseif ($action==='save_settings') {requirePagePermission('Edit'); $service->saveSettings($_POST);AuditLog::logUpdate($_SESSION['company_id']??1,'project_retention_settings',(int)($_POST['project_id']??0),'Retention terms updated');echo json_encode(['status'=>'success','message'=>'Retention settings saved.']);}
    elseif ($action==='bill') {requirePagePermission('Edit');$id=$service->addBill($_POST);AuditLog::logCreate($_SESSION['company_id']??1,'retention_bills',$id,'Retention bill recorded');echo json_encode(['status'=>'success','id'=>$id,'message'=>'Retention bill saved.']);}
    elseif ($action==='bills') {requirePagePermission('View');echo json_encode(['status'=>'success','data'=>$service->bills((int)($_GET['project_id']??0))]);}
    elseif ($action==='events') {requirePagePermission('View');echo json_encode(['status'=>'success','data'=>$service->events((int)($_GET['bill_id']??0))]);}
    elseif ($action==='claim') {requirePagePermission('Edit');$service->claim((int)($_POST['bill_id']??0),$_POST['claim_submitted_date']??'');AuditLog::logUpdate($_SESSION['company_id']??1,'retention_bills',(int)($_POST['bill_id']??0),'Retention claim submitted');echo json_encode(['status'=>'success','message'=>'Claim date recorded.']);}
    elseif ($action==='retention_event') {requirePagePermission('Edit');$id=$service->retentionEvent($_POST,$_FILES['attachment']??null);AuditLog::logCreate($_SESSION['company_id']??1,'retention_events',$id,'Retention release or deduction recorded');echo json_encode(['status'=>'success','id'=>$id,'message'=>'Retention event saved.']);}
    elseif ($action==='cheque') {requirePagePermission('Edit');$id=$service->addCheque($_POST,$_FILES['attachment']??null);AuditLog::logCreate($_SESSION['company_id']??1,'incoming_cheques',$id,'Incoming cheque registered');echo json_encode(['status'=>'success','id'=>$id,'message'=>'Incoming cheque registered as pending cash.']);}
    elseif ($action==='cheque_status') {requirePagePermission('Edit');$service->chequeStatus((int)($_POST['id']??0),$_POST['status']??'',$_POST['actual_realization_date']??null);AuditLog::logUpdate($_SESSION['company_id']??1,'incoming_cheques',(int)($_POST['id']??0),'Cheque status changed to '.($_POST['status']??''));echo json_encode(['status'=>'success','message'=>'Cheque status updated.']);}
    elseif ($action==='cheques') {requirePagePermission('View');echo json_encode(['status'=>'success','data'=>$service->cheques((int)($_GET['project_id']??0),$_GET['status']??'',$_GET['from']??'',$_GET['to']??'',$_GET['date_basis']??'received')]);}
    elseif ($action==='dashboard') {requirePagePermission('View');echo json_encode(['status'=>'success','data'=>$service->dashboard((int)($_GET['project_id']??0))]);}
    elseif ($action==='attachment') {requirePagePermission('View');$path=$service->attachment($_GET['table']??'',(int)($_GET['id']??0));header('Content-Type: '.(new finfo(FILEINFO_MIME_TYPE))->file($path));header('Content-Disposition: attachment; filename="document.'.pathinfo($path,PATHINFO_EXTENSION).'"');readfile($path);exit;}
    else throw new InvalidArgumentException('Invalid action.');
} catch(Throwable $e) {http_response_code(400);echo json_encode(['status'=>'error','message'=>$e instanceof PDOException?'Duplicate reference or submission.':$e->getMessage()]);}

<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $stock=new Stock();
    $company=$_SESSION['company_id']??1;$user=(int)$_SESSION['id'];
    $action=$_POST['action']??$_GET['action']??'';
    $data=null;$message='Saved.';
    switch ($action) {
        case 'overview':
            requirePagePermission('View');$data=$stock->overview();break;
        case 'history':
            requirePagePermission('View');
            $site=($_GET['site']??'')===''?null:(int)$_GET['site'];
            $data=$stock->history($site,(int)($_GET['item_id']??0));break;
        case 'sites':
            requirePagePermission('View');$data=$stock->sites();break;
        case 'machines':
            requirePagePermission('View');$data=$stock->machines();break;
        case 'machine_history':
            requirePagePermission('View');$data=$stock->machineHistory((int)($_GET['id']??0));break;
        case 'site':
            requirePagePermission('View');$data=$stock->siteSummary((int)($_GET['project_id']??0));break;
        case 'save_item':
            requirePagePermission(empty($_POST['id'])?'Create':'Edit');
            $id=$stock->saveItem($_POST);AuditLog::logCreate($company,'stock_items',$id,'Stock item saved');$message='Item saved.';break;
        case 'move':
            requirePagePermission('Create');
            $id=$stock->move($_POST,$user);AuditLog::logCreate($company,'stock_movements',$id,'Stock movement recorded');$message='Stock updated.';break;
        case 'save_machine':
            requirePagePermission(empty($_POST['id'])?'Create':'Edit');
            $id=$stock->saveMachine($_POST);AuditLog::logCreate($company,'machines',$id,'Machine saved');$message='Machine saved.';break;
        case 'move_machine':
            requirePagePermission('Edit');
            $stock->moveMachine($_POST,$user);AuditLog::logCreate($company,'machines',(int)$_POST['machine_id'],'Machine moved');$message='Machine moved.';break;
        default:
            throw new InvalidArgumentException('Unsupported action.');
    }
    echo json_encode(['status'=>'success','data'=>$data,'message'=>$message]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e instanceof PDOException?'Duplicate name, code or submission.':$e->getMessage()]);
}

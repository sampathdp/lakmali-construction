<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    $allow=function($permission){if(!hasPagePermission($permission))throw new RuntimeException('You do not have permission to do this.');};
    $service=new DriverTrip();$company=(int)($_SESSION['company_id']??1);
    // State changes are read from POST only, so they always pass the CSRF check.
    $action=$_POST['action']??(($_GET['action']??'')==='list'?'list':'');
    if ($action==='list') {
        $allow('View');
        echo json_encode(['status'=>'success','data'=>$service->all(),'drivers'=>$service->drivers()]);
    } elseif ($action==='save') {
        $editing=(int)($_POST['id']??0)>0;
        $allow($editing?'Edit':'Create');
        $id=$service->save($_POST);
        if ($editing) AuditLog::logUpdate($company,'driver_trips',$id,'driver',null,null,'Driver KM record updated');
        else AuditLog::logCreate($company,'driver_trips',$id,'Driver KM record added');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>$editing?'Driver record updated.':'Driver record saved.']);
    } elseif ($action==='save_driver') {
        $editing=(int)($_POST['id']??0)>0;
        $allow($editing?'Edit':'Create');
        $id=$service->saveDriver($_POST);
        if ($editing) AuditLog::logUpdate($company,'drivers',$id,'driver',null,null,'Driver updated');
        else AuditLog::logCreate($company,'drivers',$id,'Driver saved');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>$editing?'Driver updated.':'Driver saved.']);
    } elseif ($action==='remove_driver') {
        $allow('Delete');
        $old=$service->removeDriver((int)($_POST['id']??0));
        AuditLog::logDelete($company,'drivers',(int)$old['id'],'Driver removed: '.$old['name']);
        echo json_encode(['status'=>'success','message'=>'Driver removed.']);
    } elseif ($action==='delete') {
        $allow('Delete');
        $old=$service->delete((int)($_POST['id']??0));
        AuditLog::logDelete($company,'driver_trips',(int)$old['id'],'Driver KM record deleted: '.$old['driver_name'].', '.$old['km'].' KM x '.$old['rate']);
        echo json_encode(['status'=>'success','message'=>'Driver record deleted.']);
    } else throw new InvalidArgumentException('Unsupported action.');
} catch (Throwable $e) {
    http_response_code(400);
    $message=$e->getMessage();
    if ($e instanceof PDOException) {error_log('Driver record error: '.$message);$message=$e->getCode()==='23000'?'This record was already saved.':'Could not process driver records.';}
    echo json_encode(['status'=>'error','message'=>$message]);
}

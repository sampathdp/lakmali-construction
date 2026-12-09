<?php
session_start();
require_once '../../classes/Includes.php';
header('Content-Type: application/json');
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized');
    $action=$_POST['action']??$_GET['action']??'';
    $company=(int)($_SESSION['company_id']??1);
    $service=new LabourFinance();
    if ($action==='generate_payroll') {
        requirePagePermission('View');
        $employees=(new Employee())->all(); $rows=[];
        foreach ($employees as $e) if ($e['status']==='active') $rows[]=$service->summary((int)$e['id'],$_GET['month']??date('m'),$_GET['year']??date('Y'));
        echo json_encode(['status'=>'success','data'=>$rows]);
    } elseif ($action==='pay') {
        requirePagePermission('Edit');
        $id=$service->pay($_POST);AuditLog::logCreate($company,'salary_payments',$id,'Payroll recorded');
        echo json_encode(['status'=>'success','id'=>$id,'message'=>'Payroll recorded']);
    } elseif ($action==='settle') {
        requirePagePermission('Edit');
        $service->settle((int)($_POST['id']??0),$_POST['amount']??0,$_POST['payment_date']??'');AuditLog::logUpdate($company,'salary_payments',(int)($_POST['id']??0),'Remaining salary payment recorded');
        echo json_encode(['status'=>'success','message'=>'Remaining salary paid']);
    } elseif ($action==='history') {
        requirePagePermission('View');
        $s=new SalaryPayment();$s->company_id=$company;
        $rows=$s->getAll(); $from=$_GET['from']??''; $to=$_GET['to']??''; $employee=(int)($_GET['employee_id']??0);
        foreach ([$from,$to] as $d) if ($d && (!($parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$d)) || $parsed->format('Y-m-d')!==$d)) throw new InvalidArgumentException('Invalid date');
        $rows=array_values(array_filter($rows,fn($r)=>(!$from || $r['payment_date'] >= $from) && (!$to || $r['payment_date'] <= $to) && (!$employee || (int)$r['employee_id']===$employee)));
        echo json_encode(['status'=>'success','data'=>$rows]);
    } else throw new InvalidArgumentException('Invalid action');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}

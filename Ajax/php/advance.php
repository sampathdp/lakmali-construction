<?php
session_start();
require_once '../../classes/Includes.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$companyId = $_SESSION['company_id'] ?? 1;
$advanceObj = new Advance();

try {
    if ($action === 'list') {
        requirePagePermission('View');
        $advances = $advanceObj->getEmployeeAdvances($companyId, (int)($_GET['employee_id']??0) ?: null);
        $from=$_GET['from']??''; $to=$_GET['to']??'';
        if ($from && !DateTimeImmutable::createFromFormat('!Y-m-d',$from)) throw new InvalidArgumentException('Invalid from date');
        if ($to && !DateTimeImmutable::createFromFormat('!Y-m-d',$to)) throw new InvalidArgumentException('Invalid to date');
        $advances=array_values(array_filter($advances,fn($a)=>(!$from || $a['date'] >= $from) && (!$to || $a['date'] <= $to)));
        echo json_encode(['status' => 'success', 'data' => $advances]);
    } 
    elseif ($action === 'add') {
        requirePagePermission('Edit');
        $advanceId=(new LabourFinance())->advance($_POST);
        AuditLog::logCreate($companyId,'employee_advances',$advanceId,'Employee advance recorded');
        echo json_encode(['status'=>'success','message'=>'Advance saved']);
    } else {
        throw new Exception('Invalid action');
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}

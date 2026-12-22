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
$attendance = new Attendance();

try {
    if ($action === 'get_grid') {
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $grid = $attendance->getMonthlyAttendance($companyId, $month, $year);
        echo json_encode(['status' => 'success', 'data' => $grid]);
    } 
    elseif ($action === 'advance') {
        requirePagePermission('Edit');
        $advanceId=(new LabourFinance())->advance($_POST);
        AuditLog::logCreate($companyId,'employee_advances',$advanceId,'Employee advance recorded');
        echo json_encode(['status'=>'success','message'=>'Advance saved']);
    }
    elseif ($action === 'project_grid') {
        requirePagePermission('View');
        $data = $attendance->getProjectGrid($companyId, (int)($_GET['project_id'] ?? 0), (int)($_GET['month'] ?? date('m')), (int)($_GET['year'] ?? date('Y')));
        echo json_encode(['status' => 'success', 'data' => $data]);
    }
    elseif ($action === 'advances') {
        requirePagePermission('View');
        $d=(new LabourFinance())->advances((int)($_GET['employee_id']??0),(int)($_GET['month']??date('m')),(int)($_GET['year']??date('Y')));
        echo json_encode(['status'=>'success','data'=>$d]);
    }
    elseif ($action === 'advance_update') {
        requirePagePermission('Edit');
        $id=(new LabourFinance())->updateAdvance($_POST);
        AuditLog::logUpdate($companyId,'employee_advances',$id,'Employee advance updated');
        echo json_encode(['status'=>'success','message'=>'Advance updated']);
    }
    elseif ($action === 'advance_delete') {
        requirePagePermission('Edit');
        $id=(new LabourFinance())->deleteAdvance($_POST['id']??0);
        AuditLog::logDelete($companyId,'employee_advances',$id,'Employee advance deleted');
        echo json_encode(['status'=>'success','message'=>'Advance deleted']);
    }
    elseif ($action === 'mark' || $action === 'batch') {
        requirePagePermission('Edit');
        $entries=$action==='batch' ? json_decode($_POST['entries']??'[]',true) : [[
            'employee_id'=>$_POST['employee_id']??0,'project_id'=>$_POST['project_id']??0,
            'status'=>$_POST['status']??'','daily_rate'=>$_POST['daily_rate']??null,
            'ot_hours'=>$_POST['ot_hours']??0,'ot_rate'=>$_POST['ot_rate']??null,'notes'=>$_POST['notes']??''
        ]];
        (new LabourFinance())->attendance($_POST['date']??'', $entries);
        AuditLog::logUpdate($companyId,'employee_attendance',0,'Attendance recorded for '.($_POST['date']??''));
        echo json_encode(['status'=>'success','message'=>'Attendance saved']);
    } elseif ($action === 'report') {
        requirePagePermission('View');
        $rows=(new LabourFinance())->report($_GET['from']??'',$_GET['to']??'',(int)($_GET['employee_id']??0),(int)($_GET['project_id']??0));
        echo json_encode(['status'=>'success','data'=>$rows]);
    } else {
        throw new Exception('Invalid action');
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}

<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    requirePagePermission('View');
    if (($_GET['action']??'')!=='get_stats') throw new InvalidArgumentException('Invalid action.');
    $summary=new FinancialSummary();$projects=$summary->projects();$totals=$summary->totals($projects);$monthly=$summary->monthly();
    $retention=(new ProjectReceivables())->dashboard();
    $db=new Database();$company=(int)($_SESSION['company_id']??1);$today=date('Y-m-d');$soon=(new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
    $q=$db->prepareSelect("SELECT COALESCE(SUM(CASE WHEN status IN ('Issued','Pending') THEN amount ELSE 0 END),0) pending,COALESCE(SUM(CASE WHEN status='Bounced' THEN amount ELSE 0 END),0) bounced,COALESCE(SUM(CASE WHEN status IN ('Issued','Pending') AND expected_realization_date BETWEEN ? AND ? THEN amount ELSE 0 END),0) upcoming FROM supplier_payments WHERE company_id=? AND payment_method='cheque'",[$today,$soon,$company]);$outgoing=$q->fetch();
    $q=$db->prepareSelect("SELECT COALESCE(SUM(CASE WHEN status='Bounced' THEN amount ELSE 0 END),0) bounced FROM incoming_cheques WHERE company_id=?",[$company]);$incoming=$q->fetch();
    $q=$db->prepareSelect('SELECT COALESCE(SUM(pending_amount),0) total FROM material_purchases WHERE company_id=? AND purchase_date<?',[$company,(new DateTimeImmutable($today))->modify('-30 days')->format('Y-m-d')]);$olderSupplier=$q->fetch();
    $current=end($monthly);$ongoing=[];foreach($projects as $p)if($p['is_active'] && $p['status']==='ongoing')$ongoing[]=['id'=>$p['id'],'name'=>$p['name'],'budget'=>(float)$p['budget'],'spent'=>$p['total_cost'],'income'=>$p['payments_received'],'net_profit'=>$p['gross_profit']];
    $result=[
        'active_projects'=>$totals['active_projects'],'total_project_value'=>$totals['contract_value'],'recognized_costs'=>$totals['total_cost'],'realized_payments'=>$totals['payments_received'],'outstanding_receivables'=>$totals['outstanding_receivables'],'supplier_outstanding'=>$totals['supplier_outstanding'],'subcontractor_outstanding'=>$totals['subcontractor_outstanding'],'labour_expenses'=>$totals['labour_cost'],'retention_held'=>$totals['retention_held'],'retention_eligible'=>$retention['eligible'],'pending_incoming_cheques'=>$totals['pending_incoming_cheques'],'pending_outgoing_cheques'=>(float)$outgoing['pending'],
        'income_this_month'=>$current['payments'],'expenses_this_month'=>$current['expense'],'pending_payables'=>$totals['supplier_outstanding'],'global_net_profit'=>$totals['gross_profit'],
        'global_expenses_breakdown'=>['general'=>$totals['other_cost'],'materials'=>$totals['material_cost'],'salaries'=>$totals['labour_cost'],'subcontractors'=>$totals['subcontractor_cost']],
        'ongoing_projects'=>$ongoing,'projects'=>$projects,'trend'=>$monthly,'retention'=>$retention,
        'alerts'=>['upcoming_retention'=>$retention['reminders'],'overdue_retention'=>$retention['overdue'],'pending_incoming'=>$totals['pending_incoming_cheques'],'upcoming_outgoing'=>(float)$outgoing['upcoming'],'bounced_outgoing'=>(float)$outgoing['bounced'],'bounced_incoming'=>(float)$incoming['bounced'],'supplier_pending_over_30_days'=>(float)$olderSupplier['total'],'budget_exceeded'=>$totals['budget_exceeded']]
    ];
    echo json_encode(['status'=>'success','data'=>$result]);
} catch(Throwable $e) {http_response_code(400);error_log('Dashboard error: '.$e->getMessage());echo json_encode(['status'=>'error','message'=>'Could not load dashboard.']);}

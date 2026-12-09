<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once '../../classes/Includes.php';
try {
    if (!isset($_SESSION['id'])) throw new RuntimeException('Unauthorized.');
    requirePagePermission('View');
    $company=(int)($_SESSION['company_id']??1);$type=$_GET['report']??'pnl';$project=(int)($_GET['project_id']??0);$supplier=(int)($_GET['supplier_id']??0);$contractor=(int)($_GET['subcontractor_id']??0);$employee=(int)($_GET['employee_id']??0);$from=$_GET['start_date']??'';$to=$_GET['end_date']??'';
    foreach([$from,$to] as $d)if($d){$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$parsed||$parsed->format('Y-m-d')!==$d)throw new InvalidArgumentException('Invalid date.');}
    if($from&&$to&&$from>$to)throw new InvalidArgumentException('Start date follows end date.');
    $pdo=(new Database())->pdo;$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $run=function($sql,$params)use($pdo){$q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);};
    $scope=function($alias,$date)use($project,$from,$to){$sql='';$params=[];if($project){$sql.=" AND $alias.project_id=?";$params[]=$project;}if($from){$sql.=" AND $alias.$date>=?";$params[]=$from;}if($to){$sql.=" AND $alias.$date<=?";$params[]=$to;}return [$sql,$params];};
    $columns=[];$data=[];
    if(in_array($type,['pnl','project_budget','project_cost_breakdown','overall_summary'],true)){
        $summary=new FinancialSummary();$rows=$summary->projects($project,$from,$to);
        if($type==='pnl'){$columns=['name'=>'Project','contract_value'=>'Contract value','approved_bills'=>'Approved bills','recognized_revenue'=>'Recognized revenue','payments_received'=>'Cash received','outstanding_receivables'=>'Receivables','retention_held'=>'Retention held','material_cost'=>'Materials','labour_cost'=>'Labour','subcontractor_cost'=>'Subcontractors','other_cost'=>'Other costs','total_cost'=>'Total cost','gross_profit'=>'Gross profit'];$data=$rows;}
        elseif($type==='project_budget'){$columns=['name'=>'Project','budget'=>'Budget','total_cost'=>'Recognized cost','budget_utilization'=>'Utilization %','gross_profit'=>'Gross profit'];$data=$rows;}
        elseif($type==='project_cost_breakdown'){$columns=['project_name'=>'Project','category'=>'Cost category','amount'=>'Amount'];foreach($rows as $r)foreach(['material_cost'=>'Materials','labour_cost'=>'Labour','subcontractor_cost'=>'Subcontractors','other_cost'=>'Other expenses'] as $key=>$label)$data[]=['project_name'=>$r['name'],'category'=>$label,'amount'=>$r[$key]];}
        else{$columns=['contract_value'=>'Project value','recognized_revenue'=>'Recognized revenue','payments_received'=>'Payments received','outstanding_receivables'=>'Receivables','total_cost'=>'Recognized costs','gross_profit'=>'Gross profit','supplier_outstanding'=>'Supplier outstanding','subcontractor_outstanding'=>'Subcontractor outstanding','retention_held'=>'Retention held','pending_incoming_cheques'=>'Incoming cheques pending'];$data=[$summary->totals($rows)];}
    } elseif(in_array($type,['income','project_income'],true)){
        [$where,$params]=$scope('i','payment_date');$columns=['payment_date'=>'Date','project_name'=>'Project','payment_method'=>'Method','reference_no'=>'Reference','amount'=>'Amount','source_type'=>'Source'];
        $data=$run("SELECT i.payment_date,p.name project_name,i.payment_method,i.reference_no,i.amount,COALESCE(i.source_type,'manual') source_type FROM incomes i JOIN projects p ON p.id=i.project_id AND p.company_id=i.company_id WHERE i.company_id=? $where ORDER BY i.payment_date DESC",array_merge([$company],$params));
    } elseif($type==='expense'){
        [$where,$params]=$scope('e','expense_date');$columns=['expense_date'=>'Date','project_name'=>'Project','category_name'=>'Category','description'=>'Description','amount'=>'Amount'];
        $data=$run("SELECT e.expense_date,p.name project_name,c.name category_name,e.description,e.amount FROM expenses e JOIN projects p ON p.id=e.project_id AND p.company_id=e.company_id LEFT JOIN expense_categories c ON c.id=e.category_id AND c.company_id=e.company_id WHERE e.company_id=? $where ORDER BY e.expense_date DESC",array_merge([$company],$params));
    } elseif($type==='project_expense'){
        $columns=['date'=>'Date','project_name'=>'Project','category'=>'Category','description'=>'Description','amount'=>'Amount'];
        $union="SELECT m.company_id,m.project_id,m.purchase_date date,'Materials' category,m.material_name description,m.total_amount amount FROM material_purchases m UNION ALL SELECT a.company_id,a.project_id,a.date,'Labour',e.name,a.total_cost FROM employee_attendance a JOIN employees e ON e.id=a.employee_id AND e.company_id=a.company_id WHERE a.project_id IS NOT NULL UNION ALL SELECT o.company_id,o.project_id,o.date,'Subcontractor',o.order_details,o.amount FROM project_sub_orders o UNION ALL SELECT x.company_id,x.project_id,x.expense_date,'Other',x.description,x.amount FROM expenses x";
        $where='';$params=[$company];if($project){$where.=' AND t.project_id=?';$params[]=$project;}if($from){$where.=' AND t.date>=?';$params[]=$from;}if($to){$where.=' AND t.date<=?';$params[]=$to;}
        $data=$run("SELECT t.date,p.name project_name,t.category,t.description,t.amount FROM ($union) t JOIN projects p ON p.id=t.project_id AND p.company_id=t.company_id WHERE t.company_id=? $where ORDER BY t.date DESC",$params);
    } elseif($type==='purchase'){
        [$where,$params]=$scope('m','purchase_date');$columns=['purchase_date'=>'Date','project_name'=>'Project','supplier_name'=>'Supplier','invoice_number'=>'Invoice','material_name'=>'Material','total_amount'=>'Cost','advance_paid'=>'Paid at purchase','pending_amount'=>'Outstanding'];
        $extra=$supplier?' AND m.supplier_id=?':'';if($supplier)$params[]=$supplier;
        $data=$run("SELECT m.*,p.name project_name,s.name supplier_name FROM material_purchases m JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id JOIN suppliers s ON s.id=m.supplier_id AND s.company_id=m.company_id WHERE m.company_id=? $where $extra ORDER BY m.purchase_date DESC",array_merge([$company],$params));
    } elseif($type==='supplier_outstanding'){
        $columns=['supplier_name'=>'Supplier','project_name'=>'Project','invoice_number'=>'Invoice','purchase_date'=>'Purchase date','pending_amount'=>'Outstanding'];
        [$where,$params]=$scope('m','purchase_date');$extra=$supplier?' AND m.supplier_id=?':'';if($supplier)$params[]=$supplier;
        $data=$run("SELECT s.name supplier_name,p.name project_name,m.invoice_number,m.purchase_date,m.pending_amount FROM material_purchases m JOIN suppliers s ON s.id=m.supplier_id AND s.company_id=m.company_id JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id WHERE m.company_id=? AND m.pending_amount>0 $where $extra ORDER BY m.purchase_date",array_merge([$company],$params));
    } elseif(in_array($type,['supplier_payments','outgoing_cheques'],true)){
        $columns=['payment_date'=>'Date','project_name'=>'Project','supplier_name'=>'Supplier','invoice_number'=>'Invoice','payment_method'=>'Method','reference_number'=>'Reference','cheque_number'=>'Cheque','expected_realization_date'=>'Expected','actual_realization_date'=>'Realized','status'=>'Status','amount'=>'Amount'];
        $sql="SELECT sp.*,m.invoice_number,p.name project_name,s.name supplier_name FROM supplier_payments sp JOIN material_purchases m ON m.id=sp.material_purchase_id AND m.company_id=sp.company_id JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id JOIN suppliers s ON s.id=m.supplier_id AND s.company_id=m.company_id WHERE sp.company_id=?";$params=[$company];
        if($type==='outgoing_cheques')$sql.=" AND sp.payment_method='cheque'";
        if($project){$sql.=' AND m.project_id=?';$params[]=$project;}if($supplier){$sql.=' AND m.supplier_id=?';$params[]=$supplier;}if($from){$sql.=' AND sp.payment_date>=?';$params[]=$from;}if($to){$sql.=' AND sp.payment_date<=?';$params[]=$to;}
        $data=$run($sql.' ORDER BY sp.payment_date DESC',$params);
    } elseif($type==='supplier_ledger'){
        if(!$supplier)throw new InvalidArgumentException('Select a supplier.');$ledger=(new SupplierFinance())->ledger($supplier,$project,$from,$to);$columns=['date'=>'Date','project'=>'Project','type'=>'Type','reference'=>'Reference','debit'=>'Invoice','credit'=>'Payment','balance'=>'Balance','status'=>'Status'];$data=$ledger['rows'];
    } elseif(in_array($type,['attendance','labour'],true)){
        $columns=['date'=>'Date','project_name'=>'Project','employee_name'=>'Employee','status'=>'Attendance','daily_rate'=>'Daily rate','ot_hours'=>'OT hours','ot_rate'=>'OT rate','total_cost'=>'Labour cost'];
        $data=(new LabourFinance())->report($from?:'2000-01-01',$to?:'2100-12-31',$employee,$project);
    } elseif($type==='salary'){
        $columns=['payment_date'=>'Date','employee_name'=>'Employee','period_note'=>'Period','gross_amount'=>'Gross','advance_deducted'=>'Advance','other_deductions'=>'Other deductions','net_amount'=>'Net payable','amount'=>'Paid','remaining_amount'=>'Remaining'];
        $sql='SELECT s.*,e.name employee_name FROM salary_payments s JOIN employees e ON e.id=s.employee_id AND e.company_id=s.company_id WHERE s.company_id=?';$params=[$company];if($employee){$sql.=' AND s.employee_id=?';$params[]=$employee;}if($from){$sql.=' AND s.payment_date>=?';$params[]=$from;}if($to){$sql.=' AND s.payment_date<=?';$params[]=$to;}$data=$run($sql.' ORDER BY s.payment_date DESC',$params);
    } elseif($type==='employee_advances'){
        $columns=['date'=>'Date','employee_name'=>'Employee','payment_method'=>'Method','reference_number'=>'Reference','amount'=>'Advance','deducted_amount'=>'Deducted','status'=>'Status'];
        $sql='SELECT a.*,e.name employee_name FROM employee_advances a JOIN employees e ON e.id=a.employee_id AND e.company_id=a.company_id WHERE a.company_id=?';$params=[$company];if($employee){$sql.=' AND a.employee_id=?';$params[]=$employee;}if($from){$sql.=' AND a.date>=?';$params[]=$from;}if($to){$sql.=' AND a.date<=?';$params[]=$to;}$data=$run($sql.' ORDER BY a.date DESC',$params);
    } elseif(in_array($type,['subcontractor_advances','subcontractor_payments'],true)){
        $columns=['payment_date'=>'Date','project_name'=>'Project','subcontractor_name'=>'Subcontractor','payment_type'=>'Type','payment_method'=>'Method','reference_number'=>'Reference','amount'=>'Amount'];
        $sql='SELECT sp.*,p.name project_name,s.name subcontractor_name FROM subcontractor_payments sp JOIN projects p ON p.id=sp.project_id AND p.company_id=sp.company_id JOIN subcontractors s ON s.id=sp.subcontractor_id AND s.company_id=sp.company_id WHERE sp.company_id=?';$params=[$company];if($type==='subcontractor_advances')$sql.=" AND sp.payment_type='advance'";if($project){$sql.=' AND sp.project_id=?';$params[]=$project;}if($contractor){$sql.=' AND sp.subcontractor_id=?';$params[]=$contractor;}if($from){$sql.=' AND sp.payment_date>=?';$params[]=$from;}if($to){$sql.=' AND sp.payment_date<=?';$params[]=$to;}$data=$run($sql.' ORDER BY sp.payment_date DESC',$params);
    } elseif($type==='subcontractor_bills'){
        $columns=['bill_date'=>'Date','project_name'=>'Project','subcontractor_name'=>'Subcontractor','reference_number'=>'Reference','period_start'=>'Period from','period_end'=>'Period to','amount'=>'Bill amount','status'=>'Status'];
        $sql='SELECT b.*,p.name project_name,s.name subcontractor_name FROM subcontractor_bills b JOIN projects p ON p.id=b.project_id AND p.company_id=b.company_id JOIN subcontractors s ON s.id=b.subcontractor_id AND s.company_id=b.company_id WHERE b.company_id=?';$params=[$company];if($project){$sql.=' AND b.project_id=?';$params[]=$project;}if($contractor){$sql.=' AND b.subcontractor_id=?';$params[]=$contractor;}if($from){$sql.=' AND b.bill_date>=?';$params[]=$from;}if($to){$sql.=' AND b.bill_date<=?';$params[]=$to;}$data=$run($sql.' ORDER BY b.bill_date DESC',$params);
    } elseif($type==='subcontractor_outstanding'){
        $columns=['project_name'=>'Project','subcontractor_name'=>'Subcontractor','approved_bills'=>'Approved bills','paid'=>'Advances and payments','outstanding'=>'Outstanding'];
        $sql="SELECT p.name project_name,s.name subcontractor_name,COALESCE(b.total,0) approved_bills,COALESCE(pay.total,0) paid,COALESCE(b.total,0)-COALESCE(pay.total,0) outstanding FROM (SELECT company_id,project_id,subcontractor_id FROM subcontractor_assignments UNION SELECT company_id,project_id,subcontractor_id FROM subcontractor_bills UNION SELECT company_id,project_id,subcontractor_id FROM subcontractor_payments) a JOIN projects p ON p.id=a.project_id AND p.company_id=a.company_id JOIN subcontractors s ON s.id=a.subcontractor_id AND s.company_id=a.company_id LEFT JOIN (SELECT company_id,project_id,subcontractor_id,SUM(amount) total FROM subcontractor_bills WHERE status='approved' GROUP BY company_id,project_id,subcontractor_id) b ON b.company_id=a.company_id AND b.project_id=a.project_id AND b.subcontractor_id=a.subcontractor_id LEFT JOIN (SELECT company_id,project_id,subcontractor_id,SUM(amount) total FROM subcontractor_payments GROUP BY company_id,project_id,subcontractor_id) pay ON pay.company_id=a.company_id AND pay.project_id=a.project_id AND pay.subcontractor_id=a.subcontractor_id WHERE a.company_id=?";$params=[$company];if($project){$sql.=' AND a.project_id=?';$params[]=$project;}if($contractor){$sql.=' AND a.subcontractor_id=?';$params[]=$contractor;}$data=$run($sql,$params);
    } elseif($type==='subcontractor_ledger'){
        if(!$contractor)throw new InvalidArgumentException('Select a subcontractor.');$ledger=(new SubcontractorFinance())->ledger($contractor,$project,$from,$to);$columns=['date'=>'Date','type'=>'Type','reference'=>'Reference','debit'=>'Bill','credit'=>'Payment','balance'=>'Balance'];$data=$ledger['rows'];
    } elseif($type==='incoming_cheques'){
        $columns=['received_date'=>'Received','project_name'=>'Project','client_name'=>'Client','bank_name'=>'Bank','cheque_number'=>'Cheque','amount'=>'Amount','expected_realization_date'=>'Expected','actual_realization_date'=>'Realized','status'=>'Status'];
        $data=(new ProjectReceivables())->cheques($project,'',$from,$to,$_GET['date_basis']??'received');
    } elseif($type==='retention'){
        $columns=['project_name'=>'Project','bill_reference'=>'Bill','bill_date'=>'Date','gross_amount'=>'Gross','retention_percentage'=>'Percent','retention_amount'=>'Held','released_amount'=>'Released','deducted_amount'=>'Deducted','remaining_amount'=>'Remaining','expected_release_date'=>'Expected','last_release_date'=>'Actual release','status'=>'Status'];
        $data=(new ProjectReceivables())->bills($project);$data=array_values(array_filter($data,fn($r)=>(!$from||$r['bill_date']>=$from)&&(!$to||$r['bill_date']<=$to)));
    } elseif($type==='monthly'){
        $columns=['month'=>'Month','payments'=>'Received cash','other'=>'Other costs','materials'=>'Materials','labour'=>'Labour','subcontractors'=>'Subcontractors','expense'=>'Total costs'];
        $data=(new FinancialSummary())->monthly(24);$data=array_values(array_filter($data,fn($r)=>(!$from||$r['period']>=substr($from,0,7))&&(!$to||$r['period']<=substr($to,0,7))));
    } else throw new InvalidArgumentException('Invalid report type.');
    echo json_encode(['status'=>'success','columns'=>$columns,'data'=>$data]);
} catch(Throwable $e) {http_response_code(400);error_log('Report error: '.$e->getMessage());echo json_encode(['status'=>'error','message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Could not generate report.']);}

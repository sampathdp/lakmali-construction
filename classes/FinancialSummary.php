<?php
/** One source of definitions for project profitability and dashboard totals. */
class FinancialSummary
{
    private PDO $pdo;
    private int $company;
    public function __construct()
    {
        $this->pdo=(new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->company=(int)($_SESSION['company_id']??1);
    }
    private function grouped($table,$dateColumn,$expression,$project=0,$from='',$to='',$condition='1=1')
    {
        // All SQL identifiers and expressions are constants supplied by this class.
        $projectField='project_id';$companyField='company_id';
        if (strpos($table,'retention_events ')===0) {$projectField='b.project_id';$companyField='e.company_id';}
        if (strpos($table,'supplier_payments ')===0) {$projectField='m.project_id';$companyField='sp.company_id';}
        $sql="SELECT $projectField project_id,COALESCE(SUM($expression),0) total FROM $table WHERE $companyField=? AND $condition";
        $params=[$this->company];
        if ($project) {$sql.=" AND $projectField=?";$params[]=$project;}
        if ($from) {$sql.=" AND $dateColumn>=?";$params[]=$from;}
        if ($to) {$sql.=" AND $dateColumn<=?";$params[]=$to;}
        $q=$this->pdo->prepare($sql." GROUP BY $projectField");$q->execute($params);
        $out=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$out[(int)$row['project_id']]=(float)$row['total'];return $out;
    }
    private function checkDate($value)
    {
        if (!$value) return;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        if (!$d || $d->format('Y-m-d')!==$value) throw new InvalidArgumentException('Invalid report date.');
    }
    public function projects($project=0,$from='',$to='')
    {
        $this->checkDate($from);$this->checkDate($to);
        if ($from && $to && $from>$to) throw new InvalidArgumentException('Start date follows end date.');
        $sql='SELECT p.id,p.name,p.status,p.is_active,p.budget,p.client_name,COALESCE(r.original_value,p.budget) contract_value FROM projects p LEFT JOIN project_retention_settings r ON r.project_id=p.id AND r.company_id=p.company_id WHERE p.company_id=?';
        $params=[$this->company];if($project){$sql.=' AND p.id=?';$params[]=$project;}
        $q=$this->pdo->prepare($sql.' ORDER BY p.name');$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) return [];
        $maps=[
            'bills'=>$this->grouped('retention_bills','bill_date','gross_amount',$project,$from,$to),
            'retention_original'=>$this->grouped('retention_bills','bill_date','retention_amount',$project,$from,$to),
            'retention_deductions'=>$this->grouped('retention_events e JOIN retention_bills b ON b.id=e.retention_bill_id AND b.company_id=e.company_id','e.event_date','e.amount',$project,$from,$to,"e.event_type='deduction'"),
            'retention_released'=>$this->grouped('retention_events e JOIN retention_bills b ON b.id=e.retention_bill_id AND b.company_id=e.company_id','e.event_date','e.amount',$project,$from,$to,"e.event_type='release'"),
            'received'=>$this->grouped('incomes','payment_date','amount',$project,$from,$to),
            'materials'=>$this->grouped('material_purchases','purchase_date','total_amount',$project,$from,$to),
            'material_initial_paid'=>$this->grouped('material_purchases','purchase_date','advance_paid',$project,$from,$to),
            'supplier_paid'=>$this->grouped('supplier_payments sp JOIN material_purchases m ON m.id=sp.material_purchase_id AND m.company_id=sp.company_id','COALESCE(sp.actual_realization_date,sp.payment_date)','sp.amount',$project,$from,$to,"sp.status='Realized'"),
            'labour'=>$this->grouped('employee_attendance','date','total_cost',$project,$from,$to),
            'subcontractors'=>$this->grouped('project_sub_orders','date','amount',$project,$from,$to),
            'subcontractor_paid'=>$this->grouped('subcontractor_payments','payment_date','amount',$project,$from,$to),
            'other'=>$this->grouped('expenses','expense_date','amount',$project,$from,$to),
            'pending_cheques'=>$this->grouped('incoming_cheques','received_date','amount',$project,$from,$to,"status IN ('Received','Deposited','Pending')"),
            'supplier_outstanding'=>$this->grouped('material_purchases','purchase_date','pending_amount',$project),
            'sub_bills'=>$this->grouped('subcontractor_bills','bill_date','amount',$project, '', '',"status='approved'"),
            'sub_paid_all'=>$this->grouped('subcontractor_payments','payment_date','amount',$project)
        ];
        // Joined tables expose project_id through their parent aliases; qualify it in grouped().
        foreach ($rows as &$row) {
            $id=(int)$row['id'];$v=fn($name)=>$maps[$name][$id]??0.0;
            $row['submitted_bills']=$v('bills');
            $row['approved_bills']=$v('bills'); // Recorded retention bills are approved at entry.
            $row['retention_deductions']=$v('retention_deductions');
            $row['recognized_revenue']=$v('bills')-$v('retention_deductions');
            $row['payments_received']=$v('received');
            $row['outstanding_receivables']=max(0,$row['recognized_revenue']-$v('received'));
            $row['unapplied_receipts']=max(0,$v('received')-$row['recognized_revenue']);
            $row['retention_held']=max(0,$v('retention_original')-$v('retention_deductions')-$v('retention_released'));
            $row['pending_incoming_cheques']=$v('pending_cheques');
            $row['material_cost']=$v('materials');$row['labour_cost']=$v('labour');$row['subcontractor_cost']=$v('subcontractors');$row['other_cost']=$v('other');
            $row['total_cost']=$v('materials')+$v('labour')+$v('subcontractors')+$v('other');
            $row['gross_profit']=$row['recognized_revenue']-$row['total_cost'];
            $row['budget_utilization']=(float)$row['budget']>0?round($row['total_cost']/(float)$row['budget']*100,2):null;
            $row['material_paid']=$v('material_initial_paid')+$v('supplier_paid');
            $row['subcontractor_paid']=$v('subcontractor_paid');
            $row['supplier_outstanding']=$v('supplier_outstanding');
            $row['subcontractor_outstanding']=$v('sub_bills')-$v('sub_paid_all');
            $row['recorded_cash_outflow']=$v('other')+$v('material_initial_paid')+$v('supplier_paid')+$v('subcontractor_paid');
            $row['recorded_cash_position']=$v('received')-$row['recorded_cash_outflow'];
        }
        return $rows;
    }
    public function totals($rows)
    {
        $fields=['contract_value','recognized_revenue','payments_received','outstanding_receivables','retention_held','pending_incoming_cheques','material_cost','labour_cost','subcontractor_cost','other_cost','total_cost','gross_profit','supplier_outstanding','subcontractor_outstanding'];
        $out=array_fill_keys($fields,0.0);$out['active_projects']=0;$out['budget_exceeded']=[];
        foreach($rows as $r){if($r['is_active'] && in_array($r['status'],['planned','ongoing'],true))$out['active_projects']++;foreach($fields as $f)$out[$f]+=(float)$r[$f];if($r['budget_utilization']!==null && $r['budget_utilization']>100)$out['budget_exceeded'][]=$r;}
        return $out;
    }
    public function monthly($months=6)
    {
        $start=(new DateTimeImmutable('first day of this month'))->modify('-'.($months-1).' months')->format('Y-m-d');
        $tables=[['incomes','payment_date','amount','payments'],['expenses','expense_date','amount','other'],['material_purchases','purchase_date','total_amount','materials'],['employee_attendance','date','total_cost','labour'],['project_sub_orders','date','amount','subcontractors']];
        $rows=[];for($i=$months-1;$i>=0;$i--){$d=(new DateTimeImmutable('first day of this month'))->modify("-$i months");$key=$d->format('Y-m');$rows[$key]=['period'=>$key,'month'=>$d->format('M Y'),'payments'=>0,'other'=>0,'materials'=>0,'labour'=>0,'subcontractors'=>0];}
        foreach($tables as [$table,$date,$amount,$field]){$q=$this->pdo->prepare("SELECT DATE_FORMAT($date,'%Y-%m') month,COALESCE(SUM($amount),0) total FROM $table WHERE company_id=? AND $date>=? GROUP BY DATE_FORMAT($date,'%Y-%m')");$q->execute([$this->company,$start]);foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)if(isset($rows[$r['month']]))$rows[$r['month']][$field]=(float)$r['total'];}
        foreach($rows as &$r){$r['income']=$r['payments'];$r['expense']=$r['other']+$r['materials']+$r['labour']+$r['subcontractors'];}
        return array_values($rows);
    }
}

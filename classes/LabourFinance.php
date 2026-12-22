<?php
class LabourFinance
{
    private $pdo;
    private $company;
    public function __construct()
    {
        $this->pdo = (new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->company = (int)($_SESSION['company_id'] ?? 1);
    }
    private function row($sql, $params)
    {
        $s=$this->pdo->prepare($sql); $s->execute($params); return $s->fetch(PDO::FETCH_ASSOC);
    }
    private function date($date)
    {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$date);
        if (!$d || $d->format('Y-m-d') !== $date) throw new InvalidArgumentException('Invalid date.');
        return $date;
    }
    private function money($n)
    {
        if (!is_numeric($n) || !is_finite((float)$n) || (float)$n < 0) throw new InvalidArgumentException('Invalid amount.');
        return round((float)$n,2);
    }
    public function attendance($date,$entries)
    {
        $this->date($date);
        if (!is_array($entries) || !$entries || count($entries)>200) throw new InvalidArgumentException('Select employees.');
        $ids=[];
        $this->pdo->beginTransaction();
        try {
            $q=$this->pdo->prepare('INSERT INTO employee_attendance (company_id,employee_id,date,status,notes,ot_hours,project_id,daily_rate,ot_rate,total_cost) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status),notes=VALUES(notes),ot_hours=VALUES(ot_hours),project_id=VALUES(project_id),daily_rate=VALUES(daily_rate),ot_rate=VALUES(ot_rate),total_cost=VALUES(total_cost)');
            foreach ($entries as $entry) {
                $id=(int)($entry['employee_id']??0);
                if (!$id || isset($ids[$id])) throw new InvalidArgumentException('Duplicate or invalid employee.');
                $ids[$id]=true;
                $employee=$this->row('SELECT * FROM employees WHERE id=? AND company_id=? AND status=? FOR UPDATE',[$id,$this->company,'active']);
                if (!$employee) throw new InvalidArgumentException('Employee not found.');
                if ($this->row('SELECT id FROM salary_payments WHERE company_id=? AND employee_id=? AND month=? AND year=? LIMIT 1',[$this->company,$id,(int)substr($date,5,2),(int)substr($date,0,4)])) throw new InvalidArgumentException('Attendance is locked after payroll for this month.');
                $status=$entry['status']??'';
                if (!in_array($status,['present','half_day','absent'],true)) throw new InvalidArgumentException('Invalid attendance type.');
                $project=(int)($entry['project_id']??0);
                if ($status!=='absent' && (!$project || !$this->row('SELECT id FROM projects WHERE id=? AND company_id=? AND is_active=1',[$project,$this->company]))) throw new InvalidArgumentException('Select a valid project.');
                $rate=$this->money($entry['daily_rate']??($employee['daily_rate']??($employee['salary_type']==='daily'?$employee['rate']:0)));
                if ($status!=='absent' && $rate<=0) throw new InvalidArgumentException('Enter a daily rate for this employee.');
                $otRate=$this->money($entry['ot_rate']??$employee['ot_rate']);
                $hours=(float)($entry['ot_hours']??0);
                if (!is_finite($hours) || $hours<0 || $hours>24 || ($status==='absent' && $hours>0)) throw new InvalidArgumentException('Invalid overtime hours.');
                $cost=round(($status==='present'?1:($status==='half_day'?.5:0))*$rate+$hours*$otRate,2);
                $q->execute([$this->company,$id,$date,$status,trim((string)($entry['notes']??'')),$hours,$status==='absent'?null:$project,$rate,$otRate,$cost]);
            }
            $this->pdo->commit(); return count($entries);
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }
    public function advance($input)
    {
        $id=(int)($input['employee_id']??0); $amount=$this->money($input['amount']??-1);
        $date=$this->date($input['date']??''); $method=$input['payment_method']??'';
        $key=trim((string)($input['request_key']??''));
        if (!preg_match('/^[a-f0-9]{32}$/',$key)) throw new InvalidArgumentException('Invalid submission key.');
        if ($amount<=0 || !in_array($method,['cash','bank'],true) || !$this->row('SELECT id FROM employees WHERE id=? AND company_id=?',[$id,$this->company])) throw new InvalidArgumentException('Invalid advance.');
        $s=$this->pdo->prepare("INSERT INTO employee_advances (company_id,employee_id,amount,date,notes,status,payment_method,reference_number,request_key) VALUES (?,?,?,?,?,'approved',?,?,?)");
        $s->execute([$this->company,$id,$amount,$date,trim((string)($input['notes']??'')),$method,trim((string)($input['reference_number']??''))?:null,$key]);
        return (int)$this->pdo->lastInsertId();
    }
    public function advances($employeeId,$month,$year)
    {
        $month=(int)$month; $year=(int)$year;
        if ($month<1 || $month>12 || $year<2000 || $year>2100) throw new InvalidArgumentException('Invalid month.');
        $start=sprintf('%04d-%02d-01',$year,$month); $end=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        $q=$this->pdo->prepare('SELECT id,date,amount,deducted_amount,payment_method,reference_number,notes,status FROM employee_advances WHERE company_id=? AND employee_id=? AND date>=? AND date<? ORDER BY date,id');
        $q->execute([$this->company,(int)$employeeId,$start,$end]);
        $o=$this->row("SELECT COALESCE(SUM(amount-deducted_amount),0) total FROM employee_advances WHERE company_id=? AND employee_id=? AND status IN ('approved','pending')",[$this->company,(int)$employeeId]);
        return ['rows'=>$q->fetchAll(PDO::FETCH_ASSOC),'outstanding'=>(float)$o['total']];
    }
    private function editableAdvance($id)
    {
        $a=$this->row('SELECT * FROM employee_advances WHERE id=? AND company_id=?',[(int)$id,$this->company]);
        if (!$a) throw new InvalidArgumentException('Advance not found.');
        if ((float)$a['deducted_amount']>0 || $a['status']==='deducted') throw new InvalidArgumentException('Advance already deducted from salary; cannot change.');
        return $a;
    }
    public function updateAdvance($input)
    {
        $a=$this->editableAdvance($input['id']??0);
        $amount=$this->money($input['amount']??-1); $method=$input['payment_method']??'';
        if ($amount<=0 || !in_array($method,['cash','bank'],true)) throw new InvalidArgumentException('Invalid advance.');
        $s=$this->pdo->prepare('UPDATE employee_advances SET amount=?,payment_method=?,reference_number=?,notes=? WHERE id=? AND company_id=? AND deducted_amount=0');
        $s->execute([$amount,$method,trim((string)($input['reference_number']??''))?:null,trim((string)($input['notes']??'')),$a['id'],$this->company]);
        return (int)$a['id'];
    }
    public function deleteAdvance($id)
    {
        $a=$this->editableAdvance($id);
        $s=$this->pdo->prepare('DELETE FROM employee_advances WHERE id=? AND company_id=? AND deducted_amount=0');
        $s->execute([$a['id'],$this->company]);
        return (int)$a['id'];
    }
    public function summary($employeeId,$month,$year)
    {
        $month=(int)$month; $year=(int)$year;
        if ($month<1 || $month>12 || $year<2000 || $year>2100) throw new InvalidArgumentException('Invalid month.');
        $employee=$this->row('SELECT * FROM employees WHERE id=? AND company_id=?',[$employeeId,$this->company]);
        if (!$employee) throw new InvalidArgumentException('Employee not found.');
        $start=sprintf('%04d-%02d-01',$year,$month); $end=(new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        $a=$this->row("SELECT COALESCE(SUM(status='present'),0) full_days,COALESCE(SUM(status='half_day'),0) half_days,COALESCE(SUM(ot_hours),0) ot_hours,COALESCE(SUM(CASE WHEN status='present' THEN COALESCE(daily_rate,?) WHEN status='half_day' THEN COALESCE(daily_rate,?)/2 ELSE 0 END),0) basic,COALESCE(SUM(ot_hours*COALESCE(ot_rate,?)),0) overtime FROM employee_attendance WHERE company_id=? AND employee_id=? AND date>=? AND date<?",[$employee['rate'],$employee['rate'],$employee['ot_rate'],$this->company,$employeeId,$start,$end]);
        $basic=$employee['salary_type']==='daily' ? round((float)$a['basic'],2) : (float)$employee['rate'];
        $ot=round((float)$a['overtime'],2); $gross=$basic+$ot;
        $advance=$this->row("SELECT COALESCE(SUM(amount-deducted_amount),0) total FROM employee_advances WHERE company_id=? AND employee_id=? AND status IN ('approved','pending') AND date<?",[$this->company,$employeeId,$end]);
        $payment=$this->row('SELECT * FROM salary_payments WHERE company_id=? AND employee_id=? AND month=? AND year=? ORDER BY id DESC LIMIT 1',[$this->company,$employeeId,$month,$year]);
        return ['employee_id'=>$employeeId,'name'=>$employee['name'],'type'=>$employee['salary_type'],'rate'=>$employee['rate'],'full_days'=>(int)$a['full_days'],'half_days'=>(int)$a['half_days'],'days_worked'=>(float)$a['full_days']+(float)$a['half_days']*.5,'ot_hours'=>(float)$a['ot_hours'],'basic'=>$basic,'ot_amount'=>$ot,'gross'=>$gross,'advances'=>(float)$advance['total'],'net'=>max(0,$gross-(float)$advance['total']),'amount_paid'=>$payment?(float)$payment['amount']:0,'remaining'=>$payment?(float)($payment['remaining_amount']??0):max(0,$gross-(float)$advance['total']),'is_paid'=>(bool)$payment,'payment_id'=>$payment['id']??null];
    }
    public function pay($input)
    {
        $id=(int)($input['employee_id']??0); $month=(int)($input['month']??0); $year=(int)($input['year']??0);
        $date=$this->date($input['payment_date']??'');
        $this->pdo->beginTransaction();
        try {
            if (!$this->row('SELECT id FROM employees WHERE id=? AND company_id=? FOR UPDATE',[$id,$this->company])) throw new InvalidArgumentException('Employee not found.');
            $existing=$this->row('SELECT id FROM salary_payments WHERE company_id=? AND employee_id=? AND month=? AND year=?',[$this->company,$id,$month,$year]);
            if ($existing) throw new InvalidArgumentException('Payroll for this employee and month already exists.');
            $s=$this->summary($id,$month,$year);
            $other=$this->money($input['other_deductions']??0);
            if ($other>$s['gross']) throw new InvalidArgumentException('Deductions exceed earnings.');
            $advanceUsed=min($s['advances'],$s['gross']-$other);
            $net=round($s['gross']-$advanceUsed-$other,2);
            $paid=$this->money($input['amount_paid']??$net);
            if ($paid>$net) throw new InvalidArgumentException('Payment exceeds net salary.');
            $q=$this->pdo->prepare('INSERT INTO salary_payments (company_id,employee_id,month,year,total_days_worked,gross_amount,advance_deducted,net_amount,amount,payment_date,period_note,notes,basic_amount,ot_amount,other_deductions,remaining_amount) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$id,$month,$year,$s['days_worked'],$s['gross'],$advanceUsed,$net,$paid,$date,date('F Y',strtotime(sprintf('%04d-%02d-01',$year,$month))),trim((string)($input['notes']??'')),$s['basic'],$s['ot_amount'],$other,$net-$paid]);
            $paymentId=(int)$this->pdo->lastInsertId();
            if ($paid>0) { $q=$this->pdo->prepare('INSERT INTO salary_payment_installments (company_id,salary_payment_id,amount,payment_date) VALUES (?,?,?,?)'); $q->execute([$this->company,$paymentId,$paid,$date]); }
            $end=(new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month)))->modify('+1 month')->format('Y-m-d');
            $q=$this->pdo->prepare("SELECT id,amount,deducted_amount FROM employee_advances WHERE company_id=? AND employee_id=? AND status IN ('approved','pending') AND date<? ORDER BY date,id FOR UPDATE");
            $q->execute([$this->company,$id,$end]); $remainingAdvance=$advanceUsed;
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $advance) {
                if ($remainingAdvance<=0) break;
                $use=min($remainingAdvance,round((float)$advance['amount']-(float)$advance['deducted_amount'],2));
                if ($use<=0) continue;
                $newDeducted=round((float)$advance['deducted_amount']+$use,2);
                $u=$this->pdo->prepare('UPDATE employee_advances SET deducted_amount=?,status=?,deducted_payment_id=? WHERE id=? AND company_id=?');
                $u->execute([$newDeducted,$newDeducted >= (float)$advance['amount']?'deducted':'approved',$paymentId,$advance['id'],$this->company]);
                $link=$this->pdo->prepare('INSERT INTO employee_advance_deductions (company_id,advance_id,salary_payment_id,amount) VALUES (?,?,?,?)');
                $link->execute([$this->company,$advance['id'],$paymentId,$use]);
                $remainingAdvance-=$use;
            }
            $this->pdo->commit(); return $paymentId;
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }
    public function settle($id,$amount,$date)
    {
        $amount=$this->money($amount); $this->date($date);
        if ($amount<=0) throw new InvalidArgumentException('Invalid amount.');
        $this->pdo->beginTransaction();
        try {
            $p=$this->row('SELECT * FROM salary_payments WHERE id=? AND company_id=? FOR UPDATE',[(int)$id,$this->company]);
            if (!$p || $amount>(float)$p['remaining_amount']) throw new InvalidArgumentException('Amount exceeds remaining salary.');
            $q=$this->pdo->prepare('UPDATE salary_payments SET amount=amount+?,remaining_amount=remaining_amount-? WHERE id=? AND company_id=?');
            $q->execute([$amount,$amount,$id,$this->company]);
            $q=$this->pdo->prepare('INSERT INTO salary_payment_installments (company_id,salary_payment_id,amount,payment_date) VALUES (?,?,?,?)');
            $q->execute([$this->company,$id,$amount,$date]);
            $this->pdo->commit();
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }
    public function report($from,$to,$employee=0,$project=0)
    {
        $this->date($from);$this->date($to);
        $sql='SELECT a.*,e.name employee_name,COALESCE(e.category,e.role) category,p.name project_name FROM employee_attendance a JOIN employees e ON e.id=a.employee_id AND e.company_id=a.company_id LEFT JOIN projects p ON p.id=a.project_id AND p.company_id=a.company_id WHERE a.company_id=? AND a.date BETWEEN ? AND ?';
        $params=[$this->company,$from,$to];
        if ($employee) {$sql.=' AND a.employee_id=?';$params[]=$employee;}
        if ($project) {$sql.=' AND a.project_id=?';$params[]=$project;}
        $sql.=' ORDER BY a.date DESC,e.name';
        $q=$this->pdo->prepare($sql);$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
}

<?php
class ProjectReceivables
{
    private PDO $pdo;
    private int $company;
    public function __construct()
    {
        $this->pdo=(new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->company=(int)($_SESSION['company_id']??1);
    }
    private function row($sql,$values)
    {
        $q=$this->pdo->prepare($sql);$q->execute($values);return $q->fetch(PDO::FETCH_ASSOC);
    }
    private function date($value,$optional=false)
    {
        if ($optional && ($value===null || $value==='')) return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$value);
        if (!$d || $d->format('Y-m-d')!==$value) throw new InvalidArgumentException('Invalid date.');
        return $value;
    }
    private function money($value,$allowZero=false)
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<($allowZero?0:0.01)) throw new InvalidArgumentException('Invalid amount.');
        return round((float)$value,2);
    }
    private function percentage($value)
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<0 || (float)$value>100) throw new InvalidArgumentException('Invalid retention percentage.');
        return round((float)$value,4);
    }
    private function key($value)
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{32}$/',$value)) throw new InvalidArgumentException('Invalid submission key.');
        return $value;
    }
    private function project($id)
    {
        $p=$this->row('SELECT * FROM projects WHERE id=? AND company_id=?',[(int)$id,$this->company]);
        if (!$p) throw new InvalidArgumentException('Project not found.');
        return $p;
    }
    private function upload($file)
    {
        if (!$file || ($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if ($file['error']!==UPLOAD_ERR_OK || $file['size']>5*1024*1024) throw new InvalidArgumentException('Attachment must be at most 5 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;
        if (!$ext) throw new InvalidArgumentException('Use PDF, JPG or PNG.');
        $dir=BASE_PATH.'/uploads/receivables';
        if (!is_dir($dir) && !mkdir($dir,0750,true)) throw new RuntimeException('Cannot create attachment directory.');
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Cannot save attachment.');
        return $name;
    }
    public function attachment($table,$id)
    {
        if (!in_array($table,['retention_events','incoming_cheques'],true)) throw new InvalidArgumentException('Invalid attachment.');
        $row=$this->row("SELECT attachment FROM $table WHERE id=? AND company_id=?",[(int)$id,$this->company]);
        if (!$row || !$row['attachment']) throw new InvalidArgumentException('Attachment not found.');
        $path=BASE_PATH.'/uploads/receivables/'.basename($row['attachment']);
        if (!is_file($path)) throw new InvalidArgumentException('Attachment missing.');
        return $path;
    }
    public function settings($projectId)
    {
        $p=$this->project($projectId);
        return $this->row('SELECT * FROM project_retention_settings WHERE project_id=? AND company_id=?',[$projectId,$this->company]) ?: [
            'project_id'=>$projectId,'client_name'=>$p['client_name'],'project_start_date'=>$p['start_date'],'completion_date'=>null,'original_value'=>$p['budget'],'default_percentage'=>0,'default_defects_months'=>0,'release_conditions'=>'','remarks'=>''
        ];
    }
    public function saveSettings($input)
    {
        $project=(int)($input['project_id']??0);$this->project($project);
        $client=trim((string)($input['client_name']??''));
        $percent=$this->percentage($input['default_percentage']??0);$months=(int)($input['default_defects_months']??0);
        if ($client==='' || strlen($client)>255 || $percent>100 || $months<0 || $months>240) throw new InvalidArgumentException('Invalid retention settings.');
        $start=$this->date($input['project_start_date']??null,true);$completion=$this->date($input['completion_date']??null,true);
        if ($start && $completion && $completion<$start) throw new InvalidArgumentException('Completion precedes start.');
        $value=($input['original_value']??'')===''?null:$this->money($input['original_value'],true);
        $q=$this->pdo->prepare('INSERT INTO project_retention_settings (project_id,company_id,client_name,project_start_date,completion_date,original_value,default_percentage,default_defects_months,release_conditions,remarks) VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE client_name=VALUES(client_name),project_start_date=VALUES(project_start_date),completion_date=VALUES(completion_date),original_value=VALUES(original_value),default_percentage=VALUES(default_percentage),default_defects_months=VALUES(default_defects_months),release_conditions=VALUES(release_conditions),remarks=VALUES(remarks)');
        $q->execute([$project,$this->company,$client,$start,$completion,$value,$percent,$months,trim((string)($input['release_conditions']??'')),trim((string)($input['remarks']??''))]);
    }
    public function addBill($input)
    {
        $project=(int)($input['project_id']??0);$this->project($project);
        $settings=$this->settings($project);
        $reference=trim((string)($input['bill_reference']??''));$label=trim((string)($input['bill_label']??''));
        if ($reference==='' || strlen($reference)>100 || strlen($label)>100) throw new InvalidArgumentException('Bill reference required.');
        $date=$this->date($input['bill_date']??'');$gross=$this->money($input['gross_amount']??0);
        $percent=$this->percentage($input['retention_percentage']??$settings['default_percentage']);
        $months=(int)($input['defects_months']??$settings['default_defects_months']);
        if ($percent>100 || $months<0 || $months>240) throw new InvalidArgumentException('Invalid retention terms.');
        $retained=round($gross*$percent/100,2);$net=round($gross-$retained,2);
        $due=$this->date($input['expected_release_date']??null,true);
        if (!$due && $settings['completion_date']) $due=(new DateTimeImmutable($settings['completion_date']))->modify('+'.$months.' months')->format('Y-m-d');
        if (!$due) throw new InvalidArgumentException('Set a completion date in project retention settings or enter an expected release date.');
        $key=$this->key($input['request_key']??'');
        $q=$this->pdo->prepare('INSERT INTO retention_bills (company_id,project_id,bill_reference,bill_label,bill_date,gross_amount,retention_percentage,retention_amount,net_payable,defects_months,expected_release_date,remarks,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $q->execute([$this->company,$project,$reference,$label,$date,$gross,$percent,$retained,$net,$months,$due,trim((string)($input['remarks']??'')),$key]);
        return (int)$this->pdo->lastInsertId();
    }
    public function claim($billId,$date)
    {
        $bill=$this->row('SELECT * FROM retention_bills WHERE id=? AND company_id=?',[(int)$billId,$this->company]);
        if (!$bill) throw new InvalidArgumentException('Bill not found.');
        $date=$this->date($date);
        if ($bill['claim_submitted_date']) throw new InvalidArgumentException('Claim already submitted.');
        $q=$this->pdo->prepare('UPDATE retention_bills SET claim_submitted_date=? WHERE id=? AND company_id=? AND claim_submitted_date IS NULL');
        $q->execute([$date,$billId,$this->company]);
        if ($q->rowCount()!==1) throw new RuntimeException('Claim already submitted.');
    }
    private function income($project,$amount,$date,$method,$reference,$source,$id,$notes)
    {
        $q=$this->pdo->prepare('INSERT INTO incomes (company_id,project_id,amount,payment_date,payment_method,reference_no,notes,source_type,source_id) VALUES (?,?,?,?,?,?,?,?,?)');
        $q->execute([$this->company,$project,$amount,$date,$method,$reference,$notes,$source,$id]);
    }
    public function retentionEvent($input,$file)
    {
        $billId=(int)($input['retention_bill_id']??0);$type=$input['event_type']??'';
        if (!in_array($type,['release','deduction'],true)) throw new InvalidArgumentException('Invalid retention event.');
        $amount=$this->money($input['amount']??0);$date=$this->date($input['event_date']??'');$key=$this->key($input['request_key']??'');
        $description=trim((string)($input['description']??''));
        $method=$type==='release'?($input['payment_method']??'bank'):null;
        if ($type==='release' && !in_array($method,['cash','bank'],true)) throw new InvalidArgumentException('Select the receipt method.');
        if ($type==='deduction' && $description==='') throw new InvalidArgumentException('Describe the defect deduction.');
        $attachment=$this->upload($file);
        $this->pdo->beginTransaction();
        try {
            $bill=$this->row('SELECT * FROM retention_bills WHERE id=? AND company_id=? FOR UPDATE',[$billId,$this->company]);
            if (!$bill) throw new InvalidArgumentException('Bill not found.');
            $used=$this->row('SELECT COALESCE(SUM(amount),0) total FROM retention_events WHERE retention_bill_id=? AND company_id=?',[$billId,$this->company]);
            if ($amount>round((float)$bill['retention_amount']-(float)$used['total'],2)) throw new InvalidArgumentException('Amount exceeds remaining retention.');
            $q=$this->pdo->prepare('INSERT INTO retention_events (company_id,retention_bill_id,event_type,payment_method,amount,event_date,description,attachment,request_key) VALUES (?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$billId,$type,$method,$amount,$date,$description,$attachment,$key]);
            $id=(int)$this->pdo->lastInsertId();
            if ($type==='release') $this->income((int)$bill['project_id'],$amount,$date,$method,$bill['bill_reference'],'retention_release',$id,'Retention release for bill '.$bill['bill_reference']);
            $this->pdo->commit();return $id;
        } catch (Throwable $e) {$this->pdo->rollBack();if($attachment)@unlink(BASE_PATH.'/uploads/receivables/'.$attachment);throw $e;}
    }
    public function addCheque($input,$file)
    {
        $project=(int)($input['project_id']??0);$p=$this->project($project);
        $client=trim((string)($input['client_name']??$p['client_name']));
        $number=trim((string)($input['cheque_number']??''));$bank=trim((string)($input['bank_name']??''));
        if ($client==='' || $number==='' || $bank==='' || strlen($client)>255 || strlen($number)>100 || strlen($bank)>100) throw new InvalidArgumentException('Client, cheque number and bank are required.');
        $chequeDate=$this->date($input['cheque_date']??'');$received=$this->date($input['received_date']??'');$expected=$this->date($input['expected_realization_date']??'');
        $amount=$this->money($input['amount']??0);$key=$this->key($input['request_key']??'');
        $retentionBill=(int)($input['retention_bill_id']??0);
        if ($retentionBill && !$this->row('SELECT id FROM retention_bills WHERE id=? AND project_id=? AND company_id=?',[$retentionBill,$project,$this->company])) throw new InvalidArgumentException('Retention bill does not belong to this project.');
        if ($expected<$received) throw new InvalidArgumentException('Expected realization precedes receipt.');
        $attachment=$this->upload($file);
        try {
            $q=$this->pdo->prepare('INSERT INTO incoming_cheques (company_id,project_id,retention_bill_id,client_name,cheque_number,bank_name,cheque_date,received_date,amount,expected_realization_date,status,remarks,attachment,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$project,$retentionBill?:null,$client,$number,$bank,$chequeDate,$received,$amount,$expected,'Received',trim((string)($input['remarks']??'')),$attachment,$key]);
            return (int)$this->pdo->lastInsertId();
        } catch (Throwable $e) {if($attachment)@unlink(BASE_PATH.'/uploads/receivables/'.$attachment);throw $e;}
    }
    public function chequeStatus($id,$status,$actualDate=null)
    {
        if (!in_array($status,['Deposited','Pending','Realized','Bounced','Cancelled'],true)) throw new InvalidArgumentException('Invalid cheque status.');
        $this->pdo->beginTransaction();
        try {
            $c=$this->row('SELECT * FROM incoming_cheques WHERE id=? AND company_id=? FOR UPDATE',[(int)$id,$this->company]);
            if (!$c || !in_array($c['status'],['Received','Deposited','Pending'],true)) throw new InvalidArgumentException('Cheque cannot be changed.');
            if ($status==='Realized') {
                $actualDate=$this->date($actualDate);
                if ($actualDate<$c['received_date']) throw new InvalidArgumentException('Realization precedes receipt.');
                if ($this->row("SELECT id FROM incomes WHERE company_id=? AND project_id=? AND payment_method='cheque' AND reference_no=? LIMIT 1",[$this->company,$c['project_id'],$c['cheque_number']])) throw new InvalidArgumentException('An income record already uses this cheque number. Reconcile it before realization.');
                if ($c['retention_bill_id']) {
                    $bill=$this->row('SELECT * FROM retention_bills WHERE id=? AND company_id=? AND project_id=? FOR UPDATE',[$c['retention_bill_id'],$this->company,$c['project_id']]);
                    if (!$bill) throw new InvalidArgumentException('Linked retention bill not found.');
                    $used=$this->row('SELECT COALESCE(SUM(amount),0) total FROM retention_events WHERE retention_bill_id=? AND company_id=?',[$bill['id'],$this->company]);
                    if ((float)$c['amount']>round((float)$bill['retention_amount']-(float)$used['total'],2)) throw new InvalidArgumentException('Cheque exceeds remaining retention.');
                    $event=$this->pdo->prepare('INSERT INTO retention_events (company_id,retention_bill_id,event_type,payment_method,source_cheque_id,amount,event_date,description,request_key) VALUES (?,?,?,?,?,?,?,?,?)');
                    $event->execute([$this->company,$bill['id'],'release','cheque',$c['id'],$c['amount'],$actualDate,'Realized cheque '.$c['cheque_number'],bin2hex(random_bytes(16))]);
                }
                $this->income((int)$c['project_id'],(float)$c['amount'],$actualDate,'cheque',$c['cheque_number'],'incoming_cheque',(int)$c['id'],'Realized cheque '.$c['bank_name']);
            }
            $q=$this->pdo->prepare('UPDATE incoming_cheques SET status=?,actual_realization_date=? WHERE id=? AND company_id=?');
            $q->execute([$status,$status==='Realized'?$actualDate:null,$id,$this->company]);
            $this->pdo->commit();
        } catch (Throwable $e) {$this->pdo->rollBack();throw $e;}
    }
    public function bills($project=0)
    {
        $sql="SELECT b.*,COALESCE(e.released_amount,0) released_amount,COALESCE(e.deducted_amount,0) deducted_amount,e.last_release_date,p.name project_name FROM retention_bills b LEFT JOIN (SELECT company_id,retention_bill_id,SUM(CASE WHEN event_type='release' THEN amount ELSE 0 END) released_amount,MAX(CASE WHEN event_type='release' THEN event_date ELSE NULL END) last_release_date,SUM(CASE WHEN event_type='deduction' THEN amount ELSE 0 END) deducted_amount FROM retention_events GROUP BY company_id,retention_bill_id) e ON e.retention_bill_id=b.id AND e.company_id=b.company_id JOIN projects p ON p.id=b.project_id AND p.company_id=b.company_id WHERE b.company_id=?";
        $params=[$this->company];if($project){$sql.=' AND b.project_id=?';$params[]=$project;}
        $sql.=' ORDER BY b.expected_release_date,b.id';
        $q=$this->pdo->prepare($sql);$q->execute($params);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$today=date('Y-m-d');
        foreach($rows as &$r){$remaining=round((float)$r['retention_amount']-(float)$r['released_amount']-(float)$r['deducted_amount'],2);$r['remaining_amount']=$remaining;
            $r['status']=$remaining<=0?((float)$r['deducted_amount']>0?'Deducted/adjusted':'Fully released'):((float)$r['released_amount']>0?'Partially released':((float)$r['deducted_amount']>0?'Deducted/adjusted':($r['claim_submitted_date']?'Claim submitted':($r['expected_release_date']<$today?'Overdue':($r['expected_release_date']===$today?'Eligible for claim':'Pending')))));
        }
        return $rows;
    }
    public function events($billId)
    {
        if (!$this->row('SELECT id FROM retention_bills WHERE id=? AND company_id=?',[(int)$billId,$this->company])) throw new InvalidArgumentException('Bill not found.');
        $q=$this->pdo->prepare('SELECT id,event_type,payment_method,amount,event_date,description,attachment FROM retention_events WHERE company_id=? AND retention_bill_id=? ORDER BY event_date,id');
        $q->execute([$this->company,$billId]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function cheques($project=0,$status='',$from='',$to='',$basis='received')
    {
        if ($from) $this->date($from);if ($to) $this->date($to);
        if (!in_array($basis,['received','realized'],true)) throw new InvalidArgumentException('Invalid date filter.');
        $dateColumn=$basis==='realized'?'c.actual_realization_date':'c.received_date';
        $sql='SELECT c.*,p.name project_name FROM incoming_cheques c JOIN projects p ON p.id=c.project_id AND p.company_id=c.company_id WHERE c.company_id=?';$params=[$this->company];
        if($project){$sql.=' AND c.project_id=?';$params[]=$project;}
        if($status==='Open'){$sql.=" AND c.status IN ('Received','Deposited','Pending')";}elseif($status){if(!in_array($status,['Received','Deposited','Pending','Realized','Bounced','Cancelled'],true))throw new InvalidArgumentException('Invalid status.');$sql.=' AND c.status=?';$params[]=$status;}
        if($from){$sql.=' AND '.$dateColumn.'>=?';$params[]=$from;}
        if($to){$sql.=' AND '.$dateColumn.'<=?';$params[]=$to;}
        $q=$this->pdo->prepare($sql.' ORDER BY c.received_date DESC,c.id DESC');$q->execute($params);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function dashboard($project=0)
    {
        $rows=$this->bills($project);$today=date('Y-m-d');$soon=(new DateTimeImmutable($today))->modify('+30 days')->format('Y-m-d');
        $stats=['total_held'=>0,'upcoming'=>0,'eligible'=>0,'overdue'=>0,'claims_submitted'=>0,'received'=>0,'remaining'=>0,'projects'=>[],'reminders'=>[]];
        foreach($rows as $r){$left=(float)$r['remaining_amount'];$stats['total_held']+=(float)$r['retention_amount'];$stats['received']+=(float)$r['released_amount'];$stats['remaining']+=$left;
            if($left>0){if($r['expected_release_date']>$today && $r['expected_release_date']<=$soon){$stats['upcoming']+=$left;$stats['reminders'][]=$r;}if($r['expected_release_date']<=$today)$stats['overdue']+=$left;else if($r['expected_release_date']===$today)$stats['eligible']+=$left;if($r['claim_submitted_date'])$stats['claims_submitted']+=$left;}
            $id=$r['project_id'];if(!isset($stats['projects'][$id]))$stats['projects'][$id]=['project_id'=>$id,'project_name'=>$r['project_name'],'held'=>0,'received'=>0,'remaining'=>0];
            $stats['projects'][$id]['held']+=(float)$r['retention_amount'];$stats['projects'][$id]['received']+=(float)$r['released_amount'];$stats['projects'][$id]['remaining']+=$left;
        }
        $stats['projects']=array_values($stats['projects']);return $stats;
    }
}

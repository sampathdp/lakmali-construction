<?php
class SubcontractorFinance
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
    private function validDate($value)
    {
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$value);
        if (!$d || $d->format('Y-m-d')!==$value) throw new InvalidArgumentException('Invalid date.');
        return $value;
    }
    private function amount($value)
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value<=0) throw new InvalidArgumentException('Amount must be greater than zero.');
        return round((float)$value,2);
    }
    private function key($value)
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{32}$/',$value)) throw new InvalidArgumentException('Invalid submission key.');
        return $value;
    }
    private function validatePair($project,$contractor)
    {
        if (!$this->row('SELECT id FROM projects WHERE id=? AND company_id=? AND is_active=1',[$project,$this->company]) || !$this->row('SELECT id FROM subcontractors WHERE id=? AND company_id=? AND status=?',[$contractor,$this->company,'active'])) throw new InvalidArgumentException('Invalid project or subcontractor.');
    }
    private function storeAttachment($file)
    {
        if (!$file || ($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if ($file['error']!==UPLOAD_ERR_OK || $file['size']>5*1024*1024) throw new InvalidArgumentException('Attachment must be at most 5 MB.');
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;
        if (!$ext) throw new InvalidArgumentException('Use PDF, JPG or PNG.');
        $dir=BASE_PATH.'/uploads/subcontractors';
        if (!is_dir($dir) && !mkdir($dir,0750,true)) throw new RuntimeException('Cannot create attachment directory.');
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if (!move_uploaded_file($file['tmp_name'],$dir.'/'.$name)) throw new RuntimeException('Cannot save attachment.');
        return $name;
    }
    public function listContractors()
    {
        $q=$this->pdo->prepare('SELECT * FROM subcontractors WHERE company_id=? ORDER BY name');$q->execute([$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function contractor($input)
    {
        $name=trim((string)($input['name']??''));$phone=trim((string)($input['phone']??''));
        if ($name==='' || strlen($name)>255 || strlen($phone)>50) throw new InvalidArgumentException('Valid subcontractor name required.');
        $id=(int)($input['id']??0);
        if ($id) {
            if (!$this->row('SELECT id FROM subcontractors WHERE id=? AND company_id=?',[$id,$this->company])) throw new InvalidArgumentException('Subcontractor not found.');
            $q=$this->pdo->prepare('UPDATE subcontractors SET name=?,phone=?,address=?,notes=?,status=? WHERE id=? AND company_id=?');
            $status=$input['status']??'active';if (!in_array($status,['active','inactive'],true)) throw new InvalidArgumentException('Invalid status.');
            $q->execute([$name,$phone,trim((string)($input['address']??'')),trim((string)($input['notes']??'')),$status,$id,$this->company]);return $id;
        }
        $q=$this->pdo->prepare('INSERT INTO subcontractors (company_id,name,phone,address,notes) VALUES (?,?,?,?,?)');
        $q->execute([$this->company,$name,$phone,trim((string)($input['address']??'')),trim((string)($input['notes']??''))]);return (int)$this->pdo->lastInsertId();
    }
    public function assignment($input)
    {
        $p=(int)($input['project_id']??0);$c=(int)($input['subcontractor_id']??0);$this->validatePair($p,$c);
        $amount=($input['contract_amount']??'')===''?null:$this->amount($input['contract_amount']);
        $status=$input['status']??'active';if (!in_array($status,['active','completed','cancelled'],true)) throw new InvalidArgumentException('Invalid status.');
        $q=$this->pdo->prepare('INSERT INTO subcontractor_assignments (company_id,project_id,subcontractor_id,work_description,contract_amount,status) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE work_description=VALUES(work_description),contract_amount=VALUES(contract_amount),status=VALUES(status)');
        $q->execute([$this->company,$p,$c,trim((string)($input['work_description']??'')),$amount,$status]);
    }
    // Records the project cost and the matching approved subcontractor bill in one step.
    public function cost($input,$file=null)
    {
        $p=(int)($input['project_id']??0);$c=(int)($input['subcontractor_id']??0);$this->validatePair($p,$c);
        $amount=$this->amount($input['amount']??0);$date=$this->validDate($input['date']??'');$key=$this->key($input['request_key']??'');
        $reference=trim((string)($input['reference_number']??''));
        if (strlen($reference)>100) throw new InvalidArgumentException('Bill reference is too long.');
        $details=trim((string)($input['order_details']??''));
        $contractor=$this->row('SELECT name FROM subcontractors WHERE id=? AND company_id=?',[$c,$this->company]);
        $attachment=$this->storeAttachment($file);
        $this->pdo->beginTransaction();
        try {
            $q=$this->pdo->prepare('INSERT INTO project_sub_orders (project_id,company_id,contractor_name,order_details,amount,date,subcontractor_id,request_key) VALUES (?,?,?,?,?,?,?,?)');
            $q->execute([$p,$this->company,$contractor['name'],$details,$amount,$date,$c,$key]);
            $id=(int)$this->pdo->lastInsertId();
            $q=$this->pdo->prepare('INSERT INTO subcontractor_bills (company_id,project_id,subcontractor_id,reference_number,period_start,period_end,bill_date,amount,remarks,attachment,status,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$p,$c,$reference!==''?$reference:'SO-'.$id,$date,$date,$date,$amount,$details,$attachment,'approved',$key]);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            if ($attachment) @unlink(BASE_PATH.'/uploads/subcontractors/'.$attachment);
            throw $e;
        }
    }
    public function bill($input,$file)
    {
        $p=(int)($input['project_id']??0);$c=(int)($input['subcontractor_id']??0);$this->validatePair($p,$c);
        $reference=trim((string)($input['reference_number']??''));
        if ($reference==='' || strlen($reference)>100) throw new InvalidArgumentException('Bill reference required.');
        $from=$this->validDate($input['period_start']??'');$to=$this->validDate($input['period_end']??'');
        if ($to<$from) throw new InvalidArgumentException('Billing period is reversed.');
        $date=$this->validDate($input['bill_date']??'');$amount=$this->amount($input['amount']??0);$key=$this->key($input['request_key']??'');
        $attachment=$this->storeAttachment($file);
        try {
            $q=$this->pdo->prepare('INSERT INTO subcontractor_bills (company_id,project_id,subcontractor_id,reference_number,period_start,period_end,bill_date,amount,remarks,attachment,status,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$p,$c,$reference,$from,$to,$date,$amount,trim((string)($input['remarks']??'')),$attachment,'approved',$key]);
            return (int)$this->pdo->lastInsertId();
        } catch (Throwable $e) { if ($attachment) @unlink(BASE_PATH.'/uploads/subcontractors/'.$attachment); throw $e; }
    }
    public function payment($input,$file)
    {
        $p=(int)($input['project_id']??0);$c=(int)($input['subcontractor_id']??0);$this->validatePair($p,$c);
        $type=$input['payment_type']??'';$method=$input['payment_method']??'';
        if (!in_array($type,['advance','payment'],true) || !in_array($method,['cash','bank'],true)) throw new InvalidArgumentException('Invalid payment type or method.');
        $date=$this->validDate($input['payment_date']??'');$amount=$this->amount($input['amount']??0);$key=$this->key($input['request_key']??'');
        $reference=trim((string)($input['reference_number']??''));
        $attachment=$this->storeAttachment($file);
        try {
            $q=$this->pdo->prepare('INSERT INTO subcontractor_payments (company_id,project_id,subcontractor_id,payment_type,payment_date,amount,payment_method,reference_number,remarks,attachment,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$p,$c,$type,$date,$amount,$method,$reference?:null,trim((string)($input['remarks']??'')),$attachment,$key]);
            return (int)$this->pdo->lastInsertId();
        } catch (Throwable $e) { if ($attachment) @unlink(BASE_PATH.'/uploads/subcontractors/'.$attachment); throw $e; }
    }
    public function ledger($contractor,$project=0,$from='',$to='')
    {
        if (!$this->row('SELECT id FROM subcontractors WHERE id=? AND company_id=?',[$contractor,$this->company])) throw new InvalidArgumentException('Subcontractor not found.');
        if ($from) $this->validDate($from);if ($to) $this->validDate($to);
        $where='company_id=? AND subcontractor_id=?';$params=[$this->company,$contractor];
        if ($project) {$where.=' AND project_id=?';$params[]=$project;}
        $a=$this->row("SELECT COALESCE(SUM(contract_amount),0) total FROM subcontractor_assignments WHERE $where",$params);
        $cost=$this->row("SELECT COALESCE(SUM(amount),0) total FROM project_sub_orders WHERE $where",$params);
        $allBills=$this->row("SELECT COALESCE(SUM(amount),0) total FROM subcontractor_bills WHERE $where AND status='approved'",$params);
        $q=$this->pdo->prepare("SELECT id,project_id,bill_date date,'bill' type,reference_number reference,amount debit,0 credit,attachment,remarks FROM subcontractor_bills WHERE $where AND status='approved' UNION ALL SELECT id,project_id,payment_date,payment_type,reference_number,0,amount,attachment,remarks FROM subcontractor_payments WHERE $where ORDER BY date,id");
        $q->execute(array_merge($params,$params));$rows=$q->fetchAll(PDO::FETCH_ASSOC);$opening=0;$output=[];$bills=0;$advances=0;$payments=0;
        foreach($rows as $r) {
            $delta=(float)$r['debit']-(float)$r['credit'];
            if ($from && $r['date']<$from) {$opening+=$delta;continue;}
            if ($to && $r['date']>$to) continue;
            if ($r['type']==='bill') $bills+=(float)$r['debit'];
            elseif ($r['type']==='advance') $advances+=(float)$r['credit'];
            else $payments+=(float)$r['credit'];
            $output[]=$r;
        }
        $balance=$opening;
        foreach ($output as &$r) {$balance+=(float)$r['debit']-(float)$r['credit'];$r['balance']=$balance;}
        return ['contract_value'=>(float)$a['total'],'recognized_cost'=>(float)$cost['total'],'unbilled_cost'=>(float)$cost['total']-(float)$allBills['total'],'opening_balance'=>$opening,'bills'=>$bills,'advances'=>$advances,'payments'=>$payments,'outstanding'=>$balance,'rows'=>$output];
    }
    public function overview($project,$from='',$to='')
    {
        if (!$this->row('SELECT id FROM projects WHERE id=? AND company_id=?',[$project,$this->company])) throw new InvalidArgumentException('Project not found.');
        $q=$this->pdo->prepare('SELECT DISTINCT s.id,s.name FROM subcontractors s JOIN (SELECT subcontractor_id FROM project_sub_orders WHERE company_id=? AND project_id=? UNION SELECT subcontractor_id FROM subcontractor_payments WHERE company_id=? AND project_id=? UNION SELECT subcontractor_id FROM subcontractor_bills WHERE company_id=? AND project_id=? UNION SELECT subcontractor_id FROM subcontractor_assignments WHERE company_id=? AND project_id=?) x ON x.subcontractor_id=s.id WHERE s.company_id=? ORDER BY s.name');
        $q->execute([$this->company,$project,$this->company,$project,$this->company,$project,$this->company,$project,$this->company]);
        $rows=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $c) {$c['ledger']=$this->ledger((int)$c['id'],$project,$from,$to);$rows[]=$c;}return $rows;
    }
    public function project($project)
    {
        if (!$this->row('SELECT id FROM projects WHERE id=? AND company_id=?',[$project,$this->company])) throw new InvalidArgumentException('Project not found.');
        $q=$this->pdo->prepare('SELECT o.*,s.name subcontractor_name FROM project_sub_orders o LEFT JOIN subcontractors s ON s.id=o.subcontractor_id AND s.company_id=o.company_id WHERE o.project_id=? AND o.company_id=? ORDER BY o.date DESC,o.id DESC');
        $q->execute([$project,$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function attachment($table,$id)
    {
        if (!in_array($table,['subcontractor_bills','subcontractor_payments'],true)) throw new InvalidArgumentException('Invalid attachment.');
        $r=$this->row("SELECT attachment FROM $table WHERE id=? AND company_id=?",[$id,$this->company]);
        if (!$r || !$r['attachment']) throw new InvalidArgumentException('Attachment not found.');
        $path=BASE_PATH.'/uploads/subcontractors/'.basename($r['attachment']);
        if (!is_file($path)) throw new InvalidArgumentException('Attachment missing.');
        return $path;
    }
}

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
    public function updatePayment($input,$file)
    {
        $id=(int)($input['payment_id']??0);
        $old=$this->row('SELECT * FROM subcontractor_payments WHERE id=? AND company_id=?',[$id,$this->company]);
        if (!$old) throw new InvalidArgumentException('Payment not found.');
        $type=$input['payment_type']??'';$method=$input['payment_method']??'';
        if (!in_array($type,['advance','payment'],true) || !in_array($method,['cash','bank'],true)) throw new InvalidArgumentException('Invalid payment type or method.');
        $date=$this->validDate($input['payment_date']??'');$amount=$this->amount($input['amount']??0);
        $reference=trim((string)($input['reference_number']??''));
        $new=$this->storeAttachment($file);
        try {
            $q=$this->pdo->prepare('UPDATE subcontractor_payments SET payment_type=?,payment_date=?,amount=?,payment_method=?,reference_number=?,remarks=?,attachment=? WHERE id=? AND company_id=?');
            $q->execute([$type,$date,$amount,$method,$reference?:null,trim((string)($input['remarks']??'')),$new?:$old['attachment'],$id,$this->company]);
        } catch (Throwable $e) { if ($new) @unlink(BASE_PATH.'/uploads/subcontractors/'.$new); throw $e; }
        if ($new && $old['attachment']) @unlink(BASE_PATH.'/uploads/subcontractors/'.$old['attachment']);
        return $id;
    }
    public function deletePayment($id)
    {
        $old=$this->row('SELECT * FROM subcontractor_payments WHERE id=? AND company_id=?',[(int)$id,$this->company]);
        if (!$old) throw new InvalidArgumentException('Payment not found.');
        $this->pdo->prepare('DELETE FROM subcontractor_payments WHERE id=? AND company_id=?')->execute([(int)$id,$this->company]);
        if ($old['attachment']) @unlink(BASE_PATH.'/uploads/subcontractors/'.$old['attachment']);
        return $old;
    }
    // A ledger "Sub order" is a bill plus its project cost row (same request_key); remove both.
    public function deleteBill($id)
    {
        $old=$this->row('SELECT * FROM subcontractor_bills WHERE id=? AND company_id=?',[(int)$id,$this->company]);
        if (!$old) throw new InvalidArgumentException('Sub order not found.');
        $this->pdo->beginTransaction();
        try {
            if ($old['request_key']) $this->pdo->prepare('DELETE FROM project_sub_orders WHERE request_key=? AND company_id=?')->execute([$old['request_key'],$this->company]);
            $this->pdo->prepare('DELETE FROM subcontractor_bills WHERE id=? AND company_id=?')->execute([(int)$id,$this->company]);
            $this->pdo->commit();
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
        if ($old['attachment']) @unlink(BASE_PATH.'/uploads/subcontractors/'.$old['attachment']);
        return $old;
    }
    public function ledger($contractor,$project=0,$from='',$to='')
    {
        if (!$this->row('SELECT id FROM subcontractors WHERE id=? AND company_id=?',[$contractor,$this->company])) throw new InvalidArgumentException('Subcontractor not found.');
        if ($from) $this->validDate($from);if ($to) $this->validDate($to);
        $where='company_id=? AND subcontractor_id=?';$params=[$this->company,$contractor];
        if ($project) {$where.=' AND project_id=?';$params[]=$project;}
        $q=$this->pdo->prepare("SELECT id,project_id,bill_date date,'bill' type,reference_number reference,amount debit,0 credit,attachment,remarks,NULL payment_method FROM subcontractor_bills WHERE $where AND status='approved' UNION ALL SELECT id,project_id,payment_date,payment_type,reference_number,0,amount,attachment,remarks,payment_method FROM subcontractor_payments WHERE $where ORDER BY date,id");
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
        $names=[];foreach ($this->pdo->query('SELECT id,name FROM projects WHERE company_id='.$this->company)->fetchAll(PDO::FETCH_ASSOC) as $p) $names[$p['id']]=$p['name'];
        $balance=$opening;
        foreach ($output as &$r) {$balance+=(float)$r['debit']-(float)$r['credit'];$r['balance']=$balance;$r['project_name']=$names[$r['project_id']]??'';}
        return ['opening_balance'=>$opening,'bills'=>$bills,'advances'=>$advances,'payments'=>$payments,'outstanding'=>$balance,'rows'=>$output];
    }
    // Every subcontractor with totals across all projects, for the Subcontractors page.
    public function summary()
    {
        $q=$this->pdo->prepare("SELECT s.id,s.name,s.phone,s.address,s.notes,s.status,COALESCE(b.projects,0) projects,COALESCE(b.total,0) sub_orders,COALESCE(p.advances,0) advances,COALESCE(p.payments,0) payments,COALESCE(b.total,0)-COALESCE(p.advances,0)-COALESCE(p.payments,0) outstanding FROM subcontractors s LEFT JOIN (SELECT subcontractor_id,COUNT(DISTINCT project_id) projects,SUM(amount) total FROM subcontractor_bills WHERE company_id=? AND status='approved' GROUP BY subcontractor_id) b ON b.subcontractor_id=s.id LEFT JOIN (SELECT subcontractor_id,SUM(CASE WHEN payment_type='advance' THEN amount ELSE 0 END) advances,SUM(CASE WHEN payment_type='payment' THEN amount ELSE 0 END) payments FROM subcontractor_payments WHERE company_id=? GROUP BY subcontractor_id) p ON p.subcontractor_id=s.id WHERE s.company_id=? ORDER BY s.status,s.name");
        $q->execute([$this->company,$this->company,$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function overview($project,$from='',$to='')
    {
        if (!$this->row('SELECT id FROM projects WHERE id=? AND company_id=?',[$project,$this->company])) throw new InvalidArgumentException('Project not found.');
        $q=$this->pdo->prepare('SELECT DISTINCT s.id,s.name FROM subcontractors s JOIN (SELECT subcontractor_id FROM project_sub_orders WHERE company_id=? AND project_id=? UNION SELECT subcontractor_id FROM subcontractor_payments WHERE company_id=? AND project_id=? UNION SELECT subcontractor_id FROM subcontractor_bills WHERE company_id=? AND project_id=?) x ON x.subcontractor_id=s.id WHERE s.company_id=? ORDER BY s.name');
        $q->execute([$this->company,$project,$this->company,$project,$this->company,$project,$this->company]);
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

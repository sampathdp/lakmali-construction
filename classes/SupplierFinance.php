<?php
class SupplierFinance
{
    private $pdo;
    private $company;

    public function __construct()
    {
        $this->pdo = (new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->company = (int)($_SESSION['company_id'] ?? 1);
    }

    private function one($sql, $values)
    {
        $q = $this->pdo->prepare($sql);
        $q->execute($values);
        return $q->fetch(PDO::FETCH_ASSOC);
    }

    private function date($value)
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
        if (!$d || $d->format('Y-m-d') !== $value) throw new InvalidArgumentException('Invalid date.');
        return $value;
    }

    private function money($value, $allowZero = false)
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < ($allowZero ? 0 : 0.01)) throw new InvalidArgumentException('Invalid amount.');
        return round((float)$value, 2);
    }

    public function purchase($input, $file)
    {
        $project = (int)($input['project_id'] ?? 0);
        $supplier = (int)($input['supplier_id'] ?? 0);
        $invoice = trim((string)($input['invoice_number'] ?? ''));
        $key = trim((string)($input['request_key'] ?? ''));
        $items = json_decode($input['items'] ?? '[]', true);
        if (!$project || !$supplier || $invoice === '' || strlen($invoice) > 100 || !preg_match('/^[a-f0-9]{32}$/', $key) || !is_array($items) || !$items || count($items) > 100) throw new InvalidArgumentException('Project, supplier, invoice number and items are required.');
        $date = $this->date($input['purchase_date'] ?? '');
        $paid = $this->money($input['advance_paid'] ?? 0, true);
        $method = $paid > 0 ? trim((string)($input['payment_method'] ?? '')) : null;
        if ($paid > 0 && !in_array($method, ['cash', 'bank', 'cheque'], true)) throw new InvalidArgumentException('Select cash, bank or cheque for the amount paid.');
        $isCheque = $paid > 0 && $method === 'cheque';
        if ($isCheque) {
            $chequeNo = trim((string)($input['cheque_number'] ?? ''));
            $chequeType = $input['cheque_type'] ?? '';
            $chequeDate = $this->date($input['cheque_date'] ?? '');
            $expected = $this->date($input['expected_realization_date'] ?? '');
            if ($chequeNo === '' || strlen($chequeNo) > 100 || !in_array($chequeType, ['cash', 'post_dated'], true)) throw new InvalidArgumentException('Cheque details required.');
        }
        $lines = []; $total = 0;
        foreach ($items as $item) {
            $name = trim((string)($item['description'] ?? ''));
            $unit = trim((string)($item['unit'] ?? ''));
            $qty = (float)($item['quantity'] ?? 0);
            $price = $this->money($item['unit_price'] ?? 0);
            if ($name === '' || strlen($name) > 255 || $unit === '' || strlen($unit) > 40 || !is_finite($qty) || $qty <= 0) throw new InvalidArgumentException('Invalid invoice item.');
            $line = round($qty * $price, 2);
            if ($line <= 0) throw new InvalidArgumentException('Invalid invoice item total.');
            $total += $line;
            $lines[] = [$name, $qty, $unit, $price, $line];
        }
        if ($paid > $total) throw new InvalidArgumentException('Paid amount exceeds invoice total.');
        $upload = null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) throw new InvalidArgumentException('Attachment must be at most 5 MB.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $ext = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'][$mime] ?? null;
            if (!$ext) throw new InvalidArgumentException('Use a PDF, JPG or PNG attachment.');
            $dir = BASE_PATH . '/uploads/supplier_invoices';
            if (!is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Cannot create attachment directory.');
            $upload = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        }
        $this->pdo->beginTransaction();
        try {
            if (!$this->one('SELECT id FROM projects WHERE id=? AND company_id=? AND is_active=1', [$project,$this->company]) || !$this->one('SELECT id FROM suppliers WHERE id=? AND company_id=?', [$supplier,$this->company])) throw new InvalidArgumentException('Invalid project or supplier.');
            $q = $this->pdo->prepare('INSERT INTO material_purchases (company_id,project_id,supplier_id,material_name,quantity,unit,unit_price,total_amount,advance_paid,pending_amount,purchase_date,notes,invoice_number,invoice_file,payment_method,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$project,$supplier,$lines[0][0],$lines[0][1],$lines[0][2],$lines[0][3],$total,$isCheque ? 0 : $paid,$isCheque ? $total : $total-$paid,$date,trim((string)($input['notes']??'')),$invoice,$upload ? basename($upload) : null,$method,$key]);
            $id = (int)$this->pdo->lastInsertId();
            $q = $this->pdo->prepare('INSERT INTO material_purchase_items (company_id,material_purchase_id,description,quantity,unit,unit_price,line_total) VALUES (?,?,?,?,?,?,?)');
            foreach ($lines as $line) $q->execute(array_merge([$this->company,$id],$line));
            if ($isCheque) {
                $q = $this->pdo->prepare("INSERT INTO supplier_payments (company_id,material_purchase_id,amount,payment_date,notes,payment_method,cheque_number,cheque_date,cheque_type,expected_realization_date,status,request_key) VALUES (?,?,?,?,?,'cheque',?,?,?,?,'Issued',?)");
                $q->execute([$this->company,$id,$paid,$date,trim((string)($input['notes']??'')),$chequeNo,$chequeDate,$chequeType,$expected,md5('chq'.$key)]);
            }
            if ($upload && !move_uploaded_file($file['tmp_name'], $upload)) throw new RuntimeException('Cannot save attachment.');
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            if ($upload && is_file($upload)) unlink($upload);
            throw $e;
        }
    }

    public function updatePurchase($input, $file)
    {
        $id = (int)($input['id'] ?? 0);
        $supplier = (int)($input['supplier_id'] ?? 0);
        $invoice = trim((string)($input['invoice_number'] ?? ''));
        $items = json_decode($input['items'] ?? '[]', true);
        if (!$id || !$supplier || $invoice === '' || strlen($invoice) > 100 || !is_array($items) || !$items || count($items) > 100) throw new InvalidArgumentException('Supplier, invoice number and items are required.');
        $date = $this->date($input['purchase_date'] ?? '');
        $lines = []; $total = 0;
        foreach ($items as $item) {
            $name = trim((string)($item['description'] ?? ''));
            $unit = trim((string)($item['unit'] ?? ''));
            $qty = (float)($item['quantity'] ?? 0);
            $price = $this->money($item['unit_price'] ?? 0);
            if ($name === '' || strlen($name) > 255 || $unit === '' || strlen($unit) > 40 || !is_finite($qty) || $qty <= 0) throw new InvalidArgumentException('Invalid invoice item.');
            $line = round($qty * $price, 2);
            if ($line <= 0) throw new InvalidArgumentException('Invalid invoice item total.');
            $total += $line;
            $lines[] = [$name, $qty, $unit, $price, $line];
        }
        $total = round($total, 2);
        $upload = null;
        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) throw new InvalidArgumentException('Attachment must be at most 5 MB.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $ext = ['application/pdf'=>'pdf', 'image/jpeg'=>'jpg', 'image/png'=>'png'][$mime] ?? null;
            if (!$ext) throw new InvalidArgumentException('Use a PDF, JPG or PNG attachment.');
            $dir = BASE_PATH . '/uploads/supplier_invoices';
            if (!is_dir($dir) && !mkdir($dir, 0750, true)) throw new RuntimeException('Cannot create attachment directory.');
            $upload = $dir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        }
        $this->pdo->beginTransaction();
        try {
            $p = $this->one('SELECT * FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE', [$id, $this->company]);
            if (!$p) throw new InvalidArgumentException('Purchase not found.');
            if (!$this->one('SELECT id FROM suppliers WHERE id=? AND company_id=?', [$supplier, $this->company])) throw new InvalidArgumentException('Invalid supplier.');
            if ((int)$p['supplier_id'] !== $supplier && $this->one('SELECT id FROM supplier_payments WHERE material_purchase_id=? AND company_id=? LIMIT 1', [$id, $this->company])) throw new InvalidArgumentException('Supplier cannot be changed after a payment or cheque is recorded.');
            $paid = round((float)$p['total_amount'] - (float)$p['pending_amount'], 2);
            $reserved = (float)$this->one("SELECT COALESCE(SUM(amount),0) total FROM supplier_payments WHERE material_purchase_id=? AND company_id=? AND status IN ('Issued','Pending')", [$id, $this->company])['total'];
            $pending = round($total - $paid, 2);
            if ($pending < 0) throw new InvalidArgumentException('Invoice total cannot be less than the amount already paid (Rs. '.number_format($paid,2).').');
            if ($pending + 0.004 < $reserved) throw new InvalidArgumentException('Invoice total cannot be less than paid plus issued cheques (Rs. '.number_format($paid + $reserved,2).').');
            $old = $p['invoice_file'];
            $q = $this->pdo->prepare('UPDATE material_purchases SET supplier_id=?,material_name=?,quantity=?,unit=?,unit_price=?,total_amount=?,pending_amount=?,purchase_date=?,notes=?,invoice_number=?,invoice_file=? WHERE id=? AND company_id=?');
            $q->execute([$supplier,$lines[0][0],$lines[0][1],$lines[0][2],$lines[0][3],$total,$pending,$date,trim((string)($input['notes']??'')),$invoice,$upload ? basename($upload) : $old,$id,$this->company]);
            $this->pdo->prepare('DELETE FROM material_purchase_items WHERE material_purchase_id=? AND company_id=?')->execute([$id, $this->company]);
            $q = $this->pdo->prepare('INSERT INTO material_purchase_items (company_id,material_purchase_id,description,quantity,unit,unit_price,line_total) VALUES (?,?,?,?,?,?,?)');
            foreach ($lines as $line) $q->execute(array_merge([$this->company,$id],$line));
            if ($upload && !move_uploaded_file($file['tmp_name'], $upload)) throw new RuntimeException('Cannot save attachment.');
            $this->pdo->commit();
            if ($upload && $old && is_file(BASE_PATH.'/uploads/supplier_invoices/'.basename($old))) @unlink(BASE_PATH.'/uploads/supplier_invoices/'.basename($old));
            return ['old_total'=>(float)$p['total_amount'],'new_total'=>$total];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            if ($upload && is_file($upload)) unlink($upload);
            throw $e;
        }
    }

    public function payment($input)
    {
        $purchaseId = (int)($input['material_purchase_id'] ?? 0);
        $amount = $this->money($input['amount'] ?? 0);
        $date = $this->date($input['payment_date'] ?? '');
        $method = $input['payment_method'] ?? 'cash';
        $key = trim((string)($input['request_key'] ?? ''));
        if (!$purchaseId || !preg_match('/^[a-f0-9]{32}$/', $key) || !in_array($method,['cash','bank','cheque'],true)) throw new InvalidArgumentException('Invalid payment.');
        $cheque = $method === 'cheque' ? trim((string)($input['cheque_number'] ?? '')) : null;
        $type = $method === 'cheque' ? ($input['cheque_type'] ?? '') : null;
        $chequeDate = $method === 'cheque' ? $this->date($input['cheque_date'] ?? '') : null;
        $expected = $method === 'cheque' ? $this->date($input['expected_realization_date'] ?? '') : null;
        if ($method === 'cheque' && ($cheque === '' || strlen($cheque) > 100 || !in_array($type,['cash','post_dated'],true))) throw new InvalidArgumentException('Cheque details required.');
        $status = $method === 'cheque' ? 'Issued' : 'Realized';
        $this->pdo->beginTransaction();
        try {
            if ($method === 'cheque' && $this->one('SELECT id FROM supplier_payments WHERE company_id=? AND cheque_number=? LIMIT 1',[$this->company,$cheque])) throw new InvalidArgumentException('Cheque number already used.');
            $p = $this->one('SELECT * FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE',[$purchaseId,$this->company]);
            if (!$p) throw new InvalidArgumentException('Purchase not found.');
            $reserved = $this->one("SELECT COALESCE(SUM(amount),0) total FROM supplier_payments WHERE material_purchase_id=? AND company_id=? AND status IN ('Issued','Pending')",[$purchaseId,$this->company]);
            if ($amount > round((float)$p['pending_amount'] - (float)$reserved['total'],2)) throw new InvalidArgumentException('Payment exceeds available balance.');
            $q=$this->pdo->prepare('INSERT INTO supplier_payments (company_id,material_purchase_id,amount,payment_date,notes,payment_method,reference_number,cheque_number,cheque_date,cheque_type,expected_realization_date,status,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$this->company,$purchaseId,$amount,$date,trim((string)($input['notes']??'')),$method,trim((string)($input['reference_number']??'')) ?: null,$cheque,$chequeDate,$type,$expected,$status,$key]);
            $id=(int)$this->pdo->lastInsertId();
            if ($status === 'Realized') $this->deduct($purchaseId,$amount);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    public function chequeMulti($input)
    {
        $allocs = json_decode($input['allocations'] ?? '[]', true);
        $date = $this->date($input['payment_date'] ?? '');
        $key = trim((string)($input['request_key'] ?? ''));
        $method = $input['payment_method'] ?? 'cheque';
        if (!in_array($method,['cash','bank','cheque'],true)) throw new InvalidArgumentException('Invalid payment method.');
        $isCheque = $method === 'cheque';
        $cheque = $isCheque ? trim((string)($input['cheque_number'] ?? '')) : null;
        $type = $isCheque ? ($input['cheque_type'] ?? '') : null;
        $chequeDate = $isCheque ? $this->date($input['cheque_date'] ?? '') : null;
        $expected = $isCheque ? $this->date($input['expected_realization_date'] ?? '') : null;
        $status = $isCheque ? 'Issued' : 'Realized';
        if (!preg_match('/^[a-f0-9]{32}$/', $key) || !is_array($allocs) || !$allocs || count($allocs) > 50) throw new InvalidArgumentException('Select at least one invoice.');
        if ($isCheque && ($cheque === '' || strlen($cheque) > 100 || !in_array($type,['cash','post_dated'],true))) throw new InvalidArgumentException('Cheque details required.');
        $this->pdo->beginTransaction();
        try {
            if ($isCheque && $this->one('SELECT id FROM supplier_payments WHERE company_id=? AND cheque_number=? LIMIT 1',[$this->company,$cheque])) throw new InvalidArgumentException('Cheque number already used.');
            $seen = []; $supplier = null; $ids = [];
            $ins = $this->pdo->prepare("INSERT INTO supplier_payments (company_id,material_purchase_id,amount,payment_date,notes,payment_method,cheque_number,cheque_date,cheque_type,expected_realization_date,status,request_key) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            foreach ($allocs as $a) {
                $pid = (int)($a['purchase_id'] ?? 0);
                $amount = $this->money($a['amount'] ?? 0);
                if (!$pid || isset($seen[$pid])) throw new InvalidArgumentException('Duplicate or invalid invoice.');
                $seen[$pid] = true;
                $p = $this->one('SELECT * FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE',[$pid,$this->company]);
                if (!$p) throw new InvalidArgumentException('Purchase not found.');
                if ($supplier !== null && (int)$p['supplier_id'] !== $supplier) throw new InvalidArgumentException('All invoices on one payment must belong to the same supplier.');
                $supplier = (int)$p['supplier_id'];
                $reserved = $this->one("SELECT COALESCE(SUM(amount),0) total FROM supplier_payments WHERE material_purchase_id=? AND company_id=? AND status IN ('Issued','Pending')",[$pid,$this->company]);
                if ($amount > round((float)$p['pending_amount'] - (float)$reserved['total'],2)) throw new InvalidArgumentException('Amount exceeds available balance on invoice '.$p['invoice_number'].'.');
                $ins->execute([$this->company,$pid,$amount,$date,trim((string)($input['notes']??'')),$method,$cheque,$chequeDate,$type,$expected,$status,md5($key.'|'.$pid)]);
                $ids[] = (int)$this->pdo->lastInsertId();
                if (!$isCheque) $this->deduct($pid,$amount);
            }
            $this->pdo->commit();
            return $ids;
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    public function listPayments($purchaseId)
    {
        $p = $this->one('SELECT id,invoice_number,total_amount,pending_amount,advance_paid,payment_method FROM material_purchases WHERE id=? AND company_id=?',[(int)$purchaseId,$this->company]);
        if (!$p) throw new InvalidArgumentException('Purchase not found.');
        $q = $this->pdo->prepare('SELECT * FROM supplier_payments WHERE material_purchase_id=? AND company_id=? ORDER BY payment_date,id');
        $q->execute([(int)$purchaseId,$this->company]);
        return ['purchase'=>$p,'payments'=>$q->fetchAll(PDO::FETCH_ASSOC)];
    }

    public function updatePayment($input)
    {
        $id = (int)($input['id'] ?? 0);
        $amount = $this->money($input['amount'] ?? 0);
        $date = $this->date($input['payment_date'] ?? '');
        $notes = trim((string)($input['notes'] ?? ''));
        $this->pdo->beginTransaction();
        try {
            $pay = $this->one('SELECT * FROM supplier_payments WHERE id=? AND company_id=? FOR UPDATE',[$id,$this->company]);
            if (!$pay) throw new InvalidArgumentException('Payment not found.');
            $p = $this->one('SELECT * FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE',[$pay['material_purchase_id'],$this->company]);
            $old = (float)$pay['amount'];
            $delta = round($amount - $old, 2);
            $status = $pay['status'];
            if ($delta != 0) {
                if (in_array($status,['Bounced','Cancelled'],true)) throw new InvalidArgumentException('Amount cannot be changed for a '.$status.' payment.');
                if ($status === 'Realized') {
                    if ($delta > (float)$p['pending_amount'] + 0.004) throw new InvalidArgumentException('Amount exceeds the invoice balance.');
                    $this->pdo->prepare('UPDATE material_purchases SET pending_amount=pending_amount-? WHERE id=? AND company_id=?')->execute([$delta,$p['id'],$this->company]);
                } else {
                    $r = $this->one("SELECT COALESCE(SUM(amount),0) total FROM supplier_payments WHERE material_purchase_id=? AND company_id=? AND status IN ('Issued','Pending')",[$p['id'],$this->company]);
                    if ($delta > round((float)$p['pending_amount'] - (float)$r['total'],2) + 0.004) throw new InvalidArgumentException('Amount exceeds the available balance.');
                }
            }
            $cheque = $pay['cheque_number']; $type = $pay['cheque_type']; $cdate = $pay['cheque_date']; $exp = $pay['expected_realization_date'];
            if ($pay['payment_method'] === 'cheque') {
                $cheque = trim((string)($input['cheque_number'] ?? ''));
                $type = $input['cheque_type'] ?? '';
                $cdate = $this->date($input['cheque_date'] ?? '');
                $exp = $this->date($input['expected_realization_date'] ?? '');
                if ($cheque === '' || strlen($cheque) > 100 || !in_array($type,['cash','post_dated'],true)) throw new InvalidArgumentException('Cheque details required.');
                if ($cheque !== $pay['cheque_number']) {
                    if ($this->one('SELECT id FROM supplier_payments WHERE company_id=? AND cheque_number=? LIMIT 1',[$this->company,$cheque])) throw new InvalidArgumentException('Cheque number already used.');
                    $this->pdo->prepare('UPDATE supplier_payments SET cheque_number=? WHERE company_id=? AND cheque_number=?')->execute([$cheque,$this->company,$pay['cheque_number']]);
                }
            }
            $this->pdo->prepare('UPDATE supplier_payments SET amount=?,payment_date=?,notes=?,cheque_type=?,cheque_date=?,expected_realization_date=? WHERE id=? AND company_id=?')->execute([$amount,$date,$notes,$type,$cdate,$exp,$id,$this->company]);
            $this->pdo->commit();
            return ['old'=>$old,'new'=>$amount];
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    public function deletePayment($id)
    {
        $this->pdo->beginTransaction();
        try {
            $pay = $this->one('SELECT * FROM supplier_payments WHERE id=? AND company_id=? FOR UPDATE',[(int)$id,$this->company]);
            if (!$pay) throw new InvalidArgumentException('Payment not found.');
            $p = $this->one('SELECT * FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE',[$pay['material_purchase_id'],$this->company]);
            if ($pay['status'] === 'Realized') {
                $this->pdo->prepare('UPDATE material_purchases SET pending_amount=LEAST(total_amount,pending_amount+?) WHERE id=? AND company_id=?')->execute([$pay['amount'],$p['id'],$this->company]);
            }
            $this->pdo->prepare('DELETE FROM supplier_payments WHERE id=? AND company_id=?')->execute([(int)$id,$this->company]);
            $this->pdo->commit();
            return $pay;
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    private function deduct($purchaseId,$amount)
    {
        $q=$this->pdo->prepare('UPDATE material_purchases SET pending_amount=pending_amount-? WHERE id=? AND company_id=? AND pending_amount>=?');
        $q->execute([$amount,$purchaseId,$this->company,$amount]);
        if ($q->rowCount() !== 1) throw new RuntimeException('Purchase balance changed.');
    }

    public function chequeStatus($id,$status,$date=null)
    {
        if (!in_array($status,['Pending','Realized','Bounced','Cancelled'],true)) throw new InvalidArgumentException('Invalid status.');
        $this->pdo->beginTransaction();
        try {
            $pay=$this->one('SELECT * FROM supplier_payments WHERE id=? AND company_id=? FOR UPDATE',[(int)$id,$this->company]);
            if (!$pay || $pay['payment_method'] !== 'cheque' || !in_array($pay['status'],['Issued','Pending'],true)) throw new InvalidArgumentException('Cheque cannot be changed.');
            $g=$this->pdo->prepare("SELECT * FROM supplier_payments WHERE company_id=? AND payment_method='cheque' AND cheque_number=? AND status IN ('Issued','Pending') FOR UPDATE");
            $g->execute([$this->company,$pay['cheque_number']]);
            $group=$g->fetchAll(PDO::FETCH_ASSOC);
            if ($status === 'Realized') $date=$this->date($date);
            $q=$this->pdo->prepare('UPDATE supplier_payments SET status=?, actual_realization_date=? WHERE id=? AND company_id=?');
            foreach ($group as $row) {
                if ($status === 'Realized') {
                    $this->one('SELECT id FROM material_purchases WHERE id=? AND company_id=? FOR UPDATE',[$row['material_purchase_id'],$this->company]);
                    $this->deduct($row['material_purchase_id'],(float)$row['amount']);
                }
                $q->execute([$status,$status==='Realized'?$date:null,$row['id'],$this->company]);
            }
            $this->pdo->commit();
        } catch (Throwable $e) { $this->pdo->rollBack(); throw $e; }
    }

    public function ledger($supplier,$project=0,$from='',$to='')
    {
        if (!$this->one('SELECT id FROM suppliers WHERE id=? AND company_id=?',[$supplier,$this->company])) throw new InvalidArgumentException('Supplier not found.');
        $where='m.company_id=? AND m.supplier_id=?'; $params=[$this->company,$supplier];
        if ($project) { $where.=' AND m.project_id=?'; $params[]=$project; }
        $sql="SELECT m.purchase_date date,'Invoice' type,m.invoice_number reference,m.total_amount debit,0 credit,p.name project,m.id purchase_id,NULL payment_id,NULL status FROM material_purchases m JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id WHERE $where UNION ALL SELECT m.purchase_date,CONCAT('Initial ',COALESCE(m.payment_method,'payment')),m.invoice_number,0,m.advance_paid,p.name,m.id,NULL,'Realized' FROM material_purchases m JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id WHERE $where AND m.advance_paid>0 UNION ALL SELECT COALESCE(sp.actual_realization_date,sp.payment_date),sp.payment_method,COALESCE(sp.cheque_number,sp.reference_number,CONCAT('PAY-',sp.id)),0,IF(sp.status='Realized',sp.amount,0),p.name,m.id,sp.id,sp.status FROM supplier_payments sp JOIN material_purchases m ON m.id=sp.material_purchase_id AND m.company_id=sp.company_id JOIN projects p ON p.id=m.project_id AND p.company_id=m.company_id WHERE $where ORDER BY date, purchase_id, payment_id";
        $q=$this->pdo->prepare($sql); $q->execute(array_merge($params,$params,$params));
        $rows=$q->fetchAll(PDO::FETCH_ASSOC); $opening=0; $out=[];
        if ($from) $this->date($from);
        if ($to) $this->date($to);
        foreach ($rows as $row) {
            if ($from && $row['date'] < $from) { $opening+=(float)$row['debit']-(float)$row['credit']; continue; }
            if ($to && $row['date'] > $to) continue;
            $out[]=$row;
        }
        $balance=$opening;
        foreach ($out as &$row) { $balance+=(float)$row['debit']-(float)$row['credit']; $row['balance']=$balance; }
        return ['opening_balance'=>$opening,'closing_balance'=>$balance,'rows'=>$out];
    }
}

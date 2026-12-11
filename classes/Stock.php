<?php
// Stock items and machines across sites. Site 0 = Main Store, otherwise projects.id.
// Balances are never stored: they are the sum of stock_movements.
class Stock
{
    private PDO $pdo;
    private int $company;

    public function __construct()
    {
        $this->pdo=(new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->company=(int)($_SESSION['company_id']??1);
    }
    private function all($sql,$values=[])
    {
        $q=$this->pdo->prepare($sql);$q->execute($values);return $q->fetchAll(PDO::FETCH_ASSOC);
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
    private function key($value)
    {
        if (!is_string($value) || !preg_match('/^[a-f0-9]{32}$/',$value)) throw new InvalidArgumentException('Invalid submission key.');
        return $value;
    }
    private function text($value,$max,$label,$required=true)
    {
        $value=trim((string)$value);
        if (($required && $value==='') || strlen($value)>$max) throw new InvalidArgumentException("Valid $label required.");
        return $value;
    }
    // Only Main Store or an active project can receive stock or machines.
    private function site($value)
    {
        if (!is_numeric($value)) throw new InvalidArgumentException('Select a site.');
        $site=(int)$value;
        if ($site!==0 && !$this->row('SELECT id FROM projects WHERE id=? AND company_id=? AND is_active=1',[$site,$this->company])) throw new InvalidArgumentException('Invalid site.');
        return $site;
    }

    // Main Store first, then every project (inactive ones keep their name in history).
    public function sites()
    {
        $rows=[['id'=>0,'name'=>'Main Store','active'=>1]];
        foreach ($this->all('SELECT id,name,is_active active FROM projects WHERE company_id=? ORDER BY is_active DESC,name',[$this->company]) as $p) $rows[]=['id'=>(int)$p['id'],'name'=>$p['name'],'active'=>(int)$p['active']];
        return $rows;
    }
    public function items()
    {
        return $this->all('SELECT id,name,unit FROM stock_items WHERE company_id=? ORDER BY name',[$this->company]);
    }
    public function saveItem($input)
    {
        $name=$this->text($input['name']??'',150,'item name');$unit=$this->text($input['unit']??'',30,'unit');
        $id=(int)($input['id']??0);
        if ($id) {
            if (!$this->row('SELECT id FROM stock_items WHERE id=? AND company_id=?',[$id,$this->company])) throw new InvalidArgumentException('Item not found.');
            $this->pdo->prepare('UPDATE stock_items SET name=?,unit=? WHERE id=? AND company_id=?')->execute([$name,$unit,$id,$this->company]);
            return $id;
        }
        $this->pdo->prepare('INSERT INTO stock_items (company_id,name,unit) VALUES (?,?,?)')->execute([$this->company,$name,$unit]);
        return (int)$this->pdo->lastInsertId();
    }
    // [item_id][site] => quantity, only non-zero.
    public function balances($item=0)
    {
        $sql='SELECT item_id,site,SUM(q) qty FROM (SELECT item_id,to_site site,quantity q FROM stock_movements WHERE company_id=? AND to_site IS NOT NULL UNION ALL SELECT item_id,from_site,-quantity FROM stock_movements WHERE company_id=? AND from_site IS NOT NULL) x';
        $params=[$this->company,$this->company];
        if ($item) {$sql.=' WHERE item_id=?';$params[]=$item;}
        $out=[];
        foreach ($this->all($sql.' GROUP BY item_id,site HAVING SUM(q)<>0',$params) as $r) $out[(int)$r['item_id']][(int)$r['site']]=(float)$r['qty'];
        return $out;
    }
    public function overview()
    {
        return ['sites'=>$this->sites(),'items'=>$this->items(),'balances'=>$this->balances()];
    }
    public function move($input,$user)
    {
        $type=$input['type']??'';
        if (!in_array($type,['in','transfer','use'],true)) throw new InvalidArgumentException('Invalid movement type.');
        $item=(int)($input['item_id']??0);
        $qty=$input['quantity']??'';
        if (!is_numeric($qty) || (float)$qty<=0 || !is_finite((float)$qty)) throw new InvalidArgumentException('Quantity must be greater than zero.');
        $qty=round((float)$qty,3);
        $from=$type==='in'?null:$this->site($input['from_site']??'');
        $to=$type==='use'?null:$this->site($input['to_site']??'');
        if ($from!==null && $from===$to) throw new InvalidArgumentException('From and to sites must differ.');
        $date=$this->validDate($input['move_date']??'');
        $notes=$this->text($input['notes']??'',255,'notes',false);
        $key=$this->key($input['request_key']??'');
        $this->pdo->beginTransaction();
        try {
            // Lock the item so two moves cannot both spend the same stock.
            if (!$this->row('SELECT id FROM stock_items WHERE id=? AND company_id=? FOR UPDATE',[$item,$this->company])) throw new InvalidArgumentException('Item not found.');
            if ($from!==null) {
                $have=$this->balances($item)[$item][$from]??0;
                if ($have+0.0005<$qty) throw new InvalidArgumentException('Not enough stock at that site. Available: '.rtrim(rtrim(number_format($have,3,'.',''),'0'),'.'));
            }
            $this->pdo->prepare('INSERT INTO stock_movements (company_id,item_id,type,from_site,to_site,quantity,move_date,notes,created_by,request_key) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([$this->company,$item,$type,$from,$to,$qty,$date,$notes?:null,$user,$key]);
            $id=(int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {$this->pdo->rollBack();throw $e;}
    }
    public function history($site=null,$item=0)
    {
        $sql='SELECT m.id,m.move_date,m.type,m.from_site,m.to_site,m.quantity,m.notes,i.name item_name,i.unit FROM stock_movements m JOIN stock_items i ON i.id=m.item_id AND i.company_id=m.company_id WHERE m.company_id=?';
        $params=[$this->company];
        if ($site!==null) {$sql.=' AND (m.from_site=? OR m.to_site=?)';$params[]=$site;$params[]=$site;}
        if ($item) {$sql.=' AND m.item_id=?';$params[]=$item;}
        return $this->all($sql.' ORDER BY m.move_date DESC,m.id DESC LIMIT 500',$params);
    }

    public function machines($site=null)
    {
        $sql='SELECT id,code,name,site,status FROM machines WHERE company_id=?';$params=[$this->company];
        if ($site!==null) {$sql.=' AND site=?';$params[]=$site;}
        return $this->all($sql.' ORDER BY code',$params);
    }
    public function saveMachine($input)
    {
        $code=$this->text($input['code']??'',50,'machine code');$name=$this->text($input['name']??'',150,'machine name');
        $status=$input['status']??'working';
        if (!in_array($status,['working','repair'],true)) throw new InvalidArgumentException('Invalid status.');
        $id=(int)($input['id']??0);
        if ($id) {
            if (!$this->row('SELECT id FROM machines WHERE id=? AND company_id=?',[$id,$this->company])) throw new InvalidArgumentException('Machine not found.');
            $this->pdo->prepare('UPDATE machines SET code=?,name=?,status=? WHERE id=? AND company_id=?')->execute([$code,$name,$status,$id,$this->company]);
            return $id;
        }
        $site=$this->site($input['site']??0);
        $this->pdo->prepare('INSERT INTO machines (company_id,code,name,site,status) VALUES (?,?,?,?,?)')->execute([$this->company,$code,$name,$site,$status]);
        return (int)$this->pdo->lastInsertId();
    }
    public function moveMachine($input,$user)
    {
        $id=(int)($input['machine_id']??0);$to=$this->site($input['to_site']??'');
        $date=$this->validDate($input['move_date']??'');$notes=$this->text($input['notes']??'',255,'notes',false);
        $this->pdo->beginTransaction();
        try {
            $m=$this->row('SELECT site FROM machines WHERE id=? AND company_id=? FOR UPDATE',[$id,$this->company]);
            if (!$m) throw new InvalidArgumentException('Machine not found.');
            if ((int)$m['site']===$to) throw new InvalidArgumentException('Machine is already at that site.');
            $this->pdo->prepare('INSERT INTO machine_moves (company_id,machine_id,from_site,to_site,move_date,notes,created_by) VALUES (?,?,?,?,?,?,?)')->execute([$this->company,$id,(int)$m['site'],$to,$date,$notes?:null,$user]);
            $this->pdo->prepare('UPDATE machines SET site=? WHERE id=? AND company_id=?')->execute([$to,$id,$this->company]);
            $this->pdo->commit();
        } catch (Throwable $e) {$this->pdo->rollBack();throw $e;}
    }
    public function machineHistory($id)
    {
        return $this->all('SELECT move_date,from_site,to_site,notes FROM machine_moves WHERE company_id=? AND machine_id=? ORDER BY move_date DESC,id DESC',[$this->company,$id]);
    }

    // Stock and machines at one project, for the project page.
    public function siteSummary($site)
    {
        $site=(int)$site;$balances=$this->balances();$items=[];
        foreach ($this->items() as $i) if (!empty($balances[$i['id']][$site])) $items[]=$i+['quantity'=>$balances[$i['id']][$site]];
        return ['items'=>$items,'machines'=>$this->machines($site)];
    }
}

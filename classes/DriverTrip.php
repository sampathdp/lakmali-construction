<?php
// Saved drivers and their KM records. Cost = KM x fuel rate per KM (computed by the database).
// Standalone: not linked to projects and not part of project costs.
class DriverTrip
{
    private PDO $pdo;
    private int $company;

    public function __construct()
    {
        $this->pdo=(new Database())->pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $this->company=(int)($_SESSION['company_id']??1);
    }
    private function positive($value,$label)
    {
        $number=is_numeric($value)?round((float)$value,2):0;
        if ($number<=0 || $number>99999999.99) throw new InvalidArgumentException("Valid $label required.");
        return $number;
    }
    private function find($id)
    {
        $q=$this->pdo->prepare('SELECT * FROM driver_trips WHERE id=? AND company_id=?');$q->execute([$id,$this->company]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new InvalidArgumentException('Driver record not found.');
        return $row;
    }

    private function name($value)
    {
        $name=trim((string)$value);
        if ($name==='' || mb_strlen($name)>150) throw new InvalidArgumentException('Valid driver name required.');
        return $name;
    }
    private function driver($id)
    {
        $q=$this->pdo->prepare('SELECT * FROM drivers WHERE id=? AND company_id=?');$q->execute([$id,$this->company]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new InvalidArgumentException('Select a driver.');
        return $row;
    }

    public function drivers()
    {
        $q=$this->pdo->prepare('SELECT id,name,rate FROM drivers WHERE company_id=? AND is_active=1 ORDER BY name');
        $q->execute([$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function saveDriver($input)
    {
        $id=(int)($input['id']??0);$name=$this->name($input['name']??'');
        $rate=trim((string)($input['rate']??''))===''?null:$this->positive($input['rate'],'fuel rate');
        $q=$this->pdo->prepare('SELECT id,is_active FROM drivers WHERE company_id=? AND name=? AND id<>?');$q->execute([$this->company,$name,$id]);
        $same=$q->fetch(PDO::FETCH_ASSOC);
        if ($same && ($id || $same['is_active'])) throw new InvalidArgumentException($same['is_active']?'This driver is already saved.':'A removed driver has this name. Add that name again to restore it.');
        if ($same) $id=(int)$same['id']; // Adding a removed driver again restores them with their history.
        if ($id) {
            $this->driver($id);
            $this->pdo->prepare('UPDATE drivers SET name=?,rate=?,is_active=1 WHERE id=? AND company_id=?')->execute([$name,$rate,$id,$this->company]);
            return $id;
        }
        $this->pdo->prepare('INSERT INTO drivers (company_id,name,rate) VALUES (?,?,?)')->execute([$this->company,$name,$rate]);
        return (int)$this->pdo->lastInsertId();
    }
    // Hidden, not erased: their KM records stay.
    public function removeDriver($id)
    {
        $old=$this->driver($id);
        $this->pdo->prepare('UPDATE drivers SET is_active=0 WHERE id=? AND company_id=?')->execute([$id,$this->company]);
        return $old;
    }

    public function all()
    {
        $q=$this->pdo->prepare('SELECT t.id,t.driver_id,COALESCE(d.name,t.driver_name) driver_name,t.date,t.km,t.rate,t.total,t.notes FROM driver_trips t LEFT JOIN drivers d ON d.id=t.driver_id AND d.company_id=t.company_id WHERE t.company_id=? ORDER BY t.date DESC,t.id DESC');
        $q->execute([$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function save($input)
    {
        $id=(int)($input['id']??0);
        $driver=$this->driver((int)($input['driver_id']??0));$notes=trim((string)($input['notes']??''));
        if (mb_strlen($notes)>255) throw new InvalidArgumentException('Notes are too long.');
        $date=(string)($input['date']??'');$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        if (!$parsed || $parsed->format('Y-m-d')!==$date) throw new InvalidArgumentException('Invalid date.');
        $km=$this->positive($input['km']??0,'KM');$rate=$this->positive($input['rate']??0,'fuel rate');
        if ($id) {
            $this->find($id);
            $this->pdo->prepare('UPDATE driver_trips SET driver_id=?,driver_name=?,date=?,km=?,rate=?,notes=? WHERE id=? AND company_id=?')->execute([$driver['id'],$driver['name'],$date,$km,$rate,$notes?:null,$id,$this->company]);
            return $id;
        }
        $key=$input['request_key']??'';
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/',$key)) throw new InvalidArgumentException('Invalid submission key.');
        $this->pdo->prepare('INSERT INTO driver_trips (company_id,driver_id,driver_name,date,km,rate,notes,request_key) VALUES (?,?,?,?,?,?,?,?)')->execute([$this->company,$driver['id'],$driver['name'],$date,$km,$rate,$notes?:null,$key]);
        return (int)$this->pdo->lastInsertId();
    }
    public function delete($id)
    {
        $old=$this->find($id);
        $this->pdo->prepare('DELETE FROM driver_trips WHERE id=? AND company_id=?')->execute([$id,$this->company]);
        return $old;
    }
}

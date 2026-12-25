<?php
// Driver KM records. Cost = KM x fuel rate per KM (computed by the database).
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

    public function all()
    {
        $q=$this->pdo->prepare('SELECT id,driver_name,date,km,rate,total,notes FROM driver_trips WHERE company_id=? ORDER BY date DESC,id DESC');
        $q->execute([$this->company]);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function save($input)
    {
        $id=(int)($input['id']??0);
        $name=trim((string)($input['driver_name']??''));$notes=trim((string)($input['notes']??''));
        if ($name==='' || mb_strlen($name)>150) throw new InvalidArgumentException('Valid driver name required.');
        if (mb_strlen($notes)>255) throw new InvalidArgumentException('Notes are too long.');
        $date=(string)($input['date']??'');$parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        if (!$parsed || $parsed->format('Y-m-d')!==$date) throw new InvalidArgumentException('Invalid date.');
        $km=$this->positive($input['km']??0,'KM');$rate=$this->positive($input['rate']??0,'fuel rate');
        if ($id) {
            $this->find($id);
            $this->pdo->prepare('UPDATE driver_trips SET driver_name=?,date=?,km=?,rate=?,notes=? WHERE id=? AND company_id=?')->execute([$name,$date,$km,$rate,$notes?:null,$id,$this->company]);
            return $id;
        }
        $key=$input['request_key']??'';
        if (!is_string($key) || !preg_match('/^[a-f0-9]{32}$/',$key)) throw new InvalidArgumentException('Invalid submission key.');
        $this->pdo->prepare('INSERT INTO driver_trips (company_id,driver_name,date,km,rate,notes,request_key) VALUES (?,?,?,?,?,?,?)')->execute([$this->company,$name,$date,$km,$rate,$notes?:null,$key]);
        return (int)$this->pdo->lastInsertId();
    }
    public function delete($id)
    {
        $old=$this->find($id);
        $this->pdo->prepare('DELETE FROM driver_trips WHERE id=? AND company_id=?')->execute([$id,$this->company]);
        return $old;
    }
}

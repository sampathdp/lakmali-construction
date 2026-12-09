<?php
class Employee
{
    public $id;
    public $company_id;
    public $name;
    public $phone;
    public $nic;
    public $role;
    public $category;
    public $daily_rate;
    public $salary_type;
    public $rate;
    public $ot_rate;
    public $status;
    public $created_at;
    public $updated_at;
    private $db;

    public function __construct($id = null){
        $this->db = new Database();
        if($id){
            $this->loadById($id);
        }
    }

    private function loadById($id){
        $query = "SELECT * FROM `employees` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->name = $row['name'];
            $this->phone = $row['phone'];
            $this->nic = $row['nic'];
            $this->role = $row['role'];
            $this->category = $row['category'];
            $this->daily_rate = $row['daily_rate'];
            $this->salary_type = $row['salary_type'];
            $this->rate = $row['rate'];
            $this->ot_rate = $row['ot_rate'];
            $this->status = $row['status'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `employees` (`company_id`, `name`, `phone`, `nic`, `role`, `salary_type`, `rate`, `ot_rate`, `status`, `category`, `daily_rate`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->name,
            $this->phone,
            $this->nic,
            $this->role,
            $this->salary_type,
            $this->rate,
            $this->ot_rate,
            $this->status,
            $this->category,
            $this->daily_rate
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `employees` SET name = ?, phone = ?, nic = ?, role = ?, salary_type = ?, rate = ?, ot_rate = ?, status = ?, category = ?, daily_rate = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->name,
            $this->phone,
            $this->nic,
            $this->role,
            $this->salary_type,
            $this->rate,
            $this->ot_rate,
            $this->status,
            $this->category,
            $this->daily_rate,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `employees` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `employees` WHERE company_id = ? ORDER BY name ASC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getData(){
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'phone' => $this->phone,
            'nic' => $this->nic,
            'role' => $this->role,
            'category' => $this->category,
            'daily_rate' => $this->daily_rate,
            'salary_type' => $this->salary_type,
            'rate' => $this->rate,
            'ot_rate' => $this->ot_rate,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
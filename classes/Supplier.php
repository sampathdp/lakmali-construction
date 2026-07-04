<?php
class Supplier
{
    public $id;
    public $company_id;
    public $name;
    public $phone;
    public $address;
    public $notes;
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
        $query = "SELECT * FROM `suppliers` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->name = $row['name'];
            $this->phone = $row['phone'];
            $this->address = $row['address'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `suppliers` (`company_id`, `name`, `phone`, `address`, `notes`) VALUES (?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->name,
            $this->phone,
            $this->address,
            $this->notes
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `suppliers` SET name = ?, phone = ?, address = ?, notes = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->name,
            $this->phone,
            $this->address,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `suppliers` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `suppliers` WHERE company_id = ? ORDER BY created_at DESC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getAllWithBalance(){
        $query = "
            SELECT s.*, 
                   COALESCE(SUM(m.pending_amount), 0) as outstanding_balance
            FROM `suppliers` s
            LEFT JOIN `material_purchases` m ON s.id = m.supplier_id 
            WHERE s.company_id = ?
            GROUP BY s.id
            ORDER BY s.created_at DESC
        ";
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
            'address' => $this->address,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
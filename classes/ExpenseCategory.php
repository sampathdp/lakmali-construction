<?php
class ExpenseCategory
{
    public $id;
    public $company_id;
    public $name;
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
        $query = "SELECT * FROM `expense_categories` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->name = $row['name'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `expense_categories` (`company_id`, `name`) VALUES (?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->name
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `expense_categories` SET name = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->name,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `expense_categories` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `expense_categories` WHERE company_id = ? ORDER BY created_at DESC";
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
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
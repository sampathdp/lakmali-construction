<?php
class ProjectSubOrder
{
    public $id;
    public $project_id;
    public $company_id;
    public $contractor_name;
    public $order_details;
    public $amount;
    public $date;
    public $created_at;
    private $db;

    public function __construct($id = null){
        $this->db = new Database();
        if($id){
            $this->loadById($id);
        }
    }

    private function loadById($id){
        $query = "SELECT * FROM `project_sub_orders` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->project_id = $row['project_id'];
            $this->company_id = $row['company_id'];
            $this->contractor_name = $row['contractor_name'];
            $this->order_details = $row['order_details'];
            $this->amount = $row['amount'];
            $this->date = $row['date'];
            $this->created_at = $row['created_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `project_sub_orders` (`project_id`, `company_id`, `contractor_name`, `order_details`, `amount`, `date`) VALUES (?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->project_id,
            $this->company_id,
            $this->contractor_name,
            $this->order_details,
            $this->amount,
            $this->date
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function delete(){
        if(!$this->id) return false;
        $query = "DELETE FROM `project_sub_orders` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function getByProject($project_id){
        $query = "SELECT * FROM `project_sub_orders` WHERE project_id = ? AND company_id = ? ORDER BY date DESC";
        $result = $this->db->prepareSelect($query, [$project_id, $_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }
}
?>

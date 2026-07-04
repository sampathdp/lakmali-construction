<?php
class SupplierPayment
{
    public $id;
    public $company_id;
    public $material_purchase_id;
    public $amount;
    public $payment_date;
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
        $query = "SELECT * FROM `supplier_payments` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->material_purchase_id = $row['material_purchase_id'];
            $this->amount = $row['amount'];
            $this->payment_date = $row['payment_date'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `supplier_payments` (`company_id`, `material_purchase_id`, `amount`, `payment_date`, `notes`) VALUES (?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->material_purchase_id,
            $this->amount,
            $this->payment_date,
            $this->notes
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `supplier_payments` SET material_purchase_id = ?, amount = ?, payment_date = ?, notes = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->material_purchase_id,
            $this->amount,
            $this->payment_date,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `supplier_payments` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `supplier_payments` WHERE company_id = ? ORDER BY created_at DESC";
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
            'material_purchase_id' => $this->material_purchase_id,
            'amount' => $this->amount,
            'payment_date' => $this->payment_date,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
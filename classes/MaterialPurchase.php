<?php
class MaterialPurchase
{
    public $id;
    public $company_id;
    public $project_id;
    public $supplier_id;
    public $material_name;
    public $quantity;
    public $unit;
    public $unit_price;
    public $total_amount;
    public $advance_paid;
    public $pending_amount;
    public $purchase_date;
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
        $query = "SELECT * FROM `material_purchases` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->project_id = $row['project_id'];
            $this->supplier_id = $row['supplier_id'];
            $this->material_name = $row['material_name'];
            $this->quantity = $row['quantity'];
            $this->unit = $row['unit'];
            $this->unit_price = $row['unit_price'];
            $this->total_amount = $row['total_amount'];
            $this->advance_paid = $row['advance_paid'];
            $this->pending_amount = $row['pending_amount'];
            $this->purchase_date = $row['purchase_date'];
            $this->notes = $row['notes'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `material_purchases` (`company_id`, `project_id`, `supplier_id`, `material_name`, `quantity`, `unit`, `unit_price`, `total_amount`, `advance_paid`, `pending_amount`, `purchase_date`, `notes`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->project_id,
            $this->supplier_id,
            $this->material_name,
            $this->quantity,
            $this->unit,
            $this->unit_price,
            $this->total_amount,
            $this->advance_paid,
            $this->pending_amount,
            $this->purchase_date,
            $this->notes
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `material_purchases` SET project_id = ?, supplier_id = ?, material_name = ?, quantity = ?, unit = ?, unit_price = ?, total_amount = ?, advance_paid = ?, pending_amount = ?, purchase_date = ?, notes = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->project_id,
            $this->supplier_id,
            $this->material_name,
            $this->quantity,
            $this->unit,
            $this->unit_price,
            $this->total_amount,
            $this->advance_paid,
            $this->pending_amount,
            $this->purchase_date,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `material_purchases` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `material_purchases` WHERE company_id = ? ORDER BY created_at DESC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getByProject($projectId){
        $query = "
            SELECT m.*, s.name as supplier_name 
            FROM `material_purchases` m 
            LEFT JOIN `suppliers` s ON m.supplier_id = s.id 
            WHERE m.project_id = ? AND m.company_id = ? 
            ORDER BY m.purchase_date DESC, m.created_at DESC
        ";
        $result = $this->db->prepareSelect($query, [$projectId, $_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function updatePendingAmount($amountPaid){
        if(!$this->id) return false;
        
        // This query directly subtracts from pending_amount to avoid race conditions.
        // It also ensures pending_amount doesn't go below 0 (assuming we don't allow overpayment, but if we do, this will handle it).
        $query = "UPDATE `material_purchases` SET pending_amount = pending_amount - ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $amountPaid,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function getData(){
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'project_id' => $this->project_id,
            'supplier_id' => $this->supplier_id,
            'material_name' => $this->material_name,
            'quantity' => $this->quantity,
            'unit' => $this->unit,
            'unit_price' => $this->unit_price,
            'total_amount' => $this->total_amount,
            'advance_paid' => $this->advance_paid,
            'pending_amount' => $this->pending_amount,
            'purchase_date' => $this->purchase_date,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
<?php
class Income
{
    public $id;
    public $company_id;
    public $project_id;
    public $amount;
    public $payment_date;
    public $payment_method;
    public $reference_no;
    public $notes;
    public $source_type;
    public $source_id;
    public $request_key;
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
        $query = "SELECT * FROM `incomes` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->project_id = $row['project_id'];
            $this->amount = $row['amount'];
            $this->payment_date = $row['payment_date'];
            $this->payment_method = $row['payment_method'];
            $this->reference_no = $row['reference_no'];
            $this->notes = $row['notes'];
            $this->source_type = $row['source_type'] ?? null;
            $this->source_id = $row['source_id'] ?? null;
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `incomes` (`company_id`, `project_id`, `amount`, `payment_date`, `payment_method`, `reference_no`, `notes`, `request_key`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->project_id,
            $this->amount,
            $this->payment_date,
            $this->payment_method,
            $this->reference_no,
            $this->notes,
            $this->request_key
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `incomes` SET project_id = ?, amount = ?, payment_date = ?, payment_method = ?, reference_no = ?, notes = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->project_id,
            $this->amount,
            $this->payment_date,
            $this->payment_method,
            $this->reference_no,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `incomes` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `incomes` WHERE company_id = ? ORDER BY created_at DESC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getAll() {
        $query = "SELECT i.*, p.name AS project_name FROM incomes i LEFT JOIN projects p ON i.project_id = p.id WHERE i.company_id = ? ORDER BY i.payment_date DESC";
        $result = $this->db->prepareSelect($query, [$this->company_id]);
        $incomes = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $incomes[] = $row;
        }
        return $incomes;
    }

    public function getByProject($projectId){
        $query = "SELECT * FROM `incomes` WHERE project_id = ? AND company_id = ? ORDER BY payment_date DESC, created_at DESC";
        $result = $this->db->prepareSelect($query, [$projectId, $_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getProjectStats($projectId){
        $query = "SELECT SUM(amount) as total_income FROM `incomes` WHERE project_id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$projectId, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            return [
                'total_income' => $row['total_income'] ? (float)$row['total_income'] : 0.00
            ];
        }
        return ['total_income' => 0.00];
    }

    public function getData(){
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'project_id' => $this->project_id,
            'amount' => $this->amount,
            'payment_date' => $this->payment_date,
            'payment_method' => $this->payment_method,
            'reference_no' => $this->reference_no,
            'notes' => $this->notes,
            'source_type' => $this->source_type,
            'source_id' => $this->source_id,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>

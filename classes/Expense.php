<?php
class Expense
{
    public $id;
    public $company_id;
    public $project_id;
    public $category_id;
    public $amount;
    public $expense_date;
    public $description;
    public $attachment_path;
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
        $query = "SELECT * FROM `expenses` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->project_id = $row['project_id'];
            $this->category_id = $row['category_id'];
            $this->amount = $row['amount'];
            $this->expense_date = $row['expense_date'];
            $this->description = $row['description'];
            $this->attachment_path = $row['attachment_path'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `expenses` (`company_id`, `project_id`, `category_id`, `amount`, `expense_date`, `description`, `attachment_path`, `request_key`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->project_id,
            $this->category_id,
            $this->amount,
            $this->expense_date,
            $this->description,
            $this->attachment_path,
            $this->request_key
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `expenses` SET project_id = ?, category_id = ?, amount = ?, expense_date = ?, description = ?, attachment_path = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->project_id,
            $this->category_id,
            $this->amount,
            $this->expense_date,
            $this->description,
            $this->attachment_path,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `expenses` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `expenses` WHERE company_id = ? ORDER BY created_at DESC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getAll() {
        $query = "SELECT e.*, p.name AS project_name FROM expenses e LEFT JOIN projects p ON e.project_id = p.id WHERE e.company_id = ? ORDER BY e.expense_date DESC";
        $result = $this->db->prepareSelect($query, [$this->company_id]);
        $expenses = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $expenses[] = $row;
        }
        return $expenses;
    }

    public function getByProject($projectId, $categoryId = null, $startDate = null, $endDate = null){
        $params = [$projectId, $_SESSION['company_id'] ?? 1];
        
        $query = "SELECT e.*, c.name as category_name 
                  FROM `expenses` e 
                  LEFT JOIN `expense_categories` c ON e.category_id = c.id 
                  WHERE e.project_id = ? AND e.company_id = ?";
                  
        if ($categoryId) {
            $query .= " AND e.category_id = ?";
            $params[] = $categoryId;
        }
        if ($startDate) {
            $query .= " AND e.expense_date >= ?";
            $params[] = $startDate;
        }
        if ($endDate) {
            $query .= " AND e.expense_date <= ?";
            $params[] = $endDate;
        }
        
        $query .= " ORDER BY e.expense_date DESC, e.created_at DESC";
        
        $result = $this->db->prepareSelect($query, $params);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getProjectStats($projectId){
        $query = "SELECT SUM(amount) as total_expense FROM `expenses` WHERE project_id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$projectId, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            return [
                'total_expense' => $row['total_expense'] ? (float)$row['total_expense'] : 0.00
            ];
        }
        return ['total_expense' => 0.00];
    }

    public function getData(){
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'project_id' => $this->project_id,
            'category_id' => $this->category_id,
            'amount' => $this->amount,
            'expense_date' => $this->expense_date,
            'description' => $this->description,
            'attachment_path' => $this->attachment_path,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>

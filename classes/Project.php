<?php
class Project
{
    public $id;
    public $company_id;
    public $name;
    public $client_name;
    public $client_phone;
    public $location;
    public $budget;
    public $start_date;
    public $expected_end_date;
    public $status;
    public $notes;
    public $is_active;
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
        $query = "SELECT * FROM `projects` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->name = $row['name'];
            $this->client_name = $row['client_name'];
            $this->client_phone = $row['client_phone'];
            $this->location = $row['location'];
            $this->budget = $row['budget'];
            $this->start_date = $row['start_date'];
            $this->expected_end_date = $row['expected_end_date'];
            $this->status = $row['status'];
            $this->notes = $row['notes'];
            $this->is_active = (bool)$row['is_active'];
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `projects` (`company_id`, `name`, `client_name`, `client_phone`, `location`, `budget`, `start_date`, `expected_end_date`, `status`, `notes`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->name,
            $this->client_name,
            $this->client_phone,
            $this->location,
            $this->budget,
            $this->start_date,
            $this->expected_end_date,
            $this->status,
            $this->notes
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `projects` SET name = ?, client_name = ?, client_phone = ?, location = ?, budget = ?, start_date = ?, expected_end_date = ?, status = ?, notes = ? WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->name,
            $this->client_name,
            $this->client_phone,
            $this->location,
            $this->budget,
            $this->start_date,
            $this->expected_end_date,
            $this->status,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "UPDATE `projects` SET is_active = 0 WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function all(){
        $query = "SELECT * FROM `projects` WHERE company_id = ? AND is_active = 1 ORDER BY created_at DESC";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function getStats() {
        $query = "SELECT 
                    COUNT(id) as total,
                    SUM(CASE WHEN status = 'ongoing' THEN 1 ELSE 0 END) as ongoing,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(budget) as total_budget
                  FROM `projects` 
                  WHERE company_id = ? AND is_active = 1";
        $result = $this->db->prepareSelect($query, [$_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            return [
                'total' => $row['total'] ?? 0,
                'ongoing' => $row['ongoing'] ?? 0,
                'completed' => $row['completed'] ?? 0,
                'total_budget' => number_format((float)$row['total_budget'], 2)
            ];
        }
        return ['total' => 0, 'ongoing' => 0, 'completed' => 0, 'total_budget' => '0.00'];
    }

    public function getPnL() {
        if(!$this->id) return null;
        
        $stats = [
            'total_income' => 0.00,
            'total_expenses' => 0.00,
            'total_materials' => 0.00,
            'materials_paid' => 0.00,
            'materials_pending' => 0.00,
            'total_sub_orders' => 0.00
        ];

        // Income
        $res = $this->db->prepareSelect("SELECT SUM(amount) as val FROM incomes WHERE project_id = ?", [$this->id]);
        if($res && $row = $res->fetch()) $stats['total_income'] = (float)$row['val'];

        // Expenses
        $res = $this->db->prepareSelect("SELECT SUM(amount) as val FROM expenses WHERE project_id = ?", [$this->id]);
        if($res && $row = $res->fetch()) $stats['total_expenses'] = (float)$row['val'];

        // Materials (Accrual vs Cash)
        $res = $this->db->prepareSelect("SELECT SUM(total_amount) as total_val, SUM(pending_amount) as pending_val FROM material_purchases WHERE project_id = ?", [$this->id]);
        if($res && $row = $res->fetch()){
            $stats['total_materials'] = (float)$row['total_val'];
            $stats['materials_pending'] = (float)$row['pending_val'];
            $stats['materials_paid'] = $stats['total_materials'] - $stats['materials_pending'];
        }

        // Sub Orders
        $res = $this->db->prepareSelect("SELECT SUM(amount) as val FROM project_sub_orders WHERE project_id = ?", [$this->id]);
        if($res && $row = $res->fetch()) $stats['total_sub_orders'] = (float)$row['val'];

        // Calculations
        $stats['total_costs_accrual'] = $stats['total_expenses'] + $stats['total_materials'] + $stats['total_sub_orders'];
        $stats['total_costs_cash'] = $stats['total_expenses'] + $stats['materials_paid'] + $stats['total_sub_orders'];
        
        $stats['net_profit'] = $stats['total_income'] - $stats['total_costs_accrual'];
        $stats['cash_position'] = $stats['total_income'] - $stats['total_costs_cash'];

        return $stats;
    }

    public function getData(){
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'name' => $this->name,
            'client_name' => $this->client_name,
            'client_phone' => $this->client_phone,
            'location' => $this->location,
            'budget' => $this->budget,
            'start_date' => $this->start_date,
            'expected_end_date' => $this->expected_end_date,
            'status' => $this->status,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>
<?php
class SalaryPayment
{
    public $id;
    public $company_id;
    public $employee_id;
    public $project_id; // Keeping for legacy, but not used actively
    public $month;
    public $year;
    public $total_days_worked;
    public $gross_amount;
    public $advance_deducted;
    public $net_amount;
    public $amount; // Legacy
    public $payment_date;
    public $period_note;
    public $notes;
    public $basic_amount;
    public $ot_amount;
    public $other_deductions;
    public $remaining_amount;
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
        $query = "SELECT * FROM `salary_payments` WHERE id = ? AND company_id = ?";
        $result = $this->db->prepareSelect($query, [$id, $_SESSION['company_id'] ?? 1]);
        if($result && $row = $result->fetch()){
            $this->id = $row['id'];
            $this->company_id = $row['company_id'];
            $this->employee_id = $row['employee_id'];
            $this->project_id = $row['project_id'];
            $this->month = $row['month'];
            $this->year = $row['year'];
            $this->total_days_worked = $row['total_days_worked'];
            $this->gross_amount = $row['gross_amount'];
            $this->advance_deducted = $row['advance_deducted'];
            $this->net_amount = $row['net_amount'];
            $this->amount = $row['amount'];
            $this->payment_date = $row['payment_date'];
            $this->period_note = $row['period_note'];
            $this->notes = $row['notes'];
            $this->basic_amount = $row['basic_amount'] ?? null;
            $this->ot_amount = $row['ot_amount'] ?? null;
            $this->other_deductions = $row['other_deductions'] ?? null;
            $this->remaining_amount = $row['remaining_amount'] ?? null;
            $this->created_at = $row['created_at'];
            $this->updated_at = $row['updated_at'];
        }
    }

    public function create(){
        $query = "INSERT INTO `salary_payments` 
            (`company_id`, `employee_id`, `month`, `year`, `total_days_worked`, `gross_amount`, `advance_deducted`, `net_amount`, `amount`, `payment_date`, `period_note`, `notes`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $success = $this->db->prepareExecute($query, [
            $this->company_id,
            $this->employee_id,
            $this->month,
            $this->year,
            $this->total_days_worked,
            $this->gross_amount,
            $this->advance_deducted,
            $this->net_amount,
            $this->net_amount, // fallback for legacy amount column
            $this->payment_date,
            $this->period_note,
            $this->notes
        ]);

        if($success){
            $this->id = $this->db->getLastInsertId();
        }
        return $success;
    }

    public function update(){
        if(!$this->id) return false;

        $query = "UPDATE `salary_payments` SET 
            employee_id = ?, month = ?, year = ?, total_days_worked = ?, gross_amount = ?, advance_deducted = ?, net_amount = ?, amount = ?, payment_date = ?, period_note = ?, notes = ? 
            WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [
            $this->employee_id,
            $this->month,
            $this->year,
            $this->total_days_worked,
            $this->gross_amount,
            $this->advance_deducted,
            $this->net_amount,
            $this->net_amount,
            $this->payment_date,
            $this->period_note,
            $this->notes,
            $this->id,
            $_SESSION['company_id'] ?? 1
        ]);
    }

    public function delete(){
        if(!$this->id) return false;

        $query = "DELETE FROM `salary_payments` WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$this->id, $_SESSION['company_id'] ?? 1]);
    }

    public function getAll() {
        $query = "SELECT s.*, e.name AS employee_name FROM salary_payments s LEFT JOIN employees e ON s.employee_id = e.id WHERE s.company_id = ? ORDER BY s.payment_date DESC";
        $result = $this->db->prepareSelect($query, [$this->company_id]);
        $salaries = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $salaries[] = $row;
        }
        return $salaries;
    }

    public function getByProject($projectId){
        $query = "
            SELECT s.*, e.name as employee_name, e.role as employee_role 
            FROM `salary_payments` s 
            LEFT JOIN `employees` e ON s.employee_id = e.id 
            WHERE s.project_id = ? AND s.company_id = ? 
            ORDER BY s.payment_date DESC, s.created_at DESC
        ";
        $result = $this->db->prepareSelect($query, [$projectId, $_SESSION['company_id'] ?? 1]);
        $items = [];
        while($row = $result->fetch()){
            $items[] = $row;
        }
        return $items;
    }

    public function all(){
        $query = "
            SELECT s.*, e.name as employee_name
            FROM `salary_payments` s 
            LEFT JOIN `employees` e ON s.employee_id = e.id 
            WHERE s.company_id = ? 
            ORDER BY s.payment_date DESC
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
            'employee_id' => $this->employee_id,
            'project_id' => $this->project_id,
            'month' => $this->month,
            'year' => $this->year,
            'total_days_worked' => $this->total_days_worked,
            'gross_amount' => $this->gross_amount,
            'advance_deducted' => $this->advance_deducted,
            'net_amount' => $this->net_amount,
            'amount' => $this->amount,
            'payment_date' => $this->payment_date,
            'period_note' => $this->period_note,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
?>

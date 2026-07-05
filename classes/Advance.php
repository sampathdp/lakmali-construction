<?php
class Advance {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function addAdvance($companyId, $employeeId, $amount, $date, $notes = '') {
        $query = "INSERT INTO employee_advances (company_id, employee_id, amount, date, notes, status) 
                  VALUES (?, ?, ?, ?, ?, 'approved')";
        return $this->db->prepareExecute($query, [$companyId, $employeeId, $amount, $date, $notes]);
    }

    public function getPendingAdvancesSum($companyId, $employeeId) {
        $query = "SELECT SUM(amount) as total FROM employee_advances 
                  WHERE company_id = ? AND employee_id = ? AND status = 'pending'";
        $stmt = $this->db->prepareSelect($query, [$companyId, $employeeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (float)$row['total'] : 0.00;
    }

    public function markAdvancesAsDeducted($companyId, $employeeId) {
        $query = "UPDATE employee_advances SET status = 'deducted' 
                  WHERE company_id = ? AND employee_id = ? AND status = 'pending'";
        return $this->db->prepareExecute($query, [$companyId, $employeeId]);
    }

    public function getEmployeeAdvances($companyId, $employeeId = null, $status = null) {
        $query = "SELECT a.*, e.name as employee_name 
                  FROM employee_advances a
                  JOIN employees e ON a.employee_id = e.id
                  WHERE a.company_id = ?";
        $params = [$companyId];

        if ($employeeId) {
            $query .= " AND a.employee_id = ?";
            $params[] = $employeeId;
        }

        if ($status) {
            $query .= " AND a.status = ?";
            $params[] = $status;
        }

        $query .= " ORDER BY a.date DESC";
        $stmt = $this->db->prepareSelect($query, $params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function deleteAdvance($companyId, $advanceId) {
        $query = "DELETE FROM employee_advances WHERE id = ? AND company_id = ?";
        return $this->db->prepareExecute($query, [$advanceId, $companyId]);
    }
}
?>

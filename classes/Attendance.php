<?php
class Attendance {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function markAttendance($companyId, $employeeId, $date, $status, $notes = '') {
        $query = "INSERT INTO employee_attendance (company_id, employee_id, date, status, notes) 
                  VALUES (?, ?, ?, ?, ?) 
                  ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes)";
        return $this->db->prepareExecute($query, [$companyId, $employeeId, $date, $status, $notes]);
    }

    public function getMonthlyAttendance($companyId, $month, $year) {
        $query = "SELECT e.id as employee_id, e.name as employee_name, a.date, a.status 
                  FROM employees e
                  LEFT JOIN employee_attendance a ON e.id = a.employee_id 
                        AND MONTH(a.date) = ? AND YEAR(a.date) = ?
                  WHERE e.company_id = ? AND e.status = 'active'
                  ORDER BY e.name ASC, a.date ASC";
        
        $stmt = $this->db->prepareSelect($query, [$month, $year, $companyId]);
        $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Process into a grid: [employee_id] => ['name' => ..., 'attendance' => ['YYYY-MM-DD' => 'status']]
        $grid = [];
        foreach ($raw as $row) {
            $empId = $row['employee_id'];
            if (!isset($grid[$empId])) {
                $grid[$empId] = [
                    'id' => $empId,
                    'name' => $row['employee_name'],
                    'attendance' => []
                ];
            }
            if ($row['date']) {
                $grid[$empId]['attendance'][$row['date']] = $row['status'];
            }
        }
        return array_values($grid);
    }

    public function getEmployeeAttendanceSummary($companyId, $employeeId, $month, $year) {
        $query = "SELECT status, COUNT(*) as count 
                  FROM employee_attendance 
                  WHERE company_id = ? AND employee_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
                  GROUP BY status";
        $stmt = $this->db->prepareSelect($query, [$companyId, $employeeId, $month, $year]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $totalDays = 0;
        foreach ($rows as $row) {
            if ($row['status'] == 'present') {
                $totalDays += $row['count'];
            } elseif ($row['status'] == 'half_day') {
                $totalDays += ($row['count'] * 0.5);
            }
        }
        return $totalDays;
    }
}
?>

<?php
class Attendance {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    public function markAttendance($companyId, $employeeId, $date, $status, $notes = '', $otHours = 0) {
        $query = "INSERT INTO employee_attendance (company_id, employee_id, date, status, notes, ot_hours)
                  VALUES (?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE status = VALUES(status), notes = VALUES(notes), ot_hours = VALUES(ot_hours)";
        return $this->db->prepareExecute($query, [$companyId, $employeeId, $date, $status, $notes, $otHours]);
    }

    public function getMonthlyAttendance($companyId, $month, $year) {
        $query = "SELECT e.id as employee_id, e.name as employee_name, e.daily_rate, e.rate, e.salary_type, e.ot_rate, a.date, a.status, a.ot_hours, a.project_id, a.total_cost, a.daily_rate AS att_daily_rate, a.ot_rate AS att_ot_rate, a.notes
                  FROM employees e
                  LEFT JOIN employee_attendance a ON e.id = a.employee_id AND a.company_id=e.company_id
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
                    'daily_rate' => $row['daily_rate'],
                    'rate' => $row['rate'],
                    'salary_type' => $row['salary_type'],
                    'ot_rate' => $row['ot_rate'],
                    'attendance' => [],
                    'advances' => [],
                    'advance_outstanding' => 0
                ];
            }
            if ($row['date']) {
                $grid[$empId]['attendance'][$row['date']] = [
                    'status' => $row['status'],
                    'ot_hours' => $row['ot_hours'],
                    'project_id' => $row['project_id'],
                    'total_cost' => $row['total_cost'],
                    'daily_rate' => $row['att_daily_rate'],
                    'ot_rate' => $row['att_ot_rate'],
                    'notes' => $row['notes']
                ];
            }
        }
        $adv = $this->db->prepareSelect("SELECT employee_id, date, SUM(amount) amt FROM employee_advances WHERE company_id=? AND MONTH(date)=? AND YEAR(date)=? GROUP BY employee_id, date", [$companyId, $month, $year])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($adv as $a) { if (isset($grid[$a['employee_id']])) $grid[$a['employee_id']]['advances'][$a['date']] = (float)$a['amt']; }
        $out = $this->db->prepareSelect("SELECT employee_id, SUM(amount-deducted_amount) amt FROM employee_advances WHERE company_id=? AND status IN ('approved','pending') GROUP BY employee_id", [$companyId])->fetchAll(PDO::FETCH_ASSOC);
        foreach ($out as $o) { if (isset($grid[$o['employee_id']])) $grid[$o['employee_id']]['advance_outstanding'] = (float)$o['amt']; }
        return array_values($grid);
    }

    public function getEmployeeAttendanceSummary($companyId, $employeeId, $month, $year) {
        $query = "SELECT status, SUM(ot_hours) as total_ot, COUNT(*) as count
                  FROM employee_attendance
                  WHERE company_id = ? AND employee_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
                  GROUP BY status";
        $stmt = $this->db->prepareSelect($query, [$companyId, $employeeId, $month, $year]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalDays = 0;
        $totalOtHours = 0;
        foreach ($rows as $row) {
            $totalOtHours += (float)$row['total_ot'];
            if ($row['status'] == 'present') {
                $totalDays += $row['count'];
            } elseif ($row['status'] == 'half_day') {
                $totalDays += ($row['count'] * 0.5);
            }
        }
        return [
            'total_days' => $totalDays,
            'total_ot_hours' => $totalOtHours
        ];
    }
}
?>

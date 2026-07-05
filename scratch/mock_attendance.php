<?php
require '../config/database.php';
require '../classes/Database.php';

$db = new Database();

echo "Starting Mock Data Insertion for June 2026...\n";

// Clear existing data for June 2026
$db->prepareExecute("DELETE FROM employee_attendance WHERE date LIKE '2026-06-%'");

$employees = $db->prepareSelect("SELECT id, company_id FROM employees WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);

if(empty($employees)) {
    die("No active employees found to add attendance to.\n");
}

$insertQuery = "INSERT INTO employee_attendance (company_id, employee_id, date, status, ot_hours) VALUES (?, ?, ?, ?, ?)";

$daysInJune = 30;
$count = 0;

foreach ($employees as $emp) {
    for ($d = 1; $d <= $daysInJune; $d++) {
        $dateStr = '2026-06-' . str_pad($d, 2, '0', STR_PAD_LEFT);
        
        // Skip Sundays
        $dayOfWeek = date('N', strtotime($dateStr));
        if ($dayOfWeek == 7) {
            continue; 
        }
        
        // Random Status
        $rand = rand(1, 100);
        if ($rand <= 80) {
            $status = 'present';
        } elseif ($rand <= 90) {
            $status = 'half_day';
        } else {
            $status = 'absent';
        }

        // Random OT (only if present)
        $ot_hours = 0;
        if ($status === 'present') {
            $ot_rand = rand(1, 100);
            if ($ot_rand <= 40) { // 40% chance of doing OT
                $ot_hours = rand(1, 4);
            }
        }

        $db->prepareExecute($insertQuery, [
            $emp['company_id'],
            $emp['id'],
            $dateStr,
            $status,
            $ot_hours
        ]);
        $count++;
    }
}

echo "Successfully inserted $count attendance records for June 2026.\n";
?>

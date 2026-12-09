-- Apply once after backup. Existing attendance and payroll rows remain unchanged.
ALTER TABLE employees ADD COLUMN category VARCHAR(50) NULL, ADD COLUMN daily_rate DECIMAL(15,2) NULL;
UPDATE employees SET daily_rate=rate WHERE salary_type='daily' AND daily_rate IS NULL;
ALTER TABLE employee_attendance ADD COLUMN project_id INT NULL, ADD COLUMN daily_rate DECIMAL(15,2) NULL, ADD COLUMN ot_rate DECIMAL(15,2) NULL, ADD COLUMN total_cost DECIMAL(15,2) NULL;
CREATE INDEX idx_attendance_project_date ON employee_attendance (company_id,project_id,date);
ALTER TABLE employee_advances MODIFY COLUMN status ENUM('pending','approved','deducted') NOT NULL DEFAULT 'pending';
ALTER TABLE employee_advances ADD COLUMN payment_method VARCHAR(20) NULL, ADD COLUMN reference_number VARCHAR(100) NULL, ADD COLUMN deducted_payment_id INT NULL, ADD COLUMN deducted_amount DECIMAL(15,2) NOT NULL DEFAULT 0, ADD COLUMN request_key VARCHAR(64) NULL, ADD UNIQUE KEY uq_advance_request (company_id,request_key);
ALTER TABLE salary_payments ADD COLUMN basic_amount DECIMAL(15,2) NULL, ADD COLUMN ot_amount DECIMAL(15,2) NULL, ADD COLUMN other_deductions DECIMAL(15,2) NULL, ADD COLUMN remaining_amount DECIMAL(15,2) NULL;
CREATE TABLE salary_payment_installments (id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, salary_payment_id INT NOT NULL, amount DECIMAL(15,2) NOT NULL, payment_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (company_id,salary_payment_id));
CREATE TABLE employee_advance_deductions (id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, advance_id INT NOT NULL, salary_payment_id INT NOT NULL, amount DECIMAL(15,2) NOT NULL, INDEX (company_id,advance_id), INDEX (company_id,salary_payment_id));

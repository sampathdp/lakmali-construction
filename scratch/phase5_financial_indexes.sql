-- Apply once after phases 1-4 and a database backup. Existing rows keep NULL request keys.
ALTER TABLE incomes ADD COLUMN request_key VARCHAR(64) NULL, ADD UNIQUE KEY uq_p5_income_request (company_id,request_key);
ALTER TABLE expenses ADD COLUMN request_key VARCHAR(64) NULL, ADD UNIQUE KEY uq_p5_expense_request (company_id,request_key);
CREATE INDEX idx_p5_income_project_date ON incomes (company_id,project_id,payment_date);
CREATE INDEX idx_p5_expense_project_date ON expenses (company_id,project_id,expense_date);
CREATE INDEX idx_p5_material_project_date ON material_purchases (company_id,project_id,purchase_date);
CREATE INDEX idx_p5_material_supplier_balance ON material_purchases (company_id,supplier_id,pending_amount);
CREATE INDEX idx_p5_supplier_payment_status_due ON supplier_payments (company_id,payment_method,status,expected_realization_date);
CREATE INDEX idx_p5_employee_advance_date ON employee_advances (company_id,employee_id,date);
CREATE INDEX idx_p5_labour_employee_date ON employee_attendance (company_id,employee_id,date);
CREATE INDEX idx_p5_suborder_project_date ON project_sub_orders (company_id,project_id,date);
CREATE INDEX idx_p5_subpayment_project_date ON subcontractor_payments (company_id,project_id,payment_date);
CREATE INDEX idx_p5_subbill_project_date ON subcontractor_bills (company_id,project_id,bill_date);
CREATE INDEX idx_p5_retention_bill_project_date ON retention_bills (company_id,project_id,bill_date);
CREATE INDEX idx_p5_retention_event_date ON retention_events (company_id,retention_bill_id,event_date);
CREATE INDEX idx_p5_incoming_expected ON incoming_cheques (company_id,status,expected_realization_date);
CREATE INDEX idx_p5_incoming_realized ON incoming_cheques (company_id,status,actual_realization_date);

# Lakmali Construction: architecture and financial definitions

This is a server-rendered PHP/MySQL application with Bootstrap, jQuery, Chart.js and DataTables. Each `views/<Module>/` script renders a page. `Ajax/php/` files handle requests, `Ajax/js/` files handle browser interaction, and `classes/` contains PDO-backed business logic. `classes/Includes.php` bootstraps authentication and CSRF checks for state-changing requests. All financial queries must scope records to the session's `company_id`.

`classes/FinancialSummary.php` is the shared source for project profitability, dashboard totals and summary reports. It reads grouped totals per table, then combines them by project. `classes/Project.php::getPnL()` adapts that result for the existing project page. `Ajax/php/dashboard.php` and `Ajax/php/reports.php` use the same service.

## Financial rules

| Metric | Definition |
|---|---|
| Contract value | Project retention settings' original value, falling back to the project budget. It is not earned revenue. |
| Submitted / approved bills | Gross amounts in `retention_bills`. The current workflow records these bills as approved at entry; it has no separate bill approval step. |
| Recognized revenue | Recorded bill gross less defect deductions. Retention is part of the bill and is never added again. |
| Realized client payments | `incomes`, including manually recorded cash/bank receipts, realized incoming cheques and received retention releases. Pending cheques are excluded. |
| Client receivables | Per project: maximum of zero and recognized revenue less realized payments. An excess receipt appears separately as unapplied receipts in the calculation service. |
| Retention held | Bill retention less actual releases and defect deductions. Maturity and claim submission do not create cash. |
| Recognized project cost | Material purchase totals + attendance labour cost + sub-order cost + other expenses. Supplier payments, employee advances, payroll, subcontractor advances and bill summaries do not add cost. |
| Gross project profit | Recognized revenue less recognized project cost. A project with costs but no recorded bills has a negative recorded gross profit; this does not infer revenue from budget or cash. |
| Recorded project cash | Realized client receipts less recorded other expenses, supplier cash payments and subcontractor payments. Payroll and employee advances are not project-allocated cash in the current schema, so this is not a bank balance. |
| Supplier outstanding | Sum of material purchase pending amounts. Issued/pending outgoing cheques do not reduce it; realization does. |
| Subcontractor outstanding | Approved bill summaries less advances and other payments. A negative value represents an advance/prepayment. Bill summaries do not create project cost. |

Date-filtered reports show activity in the selected period. Balance fields that depend on prior transactions should be interpreted with the selected period in mind. The project overview and main dashboard show all-time values. Legacy income that predates recorded bills may show as unapplied receipts rather than being silently treated as earned revenue.

## Deployment and migration

1. Back up the application files, upload directories and database. Example: `mysqldump --single-transaction --routines --triggers -u USER -p DATABASE > backup-before-finance.sql`. Keep the dump outside the web root. Verify it can be read before applying migrations.
2. Deploy the code and apply `scratch/phase1_supplier_purchases.sql`, `scratch/phase2_labour_payroll.sql`, `scratch/phase3_subcontractors.sql`, `scratch/phase4_retention_cheques.sql`, then `scratch/phase5_financial_indexes.sql`, in that order. Each script is a one-time migration and should be applied only once. Use a maintenance window: the new code expects the new columns and tables.
3. Confirm the production environment supplies `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`. For local WAMP development, create the ignored `config/.local-dev` marker only on the local machine. Check the web server's mount path and `BASE_URL` in the browser.
4. Verify the workflows listed below with a non-production test database first. Check the dashboard, project overview, reports, attachment downloads and permissions. Then repeat essential checks on production after deployment.

For rollback, stop writes, restore the database dump and the matching pre-deployment code and upload directory backup together. Reversing only individual ALTER statements is unsafe after users have recorded new financial transactions. Keep the pre-deployment backup until the new workflows and reports reconcile.

## Validation checklist

- Supplier invoice with multiple items across two projects; partial cash and pending/realized/bounced cheque payments; supplier ledger and outstanding balance.
- Full/half/absent attendance, overtime, two projects, employee advances and payroll; confirm payroll does not create another project cost.
- Subcontractor work cost, advances, bill summaries and balances; confirm bill summaries do not add project cost.
- Two retention bills with different percentages and periods, partial release, defect deduction, claim and overdue status; confirm only received releases create income.
- Incoming cheque received, pending, realized and bounced; confirm only realization creates one income row. Link a cheque to a retention bill and verify exactly one income plus one release event.
- Compare each project's overview, profit report, dashboard and transaction details. Verify totals and tenant isolation with two companies.

## Current limitations

The repository does not contain a full baseline database dump. Migrations have not yet been applied in this workspace because the local MySQL server is unreachable; the WAMP MySQL service is stopped and could not be started from this session. Browser and database workflow tests remain required. Historical attendance lacks project allocation; historical subcontractor cash payments may be missing; preexisting income may not have matching bill records. The dashboard provides visible retention reminders but no scheduled notification service. The current client ledger is the project income register; there is no separate customer-ledger module. The inherited page-permission resolver uses the AJAX request's Referer to identify a page; it should be replaced with endpoint-specific authorization before relying on fine-grained roles as a security boundary.

## Complete modified-file inventory

This working tree contains the earlier Phase 1–4 changes and the Phase 5 integration. M means modified; ?? means new and untracked.

```text
 M .env.example
 M .gitignore
 M .htaccess
 M ARCHITECTURE.md
 M Ajax/js/advance.js
 M Ajax/js/attendance.js
 M Ajax/js/dashboard.js
 M Ajax/js/employee.js
 M Ajax/js/expense.js
 M Ajax/js/income.js
 M Ajax/js/material_purchase.js
 M Ajax/js/project_suborder.js
 M Ajax/js/reports.js
 M Ajax/js/salary.js
 M Ajax/js/supplier.js
 M Ajax/php/advance.php
 M Ajax/php/attendance.php
 M Ajax/php/dashboard.php
 M Ajax/php/employee.php
 M Ajax/php/expense.php
 M Ajax/php/income.php
 M Ajax/php/material_purchase.php
 M Ajax/php/project.php
 M Ajax/php/project_suborder.php
 M Ajax/php/reports.php
 M Ajax/php/salary.php
 M Ajax/php/supplier.php
 M Ajax/php/supplier_payment.php
 M README.md
 M classes/Attendance.php
 M classes/AuditLog.php
 M classes/Employee.php
 M classes/Expense.php
 M classes/Income.php
 M classes/Project.php
 M classes/SalaryPayment.php
 M config/config.php
 M views/Dashboard/index.php
 M views/Employee/advances.php
 M views/Employee/attendance.php
 M views/Employee/index.php
 M views/Project/view.php
 M views/Reports/index.php
 M views/Salary/index.php
 M views/Salary/payslip.php
 M views/Supplier/index.php
?? Ajax/js/receivables.js
?? Ajax/js/receivables_dashboard.js
?? Ajax/php/receivables.php
?? FINANCIAL_INTEGRATION.md
?? classes/FinancialSummary.php
?? classes/LabourFinance.php
?? classes/ProjectReceivables.php
?? classes/SubcontractorFinance.php
?? classes/SupplierFinance.php
?? scratch/phase1_supplier_purchases.sql
?? scratch/phase2_labour_payroll.sql
?? scratch/phase3_subcontractors.sql
?? scratch/phase4_retention_cheques.sql
?? scratch/phase5_financial_indexes.sql
```

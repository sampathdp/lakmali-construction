# Construction Project Management System

A robust, secure, and fully-featured Construction Project Management System built with PHP and MySQL. It replaces legacy ERP modules with a specialized construction tracking system, focusing on financial transparency, material tracking, and project accountability.

For accounting definitions and deployment steps, read [Financial integration](FINANCIAL_INTEGRATION.md).

## Modules Included
1. **Project Management**: Track projects from inception to completion with status tracking and budget monitoring.
2. **Income Tracking**: Record all cash inflows per project with payment methods and reference numbers.
3. **Expense Tracking**: Log project expenses by category with support for digital receipt/bill attachments.
4. **Material Purchases & Suppliers**: Manage supplier accounts and track material purchases on a per-project basis with partial payment support (Accrual vs Cash).
5. **Financial Dashboard & Reporting**: A unified dashboard showing global KPIs, a timeline of recent activities, and comprehensive profit/loss statements per project. Includes exportable reports (CSV/Print) for Incomes, Expenses, and Salaries.

## Prerequisites
- PHP 7.4+ (or PHP 8.x)
- MySQL 5.7+ or MariaDB 10.3+
- Web Server (Apache/Nginx) with `mod_rewrite` enabled if applicable.

## Setup Instructions

1. **Clone & Configure**
   - Place the project files into your web root (e.g., `htdocs/construction`).
   - Open `config/database.php` and configure your local or production database credentials. Note that in a production environment (no `config/.local-dev` file present), credentials must be set via environment variables:
     - `DB_HOST`
     - `DB_NAME`
     - `DB_USER`
     - `DB_PASS`

2. **Database Migration**
   - Ensure your database has the base schema imported.
   - Apply the one-time financial migrations in order: `scratch/phase1_supplier_purchases.sql` through `scratch/phase5_financial_indexes.sql`. See [Financial integration](FINANCIAL_INTEGRATION.md) for backup, deployment, rollback and validation instructions.
   - (Optional) You can use the `scratch/verify_data.sql` script to seed the system with sample data to test the Profit & Loss reporting.

3. **Admin User Setup**
   - A default Super Admin should exist in the `users` table (ID 1). 
   - The permissions script (`module_1_to_5_pages.sql`) automatically grants full access to the primary user (User ID 1, Company ID 1).

4. **Directory Permissions**
   - Ensure the `uploads/expenses` directory is writable by the web server user. The system will attempt to create it automatically if it doesn't exist.

## Security Features
- **Global CSRF Protection**: All state-changing endpoints (POST/PUT/DELETE) automatically validate CSRF tokens via headers.
- **SQL Injection Prevention**: PDO prepared statements are exclusively used across all models.
- **File Upload Security**: Strict MIME type, file size, and extension validation is enforced on attachments, and filenames are randomized to prevent path traversal.
- **Session Security**: Fingerprint binding and automated session timeouts.

## User Guide
* **Dashboard**: Gives a top-level view of company cash flow and ongoing projects.
* **Projects**: The central hub. Click on any project name to view its detailed Profit & Loss statement, and manage Income, Expenses, Materials, and Salaries specifically for that project.
* **Reports**: Navigate here to generate and export targeted financial reports.

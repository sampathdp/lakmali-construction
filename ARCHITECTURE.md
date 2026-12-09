# Lakmali Construction architecture

Lakmali Construction is a core PHP and MySQL construction management application. It uses PDO models in `classes/`, directly requested server-rendered pages in `views/`, JSON handlers in `Ajax/php/`, jQuery modules in `Ajax/js/`, and shared Bootstrap assets in `includes/` and `assets/`. There is no framework router, Composer installation or build step. `index.php` redirects authenticated users to the dashboard and other users to login.

`classes/Includes.php` loads the configuration, class autoloader, session checks and CSRF guard for write requests. Page and AJAX handlers use session company IDs and page permissions. The database is multi-tenant through `company_id` on business records.

The main workflow is project-centered. Projects have supplier purchases and payments, attendance-based labour cost, subcontractor work cost and payment records, project bills with retention, and incoming client cheques. Realized cash receipts are recorded in `incomes`. `classes/FinancialSummary.php` defines project revenue, costs, receivables and profit for the project page, dashboard and summary reports. See [Financial integration](FINANCIAL_INTEGRATION.md) for the definitions and migration order.

A separate `backup-system/` supports database backup. `scratch/` contains one-time migrations and historical maintenance scripts; the numbered financial migrations must be applied in order on a backed-up database. No baseline database schema dump is committed. The local MySQL server was unavailable during the financial enhancement work, so database and browser integration tests remain necessary.

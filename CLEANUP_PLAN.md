# CLEANUP_PLAN

This document outlines the proposed files and folders to DELETE and KEEP in order to strip the codebase down to its core architecture.

## 🔴 TO DELETE (Old ERP Feature Modules & Risks)

### Classes (`classes/`)
- `Booking.php`
- `CompanyHandling.php`
- `Customer.php`
- `CustomerLedger.php`
- `DocumentTracking.php`
- `Expense.php`
- `ExpenseCategory.php`
- `Item.php`
- `LoadingNote.php`
- `ProjectSyncManager.php`
- `Quotation.php`
- `Reminder.php`
- `Rental.php`
- `SchemaManager.php`

### API Endpoints (`Ajax/php/`)
- `booking.php`
- `company_handling.php`
- `customer.php`
- `expense.php`
- `expenses.php`
- `items.php`
- `loading_note.php`
- `quotation.php`
- `reminder.php`
- `rent.php`
- `reports.php`

### API Handlers (`Ajax/handlers/`)
- **Entire Folder** (`db_sync_handler.php`, `project_sync_handler.php`)

### Frontend JS (`Ajax/js/`)
- `autocomplete_helper.js`
- `booking_create.js`
- `booking_list.js`
- `customer.js`
- `customer_selector_modal.js`
- `expenses.js`
- `items.js`
- `loading_note_create.js`
- `loading_note_list.js`
- `quotation_create.js`
- `reminder.js`
- `rent.js`
- `rent_create.js`
- `rent_list.js`
- `report_income.js`
- `report_inventory.js`
- `report_reminders.js`
- `report_schedule.js`

### Views (`views/`)
- **Folders:**
  - `Booking/`
  - `Customer/`
  - `Expenses/`
  - `Item/`
  - `LoadingNote/`
  - `Quotation/`
  - `Rent/`
  - `Reports/`

### Other
- `scratch/` (folder)

### Database Tables (Safe to Drop - Requires Confirmation)
The following tables belong to the legacy ERP system and are no longer referenced by the core application. They are safe to drop, but should not be deleted until explicitly confirmed:
- `bookings`, `booking_items`
- `customers`
- `document_tracking`
- `expenses`, `expense_categories`
- `items`, `item_categories`, `item_sub_items`
- `loading_notes`, `loading_note_items`
- `quotations`, `quotation_items`
- `reminders`
- `rentals`, `rental_items`
- `sidebar_modules`

---

## 🟢 TO KEEP (Core Framework, Auth, Tenant, & Shared Infra)

### Core Architecture & Config
- `config/`
- `classes/Includes.php`
- `classes/Database.php`
- `classes/AuditLog.php`
- `includes/`
- `assets/`
- `index.php`
- `.htaccess`, `.env`, `.env.example`, `ARCHITECTURE.md`
- `backup-system/`

### Auth & User Management
- `classes/User.php`, `classes/Role.php`, `classes/Permission.php`, `classes/UserPermission.php`
- `classes/Security.php`
- `Ajax/php/user.php`, `Ajax/php/role.php`, `Ajax/php/permission.php`, `Ajax/php/user_permission.php`, `Ajax/php/change_password.php`
- `Ajax/js/user.js`, `Ajax/js/role.js`, `Ajax/js/permission.js`, `Ajax/js/user_permission.js`, `Ajax/js/change_password.js`
- `views/User/`, `views/Role/`, `views/Permission/`, `views/UserPermission/`, `views/auth/`

### Multi-Tenant / Branch Management
- `classes/CompanyProfile.php`, `classes/Branch.php`
- `Ajax/php/company-profile.php`, `Ajax/php/branch.php`
- `Ajax/js/company-profile.js`, `Ajax/js/branch.js`
- `views/CompanyProfile/`, `views/Branch/`

### Menu, Routing, & Layout
- `classes/Page.php`, `classes/SidebarModule.php`
- `Ajax/php/page.php`, `Ajax/php/sidebar-module.php`
- `Ajax/js/page.js`, `Ajax/js/sidebar-module.js`
- `views/Page/`, `views/Dashboard/`

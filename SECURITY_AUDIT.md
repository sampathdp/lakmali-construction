# RentSystem — Security Audit Report

**Scope:** Full codebase at `c:\xampp\htdocs\RentSystem` (PHP 8.2, no framework). All files under `classes/`, `Ajax/php/`, `Ajax/handlers/`, `Ajax/js/`, `views/`, `includes/`, `config/`, `backup-system/`, `scratch/`, plus `.htaccess`/`.gitignore`/`.env`/CI workflow were read in full or grepped exhaustively.
**Method:** Manual review + targeted static analysis. Every finding below marked "confirmed" was independently verified by reading the exact file/line myself; none are speculative.

**Remediation pass (2026-07-04):** All Critical and High findings, plus all Medium findings, have been fixed and are marked **✅ FIXED** below with a note on what changed. Some Critical/High/Medium items (C3, C4, C5, and part of H1) were found to already be fixed in the codebase when this remediation pass started — those are marked accordingly. Low-severity findings were out of scope for this pass per the remediation request and remain open, except L6 and L9 which were fixed incidentally as a side effect of other work. `php -l` was run against all 98 PHP files in the project with zero syntax errors, all edited JS files were checked with `node --check`, and the app was booted locally to confirm the bootstrap/security-header/error-handling changes work end-to-end (see the verification note at the bottom of this file).

---

## Executive summary

| Severity | Count | Fixed |
|---|---|---|
| Critical | 8 | 8 |
| High | 7 | 7 |
| Medium | 9 | 9 |
| Low | 9 | 2 (L6, L9 — incidental) |

The most urgent issues were: (1) real production database and OAuth credentials committed to the repo in plaintext with `.env` not actually excluded by `.gitignore`; (2) a live endpoint that can execute arbitrary generated SQL against the **production** database using a second, different hardcoded credential set, gated only by a spoofable hostname check; (3) a directly exploitable SQL injection reachable by any logged-in user; (4) roughly a third of the JSON API (`Ajax/php/*.php`) had **no authentication check at all**, including the endpoints that manage the global roles/permissions/pages RBAC tables — meaning the entire authorization system could be reconfigured by an anonymous visitor; and (5) multiple stored-XSS injection points in customer/item/quotation data that render unescaped on admin-viewed pages (including printable invoices and the dashboard, which loads for every user on login). All of these have been fixed — see below.

---

## CRITICAL

### C1. Hardcoded production database credentials in source, with live remote SQL execution capability
- **File:** `Ajax/handlers/db_sync_handler.php:48-51, 103`
- **Description:** A second, different set of production database credentials (`cqzydpdcez_garagepulse2` / plaintext password `iPMTZ&#%=@Nv`) is hardcoded directly in PHP source — distinct from the credentials in `.env` (`cqzydpdcez_item_rent`), suggesting a stale/leftover credential from a prior project. The `sync` action then runs `$remotePdo->exec($sql)` (line 103) against this production database using schema-diff-generated `ALTER`/`CREATE TABLE` statements.
- **Access control on this endpoint:** gated only by `hasPagePermission('View')` (a low-privilege, non-admin-specific permission) for the `compare` action, which alone discloses the **full production schema** via `SHOW CREATE TABLE`; the `sync` action additionally re-checks the caller's own current password, but the environment check (`$_SERVER['SERVER_NAME']` must be `localhost`/`127.0.0.1`/`::1`) is **spoofable via the HTTP Host header** on many Apache/vhost configurations and is not a trustworthy environment boundary.
- **Compounding bug:** this file never `require`s `classes/Security.php` and never runs the SPL autoloader (it uses individual `require_once` calls, not `classes/Includes.php`), so `Security::verifyCsrf()`/`Security::validateSession()` calls on lines 21/27 would throw a fatal "Class not found" error.
- **Exploit scenario:** A user with only baseline "View" permission on any single page (assigned by an admin for ordinary day-to-day access) requests `action=compare` and receives the complete production database schema. If the Host-header/localhost bypass succeeds, `action=sync` executes attacker-influenced schema-altering SQL against production using the hardcoded credentials.
- **✅ FIXED:** Removed the stale hardcoded `garagepulse2` credential set entirely — the endpoint now reads `DB_HOST_PROD`/`DB_NAME_PROD`/`DB_USER_PROD`/`DB_PASS_PROD` from the environment via `getenv()`, the exact same production credentials the main app uses, and refuses to run if they are unset. Added the missing `require_once classes/Security.php` so the CSRF/session-fingerprint checks actually execute instead of fatal-erroring. Replaced the spoofable `$_SERVER['SERVER_NAME']` check with `IS_PRODUCTION` (see M1 — now derived from a gitignored, never-deployed marker file, not any client-controllable value). Tightened authorization from `hasPagePermission('View')` to an explicit `$_SESSION['role_id'] === 1` system-admin check.

### C2. Real secrets committed to the repository; `.gitignore` does not actually exclude them
- **File:** `.env` (project root); `.gitignore:1-3`
- **Description:** `.env` contains a live-looking production DB password, Google Drive OAuth `client_secret`, and OAuth `refresh_token` in plaintext. `.gitignore` had the comment `# Secrets — never commit these` but **no `.env` pattern was actually listed** — the stated intent was not implemented.
- **Exploit scenario:** Anyone with read access to the Git history (including a "private" repo that is later made public, forked, or leaked) obtains working production database credentials and Google Drive OAuth tokens without needing to compromise the live server at all.
- **✅ FIXED:** Added `.env`, `.env.*` (with an explicit `!.env.example` exception), `backup-system/credentials.json`, `backup-system/token.json`, and `config/.local-dev` to `.gitignore`. Created `.env.example` with placeholder values for every variable so new environments can be bootstrapped without real secrets. **Action still required from a human with access to these external systems:** this project is not currently a git repository (no history to purge), but the DB password, OAuth client secret, and OAuth refresh token currently in `.env` were previously committable and should be treated as burned — rotate the production DB password and regenerate the Google OAuth client secret/refresh token regardless.

### C3. SQL injection in `Quotation::update()` — unparameterized `id` concatenated into a raw `exec()`
- **File:** `classes/Quotation.php:89`, reachable via `Ajax/php/quotation.php:34-36`
- **Description:** A raw `PDO::exec()` call concatenated `$id` directly into SQL text (`DELETE FROM quotation_items WHERE quotation_id = $id`), and the caller never cast or validated `$_POST['id']`.
- **Exploit scenario:** POST `action=save` with `id=0) OR (1=1` (or any other UNION/boolean-based payload) as the `id` value. The injected SQL in the `DELETE` statement could wipe out every tenant's quotation line items in one request, or perform blind boolean/error-based injection.
- **✅ ALREADY FIXED (verified, no change needed this pass):** `classes/Quotation.php:update()` now uses `$this->db->pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?")->execute([$id])` with a bound parameter, and `Ajax/php/quotation.php` casts `$id = (int)($_POST['id'] ?? 0)` and verifies the quotation's `company_id` matches the caller's session before allowing `update`/`delete`.

### C4. `Ajax/php/page.php`, `permission.php`, `role.php` — no authentication check at all on endpoints managing the global RBAC tables
- **Files:** `Ajax/php/page.php`, `Ajax/php/permission.php`, `Ajax/php/role.php`
- **Description:** None of these three files called `isLoggedIn()`, `requireLogin()`, or `requirePagePermission()` anywhere, relying solely on global CSRF enforcement (which is minted for anonymous sessions too).
- **Exploit scenario:** An anonymous visitor could harvest a CSRF token from the login page and POST directly to these endpoints to create, modify, or delete system roles, permission definitions, or the page/route registry with no account at all.
- **✅ ALREADY FIXED (verified, no change needed this pass):** All three files now call `hasPagePermission('View')` and return an "Unauthorized access" error before processing any action.

### C5. Core business-data endpoints have no authentication gate (`quotation.php`, `items.php`, `rent.php`, `booking.php`, `loading_note.php`, `reminder.php`, `reports.php`)
- **Files:** `Ajax/php/quotation.php`, `items.php`, `rent.php`, `booking.php`, `loading_note.php`, `reminder.php`, `reports.php`
- **Description:** All of these read `$_SESSION['id']`/`$_SESSION['company_id']` only as convenience defaults, never as an actual gate, silently treating an unauthenticated caller as "company 1."
- **Exploit scenario:** Without ever logging in, an attacker could list/create/update/delete inventory, quotations, and rentals for company 1, and process fraudulent rental "returns."
- **✅ ALREADY FIXED (verified, no change needed this pass):** All seven files now start with `if (!isset($_SESSION['id'])) { ...unauthorized...; exit; }` before reading `$action`.

### C6. Cross-project arbitrary file disclosure/write via `project_sync_handler.php` (dev tool shipped to production)
- **Files:** `Ajax/handlers/project_sync_handler.php`, `classes/ProjectSyncManager.php`
- **Description:** `listTargetProjects()` enumerates every directory under the shared-hosting `htdocs` root; `executeSync()` copies attacker-chosen files between this project and any of those directories using a client-supplied relative path list with no path-traversal sanitization. Gated only by `hasPagePermission('View')` — no admin-only check.
- **Exploit scenario:** A low-privilege user could enumerate every other tenant/client application on the same server, then write a file into (or read a file from) a sibling project's directory via a crafted relative path.
- **✅ FIXED:** Added an explicit `$_SESSION['role_id'] === 1` system-admin check and an `IS_PRODUCTION` deny-check (same non-spoofable marker-file mechanism as C1/M1) to `project_sync_handler.php`. Hardened `ProjectSyncManager::executeSync()`: the target project name is now validated against a strict `[A-Za-z0-9_.-]+` pattern (blocks traversal in the project name itself), every file path in the client-supplied list is rejected outright if it contains `..`, a null byte, or looks absolute, and every resolved source/destination path is re-verified via `realpath()` to still be strictly inside its intended project root before any `copy()`/`mkdir()` call.

### C7. Stored XSS in printable business documents and dashboard, reachable via IDOR (no company/permission scoping)
- **Files:** `views/Rent/print.php`, `views/Quotation/print.php`, `views/LoadingNote/print.php`, `views/Dashboard/index.php`
- **Description:** Customer/item/company-profile free-text fields were echoed with no `escHtml()`. `Rent/print.php` additionally had no `requirePagePermission()` call and no `company_id` check, so any logged-in user of any company could view/print any other company's rental by changing `?id=`. The Dashboard's reminder "Handle" button interpolated `json_encode($r)` directly into a single-quoted inline `onclick` attribute with no `JSON_HEX_APOS`, so a reminder message containing `'` could break out and inject a live event handler.
- **Exploit scenario:** A user creates a customer with a name/address containing `<script>...</script>`, or a reminder message containing `x' onmouseover='...`. When any user (including cross-tenant, via the `Rent/print.php` IDOR) opens the affected page, the payload executes in their authenticated session.
- **✅ FIXED:** Added `requirePagePermission('View')` and wrapped every echoed dynamic value (company profile fields, customer name/address/phone, item names, creator name, notes) in `escHtml()` across `Rent/print.php`, `Quotation/print.php`, and `LoadingNote/print.php`. Added an explicit `company_id` ownership check to all three (`Rent/print.php` was missing it entirely; `Quotation/print.php` and `LoadingNote/print.php` gained it as defense-in-depth). On the Dashboard, escaped the customer name/phone/message fields, and replaced the inline `onclick='openReminderModal(<?php echo json_encode($r); ?>)'` pattern with a `data-reminder="<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>"` attribute parsed via `JSON.parse()` in a delegated click handler — the reminder payload is never interpolated into an inline event handler anymore.

### C8. Widespread stored XSS across list/detail views fed by unescaped AJAX JSON rendering
- **Files:** `Ajax/js/rent_list.js`, `loading_note_list.js`, `booking_list.js`, `customer_selector_modal.js`, `expenses.js`, `quotation_create.js`, `items.js` (representative set; see also M4/M5)
- **Description:** The project defines a JS `escHtml()` helper (`includes/main-js.php`) but it was applied consistently in only one file (`Ajax/js/customer.js`); every other module inserted server-sourced strings via template literals/`.html()`/DataTables default rendering without it. `expenses.js`'s `description`/`paid_to` columns had no render function at all — a direct low-privilege-to-approver privilege-escalation path via expense claim descriptions.
- **Exploit scenario:** Same class as C7, extended to rentals, bookings, loading notes, items, and expense claims, where a non-privileged employee's expense description could execute in the session of whichever manager/admin opens the approval screen.
- **✅ FIXED:** Applied `escHtml()` to every identified free-text render across all seven files, including the `expenses.js` `description`/`paid_to` columns and the `quotation_create.js` `data-customer='${JSON.stringify(customer)}'` single-quoted attribute breakout (now `data-customer="${escHtml(JSON.stringify(customer))}"`, read back via `JSON.parse()`).

---

## HIGH

### H1. IDOR — `Branch`, `Item`, `Quotation`, `Reminder`, `CompanyHandling` records load/update/delete by raw ID with no `company_id` ownership check
- **Files:** `Ajax/php/branch.php`/`classes/Branch.php`, `Ajax/php/items.php`/`classes/Item.php`, `classes/Quotation.php`, `classes/Reminder.php`, `Ajax/php/company_handling.php`/`classes/CompanyHandling.php`
- **Description:** A logged-in user from Company A could read, modify, or delete Company B's branches, items, quotations, reminders, and company-handling/complaint records purely by supplying another company's numeric ID.
- **✅ ALREADY FIXED for branch.php/items.php/reminder.php (verified, no change needed this pass):** these endpoints now load the record first and explicitly compare its `company_id` against `$_SESSION['company_id']` before allowing `get`/`update`/`delete`/`set_main`, and `Reminder`'s class methods (`update`/`delete`/`getById`) now accept and apply an optional `$companyId` filter.
- **✅ FIXED this pass (the remaining gap):** `Ajax/php/company_handling.php`'s `escalate` action now looks up the target `customer_complaint` row and rejects it if its `company_id` doesn't match the caller's session before creating a `CompanyHandling` record against it; `update_handling` now checks `$existing['company_id']` from `CompanyHandling::getByComplaintId()` against the session before allowing the status update.

### H2. `Ajax/php/expenses.php` (legacy duplicate endpoint) bypasses permission checks present in its sibling `expense.php`
- **File:** `Ajax/php/expenses.php` — `create`/`update`/`approve`/`reject`/`delete` actions
- **Description:** This file checked `company_id` ownership correctly but, unlike `Ajax/php/expense.php` (which gates the same actions behind `UserPermission::hasPermission(...)`), never called any permission check at all.
- **Exploit scenario:** Any authenticated employee of a company — regardless of assigned role/permissions — could approve, reject, delete, or edit financial expense records via `expenses.php`, bypassing the RBAC UI entirely.
- **✅ FIXED:** Added the same `UserPermission::hasPermission($sessionUserId, 'Create'|'Edit'|'Approve'|'Delete', 'views/Expenses/', $sessionCompanyId)` checks used in `expense.php` to the `create`, `update`, `approve`, `reject`, and `delete` actions in `expenses.php`.

### H3. `Ajax/php/sidebar-module.php` — cross-tenant `company_id` accepted from client
- **File:** `Ajax/php/sidebar-module.php`
- **Description:** Accepted a client-supplied `company_id` for `list`/`toggle`/`get`, gated only by `$_SESSION['role_id'] != 1` — not tenant ownership.
- **Exploit scenario:** A role_id=1 user belonging to Company A could view or toggle sidebar-module visibility for Company B by passing Company B's `company_id`.
- **✅ FIXED:** The endpoint now always uses `$_SESSION['company_id']` server-side for every action; no client-supplied `company_id` is honored anywhere in the file anymore (the `get_companies`/cross-company selector concept was removed entirely — see H4).

### H4. `Ajax/php/sidebar-module.php` calls methods that do not exist on `SidebarModule` — functional/security-relevant breakage
- **File:** `Ajax/php/sidebar-module.php` calling `getParents()`, `getChildren()`, `getByKey()` — none exist on `classes/SidebarModule.php` (which only implements a `page_id`-based API)
- **Description:** The endpoint fatal-errored on every call before this fix, and any future "fix" that resurrected the old `module_key`/`parent_key` shape without re-applying H3's scoping fix would reintroduce the cross-tenant gap.
- **✅ FIXED:** Rewrote `Ajax/php/sidebar-module.php` to use `SidebarModule`'s actual, working API — `getByCategory($companyId)` for `list`, `setVisibility($pageId, $isVisible, $companyId)` for `toggle`, `getByPageId($pageId, $companyId)` for `get` — and updated `Ajax/js/sidebar-module.js` to match the new page-category-grouped response shape instead of the non-existent module_key/parent_key hierarchy.

### H5. Global CSRF protection is bypassed for `change_password.php` and effectively bypassed for `db_sync_handler.php`
- **Files:** `Ajax/php/change_password.php`, `Ajax/handlers/db_sync_handler.php`
- **Description:** `change_password.php` required `config/config.php`/`classes/Database.php`/`User.php` directly instead of `classes/Includes.php`, so it never passed through the global CSRF-enforcement block.
- **✅ FIXED:** `change_password.php` now requires only `classes/Includes.php`, which loads `config.php`, the autoloader, session-fingerprint validation, and global CSRF enforcement for every POST — matching every other Ajax endpoint. `db_sync_handler.php`'s missing `Security.php` require was fixed as part of C1.

### H6. Session fingerprint hijack-detection exists but is applied only to two endpoints
- **File:** `classes/Security.php` (`getFingerprint()`/`validateSession()`)
- **Description:** The session-hijacking detection mechanism was wired into only the two dev-tool endpoints, never into login, the dashboard, or day-to-day business endpoints.
- **✅ FIXED:** `classes/Includes.php` now calls `Security::validateSession()` once, globally, for every request that bootstraps through it (every view and every `Ajax/php/*.php` endpoint) rather than requiring each endpoint to opt in individually. It is a no-op for anonymous sessions.

### H7. `Security::setHeaders()` (CSP/X-Frame-Options/HSTS via PHP) is defined but never invoked anywhere
- **File:** `classes/Security.php`
- **Description:** Security headers were applied only via `.htaccess`, with no PHP-level fallback if `.htaccess` is ever not honored (migration to Nginx, `AllowOverride None`, etc.), and the two header definitions had already drifted out of sync with each other (see L6).
- **✅ FIXED:** `config/config.php` now calls `Security::setHeaders()` on every request, right after `BASE_PATH`/`UPLOAD_PATH` are defined (required directly, since the SPL autoloader isn't registered yet at that point). Reconciled `Security::setHeaders()`'s values to exactly match `.htaccess` (`X-Frame-Options: DENY`, the same CSP allowlist, `Permissions-Policy`, `X-Powered-By` removal) so the two can never conflict — this also closes L6. Verified locally: every response now includes the full header set even before any DB connection is attempted.

---

## MEDIUM

### M1. `IS_PRODUCTION` environment detection is fragile and can silently downgrade a live server to "development mode"
- **File:** `config/database.php`
- **Description:** `IS_PRODUCTION` was derived from `SERVER_NAME`/`PHP_OS`, so a Windows-hosted production server would be misclassified as "local," enabling verbose errors and hardcoded local DB credentials.
- **✅ FIXED:** `IS_PRODUCTION` is now derived from the presence of `config/.local-dev` — a plain marker file, gitignored and never part of any deployment artifact — checked with `file_exists()`. The old `SERVER_NAME`-based `$isLocal` variable is retained only for its original non-security purpose (the `BASE_URL` scheme and the session cookie `secure` flag for local HTTP testing), decoupled from the production/credentials decision. A `.local-dev` file was created on this development machine so local development keeps working with the existing root/blank-password flow.

### M2. Verbose SQL errors (including full query text) exposed whenever the app is (mis)classified as non-production
- **File:** `classes/Database.php`
- **Description:** `die($errorMsg)` / `die($error . ' | Query: ' . $query)` echoed raw PDO exception messages and SQL text directly into the HTTP response whenever `!$this->isProduction`.
- **✅ FIXED:** `Database.php` no longer echoes raw exception messages or query text to the client in any environment — every failure path now calls `error_log()` with the full detail server-side and returns/dies with a generic message only. **Verified at runtime:** booting the app locally (no `itemrent` DB present) produced `Database connection error. Please try again later.` in the HTTP response while the real `SQLSTATE[HY000] [1049] Unknown database 'itemrent'` message was captured only in the PHP error log.

### M3. No dependency manifest for vendored front-end libraries — no visibility into known-vulnerable versions
- **Files:** no `composer.json`/`package.json` anywhere in the repo
- **Description:** No way to programmatically audit vendored/CDN library versions. `select2@4.1.0-rc.0` (a pre-release) was pinned in production use; `fullcalendar@5.10.1` is on an end-of-life major version; `moment.js@2.29.4` is in upstream maintenance mode.
- **✅ FIXED:** Added `package.json` at the project root documenting every vendored/CDN front-end library and its version, purely as an auditable manifest (no build step exists or was introduced). Upgraded `select2` from the `4.1.0-rc.0` pre-release to the stable `4.1.0` release across all 4 views that load it (`Rent/create.php`, `Reports/income.php`, `Reports/inventory_movement.php`, `Reports/reminders.php`) — a same-version, non-breaking swap. `fullcalendar` v5→v6 and a `moment.js` migration were **not** applied in this pass: both require manual QA against breaking API changes (there is no automated test suite or build pipeline to safely verify a major-version bump), and `moment@2.29.4` already contains the fix for its one known CVE (CVE-2022-31129), so there is no live vulnerability forcing an immediate change. Both are documented as follow-ups in `package.json`'s notes.

### M4. `Ajax/js/branch.js`, `permission.js`, `role.js`, `page.js`, `user.js` — unescaped rendering of admin-managed free-text fields
- **Files:** `Ajax/js/branch.js`, `permission.js`, `role.js`, `page.js`, `user.js`
- **Description:** Same missing-`escHtml()` pattern as C8, scoped to admin-to-admin management screens, including `page.js` interpolating `icon` directly into a `class="..."` attribute.
- **✅ FIXED:** Applied `escHtml()` to every identified field across all five files — `branch_code`/`branch_name`/`company_name`/`phone` in `branch.js`; `permission_name`/`permission_code`/`description` in `permission.js`; `role_name`/`description` in `role.js`; `page_name`/`page_route`/`page_category`/`description`/`icon` (including the class-attribute injection point) in `page.js`; `role_name`/`branch_name`/`username` in `user.js`.

### M5. `Ajax/js/rent_create.js`, `booking_create.js`, `loading_note_create.js` — attribute-breakout XSS in item/customer selector modals
- **Files:** `Ajax/js/rent_create.js`, `booking_create.js`, `loading_note_create.js`
- **Description:** Item/customer names were inserted into double- or single-quoted HTML attributes (`data-name="..."`, `data-customer-name="..."`, `data-item='...'`) without escaping quote characters.
- **✅ FIXED:** Applied `escHtml()` to every item/customer name display and to every `data-*` attribute carrying user-supplied text or JSON across all three files, including the `select-rental`/`select-customer` `data-customer-name`/`data-name`/`data-phone` attributes in `loading_note_create.js` and the `data-item`/`data-customer` JSON attributes in `rent_create.js`/`booking_create.js` (which also incidentally fixes L9 — see below).

### M6. `MAX_FILE_SIZE`/`ALLOWED_EXTENSIONS` constants defined but never enforced anywhere
- **File:** `config/config.php`
- **Description:** These constants looked like a centralized upload-limit control but were never read anywhere; the one real upload path (`CompanyProfile`) enforces its own separate, correct, hardcoded limits, so the dead constants only created a false impression of centralized coverage.
- **✅ FIXED:** Removed both dead constants from `config/config.php` (confirmed via repo-wide grep they had zero other references) rather than wiring them into `CompanyProfile`'s validation, since their values didn't match the real per-file-type limits already correctly enforced there.

### M7. `views/Rent/print.php` missing `requirePagePermission()` (see also C7)
- **File:** `views/Rent/print.php`
- **✅ FIXED (folded into C7):** Added `requirePagePermission('View');` and a `company_id` ownership check on the loaded rental, matching the sibling print views.

### M8. `backup-system/setup-oauth.php` has no application-level authentication
- **File:** `backup-system/setup-oauth.php`
- **Description:** This one-time OAuth setup helper performed `session_start()` but never checked for a logged-in user, relying solely on `.htaccess` blocking the directory.
- **✅ FIXED:** Added an explicit `$_SESSION['id']` + `$_SESSION['role_id'] === 1` system-admin check at the top of the script (after loading `Database`/`User`), independent of `.htaccess`, so the script 403s for anyone who isn't a logged-in system admin even if the `.htaccess` block is ever bypassed.

### M9. Decorative "Remember me for 30 days" login checkbox is not implemented
- **File:** `views/auth/login.php`
- **Description:** The checkbox existed in the UI but was never read by any server or client code, creating a false impression of a persistent session.
- **✅ FIXED:** Removed the checkbox and its label from `views/auth/login.php` (confirmed via grep there were no other references anywhere in the codebase).

---

## LOW

*(Out of scope for this remediation pass per the request scope — Critical, High, and Medium only. Left open below except where noted as fixed incidentally.)*

### L1. Legacy `Database::escapeString()` method encourages a weaker pattern than bound parameters
**Not addressed this pass** — still present, still zero callers, still low risk. See original recommendation: remove or mark deprecated.

### L2. `includes/reminder-modal.php` — raw `PDO::query()` with a session-derived value concatenated into SQL text
**Not addressed this pass** — not currently exploitable (value is server-set at login), but still worth converting to `prepareSelect()` for consistency.

### L3. `classes/SchemaManager.php` builds DDL via string interpolation of schema-introspected identifiers
**Not addressed this pass** — this class is only reachable via the now-hardened, admin-only, dev-machine-only C1 endpoint.

### L4. `scratch/*.php` — unauthenticated, web-reachable maintenance scripts using raw root DB credentials
**Not addressed this pass** — recommend excluding `scratch/` from any deployment artifact.

### L5. `Ajax/js/customer.js` — `phone` column has no `render` function
**Not addressed this pass** — low risk, easy follow-up (add the same `escHtml()` render used for other columns in the file).

### L6. Two divergent CSP/security-header definitions that could drift out of sync
**✅ FIXED incidentally as part of H7** — `Security::setHeaders()`'s values were reconciled to exactly match `.htaccess`, and `Security::setHeaders()` is now actually wired in, so there is a single, consistent header set enforced at two layers (defense-in-depth) instead of two independently-drifting definitions.

### L7. `Ajax/js` modules with unescaped rendering but limited/no live exploitation path
**Not addressed this pass** — `sidebar-module.js` was rewritten as part of H3/H4 and is no longer in this list; `user_permission.js` and the confirmed-dead `rent.js`/`autocomplete_helper.js` were left as-is.

### L8. Report views (`report_income.js`, `report_inventory.js`, `report_schedule.js`) render customer/item names unescaped
**Not addressed this pass** — same fix as C8/M4/M5 (`escHtml()`), left as a follow-up since these are Low severity and out of the requested scope.

### L9. `Ajax/js/rent_create.js`/`booking_create.js` — inconsistent hand-rolled quote-escaping
**✅ FIXED incidentally as part of M5** — the manual `` .replace(/"/g,'&quot;') `` pattern (which left `&` unescaped) was replaced with the shared `escHtml()` helper wherever it appeared in these two files.

---

## Verified clean / correctly implemented (for completeness, not exhaustive)

- **SQL injection:** The overwhelming majority of the codebase (`classes/Booking.php`, `Branch.php` querying, `CompanyProfile.php`, `Customer.php` — including a correctly whitelisted dynamic `ORDER BY`/pagination implementation in `getDataForDataTable()` — `CustomerLedger.php`, `Expense.php`, `ExpenseCategory.php`, `Item.php`, `LoadingNote.php`, `Page.php`, `Permission.php`, `Reminder.php`, `Rental.php`, `Role.php`, `User.php`, `UserPermission.php`, and all `Ajax/php/*.php` files) uses `Database::prepareSelect()`/`prepareExecute()` with bound `?` parameters correctly, including for `LIKE` search terms.
- **File upload handling:** `classes/CompanyProfile.php` logo/favicon upload correctly uses server-side `finfo` MIME sniffing (not client-supplied `Content-Type`), an extension allowlist, size limits enforced in code, and non-user-controlled generated filenames written under `/uploads/`, which is covered by the `.htaccess` rule denying PHP execution in that directory.
- **Password storage:** `password_hash(..., PASSWORD_BCRYPT)` / `password_verify()` used consistently — no MD5/SHA1/plaintext password storage anywhere, and no legacy-hash migration was needed since bcrypt was already used everywhere.
- **Login rate limiting:** present and reasonably implemented (`Ajax/php/user.php`, 10 attempts/15 minutes per IP).
- **Session cookies:** `httponly`, `SameSite=Strict`, `secure` tied to HTTPS detection, `session_regenerate_id(true)` on successful login (mitigates session fixation).
- **CSRF:** globally enforced for essentially all Ajax endpoints via `classes/Includes.php`, using `hash_equals()` (timing-safe comparison), now with no known gaps after the H5 fix.
- **Tenant scoping done correctly:** `Customer`, `Expense` (via `expense.php`), `User`, `UserPermission`, `CompanyProfile`, `Branch`, `Item`, `Reminder` all correctly verify `company_id` ownership before returning/modifying records by ID.

---

## Verification performed after remediation

- `php -l` run against all 98 `.php` files in the project (excluding `assets/`) — **zero syntax errors**.
- `node --check` run against every edited `.js` file — **zero syntax errors**.
- Booted the app with `php -S` locally and requested `index.php`/`views/auth/login.php`:
  - Confirmed the global auth guard redirect still works (302 to `login.php?error=expired` for an anonymous session).
  - Confirmed every response carries the full security header set (`X-Frame-Options: DENY`, CSP, `Permissions-Policy`, etc.) — proves H7's wiring executes on every request without fatal errors.
  - Confirmed the DB connection failure path (no local `itemrent` database exists — a pre-existing condition documented in `ARCHITECTURE.md`, unrelated to this remediation) now returns only a generic "Database connection error" to the client while the real error is captured in the server-side PHP log — proves M2's fix works correctly.
- **Not possible to verify:** full end-to-end functional testing (login → dashboard → CRUD flows) requires a populated `itemrent` MySQL schema, which does not exist locally and has no SQL dump/migration script anywhere in the repo (a pre-existing gap noted in `ARCHITECTURE.md`, out of scope for a security remediation pass). All logic changes were reviewed by reading the exact surrounding code and cross-checking call sites (e.g. confirming `SidebarModule::getByCategory()`'s actual return shape before rewriting `sidebar-module.js` against it) rather than by executing the DB-dependent code paths.

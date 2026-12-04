GOLI GAME v9 - Admin panel upgrade

IMPORTANT
1) Before replacing your current project, copy the whole current goli-game folder as a backup.
2) Export your current goli-game database from phpMyAdmin as an SQL backup.
3) Replace the project files with this version, keeping your config/config.local.php if you already created it. This file is intentionally not included in the ZIP.
4) Open phpMyAdmin, select database `goli-game`, and import `database/goli-game-v9-migration.sql` exactly once.
5) Open http://localhost/goli-game/admin/dashboard.php and sign in using your existing admin account.
6) Open Settings and verify the card number and cardholder name before accepting any payment. These are editable defaults, not proof of account ownership.
7) Change the admin password from the new Change Admin Password page. Use a unique password that is not reused elsewhere.

New admin features in this upgrade
- Store settings: store name, tagline, support contact, address.
- Manual card-to-card payment settings: card number, cardholder, payment instructions.
- Shipping settings and a maintenance-mode setting value.
- Dashboard insights: pending reviews, low-stock products, unpaid/unreviewed orders, recent orders.
- Inventory management with low-stock highlighting.
- CSV export for orders (UTF-8 BOM for spreadsheet compatibility).
- Admin password change with current-password verification and strong-password checks.
- Order receipt link and manual payment approve/reject controls (requires the migration).
- CSRF token validation added to admin mutation forms/endpoints.

Migration notes
- The migration preserves existing products, categories, orders, reviews, and admin account.
- It adds account/security-question columns to users and payment/review columns to orders for the next customer-account and checkout implementation phase.
- It creates password recovery request and admin activity log tables for upcoming workflows.
- The migration is intended to be run once. Back up the database first.
- The maintenance_mode value is stored and editable, but storefront enforcement is not activated by this admin-only phase.
- Receipt upload and customer registration/login flows are not yet enabled by this admin-only phase; the order admin can display and review receipt paths once the storefront upload flow is implemented.

Validation performed
- All PHP files passed `php -l` syntax checks.
- A live XAMPP/MariaDB browser test has not been run in this environment. Complete the local smoke test after importing the migration.

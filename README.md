<<<<<<< HEAD
# MSWD Mahayag

Beneficiary Information and Case Management System for the Municipal Social Welfare and Development Office of Mahayag.

## Implemented foundation

- PHP 8.2+ front controller with PDO prepared statements and MySQL/MariaDB schema.
- Session authentication, password hashing, CSRF protection, session regeneration, security headers, audit logging, role seed data, and server-side authorization hooks.
- Responsive navy/royal-blue dashboard UI with database-driven counters, Chart.js visualizations, animated counters, beneficiary search, registration, and operational listings for cases, programs, and assistance.
- Normalized schema for beneficiaries, households, programs, requirements, cases, assignments, status history, follow-ups, assistance, services, documents, reports, backups, settings, and audit logs.
- Composer manifest for Dompdf, PhpSpreadsheet, and dotenv. Install dependencies before enabling PDF/XLSX export routes.

## Local setup

1. Copy `.env.example` to `.env` and set the database credentials.
2. Create/import `database/database.sql` using phpMyAdmin or the MySQL client.
3. Point Apache document root to `public/` (recommended), or copy the contents of `public/` to `public_html/` and update the private path in `index.php`.
4. Run `composer install --no-dev --optimize-autoloader` where Composer is available. On shared hosting without Composer, upload the generated `vendor/` directory.
5. Create the first administrator with `php scripts/create_admin.php` or the equivalent hosted PHP CLI task. Never commit the generated password hash or `.env`.

## Production notes

- Keep `.env`, `storage/`, `database/`, and `vendor/` outside `public_html` whenever possible. Deny directory listing and protect backup/document paths.
- Enforce HTTPS, restrict cPanel access, use a dedicated database user, and configure a daily cron entry for `scripts/backup.php` if the plan supports cron.
- Replace configurable logo placeholders only with official assets supplied by authorized municipal personnel. Sample program rows are illustrative and must be verified locally.
- This software is designed to support privacy controls; it does not claim automatic legal compliance with Republic Act No. 10173. Complete a local privacy/security review before production use.

## Z.com/cPanel deployment

Create a MySQL database and user in cPanel, assign all required privileges, import `database/database.sql`, upload private application folders to `/home/CPANEL_USERNAME/mswd-mahayag/`, and upload only `public/*` to `public_html/`. Configure PHP 8.2+ and extensions `pdo_mysql`, `mbstring`, `fileinfo`, `json`, and `openssl`; enable SSL; create `.env` outside `public_html`; set storage permissions to the minimum required by PHP; then test login, registration, exports, document access, and backup recovery. If SSH/Composer is unavailable, run Composer on a build machine and upload the complete `vendor/` folder. If cron is unavailable, use the cPanel backup scheduler or a documented manual backup process.

## Verification status

See `TESTING.md`. Automated PHP syntax checks are included in the development workflow; database and browser tests require configured MySQL credentials and an Apache/PHP runtime.
=======
# mahayag
>>>>>>> 38a1eeace19dcafea45ed2678f26097c77e4e639

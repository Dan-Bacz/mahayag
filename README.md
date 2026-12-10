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
- For the supplied cPanel layout, keep the Git checkout at `/home/mublcnhw/repositories/mahayag/` and deploy only `public/*` to `/home/mublcnhw/public_html/`. The public bootstrap discovers the private checkout at `/home/mublcnhw/repositories/mahayag` and never expects `app/` or `config/` inside `public_html`.
- `.cpanel.yml` is intentionally non-destructive: it copies only tracked public files, does not delete `public_html`, and never touches `/home/mublcnhw/repositories/mahayag/.env`, `storage/`, or the database. Uploaded documents and backups therefore survive Git deployments.
- Composer installation is attempted automatically when cPanel exposes `composer` or `/opt/cpanel/composer/bin/composer`; otherwise install dependencies once through cPanel Terminal or commit a reviewed production `vendor/` artifact outside the Git ignore policy. Existing `vendor/` files are not deleted by deployment.
- Enforce HTTPS, restrict cPanel access, use a dedicated database user, and configure a daily cron entry for `scripts/backup.php` if the plan supports cron.
- Replace configurable logo placeholders only with official assets supplied by authorized municipal personnel. Sample program rows are illustrative and must be verified locally.
- This software is designed to support privacy controls; it does not claim automatic legal compliance with Republic Act No. 10173. Complete a local privacy/security review before production use.

## Z.com/cPanel deployment

1. In cPanel, create a MySQL database and user. Use the exact cPanel-prefixed database name, username, and password in `.env`.
2. Import `database/database.sql` through phpMyAdmin. Import `database/sample_data.sql` only in a non-production environment; it contains fictional data and a deliberately unusable password placeholder.
3. In **Git Version Control**, clone `https://github.com/Dan-Bacz/mahayag.git` into `/home/mublcnhw/repositories/mahayag/`. Set the deployment path to `/home/mublcnhw/public_html/` and enable automatic deployment if desired. cPanel will execute `.cpanel.yml` on each deployment.
4. Set the domain's PHP version to 8.2 or newer and enable `pdo_mysql`, `mbstring`, `fileinfo`, `json`, and `openssl`.
5. Create `/home/mublcnhw/repositories/mahayag/.env` (not in `public_html`) with:

   ```dotenv
   APP_NAME="MSWD Mahayag"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://mswdmahayag.org
   APP_TIMEZONE=Asia/Manila
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=CPANELPREFIX_mswd_mahayag
   DB_USERNAME=CPANELPREFIX_mswd_user
   DB_PASSWORD=replace-with-a-strong-password
   SESSION_LIFETIME=30
   BACKUP_RETENTION_DAYS=30
   ```

6. Ensure `storage/documents`, `storage/backups`, and `storage/logs` exist in the private checkout and are writable by PHP with the least permissive mode supported by the hosting plan. Never create these under `public_html`.
7. If Composer is available, let `.cpanel.yml` run it. If not, run `composer install --no-dev --optimize-autoloader` in the repository once using cPanel Terminal, or provide a reviewed `vendor/` directory. Do not put `.env` in Git.
8. Create the administrator with `php scripts/create_admin.php USERNAME PASSWORD "Full Name"` using cPanel Terminal or an approved one-time CLI mechanism. Remove any temporary installation script exposure afterward.
9. Enable SSL and verify `https://mswdmahayag.org/`, login, beneficiary registration, search, dashboard queries, and logout. Future Git deployments update only public files and dependencies; production `.env`, uploads, backups, and database rows remain in place.

If cPanel Git deployment reports that `composer` is unavailable, the public-file deployment still remains safe; resolve dependency installation separately before enabling any route that uses a Composer package. If cron is unavailable, use the cPanel backup scheduler or a documented manual backup process.

## Verification status

See `TESTING.md`. Automated PHP syntax checks are included in the development workflow; database and browser tests require configured MySQL credentials and an Apache/PHP runtime.
=======
# mahayag
>>>>>>> 38a1eeace19dcafea45ed2678f26097c77e4e639

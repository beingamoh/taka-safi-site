# Taka Safi Nakuru
Digital Waste Collection Reporting and Scheduling System for London, Kiamunyi, Njoro and Langa (Nakuru County).
Stack: HTML, CSS, JavaScript, PHP 8+, MySQL (as in the project document).

## Run it with XAMPP
1. Copy this folder to `C:\xampp\htdocs\taka-safi`.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, click Import, choose `schema.sql`, click Go.
4. Open http://localhost/taka-safi/

If your MySQL has a password, set it in `config.php`.

## Accounts
- Administrator: `admin@takasafi.local` / `Admin@123` (change this after first sign-in)
- Residents: use Create account.

## Before real use
The four schedules in `schema.sql` are SAMPLE data. Replace them with the verified schedule
(Sign in as admin > Manage schedules).

## Pages
Resident: index, schedules, register, login, report, my-reports, report-view
Admin: admin/index (queue + filters), admin/report (status + note), admin/schedules

## Security built in
Prepared statements, password_hash, CSRF tokens, session regeneration on login, role checks,
residents can only open their own reports, login attempt limit, escaped output.

# Aurelia Grand Hotel

A PHP and MySQL reservation website for a fictional Makati hotel. It includes the public site, customer portal and staff console. The supplied visual reference guided the typography, colors, lotus mark, navigation, search bar and page layouts. The bundled property photographs are generated illustrations. Names, contact details, policies, reviews, rates, transactions and example stays are fictional.

## This computer

The database is already imported into the local XAMPP MariaDB instance. A dedicated local database user has SELECT, INSERT, UPDATE and DELETE on this schema. Its generated password lives only in the untracked `config/local.php`. Keep that file private. Skip the fresh installation instructions on this machine.

- **XAMPP** — Start Apache and MySQL, then open [localhost/SLD - PROJECT/](http://localhost/SLD%20-%20PROJECT/) in Chrome. Apache serves the copy at `C:\xampp\htdocs\SLD - PROJECT`. Edit that copy in VS Code for changes to appear there. Keep the root `.htaccess` in place. It routes the folder address into `public/` and blocks access to private files. No separate PHP terminal is needed.
- **Standalone PHP** — Start MySQL, open this folder in VS Code and run `.\start-local.ps1` in its PowerShell terminal. Open [the hotel on port 8769](http://127.0.0.1:8769/). Keep the terminal open. Stop with Ctrl+C. If PowerShell script execution is disabled, use the direct PHP command below.
- The two copies can share the database. Files, uploaded photographs and session cookies are separate. For password reset links on XAMPP set `APP_URL` in the Apache copy's `config/local.php` to `http://localhost/SLD%20-%20PROJECT/`. For image uploads, enable `extension=gd` in the Apache PHP configuration and restart Apache.
- To set up hotel management, follow the administrator step below. There are no default passwords.
- Use Sign In → Create Account with a different email to test guest bookings. Use separate browser profiles to keep different logins active simultaneously.

## First administrator

From the project root, replace the example address and name with the administrator's own details.

```powershell
& C:\xampp\php\php.exe bin/account.php init "manager@example.org" "Hotel Manager"
```

The CLI prints a randomly generated password once. Save it privately, sign in at the normal sign-in page and change the password in Settings. The change signs you out. The setup command refuses a second administrator. Create staff accounts in Settings, provide the initial credentials privately, then have staff change their password under My Account. Deactivating a staff account invalidates its sessions.

## Fresh installation

1. Install PHP 8.2+ with PDO MySQL, mbstring, fileinfo, session and GD. Use MySQL 8.0.16+ or compatible MariaDB with InnoDB. The tested setup used XAMPP PHP 8.5.13 and MariaDB 10.11.19 on Windows. VS Code is convenient. Apache and phpMyAdmin are needed for the browser-based database import. No Composer or Node build is required.
2. Start MySQL and Apache in XAMPP. Open [phpMyAdmin](http://localhost/phpmyadmin/). Check that `hotel_reservation_system` is unused. The SQL script targets a fresh database. Never reimport over an existing installation.
3. Select the server's Import tab, choose `database/hotel_reservation_system.sql`, set UTF-8 and SQL, and click Import. The script creates and selects the database. If your hosting account cannot create databases, create that name with utf8mb4_unicode_ci in phpMyAdmin first, then import a copy without the CREATE DATABASE line. Confirm 24 tables, 10 rooms and six sample reservations. No users or passwords are seeded.
4. In phpMyAdmin, create a local database user with a unique long password. Give it only SELECT, INSERT, UPDATE and DELETE on this database. Copy `config/local.example.php` to `config/local.php` and fill in host, port, username and password. The same environment variable names override the local file. Keep secrets, backups, SQL and sessions outside the web root.
5. Grant the web process write access to `storage/` and `public/uploads/`. Only `public/` should be served. Run the PowerShell launcher or the equivalent command below. Omit the GD option if GD is already enabled.

```powershell
New-Item -ItemType Directory -Force -Path storage | Out-Null
& C:\xampp\php\php.exe -d extension=gd -d "upload_tmp_dir=$PWD\storage" -S 127.0.0.1:8769 -t public
```

6. Visit the local address for the chosen mode above. For XAMPP folder access, Apache 2.4 must honor `.htaccess` and have mod_rewrite enabled. Verify the configuration file and SQL paths return 403. For production, use a dedicated virtual host pointing only at the absolute public directory, disable directory indexes and script execution inside uploads, and configure GD and the PHP upload directory. Run the administrator command in a terminal.
7. For an empty operational installation, review the fictional inventory, promotions and policies and omit the sample section starting at `INSERT INTO guests` before the first import. Replace the hotel details and photos before taking real bookings. Import the full file for the demo.

## Gmail registration

New guest accounts use a personal `@gmail.com` address, first and last names, a six-digit email code and a hotel password. Existing accounts retain their original sign-in. This flow uses email verification and does not request a Google password.

On localhost, open **Admin → Settings → Automatic email delivery**. Connect a dedicated Gmail address with a Google App Password and confirm the hotel admin password. The site automatically uses SMTP with STARTTLS on port 587. It tests the sender by emailing itself before saving the configuration. No PHP configuration edits or Apache restart are required for this method. The alternative PHP mail transport is used only when no Gmail sender is connected and `MAIL_ENABLED` is 1.

Protect the server's private `storage/` directory and exclude it from exports. The sender file there contains a retrievable App Password. Disconnect the sender in Settings and revoke its App Password at Google when retiring the connection. For remote password resets, set `APP_URL` to the public HTTPS root with a trailing slash. Localhost links only work on the server computer.

Verification codes expire after 10 minutes or five unsuccessful attempts. Resend becomes available after one minute, and a new code replaces the old one. The test suite captures messages locally in a disposable folder.

## Booking and payments

- Browse and search anonymously. Sign in before checkout so the reservation belongs to a single verified session. Registration returns you to sign-in, which resumes the selected dates. Each checkout covers 1–10 rooms of one category for up to 90 nights. The guest count must fit the combined capacity. Each room is charged at the nightly rate regardless of guest count. Change room type on Booking Details to compare rates. An unavailable stay still shows an estimate, and checkout requires rooms that are free for the full stay. Dates use Manila time. The booking draft is session-based. Finish one checkout at a time.
- The overlap rule is `existing.arrival < new.departure AND existing.departure > new.arrival`. Pending, confirmed and checked-in stays hold inventory. Checkout day can be the next arrival day. The transaction locks the category and available rooms, repeats availability and pricing checks, then writes the reservation, room assignments, unique room-night rows, payment state and activity. The application releases room-night rows on cancellation or checkout, preserving history. Use the application for booking changes. Direct SQL changes can bypass workflow rules.
- Pricing uses integer centavos. The highest eligible stay discount is applied once, followed by separately rounded tax and service fees. The demo settings are 12% and 5%. They are configurable examples. Prices, running totals and discounts are checked on the server. Changes to dates, quantity or category reprice unpaid bookings. Old amounts and room assignments are logged.
- New bookings require a 10% down payment on the discounted total including taxes and fees, rounded to centavos. Collect it externally at reception or by bank transfer. Guests enter a receipt reference. In Payment Details, check the receipt against hotel records before verifying the deposit, then confirm the reservation. Staff creating a manual reservation must verify the receipt immediately. Record the remaining balance separately to issue an invoice. Cancellation does not transfer money. Record actual refunds separately. A stay with a deposit can only be edited without changing its price. Older reservations without deposit events retain the original full-payment workflow.
- Staff confirm pending bookings, check guests in during their stay, and check them out after recording payment. Pending reservations hold inventory until a staff decision. Review open requests and no-shows daily. Guests submit change and cancellation requests through My Reservations. Staff apply edits and tick approval, cancel a booking, or decline a request. Confirmation pages and invoices offer HTML downloads and Print / Save PDF.
- Edit photos, prices, capacity, bed type, description and amenities at the category level. Each physical room has a number, category and inventory state. Reserved and occupied are derived from bookings. A previously booked room can be archived when all active stays are cleared. The number and category of a previously booked room are protected. Photo uploads are checked for format, bytes and dimensions and re-encoded as JPEG. The newest upload becomes the cover.
- Reports count reservations by creation date and cash by payment-event date. Net revenue is verified receipts less recorded refunds. Occupancy uses actual checked-in nights against the current sellable inventory over the inclusive date window. Inventory changes can affect historical percentages. Room base value excludes discounts, taxes and fees. Payment event totals include status changes, so use net revenue for cash reporting.

## Password recovery

Email sending is disabled locally. On a trusted machine, after verifying account ownership, generate a private, one-use reset link for an existing account.

```powershell
& C:\xampp\php\php.exe bin/account.php reset "manager@example.org"
```

Use the link within 30 minutes. Do not share it publicly. A new link supersedes the previous one. For email, configure the PHP mail transport, set APP_URL to the canonical HTTPS root with a trailing slash and MAIL_ENABLED to the string 1. Test delivery in your environment. Reset URLs contain secrets, so restrict logs and redact query strings. Customer notifications are in-app and configurable from Settings.

## Tests

Run from the project root with the XAMPP database running and port 8771 free. Python 3.10+ is used only as a standard-library test driver. The driver expects the XAMPP command paths and a local database test user that can create and drop its own randomly named test database. Defaults match local XAMPP. Override PHP_BIN, MYSQL_BIN, TEST_DB_USER and the MySQL client password environment setting for other test setups. The test imports a separate schema, starts a loopback server, uses disposable accounts, then closes the server and drops only its generated test schema.

```powershell
python tests/check.py
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

Coverage includes registration, authentication, reset reuse, session permissions, CSRF, multi-room pricing, availability, booking ownership, adjacent stays, concurrent reservations from two PHP processes, guest requests, staff changes, payment verification, refunds, invoice rendering, inventory edits, uploads, calendar pages, settings and CSV export.

For a manual walkthrough, check 390, 768, 1024 and 1440 px widths. Open the mobile menu and room filters, select a stay, change dates and guests, inspect the price, then complete checkout. Verify the reference appears in My Reservations. Use the administrator account to review the same record, verify an offline test payment, view the invoice, and compare the calendar and report. Use a disposable installation for any simulated payments.

## Project map and deployment limits

- `public/index.php` handles sessions, request checks, the route allowlist and role enforcement. Routes use `?p=rooms`, `?p=customer/dashboard` and `?p=admin/dashboard` without rewrite rules.
- `app/` contains validation, authentication, availability, checkout, room management, payment transitions and reporting. `views/` contains PHP templates for public, authentication, customer and management pages.
- `public/assets/` bundles Inter, Playfair Display, Lucide and their licenses, the custom lotus, styles, scripts and generated photos. Hearts save room preferences in this browser.
- `config/`, `bin/`, `database/`, `storage/` and `tests/` are private.

The PHP development server is for local use. Before a public launch, configure HTTPS and production hosting, verify email delivery, replace sample records and policies, schedule backups, limit access to logs and local configuration, and review security, privacy, taxes and invoicing with the hotel. Live payment settlement and production mail delivery have not been tested.

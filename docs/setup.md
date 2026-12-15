# Local setup

Use the [project README](../README.md) for the overview and clone link. This guide covers a fresh development database and the account setup that follows.

## PHP and environment

1. From the repository root, run `php -v` and check that it is the PHP you intend to use. On Windows with XAMPP, put its `php` directory on `PATH` before running Composer and Artisan, or invoke XAMPP's `php.exe` explicitly. Use PHP 8.2 for the local setup, Composer, and `pdo_mysql` or `pdo_sqlite` for the chosen database. Enable GD for trainer photo uploads and image tests.
2. Install from the lockfile with `composer install`. Copy `.env.example` to `.env` (`Copy-Item .env.example .env` in PowerShell, `cp .env.example .env` on macOS/Linux), then run `php artisan key:generate`.
3. Set `APP_URL` to the origin you actually open. For the Artisan server below, use `APP_URL=http://127.0.0.1:8000`. Use that origin consistently when opening signed links. Leave `MAIL_MAILER=log` locally to inspect generated messages in `storage/logs/laravel.log` without delivering them. Switch to a working SMTP transport only if you want actual delivery. Don't commit `.env`.

## Choose one database

### XAMPP MySQL/MariaDB

Start MySQL in the XAMPP control panel and create an empty `learning_academy` database in phpMyAdmin. Apache is needed for phpMyAdmin, not for `php artisan serve`. Set these in `.env`, replacing the host, port or credentials if your local service differs:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=learning_academy
DB_USERNAME=root
DB_PASSWORD=
```

### SQLite

Create an empty `database/database.sqlite` using `New-Item -ItemType File database/database.sqlite` in PowerShell or `touch database/database.sqlite` on macOS/Linux. Use its full path in `.env`:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
```

For Windows, replace the example with a path such as `C:/projects/Learning_Academy/database/database.sqlite`. Laravel's SQLite configuration enables foreign keys by default.

### Migrate, seed and serve

```sh
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

MariaDB (and its XAMPP build) is what the application is developed and tested against. MySQL 8 with `explicit_defaults_for_timestamp=ON` refuses four of the migrations before it even starts - `enrollment_removals.removed_at`, `course_waiting_list.joined_at`, `payment_refunds.refunded_at` and `certificates.issued_at` are NOT NULL timestamps with no default, which only MariaDB accepts. On MySQL 8 those four columns need a default or a different type first.

For a fresh setup, do not import `learning_academy.sql` on top of migrations. That dump predates the account changes. If switching databases after caching config, run `php artisan config:clear` before migrating. If serving through Apache instead of Artisan, point the site at `public/`, not the repository root.

## Look at the emails

Every message the application sends is drawn from one shared layout, [`resources/views/emails/layout.blade.php`](../resources/views/emails/layout.blade.php). To see all of them without sending anything:

```sh
php artisan mail:preview
```

It draws every message in English and Arabic into `storage/app/mail-preview/`, writes an `index.html` linking them all, and prints the path to open in a browser. Nothing is sent and no mail server is involved. The names and courses are made up; the logo and the contact details in the footer come from the site settings when the database is reachable. Pass `--locale=ar` to draw one language, or `--path=` to write somewhere else.

## Local demo accounts

| Area | Email | Password source |
| --- | --- | --- |
| `/dashboard/login` | `admin@learningacademy.test` | [`AdminSeeder::PASSWORD`](../database/seeders/AdminSeeder.php) |
| `/student/login` | `student@learningacademy.test` | [`DemoStudentSeeder::PASSWORD`](../database/seeders/DemoStudentSeeder.php) |
| `/trainer/login` | None seeded for sign-in | Activate a trainer below. |

These are disposable local accounts. `AdminSeeder` leaves an existing admin password alone. `DemoStudentSeeder` resets the demo student's password and marks the address verified each time it runs; its sample course rows are inserted if missing. Don't use demo accounts or seed passwords on a public deployment.

## Activate a trainer

1. Confirm the trainer's email independently and find the trainer's existing record ID in the admin trainers list.
2. Run `php artisan academy:trainer-email TRAINER_ID trainer@example.com`, substituting the ID and confirmed address. [`LinkTrainerEmail`](../app/Console/Commands/LinkTrainerEmail.php) links it without sending mail or assigning a password. The same address can be linked again to the same record; the command refuses replacements and addresses already used on another trainer.
3. The trainer requests a password link from `/trainer/forgot-password`. `TrainerResetPassword` delivers the link through Laravel notifications. The `trainers` broker's token lasts 30 minutes and is deleted after a successful reset. The trainer then signs in through `/trainer/login`.

The trainer photo form also needs `public/uploads/trainers` writable by the PHP process. Use [Testing](testing.md) for the isolated SQLite test database and upload cleanup warning.

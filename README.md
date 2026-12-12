# Learning Academy

Learning Academy is a bilingual training-academy site. Visitors find courses and request enrolment. Students track their requests and review courses they were approved for. Trainers manage requests for their own courses. Admins maintain the catalogue, manage enrolments and moderate reviews.

[Demo video](https://www.linkedin.com/posts/nourasaad19_laravel-mysql-backendwebdevelopment-activity-6965937416071254017-aJ4J) · [Developer docs](docs/README.md) · [Route reference](docs/routes.md)

[Demo accounts](#demo-accounts) · [Local setup](#local-setup) · [Load or reset data](#load-or-reset-demo-data) · [What each area does](#what-each-area-does) · [Tests and maintenance](#tests-and-maintenance)

## Demo accounts

Run the [local setup](#local-setup) with `APP_ENV=local` and `php artisan migrate --seed` first. These are fictional seed credentials, not credentials for a deployed site.

| Role | Email | Password | Sign in at | Default page after sign-in |
| --- | --- | --- | --- | --- |
| Admin | `admin@learningacademy.test` | `password` | [`/dashboard/login`](http://127.0.0.1:8000/dashboard/login) | `/dashboard` |
| Student | `student@learningacademy.test` | `password` | [`/student/login`](http://127.0.0.1:8000/student/login) | `/student/enrollments` |
| Trainer | `trainer@learningacademy.test` | `LocalTrainerDemo-2026` | [`/trainer/login`](http://127.0.0.1:8000/trainer/login) | `/trainer` |

The student address is already verified and has one pending, one approved and one rejected request. The trainer owns **Trainer Demo Workshop**, with one pending request and one approved student. The five regular seeded trainers and the sample students have no login password. The trainer's two sample students, `trainer-demo-pending@learningacademy.test` and `trainer-demo-approve@learningacademy.test`, are also records without passwords.

If you already have a local database, run `php artisan migrate`, then `php artisan db:seed --class=DemoTrainerSeeder` to add the trainer fixture without wiping your data. `APP_ENV` must be `local`. Reseeding does not restore the trainer's original password or reset a decision you already made. The reserved trainer identity cannot sign in outside `local`, even if its record exists in the database. See [the trainer demo guide](docs/trainer-demo.md).

## Local setup

### 1. Check PHP and install dependencies

Use PHP 8.2 and Composer 2. From a terminal with Git installed:

```sh
git clone https://github.com/Noura-Saad19/Learning_Academy.git
cd Learning_Academy
php -v
php -m
composer --version
composer install
composer check-platform-reqs
```

The Laravel stack needs PHP's standard extensions, including Ctype, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PDO, Session and Tokenizer. Keep cURL enabled: the locked PHP dependencies include a cURL requirement. The locked test dependencies also need DOM, XML and XMLWriter. Enable **GD** for image handling and the image tests, **`pdo_mysql`** for MySQL/MariaDB, and **`pdo_sqlite`** for SQLite and the test suite. ZIP is useful for Composer downloads. Use `composer check-platform-reqs` to catch any missing extension in the PHP CLI Composer is actually using.

On Windows with XAMPP, add the XAMPP PHP directory, typically `C:\xampp\php`, to `PATH`, reopen your terminal and use `where.exe php` to confirm it. Edit the `php.ini` reported by `php --ini` if you need to enable an extension. Restart Apache after editing its PHP configuration if you are using Apache.

### 2. Create `.env` and an app key

PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

macOS/Linux or Git Bash:

```sh
cp .env.example .env
php artisan key:generate
```

Keep `APP_ENV=local`, set `APP_URL=http://127.0.0.1:8000`, and leave `MAIL_MAILER=log` for demo work. Use the same host and port in the browser so signed links work. Don't check `.env` into Git or regenerate the key for an existing installation just to add demo data.

### 3. Choose a database

**MySQL/MariaDB with XAMPP:** Start MySQL from the XAMPP control panel. Start Apache if you want to use [phpMyAdmin](http://localhost/phpmyadmin) to create an empty database named `learning_academy`. Or run `CREATE DATABASE learning_academy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` in your MySQL client. Apache is not needed if you serve the app with Artisan. Set these in `.env`, adjusting the port and credentials to match your installation:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=learning_academy
DB_USERNAME=root
DB_PASSWORD=
```

**SQLite:** No database server is required. Create a local file with `New-Item -ItemType File database/database.sqlite` in PowerShell or `touch database/database.sqlite` in macOS/Linux or Git Bash. Set these in `.env`:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/Learning_Academy/database/database.sqlite
```

On Windows use your real absolute path, for example `C:/projects/Learning_Academy/database/database.sqlite`. If you previously cached your environment settings, clear them before running the next step. The root `learning_academy.sql` is an older snapshot; don't import it as part of a fresh setup. Current schema and sample data come from migrations and seeders.

### 4. Link storage, migrate, seed and start the site

```sh
php artisan config:clear
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

`storage:link` creates `public/storage` for Laravel's public disk. If it already exists and points to `storage/app/public`, leave it in place. Course and trainer photos use `public/uploads` directly and do not depend on the symlink. Keep `storage`, `bootstrap/cache` and the upload directories writable. Preserve the case of `public/uploads/Courses` on Linux. Use the [demo logins](#demo-accounts) or open the [public homepage](http://127.0.0.1:8000).

The styles and scripts the pages use are already checked in. Node is only needed if you work on the Laravel Mix sources (`npm install`, then `npm run dev`); editing a served file under `public/` doesn't require a rebuild.

### 5. Try an email flow locally

With `MAIL_MAILER=log`, open `storage/logs/laravel.log` after a registration or a password-reset request. The generated link is in the log. Use a throwaway address when experimenting with account changes. Use a sandbox SMTP provider only if you need actual mail transport; set `MAIL_MAILER=smtp` and its `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_ENCRYPTION` settings as required. The fictional demo trainer address doesn't receive password-reset mail, even locally.

## Load or reset demo data

| Goal | Command |
| --- | --- |
| Install pending migrations without loading demo data | `php artisan migrate` |
| Install schema and seed a new local copy | `php artisan migrate --seed` |
| Add the normal demo fixtures to a migrated local database | `php artisan db:seed` |
| Add only the local trainer fixture | `php artisan db:seed --class=DemoTrainerSeeder` |
| Start over on a disposable demo database | `php artisan migrate:fresh --seed` |

**`migrate:fresh --seed` drops all tables in the configured database.** Check the `.env` database name or path before running it. Do not use it on a database with data you need to keep. It does not reset uploaded files. A regular reseed isn't a reset either: `AdminSeeder` and `DemoTrainerSeeder` preserve an existing password, while `DemoStudentSeeder` resets its specific fixture to the published password and marks it verified. Existing decisions are not cleared by reseeding.

`DatabaseSeeder` runs the following classes in order. Seed rows are illustrative, not real student or trainer data.

| Seeder | What it creates on a fresh local database |
| --- | --- |
| `AdminSeeder` | The demo admin account |
| `SettingSeeder` | Site logo, favicon, contact information, map and social links |
| `CategorySeeder` | Programming, Medical and English |
| `TrainerSeeder` | Five catalogue trainers with photos and no sign-in credentials |
| `CourseSeeder` | Six English-language courses per category, with sample descriptions and prices |
| `StudentSeeder` | Forty sample student records with no passwords |
| `CourseStudentSeeder` | Twenty pending requests using distinct student/course pairs |
| `DemoStudentSeeder` | The verified demo student and three requests with distinct statuses |
| `DemoTrainerSeeder` | A separate local-only trainer, one course, and two student records with one pending and one approved enrolment |
| `TestmonialSeeder` | Three homepage testimonials |
| `SiteContentSeeder` | Homepage banner copy |

A fresh local seed has **19 courses, 6 trainer records, 43 student records and 25 enrolment rows** (22 pending, 2 approved, 1 rejected). It does not seed course reviews or removal history. To try a review, sign in as the demo student, write one for the approved course, then publish it as the admin.

### Try the trainer dashboard with many requests

The standard trainer demo has one course and one pending request. For a pagination demo, use a **fresh, disposable local SQLite database** seeded as above. There is no built-in load-data command on this checkout. This optional Tinker recipe uses the existing models and writes only synthetic data to your demo database.

Save the block as `storage/app/trainer-load-demo.php` in your local checkout, then run `php artisan tinker --execute="require storage_path('app/trainer-load-demo.php');"` from the repo root. Leave the targets at `41` courses and `200` pending requests for the smaller demo, or change them to `401` and `1863` before running it on a fresh demo database.

```php
<?php

(function () {
    $coursesTarget = 41;
    $pendingTarget = 200;

    if (! app()->environment('local') || config('database.default') !== 'sqlite') {
        throw new \RuntimeException('Use a disposable local SQLite demo database.');
    }

    $trainer = \App\Models\Trainer::where('email', \App\Support\LocalTrainerDemo::EMAIL)->firstOrFail();
    $workshop = $trainer->courses()->where('name', 'Trainer Demo Workshop')->firstOrFail();
    $pending = \Illuminate\Support\Facades\DB::table('course_student')
        ->where('course_id', $workshop->id)->where('status', 'pending')->count();
    if ($trainer->courses()->count() !== 1 || $pending !== 1) {
        throw new \RuntimeException('Start with a fresh demo trainer fixture.');
    }

    \Illuminate\Support\Facades\DB::transaction(function () use ($trainer, $workshop, $coursesTarget, $pendingTarget) {
        $courseIds = [$workshop->id];
        for ($i = 2; $i <= $coursesTarget; $i++) {
            $course = $workshop->replicate();
            $course->name = 'Trainer Load Course '.$i;
            $course->save();
            $courseIds[] = $course->id;
        }

        for ($i = 1; $i < $pendingTarget; $i++) {
            $student = \App\Models\Student::create([
                'name' => 'Load Demo Student '.$i,
                'email' => 'trainer-load-'.$i.'@learningacademy.test',
            ]);
            $student->courses()->attach($courseIds[$i % count($courseIds)], [
                'status' => 'pending',
                'created_at' => now()->subMinutes($i),
                'updated_at' => now()->subMinutes($i),
            ]);
        }
    });
})();
```

When the command finishes, sign in as the demo trainer. The targets are for that trainer, not the whole database. The counts match the two dashboard demos; the generated course names and students are examples. The existing approved student remains in the workshop roster. This inserts rows directly and does not send email. To try the other size, switch to another freshly seeded SQLite file or reset your disposable database as described above.

## What each area does

| Area | Start here | What you can do |
| --- | --- | --- |
| Public catalogue | `/`, `/category/{id}`, `/category/{id}/course/{c_id}` | Browse active courses by category; filter by course name, trainer or teaching language; read the description, price and published ratings; request enrolment. The homepage also shows academy information and testimonials. |
| Contact and newsletter | `/contact` and the site footer | Send a contact message or subscribe. Messages are stored in `messages`; there is no inbox screen. A normalized subscription email is stored once. |
| Student account | `/student/register`, `/student/login`, `/student/enrollments`, `/student/profile` | Verify your address, track and filter your own requests, cancel pending requests, and write or edit a review for an approved course. Edit your name, email or speciality and change your password. A changed email must be verified again. Start password recovery at `/student/password/forgot`. |
| Trainer workspace | `/trainer/login`, `/trainer`, `/trainer/courses/{course}`, `/trainer/profile` | See assigned courses, view approved rosters, decide pending requests on your own courses, and edit your own profile or password. You can't view another trainer's roster, reverse a decision or moderate reviews. |
| Admin dashboard | `/dashboard/login`, `/dashboard`, `/dashboard/cats`, `/dashboard/trainers`, `/dashboard/courses`, `/dashboard/students` | Manage catalogue records and students, use search and filters on the lists, view dashboard counts, archive courses or students, and manage your own profile at `/dashboard/profile`. |
| Admin queues | `/dashboard/requests`, `/dashboard/reviews` | Answer enrolment requests and reverse answers when needed. Publish or reject student reviews. Search, narrow and page through the queues. |

The Arabic/English switch changes the interface and layout direction. A course's **teaching language** is separate metadata: choosing Arabic on a course does not translate its title or description. Catalogue text is stored as entered. Blade renders the pages; form and list scripts add in-place updates where implemented. Admin, trainer and student access use separate session guards. The four admin management lists and both admin queues show 15 rows per page. The public category list is not paginated.

### Enrolment, reviews and history

- A public request creates or finds the student by email and writes one `pending` row per course/student. A duplicate pair does not create a second request. Form validation, rate limits and session checks are active. A request can be submitted before the student registers; the verified student can then see requests linked to that address.
- An admin or the assigned trainer can answer a pending request. The database states are `pending`, `approve` and `reject`. An admin can reverse a decision; a trainer cannot. A changed decision emails the student. A saved request or decision stands even if mail fails. A new public request attempts a receipt to the student and sends individual notices to admins.
- An approved student can rate a course 1 to 5 and write a review. A new or edited review is pending; only published reviews appear on the public site and count toward ratings. Homepage testimonials are separate seed content.
- Archiving a course removes it from the public catalogue and stops new enrolments without deleting its history. Archiving a student keeps their existing requests and blocks new public enrolment from that record. Admins can unarchive either. A student can withdraw their own pending request; an admin can remove an enrolment and leave a history entry with the previous state and who removed it.
- Hard deletes have dependency checks: a category or trainer with courses, or a course or student with enrolment rows, cannot be deleted through the admin UI. A successful hard delete of a course or student also removes its reviews. Removal logs preserve snapshots even after a related record is deleted.

### Activate a regular trainer

Catalogue trainers aren't given a shared password. Confirm the trainer's email independently and find their ID in the admin trainers list. Run `php artisan academy:trainer-email TRAINER_ID trainer@example.com` with their actual details. The command won't replace an existing linked address and doesn't send email. The trainer requests their own password link at `/trainer/forgot-password`, then signs in at `/trainer/login`. This is separate from the local demo account.

## Tests and maintenance

```sh
php -d memory_limit=512M vendor/bin/phpunit
```

The feature suite uses an in-memory SQLite database, array mail and local test fixtures. Keep `pdo_sqlite` and GD enabled and generate an `APP_KEY` as above. It exercises public forms, sign-in and recovery, role scoping, list filters, profiles, moderation, enrolment, archive/removal, locale behavior, seeders and upload actions. See [testing](docs/testing.md) for setup and fixture notes.

| Command | Purpose |
| --- | --- |
| `php artisan route:list` | List routes for the running checkout. |
| `php artisan academy:duplicates` | Preview cleanup of old duplicate seed rows without persisting changes. |
| `php artisan academy:duplicates --remove` | Run duplicate cleanup after confirmation. Back up and review the preview first. |
| `php artisan auth:clear-resets trainers` | Clear expired tokens from the trainer reset broker. |

## Stack and deployment notes

Laravel 8.83.23 and Blade, PHP 8.2, MySQL/MariaDB or SQLite, Bootstrap 4 on the front site and Bootstrap 5 in the admin area. The application uses Laravel session guards, synchronous mail, and GD for trainer photo processing. The catalogue and dashboards are server-rendered. Sanctum's `/api/user` route is present, but there is no course or enrolment API.

Laravel 8 is no longer supported. Upgrade it and review its dependencies before exposing the site to the public or using real student data. Do not load these demo accounts or use `APP_ENV=local` on a public deployment. Serve only `public/`, use HTTPS and `APP_DEBUG=false`, set `APP_URL` to the real origin, configure secure session cookies and mail, and deploy with `php artisan migrate` rather than a demo seed. Uploaded photos are on the application's disk under `public/uploads`; include them in backups. A multi-server deployment needs shared session and rate-limit storage and a plan for sharing uploads.

## Developer docs

Start with the [docs index](docs/README.md). The detailed references cover [architecture](docs/architecture.md), [database schema and relationships](docs/data-model.md), [route methods and guards](docs/routes.md), [roles and permissions](docs/roles-and-permissions.md), [enrolment and mail](docs/flows/enrolment.md), [reviews](docs/flows/reviews.md), and [archiving and enrolment removal](docs/flows/deletion.md).

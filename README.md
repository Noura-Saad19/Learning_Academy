# Learning Academy

A training-academy site built with Laravel 8 and Blade. Visitors browse the catalogue and ask for a place on a course without creating an account. The request waits in a queue that the course's trainer or an admin answers. An approved student gets an account area with their requests, their profile and a review form for the course they took. Admins keep the catalogue, the queues and the site content.

Three sign-in areas share one database and one codebase: a public site, a student account area, a trainer workspace and an admin dashboard. The interface switches between Arabic and English, right to left and left to right.

[Demo video](https://www.linkedin.com/posts/nourasaad19_laravel-mysql-backendwebdevelopment-activity-6965937416071254017-aJ4J) · [Developer docs](docs/README.md) · [Route reference](docs/routes.md)

## Run it with Docker

```sh
git clone https://github.com/Noura-Saad19/Learning_Academy.git
cd Learning_Academy
docker compose up --build
```

Then open <http://localhost:8000> and sign in with one of the [demo accounts](#demo-accounts). The first start takes a minute or two while the image builds.

What happens on that first start, in order:

1. The `app` container waits for the `db` container to accept connections.
2. `APP_KEY` is generated into `.env` if it is empty, so sessions and signed links have a key. Later starts keep the same one.
3. `php artisan migrate --force` builds the schema.
4. `docker/seed-if-empty.php` runs the seeders once, while the `admins` table is empty. A restart finds the data already there and does nothing, so restarting never duplicates rows.
5. Apache serves `public/` on port 80, mapped to 8000 on the host.

| Container | What it is |
| --- | --- |
| `app` | PHP 8.2 with Apache and mod_php, `pdo_mysql`, `mbstring` and `gd`, the three extensions the application needs beyond the base image. |
| `db` | MySQL 8.0, with the `learning_academy` database and user created on first boot. Data lives in the `db-data` volume. |

Useful while it runs:

```sh
docker compose logs -f app            # the entrypoint and Apache output
docker compose exec app php artisan route:list
docker compose exec -u www-data app php artisan db:seed --class=DemoTrainerSeeder
docker compose down                   # stop, keep the database
docker compose down -v                # stop and throw the database away
```

The image installs production dependencies (`composer install --no-dev`), so the test suite runs on the host or in CI rather than inside the container. Uploaded photos are written inside the container; they survive a restart and a `down`, and go with the container when it is removed.

## Demo accounts

These are seeded fixtures with published passwords. They exist for a local copy and are not credentials for a deployed site.

| Role | Email | Password | Sign in at | Lands on |
| --- | --- | --- | --- | --- |
| Admin | `admin@learningacademy.test` | `password` | `/dashboard/login` | `/dashboard` |
| Student | `student@learningacademy.test` | `password` | `/student/login` | `/student/enrollments` |
| Trainer | `trainer@learningacademy.test` | `LocalTrainerDemo-2026` | `/trainer/login` | `/trainer` |

The student address is verified and has one pending, one approved and one rejected request. The trainer owns a course called **Trainer Demo Workshop** with one waiting request and one approved student. That trainer record only exists, and only signs in, while `APP_ENV=local`: `App\Support\LocalTrainerDemo` guards it, so the fixture cannot become a real account by being deployed.

The five catalogue trainers and the forty sample students have no password. They are records to browse, not logins. To let a real trainer in, see [Activate a trainer](#activate-a-trainer).

## Run it without Docker

This is the setup I use: XAMPP on Windows, PHP from `C:\xampp\php`, MySQL from the XAMPP control panel.

### 1. PHP, Composer, extensions

PHP 8.2 and Composer 2. Put the XAMPP PHP directory on `PATH`, reopen the terminal, and check which PHP you are about to use:

```sh
where.exe php
php -v
php -m
composer --version
```

The stack needs the standard extensions Laravel asks for: Ctype, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PDO, Session and Tokenizer, plus cURL, DOM, XML and XMLWriter for the locked dependencies. Beyond those: **GD** for course and trainer photos and the image tests, **`pdo_mysql`** for MySQL, and **`pdo_sqlite`** for the test suite. `composer check-platform-reqs` reports anything missing from the PHP that Composer is actually running on.

### 2. Dependencies, `.env`, application key

```sh
composer install
cp .env.example .env          # Copy-Item .env.example .env in PowerShell
php artisan key:generate
```

Keep `APP_ENV=local`, set `APP_URL=http://127.0.0.1:8000`, and leave `MAIL_MAILER=log` for demo work. Use the same origin in the browser that you put in `APP_URL`, or signed links will not match.

### 3. A database

With XAMPP: start MySQL, create an empty database called `learning_academy` in phpMyAdmin or with `CREATE DATABASE learning_academy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`, and leave these in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=learning_academy
DB_USERNAME=root
DB_PASSWORD=
```

SQLite works too, and needs no server:

```sh
touch database/database.sqlite
```

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/Learning_Academy/database/database.sqlite
```

### 4. Migrate, seed, serve

```sh
php artisan config:clear
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

`migrate --seed` builds the schema and loads the demo fixtures in one go. The root `learning_academy.sql` is a 2022 snapshot and is not part of a fresh setup: the current schema and data come from the migrations and seeders. If you are serving through Apache instead of `php artisan serve`, point the site at `public/`, not the repository root, and keep `storage`, `bootstrap/cache` and `public/uploads` writable by the PHP process.

The styles and scripts the pages use are checked in. Node is only needed if you change the Laravel Mix sources (`npm install`, then `npm run dev`).

### 5. Read the mail

With `MAIL_MAILER=log`, a registration or password-reset link is written to `storage/logs/laravel.log` instead of being delivered. Open the file, copy the link. Point `MAIL_MAILER=smtp` and the `MAIL_*` settings at a sandbox provider if you want real transport.

### Load or reset demo data

| Goal | Command |
| --- | --- |
| Add pending migrations, no demo data | `php artisan migrate` |
| Fresh local copy with fixtures | `php artisan migrate --seed` |
| Fixtures only, on a migrated database | `php artisan db:seed` |
| Only the local trainer fixture | `php artisan db:seed --class=DemoTrainerSeeder` |
| Start over on a disposable database | `php artisan migrate:fresh --seed` |

There is also an optional script that fills the trainer workspace with a few hundred courses and a couple of thousand requests, for looking at the queue with a real workload behind it: [the heavy trainer demo](docs/trainer-heavy-demo.md).

`migrate:fresh --seed` drops every table in the configured database. Check the database name before you run it. Reseeding is not a reset either: `AdminSeeder` and `DemoTrainerSeeder` keep an existing password, while `DemoStudentSeeder` restores its own fixture to the published password and marks it verified.

`DatabaseSeeder` runs these classes in order:

| Seeder | What it adds to a fresh database |
| --- | --- |
| `AdminSeeder` | The demo admin account |
| `SettingSeeder` | Logo, favicon, contact details, map and social links |
| `CategorySeeder` | Programming, Medical, English |
| `TrainerSeeder` | Five catalogue trainers with photos, no sign-in |
| `CourseSeeder` | Six English-language courses per category |
| `StudentSeeder` | Forty student records with no password |
| `CourseStudentSeeder` | Twenty pending requests over distinct student/course pairs |
| `DemoStudentSeeder` | The verified demo student and three requests, one per status |
| `DemoTrainerSeeder` | The local-only trainer, its course and two students |
| `TestmonialSeeder` | Three homepage testimonials |
| `SiteContentSeeder` | Homepage banner copy |

A fresh seed holds 19 courses, 6 trainer records, 43 student records and 25 enrolment rows (22 pending, 2 approved, 1 rejected). Reviews and removal history start empty, because they are things a person does, not fixtures.

### Activate a trainer

Catalogue trainers never get a shared password. Confirm the trainer's address yourself, find their ID in the admin trainers list, then:

```sh
php artisan academy:trainer-email TRAINER_ID trainer@example.com
```

The command links the address without sending mail or setting a password, and refuses to replace an address that is already linked. The trainer then asks for a reset link at `/trainer/forgot-password`, which expires in 30 minutes, and signs in at `/trainer/login`.

## How it works

### A request, from a visitor to a review

1. A visitor opens a course page. The enrolment form carries an encrypted timestamp of the moment the page was rendered. A submission that arrives in under three seconds, or after twenty-four hours, is refused, and so is a submission with no token at all, which is what a script that never rendered the page sends.
2. Submitting finds or creates the student by email and writes one `pending` row for that student and course. A second request for the same course does not create a second row: a unique index enforces it, and the visitor is told the request is already there.
3. The request is saved before any mail is attempted: a receipt to the student and a notice to each admin. A failed delivery does not lose the request or the decision behind it.
4. The course's trainer, or an admin, answers from their queue. Both go through `App\Services\DecideEnrollment`, which locks the course and the request row inside a transaction, changes the status, and sends the decision mail after the commit. Answering the same request twice does not send a second mail. A trainer cannot reverse a decision they already made; an admin can.
5. An approved student rates the course 1 to 5 and writes a review. A new or edited review is `pending` until an admin publishes or rejects it, so a rewrite always goes back through moderation. Only published reviews appear on the public site and count toward the rating.
6. Archiving a course takes it out of the catalogue and stops new requests without touching its history. Archiving a student blocks new public requests from that record and keeps the existing ones. Both can be undone. Removing an enrolment leaves a log entry with the previous state and who removed it.

### What each area does

| Area | Start here | What it does |
| --- | --- | --- |
| Public catalogue | `/`, `/category/{id}`, `/category/{id}/course/{c_id}` | Browse active courses, filter by name, trainer and teaching language, read the description, price and published rating, request a place. |
| Contact and newsletter | `/contact`, footer | Store a message or a normalised subscription address. |
| Student account | `/student/register`, `/student/login`, `/student/enrollments`, `/student/profile` | Verify an address, track and filter your own requests, cancel a pending one, review an approved course, edit your details and password. |
| Trainer workspace | `/trainer/login`, `/trainer`, `/trainer/courses/{course}`, `/trainer/profile` | See your own courses, read the approved roster, answer requests on your own courses, edit your profile and photo. |
| Admin dashboard | `/dashboard/login`, `/dashboard/...` | Catalogue, students, trainers, categories, both queues, profiles, and archive or remove with history. |

## Decisions and why

The code comments say most of this where the decision lives. Collected here because the reasons are the interesting part.

| Decision | Why |
| --- | --- |
| One session guard per role (`admin`, `trainer`, `student`), and no permissions table | Each area signs in against its own model and its own table. A role row would have to be kept in step with three separate `Auth` providers for no gain, and a stolen student cookie cannot open the dashboard. |
| Policies under `app/Policies` answer "may this person do this to this record", controllers scope queries to the signed-in person | Authorisation lives in one place per record type instead of an `if` in each action, and a trainer's course list is filtered by their own `trainer_id` rather than checked after the fact. |
| One form request per form | The rules, the messages and the field names sit together, so a field added to a form has one obvious place to be validated. Two forms keep validation in the controller and say why in a comment, because their checks have to run before their fields are read. |
| `DecideEnrollment` is the only path for an approve or a reject | Admin and trainer share one transaction with `lockForUpdate` on the course and the request, so a decision cannot race an admin reassigning the course. Mail goes out after the commit, so a send failure cannot undo a decision that was saved. |
| A unique index on `(student_id, course_id)`, plus a migration that merged the duplicates already there | A second request for the same course used to count twice on the dashboard and list twice on the student's page. The migration keeps the strongest row for each pair (approved, then pending, then rejected) and the oldest date. |
| Photo names carry a random suffix (`YmdHis` plus twelve characters) | The name used to be `time().ext`, so two uploads in the same second wrote the same file and the earlier record ended up pointing at the later photo. |
| A trainer's own photo is decoded and re-encoded through GD | The upload is the one place a signed-in person can put bytes on the server, and re-encoding drops anything that is not image data. |
| The enrolment form's timestamp is encrypted, not signed | A plain hash could be read and replayed with a different time. Encrypted, a token from a real visit cannot be turned into another time, and one cannot be forged without the application key. |
| Rate limits per IP on the three public forms, and per address on password-reset requests | Those forms are the ones an anonymous script can post to. The reset limit is counted twice so one visitor cannot flood somebody else's inbox. |
| Editing a published review sends it back to pending | What the admin published was the words they read. Different words have not been read by anyone. |
| The breach-password check runs on student passwords only | Students choose their own password on a public form. Admin and trainer passwords are set by an operator through a reset link, so the extra network call buys nothing there. |
| Archive before delete, and hard delete only when nothing depends on the record | The catalogue and the queues need history: a removed course must not take its enrolments and reviews with it. Removal logs keep a snapshot even after the record is gone. |
| Course and trainer photos live in `public/uploads`, not `storage/app/public` | They predate the storage symlink and the seeded rows already store those file names. Moving them would mean rewriting every image path for no functional gain. |
| Fifteen rows per page, one constant for every admin list | The four management lists and both queues share `ListPage::SIZE`, so they cannot drift into different page sizes. The trainer dashboard uses its own smaller numbers because its three panels sit on one screen. |
| The interface language and a course's teaching language are separate | The switch translates the interface and flips the layout direction. A course taught in Arabic keeps whatever title and description it was entered with; it is catalogue content, not a translation target. |
| Bootstrap 4 on the public site, Bootstrap 5 in the dashboard | That is what the two halves were built with in 2022. Unifying them would have meant restyling every page for no change a user would notice. |
| The test suite runs on in-memory SQLite with array mail and sessions | The suite has to run on a laptop and in CI without a database server or a mail server. The cost is that MySQL-specific behaviour is not asserted, which is written down under [what is missing](#what-is-missing-and-why). |
| Laravel 8, pinned by the lock file | The application was written against it. The framework is end of life and the upgrade is its own project, not a step in this one. |

## Tests and CI

```sh
php -d memory_limit=512M vendor/bin/phpunit
```

506 tests, 2651 assertions. They run on in-memory SQLite with array mail and session drivers and a synchronous queue, so no MySQL and no mail server are needed. Clear cached config first if you have changed `.env`.

| Directory | What it covers |
| --- | --- |
| `tests/Feature/Front` | Public pages, course search, contact and newsletter, enrolment, form tokens, request limits, public ratings |
| `tests/Feature/Student` | Sign-in, verification, password reset, enrolments, review eligibility |
| `tests/Feature/Trainer` | Sign-in, reset, course scope, decisions, profile and photo |
| `tests/Feature/Admin` | Dashboard and guard, profiles, lists, CRUD, both queues, state-changing methods, upload paths, review moderation, archiving and removal history |
| `tests/Feature` | Cross-area decision mail, course language, branding, seeder idempotency, duplicate cleanup |

`.github/workflows/tests.yml` runs on every push and pull request, as one job on PHP 8.2 with a MySQL 8.0 service. It installs from the lock file, generates an application key, migrates and seeds that fresh MySQL database, then runs the same phpunit command. The MySQL step is what proves the migrations and seeders against the database the application is actually written for; the suite itself still runs on SQLite, as `phpunit.xml` configures.

One thing to know before running the suite in a working copy: a test can delete the tracked seed images `public/uploads/Courses/11.png` and `public/uploads/trainers/1.png`. Check `git status --short` afterwards and restore only those paths if they went:

```sh
git restore -- public/uploads/Courses/11.png public/uploads/trainers/1.png
```

## What is missing, and why

- **No JSON API.** `routes/api.php` holds the Sanctum `/api/user` stub and nothing else. Every screen is server-rendered Blade, no client needed an endpoint, and a half-built API would be worse than none.
- **No inbox for contact messages.** They are stored and never shown to anyone. A read/unread screen was more work than the demo needed, and the data is there for whoever builds it.
- **Mail is sent inside the request.** A slow SMTP server delays the response, and there is no retry or backoff. Records are saved before sending, so nothing is lost, but a queue worker and a supervisor were out of scope.
- **No deployment story.** No HTTPS or secure-cookie configuration, no real SMTP, no backups, no shared storage. Sessions, rate-limit counters and uploads are all local to one machine, so a second app server would break all three. The compose file is a demo: `APP_DEBUG` on, published seed passwords, `APP_ENV=local`.
- **Laravel 8 is end of life.** The lock file pins 8.83.23. Upgrading to a supported release touches every dependency and the test suite, and was left out rather than half done.
- **The suite does not run against MySQL.** Collations, strict mode, index behaviour under concurrency and MySQL-only SQL are not asserted anywhere. CI migrates and seeds on MySQL, which catches schema errors, but the feature tests never talk to it.
- **The Docker image carries production dependencies only.** `php artisan test` inside the container fails until `composer install` has been run there. Use the host or CI.
- **No image optimisation.** Photos are served from `public/uploads` at whatever size they were uploaded, with no resizing, thumbnails or CDN.
- **Localisation stops at the interface.** Arabic and English strings are translated; course names, descriptions and trainer specialities are stored as entered.
- **No trainer reply to a review.** A student can rewrite theirs at any time, but it goes back to pending each time, so nobody can change text that is already on the public page without it being read again.
- **CI does not build the Docker image**, so a broken `Dockerfile` would only show up when someone runs compose.

## Where to look next

The [docs index](docs/README.md) goes deeper than this file: [architecture](docs/architecture.md), [data model](docs/data-model.md), [routes and guards](docs/routes.md), [roles and permissions](docs/roles-and-permissions.md), [enrolment and mail](docs/flows/enrolment.md), [reviews](docs/flows/reviews.md), [archiving and removal](docs/flows/deletion.md), [local setup](docs/setup.md), [testing](docs/testing.md) and [the trainer demo](docs/trainer-demo.md).

| Path | What is in it |
| --- | --- |
| `app/Http/Controllers` | One directory per area: `front`, `Student`, `Trainer`, `Admin` |
| `app/Http/Requests` | One form request per form, grouped the same way |
| `app/Policies` | What a signed-in admin or trainer may do with a record |
| `app/Services/DecideEnrollment.php` | The single approve/reject path |
| `app/Support` | Shared pieces: list search and paging, photo uploads, the form timestamp, enrolment counts, the local trainer guard |
| `resources/views` | Blade views, grouped by area, with the `ar` and `en` language files under `resources/lang` |
| `database/migrations` | Schema, including the data migrations that merged duplicates and archived records |
| `docker/` | Apache vhost, entrypoint and the two startup scripts |
| `.github/workflows/tests.yml` | The CI job |

## Maintenance commands

| Command | Purpose |
| --- | --- |
| `php artisan route:list` | Every route with its method and middleware. |
| `php artisan academy:duplicates` | Preview the cleanup of old duplicate seed rows without writing. |
| `php artisan academy:duplicates --remove` | Run that cleanup after confirmation. Back up and read the preview first. |
| `php artisan auth:clear-resets trainers` | Drop expired trainer reset tokens. |
| `php artisan storage:link` | Recreate `public/storage` if it is missing. |

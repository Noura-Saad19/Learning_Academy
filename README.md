# Learning Academy

A course catalogue for a small training academy, built with Laravel. Visitors browse courses by category, open a course and enrol with their name and email. Staff sign in to a dashboard to manage categories, trainers, courses and students, and to approve or reject the enrolments that come in from the site.

Everything on the public pages (courses, trainers, testimonials, banner, contact details) comes from the database and is filled by seeders with fake data, so the project runs on a clean machine with no real content.

Demo video: https://www.linkedin.com/posts/nourasaad19_laravel-mysql-backendwebdevelopment-activity-6965937416071254017-aJ4J

## What it does

Public site:

- Homepage with the banner, a count of courses, trainers and students, the three newest courses and testimonials.
- Category page listing that category's courses.
- Course page with the full description, price and trainer.
- Enrolment form: a visitor gives a name and email and picks a course. A new email creates a student, a known email reuses the existing one, and the enrolment starts as `pending`.
- Contact form and newsletter subscription.

Dashboard (`/dashboard`):

- Sign in, sign out. Every dashboard route is behind the `AdminAuth:admin` guard.
- Categories, trainers, courses and students: list, create, edit, delete.
- Trainers and courses have a photo upload; the edit form keeps the current photo when you do not pick a new one.
- Students: see the courses a student is enrolled in, add a course, and approve or reject each enrolment.

## Stack

| Piece | Version |
| --- | --- |
| PHP | 8.2 (tested on 8.2.12; `composer.json` allows 7.3 and up) |
| Laravel | 8.83.23 |
| Database | MySQL / MariaDB (XAMPP's bundled MySQL, or SQLite for a quick run) |
| Views | Blade, with a Bootstrap 4 front-end theme in `public/front` |
| Auth | Laravel's session guards: `web` for the default `User`, `admin` for dashboard staff |
| Image handling | intervention/image 2.7 |
| API tokens | Laravel Sanctum 2.15 |
| Tests | PHPUnit 9.5, SQLite in memory |
| Assets | Laravel Mix 6 (only needed if you change the CSS/JS sources) |

## Data model

Eleven application tables:

| Table | Holds | Relations |
| --- | --- | --- |
| `admins` | Dashboard accounts: username, email, hashed password | Authenticated by the `admin` guard |
| `categories` | Category name | `hasMany` courses |
| `trainers` | Name, phone, speciality, photo filename | `hasMany` courses |
| `courses` | Name, short description, description, price, photo filename | `belongsTo` a category and a trainer; `belongsToMany` students through `course_student` |
| `students` | Name, email, speciality | `belongsToMany` courses through `course_student` |
| `course_student` | One row per enrolment: `course_id`, `student_id`, `status` (`pending`, `approve`, `reject`) | Pivot between courses and students |
| `messages` | Contact form submissions: name, email, subject, message | - |
| `newsletters` | Subscribed email addresses | - |
| `testmonials` | Homepage testimonials: name, speciality, text, photo | - |
| `settings` | Single row with the site name, logo, favicon, city, address, phone, working hours, email, map embed and social links | Read by every front page |
| `site_contents` | The homepage banner, stored as JSON under the name `banner` | Read by the homepage |

Laravel's own `migrations` and `personal_access_tokens` tables come from the framework and are not used by the site itself. The default `web` guard in `config/auth.php` points at a `users` table this project never migrates; the dashboard uses the `admin` guard instead, so that guard is unused.

Deleting a category, trainer or course is not blocked by the rows that point at it; the foreign keys are enforced, so delete the children first if you hit a constraint error.

## Local setup

1. Clone the repository and go into it:

   ```
   git clone https://github.com/Noura-Saad19/Learning_Academy.git
   cd Learning_Academy
   ```

2. Install the PHP dependencies:

   ```
   composer install
   ```

3. Create your environment file and an application key:

   ```
   cp .env.example .env
   php artisan key:generate
   ```

4. Create an empty database and point `.env` at it. With XAMPP, start Apache and MySQL, open phpMyAdmin, create a database called `learning_academy`, then set:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=learning_academy
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   For SQLite instead, set `DB_CONNECTION=sqlite` and `DB_DATABASE=/absolute/path/to/database.sqlite`, and create that empty file.

5. Build the tables and fill them with demo data:

   ```
   php artisan migrate --seed
   ```

6. Serve the site:

   ```
   php artisan serve
   ```

   It is now on http://127.0.0.1:8000.

The `npm install && npm run dev` step is only needed if you edit the files in `resources/css` or `resources/js`. The theme's compiled CSS and JS are already in `public/front` and `public/admin`.

`learning_academy.sql` in the repository root is a 2022 dump of the same schema with a different set of fake data. You do not need it; `migrate --seed` builds everything.

## Signing in

The dashboard is at http://127.0.0.1:8000/dashboard/login.

| Email | Password |
| --- | --- |
| `admin@learningacademy.test` | `password` |

That account comes from `AdminSeeder`. Change the password before this runs anywhere public.

## Seeded data

`php artisan migrate --seed` runs `DatabaseSeeder`, which calls the seeders in this order:

| Seeder | What it adds |
| --- | --- |
| `AdminSeeder` | 1 dashboard account |
| `SettingSeeder` | The site's settings row (name, logo, address, phone, hours, social links) |
| `CategorySeeder` | 3 categories: programming, medical, english |
| `TrainerSeeder` | 5 trainers |
| `CourseSeeder` | 18 courses, 6 per category |
| `StudentSeeder` | 40 students |
| `CourseStudentSeeder` | 20 enrolments, all `pending` |
| `TestmonialSeeder` | 3 testimonials |
| `SiteContentSeeder` | The homepage banner |

Photos are read from `public/uploads` (`Courses`, `trainers`, `testmonials`, `settings`), and the seeders use filenames that are already there.

## Tests

```
php artisan test
```

The suite runs on an in-memory SQLite database (`phpunit.xml` sets it), so it needs no MySQL and leaves your development database alone. It covers:

- signing in with the seeded admin, a wrong password, an unknown email, missing fields, and signing out;
- the `AdminAuth` guard on every dashboard route, as a guest, including a POST;
- create, edit and delete for categories, trainers, courses and students, with the validation rules each one enforces;
- the front pages: homepage, category, course, contact;
- enrolment from the front (new and returning student) and the approve/reject actions changing the pivot row;
- the contact form and newsletter subscription.

76 tests, all passing. `tests/TestCase.php` holds the shared helpers: signing in as an admin, seeding the settings and banner the front pages need, and cleaning up files that upload tests write.

## Trainer workspace

The workspace is separate from admin and student accounts. Existing trainer records still work as catalog entries, but cannot sign in until linked to an email and activated. There is no trainer self-registration and no default password.

1. Run `php artisan migrate`. If you cache application configuration or routes, rebuild those caches after deployment. If you schedule `auth:clear-resets`, call it for the `trainers` broker as well (`php artisan auth:clear-resets trainers`).
2. Set `APP_URL` to the academy's trusted HTTPS origin, configure a working mail transport and enable secure session cookies in production. Prefer a server-side session driver (for example, file on one server or Redis on multiple servers). Use a shared cache for rate-limit counters if serving from multiple app instances. The photo form uses PHP GD and needs the existing `public/uploads/trainers` directory to be writable.
3. Get the correct ID from the admin trainers list and confirm the trainer's address independently. From the app server, run `php artisan academy:trainer-email TRAINER_ID trainer@example.com`, substituting the actual ID and address. The command is safe to repeat for the same address, refuses replacement or reuse, and sends no email itself.
4. Direct the trainer to `/trainer/forgot-password`. They request a one-time link valid for 30 minutes, choose their own password, and then use `/trainer/login`. Never ask for or share their password. Trainer email edits are deliberately not self-service; a change requires a separate identity-verified recovery process.

| Page or action | Method and path |
| --- | --- |
| Sign in | `GET`, `POST /trainer/login` |
| Request an activation or reset link | `GET`, `POST /trainer/forgot-password` |
| Receive the email link, open the form, set password | `GET /trainer/reset-password/{token}`, `GET`, `POST /trainer/reset-password` |
| Dashboard with course and request counts | `GET /trainer` |
| Read an assigned course’s approved roster | `GET /trainer/courses/{course}` |
| Decide a pending request on an assigned course | `POST /trainer/courses/{course}/requests/{student}` |
| View or edit own profile | `GET`, `PATCH /trainer/profile` |
| Change own password | `POST /trainer/profile/password` |
| Sign out | `POST /trainer/logout` |

The enrollment total counts approved course places, so a student enrolled in two courses counts twice. Trainers can act on pending requests only; admins retain the ability to reverse decisions. Both use the same decision email. If mail fails after saving a decision, the UI says the decision was saved but the email was not sent, and the app logs the mail exception. A password change invalidates other trainer sessions and outstanding reset links. On this codebase's shared web session, explicitly signing out of the trainer area also clears any other guards signed in from that same browser session.

Review and update the application's existing Laravel and dependency lockfile before exposing it to the internet. The trainer feature does not upgrade dependencies or close advisories in the version already locked by the repository. Rolling back this migration deletes trainer sign-in data; it leaves catalog records and enrollments intact (SQLite rollback needs SQLite 3.35 or newer).

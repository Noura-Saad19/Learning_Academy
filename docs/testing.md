# Testing

Install dependencies, copy `.env.example` to `.env` and generate an application key as in [local setup](setup.md). Use a disposable checkout: tests write to the real upload directories even though the database is in memory.

## Run the suite

From the repository root:

```sh
php -d memory_limit=512M vendor/bin/phpunit
```

`php artisan test` also runs the suite. To run just the trainer coverage:

```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Trainer/TrainerWorkspaceTest.php
```

[`phpunit.xml`](../phpunit.xml) runs the `Feature` suite with SQLite `:memory:`, `APP_ENV=testing`, array cache/mail/session, and a synchronous queue. You do not need to start MySQL or a mail server. Enable SQLite and GD in the CLI PHP used for the tests. Clear cached application config before running tests so they pick up the test settings.

## Where to look

| Directory | Coverage |
| --- | --- |
| [`tests/Feature/Front`](../tests/Feature/Front) | Public pages, course search, contact and newsletter, enrolment, form responses, request limits and public course ratings |
| [`tests/Feature/Student`](../tests/Feature/Student) | Authentication, verification, password reset, student enrolments and course review eligibility |
| [`tests/Feature/Trainer`](../tests/Feature/Trainer) | Trainer login, setup and reset, course scope, decisions and profile |
| [`tests/Feature/Notifications`](../tests/Feature/Notifications) | Who is told what for each event, the rows the bell reads, the page and its read marking, and the scheduled cleanup |
| [`tests/Feature/Payments`](../tests/Feature/Payments) | Pay links, the Paymob callback and its signature, seat holds, payment rules, the test-mode button and the payment notices |
| [`tests/Feature/Admin`](../tests/Feature/Admin) | Dashboard and guard, profiles, lists and CRUD, enrolment queue, state-changing methods, upload paths, review moderation, archiving and removal history |
| [`tests/Feature`](../tests/Feature) | Cross-area decision mail, course language, branding, seeder idempotency and duplicate cleanup |

[`tests/TestCase.php`](../tests/TestCase.php) supplies helpers for admin sign-in, common site seed data, enrolment form tokens and fake responses from the breach-password service. Its teardown removes newly written files under `public/uploads` and the legacy root `uploads` directory. The base class does not restore files deleted by application actions exercised in tests.

## Tracked upload files

Test runs can remove the tracked seed images `public/uploads/Courses/11.png` and `public/uploads/trainers/1.png`. If testing in a normal checkout, check `git status --short` before and after. If the run deleted those tracked files and they had no local changes to preserve, restore only those paths:

```sh
git restore -- public/uploads/Courses/11.png public/uploads/trainers/1.png
```

Do not run tests against a checkout that holds live uploads. Do not include test-generated files or deleted seed images in a documentation diff.

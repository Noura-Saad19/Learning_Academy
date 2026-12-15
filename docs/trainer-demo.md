# Try the trainer workspace locally

On your local database, use `APP_ENV=local` in `.env`. If your config is cached, run `php artisan config:clear` first.

```sh
php artisan migrate
php artisan db:seed --class=DemoTrainerSeeder
```

This also runs automatically with `php artisan db:seed` when `APP_ENV=local`. The targeted command is enough for an existing database. Neither command needs `migrate:fresh`, and the targeted seeder does not edit or claim existing trainer accounts.

Open `/trainer/login` on your local installation:

- Email: `trainer@learningacademy.test`
- Password: the published [`DemoTrainerSeeder::PASSWORD`](../database/seeders/DemoTrainerSeeder.php) fixture.

The trainer owns `Trainer Demo Workshop`, with one pending request and one approved student on a clean seed. Use `MAIL_MAILER=log` locally so trying an enrollment decision does not send real mail. Re-seeding does not restore a decided request or reset a changed password. If you change the fixture password, continue using your new password. This mailbox is fictional and password recovery does not send to it.

The demo trainer is seeded on a laptop, and on a deployed demo when `DEMO_MODE` is on, and the trainer workspace rejects this reserved identity everywhere else even if you import a local database. `DEMO_MODE` also makes the demo trainer reachable from the one-click demo login page (`/demo`). Use a real, independently confirmed address and `php artisan academy:trainer-email` for a trainer outside a demo. Never use the `local` environment on a public deployment.

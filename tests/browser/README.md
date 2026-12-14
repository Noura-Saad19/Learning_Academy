# Browser tests

These drive the real site in Chrome: a visitor looks around, a student signs up,
asks for a place and pays, a trainer writes a lesson, an admin answers the
request, and the student finishes the course and verifies the certificate.

They exist because the feature suite in `tests/Feature` answers in HTTP responses
and database rows. It cannot see a page that loads but says the wrong thing, a
form whose button does nothing, a flash message printed twice, or a layout that
does not flip for Arabic. Every spec here reads the page the way a person does.

## What you need

- A running site on a **seeded** database, `PAYMOB_MODE=test` (the pay page then
  offers the test button, and no card is involved), and `MAIL_MAILER=log` so the
  verification link is written to `storage/logs/laravel.log`.
- Node 18 or newer.
- Chrome. The suite uses `puppeteer-core`, which does not download a browser:
  it drives the Chrome already on the machine (`/usr/bin/google-chrome`, or
  `PUPPETEER_EXECUTABLE_PATH`).

## Run it

```sh
php artisan migrate:fresh --seed      # a disposable database, with the demo accounts
php artisan serve --host=127.0.0.1 --port=8000 &

cd tests/browser
npm install
APP_URL=http://127.0.0.1:8000 npm test
```

`npm test` runs the specs in order and stops at the first failure, so a red run
tells you where the journey broke instead of showing five follow-on errors. On
success it prints one line per spec.

## The specs, in order

| Spec | What it walks |
| --- | --- |
| `01-visitor.js` | The catalogue, a category filter with no matches, a course page, the three sign-in boundaries, a 404, and the Arabic switch flipping the layout to RTL. |
| `02-signup.js` | Register, confirm the address from the emailed link, land on an empty enrolments page. |
| `03-pay.js` | Ask for a place, open the pay page from the enrolments list, a code that is not valid, pay through the test button, read the request as Paid. |
| `04-trainer.js` | Sign in, an empty lesson list, write a published lesson, and get 404 on another trainer's course. |
| `05-admin.js` | Approve the new student's request, write a coupon, and read the revenue, key-numbers, activity and settings pages. |
| `06-certificate.js` | No certificate before finishing, finish every lesson, the certificate is Valid, the download is a PDF, and the public verification page calls it genuine. |

Specs share one journey: `03` asks for the place `05` approves and `06` finishes.
Run the whole set, not one file on its own, unless the database already holds
what the earlier specs would have made.

## Adding a spec

Write a module under `specs/` that exports an async function, use the helpers in
`lib.js`, throw an `Error` with the sentence a person would want to read when it
fails, and add it to the list in `run.js`. Prefer `expectSees` over counting
elements: what matters is what the page says.

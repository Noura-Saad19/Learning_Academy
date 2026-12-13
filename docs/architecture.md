# Architecture

Learning Academy is a Laravel 8 application. The public catalog, student pages, trainer workspace and admin dashboard render on the server with Blade. They share a database but use distinct session guards for their signed-in areas.

## From request to response

1. [`RouteServiceProvider`](../app/Providers/RouteServiceProvider.php) loads `routes/web.php` (which includes `routes/trainer.php`) in the `web` middleware group. It separately mounts `routes/api.php` under `/api`.
2. The [`HTTP kernel`](../app/Http/Kernel.php) sets up encrypted cookies, sessions, CSRF checks and route bindings for web requests. The route adds guard, signature or rate-limit middleware where needed. See [routes](routes.md) and [roles](roles-and-permissions.md).
3. Controllers under [`app/Http/Controllers`](../app/Http/Controllers) use Eloquent models or the query builder. The fields a form submits are checked by a form request under [`app/Http/Requests`](../app/Http/Requests), one per form, and the controller receives the validated values; a form whose own checks have to run before its fields are looked at keeps its validation in the controller and says why. Each dashboard and trainer action asks a policy under [`app/Policies`](../app/Policies) for the ability it needs before it does anything. For example, the catalog selects active courses in the current category, filters by name, trainer and language, and redirects a course URL with the wrong category to its canonical category with a 301.
4. Controllers return views under [`resources/views`](../resources/views), redirect with flash messages, or return JSON for forms that request it. The contact, newsletter and course enquiry forms post back to Laravel. The newsletter stores a normalised address; the contact form stores a message without sending mail. [`Handler`](../app/Exceptions/Handler.php) handles expired CSRF tokens and rate limits, including 419/429 JSON responses where expected, and has a separate 404 view for the admin dashboard.
5. Where mail is part of a workflow, the controller or service uses the configured Laravel mail transport. The enrolment submission and decision paths save before sending. A failed delivery does not undo the enrolment or its decision.

[`AppServiceProvider`](../app/Providers/AppServiceProvider.php) supplies settings and categories to the front header/footer and public 404 view when the caller didn't pass them, and declares the one new-password policy through `Password::defaults()`. Old accounts keep the passwords they have: only a new password is checked against it. `HomepageController` loads the `banner` site-content row and homepage testimonials. Course and trainer images use filenames stored on the records and files under `public/uploads/Courses` and `public/uploads/trainers`, respectively.

## Shared code

| Code | Where it fits |
| --- | --- |
| [`DecideEnrollment`](../app/Services/DecideEnrollment.php) | Only the admin decides. The decision service checks the pivot and saves its decision and reason in one transaction, then sends mail. The trainer’s report route checks course ownership and never changes the decision. |
| [`EnrollmentRequests`](../app/Support/EnrollmentRequests.php) | Supplies counts per enrolment state to the admin queue, dashboard and sidebar. |
| [`ListSearch`](../app/Support/ListSearch.php) | Trims list searches to 100 characters and escapes `LIKE` wildcards for the controller-selected columns. The public catalog and admin request queue use their own search code. |
| [`ReviewQueue`](../app/Support/ReviewQueue.php) | Supplies moderation counts to the reviews queue and admin sidebar. |
| [`PhotoUpload`](../app/Support/PhotoUpload.php) | Stores admin course/trainer uploads with generated names and removes replaced files after the new record has been saved. The trainer self-service photo path separately decodes and re-encodes the image. |
| [`FormFillTime`](../app/Support/FormFillTime.php) | Issues and checks an encrypted timestamp from the course enrolment form. |
| [`AuditLog`](../app/Services/AuditLog.php) | Writes the dashboard's record of what admins did, one row per change. [`AuditObserver`](../app/Observers/AuditObserver.php) feeds it from every model the dashboard edits, and the two places that write rows straight into a table call it themselves. See [the activity log](flows/activity-log.md). |
| [`PasswordPolicy`](../app/Rules/PasswordPolicy.php) | The one new-password rule every form that sets a password is checked against. The policy is declared once in `AppServiceProvider::boot()` through `Password::defaults()`; this class supplies the site's sentences for it, the 72-byte and null-byte guard, and the length the browser check reads. |
| [`ThrottlesLogins`](../app/Http/Controllers/Concerns/ThrottlesLogins.php) | Counts failed logins for a lowercased email/IP pair in student and trainer sign-in. Admin login implements its own counter. |
| [`NotABreachedPassword`](../app/Rules/NotABreachedPassword.php) | Checks a new password against the breach-password service. Every password form goes through it now, as the last step of `PasswordPolicy`, so a password that fails a local rule never costs a round trip. |
| [`app/Http/Requests`](../app/Http/Requests) | One form request per form: the rules, messages and field names a submission is checked against, grouped by the area that posts it. |
| [`app/Policies`](../app/Policies) | What a signed-in admin or trainer may do with the records their area guards. Registered in [`AuthServiceProvider`](../app/Providers/AuthServiceProvider.php). |

There is no separate permissions table. Access comes from the chosen guard, the policies that answer for each action, and controller queries that scope each operation to the signed-in person or their assigned courses. The default `web` guard is framework configuration, not a fourth application role.

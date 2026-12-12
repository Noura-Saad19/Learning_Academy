# Roles and permissions

[`config/auth.php`](../config/auth.php) maps `admin`, `trainer` and `student` session guards to separate Eloquent providers. Being signed in as one does not grant access to the others. Course ownership is stated in `CoursePolicy` and enforced in the trainer guard.

| Actor | Can do | Scope and limits |
| --- | --- | --- |
| Visitor | Read the catalog; send contact, newsletter and enrolment forms; start student registration or student/trainer recovery | Public enrolment uses an email address to find or create a student record; it does not grant access to the student dashboard or overwrite the existing student's profile. Form POSTs run through web CSRF and applicable rate limits. |
| Student | Sign in after verifying the address, read their own enrolments, withdraw a pending request and write or edit a review for an approved course | `StudentAuth:student` and `StudentVerified` protect enrolment pages. [`EnrollmentController`](../app/Http/Controllers/Student/EnrollmentController.php) reads the student from the guard and scopes withdrawal by that student's ID and the requested course ID. Students cannot approve or reject requests or withdraw a decided one from this area. They cannot publish reviews. |
| Trainer | Read assigned courses, view the approved roster, approve or reject pending requests on assigned courses, and edit their own profile/password | [`DashboardController`](../app/Http/Controllers/Trainer/DashboardController.php) reads the trainer from the guard and constrains roster and queue queries by `courses.trainer_id`. The shared decision service checks ownership inside its transaction and refuses trainer changes to answered requests. No course or student management routes or review moderation. The roster selects student IDs and names plus enrolment dates, not email addresses. |
| Admin | Manage category, trainer, course and student records across the catalog; read the request queue, approve/reject or reverse decisions, add a course directly to a student, remove an enrolment with a history entry, archive/restore courses or students, and publish/reject reviews; change their own profile/password | `AdminAuth:admin` checks the `admin` session. Each dashboard action then asks a policy for the ability it needs. There is no per-trainer scope in admin decisions. A direct assignment is not a public enrolment request. |

## Sign-in and profile boundaries

- [`StudentAuth`](../app/Http/Middleware/StudentAuth.php) checks for an authenticated student and drops password-bound sessions whose saved password hash no longer matches. [`StudentVerified`](../app/Http/Middleware/StudentVerified.php) checks the student guard, not the default `web` guard. Logout requires student authentication but not verification.
- [`TrainerAuth`](../app/Http/Middleware/TrainerAuth.php) requires a linked email, a password and a matching password fingerprint in the session. Its authenticated responses receive `Cache-Control: no-store, private`. There is no public trainer registration. The profile form edits only the signed-in trainer's name, phone, speciality and photo, and refuses email changes. Setting or changing the password invalidates other trainer sessions when they return; the profile password path renews the current session.
- Admin profile updates are scoped to the admin from the guard. The admin guard does not satisfy trainer or student authentication. Route guards and rate-limit middleware are in the [route reference](routes.md).

## Where the rules are written down

- [`AdminAuth`](../app/Http/Middleware/AdminAuth.php) authenticates the dashboard: the admin guard, or a redirect to the dashboard login. What the signed-in admin may do is not decided there. Each controller action calls `authorize()` for the ability it needs, and the answer comes from a policy in [`app/Policies`](../app/Policies). `AdminPolicy` covers the admin's own account, `CategoryPolicy`, `CoursePolicy`, `StudentPolicy`, `TrainerPolicy` and `ReviewPolicy` cover the records the dashboard manages.
- [`AuthServiceProvider`](../app/Providers/AuthServiceProvider.php) registers the policies and one gate, `access-admin`, which is the dashboard's front door. The dashboard has one admin role today, so most abilities answer yes for any admin; the split into named abilities is what gives a narrower rule somewhere to live.
- `CoursePolicy` also states the trainer's side: a trainer may open and answer requests on the courses assigned to them, and no others. The trainer routes still answer 404 rather than 403 for someone else's course.
- The policies answer for the guard the request arrived on, so the admin area asks about an admin and the trainer area about a trainer. `AdminAuth` and `TrainerAuth` hand the request on as that user.


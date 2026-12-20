# HTTP routes

Use `php artisan route:list` to check the router in a running checkout. The table lists explicit application routes from [web.php](../routes/web.php), [trainer.php](../routes/trainer.php) and [api.php](../routes/api.php). Laravel also accepts `HEAD` on `GET` routes. All public, student, trainer and admin routes use the `web` group (including session and CSRF middleware). Guard `None` means no sign-in middleware, not an exemption from validation, CSRF or rate limits. The `AdminAuth:admin` and `TrainerAuth` entries name the middleware that authenticates the area; what the signed-in admin or trainer may then do is decided by the policies described in [roles and permissions](roles-and-permissions.md).

`signedIn:<guard>,<route>` is the opposite direction: a visitor who already holds that guard's session is sent to that guard's own area instead of being shown a form. The sign-in and register forms are the pages it covers, because the token in a form left open in one tab is stale as soon as another tab signs in. When a signed-in student does post that stale form, the answer is who they are signed in as and where the sign-out is, not the expired-session sentence; every other form keeps that sentence. See [the student account flow](flows/student-account.md).

## Public site

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/` | `front.homepage` | None | None |
| `GET` | `/category/{id}` | `front.courses.category` | None | None |
| `GET` | `/category/{id}/course/{c_id}` | `front.show` | None | None |
| `GET` | `/contact` | `front.contact` | None | None |
| `POST` | `/message/newsletter` | `front.message.newsletter` | None | `throttle:public-newsletter` |
| `POST` | `/message/contact` | `front.message.contact` | None | `throttle:public-contact` |
| `POST` | `/demo/login/{role}` | `demo.login` | None | `throttle:10,1`; answers 404 unless `DEMO_MODE` is on and `{role}` is one of the three in `config/demo.php` |
| `POST` | `/notifications/push-auth` | `notifications.push-auth` | None | `throttle:60,1`; signs a reader's own private notification channel, and only that one, when the four `PUSHER_APP_*` values are set; answers 404 when they are not |

## Payments

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/pay/{payment}` | `payments.show` | None | `signed`, `throttle:20,1` |
| `POST` | `/pay/{payment}` | `payments.pay` | None | `signed`, `throttle:10,1` |
| `POST` | `/pay/{payment}/coupon` | `payments.coupon.apply` | None | `signed`, `throttle:10,1` |
| `POST` | `/pay/{payment}/coupon/remove` | `payments.coupon.remove` | None | `signed`, `throttle:10,1` |
| `POST` | `/pay/{payment}/simulate` | `payments.simulate` | None | `signed`, `throttle:10,1`; registered only when `PAYMOB_MODE` is not `live`, and the controller refuses it in live mode |
| `GET` | `/pay/{payment}/return` | `payments.return` | None | None |
| `POST` | `/payments/paymob/webhook` | `payments.webhook` | None | `throttle:120,1`; excluded from CSRF and authenticated by the HMAC on its query string |

While `DEMO_MODE` is on, the `DemoReadOnly` middleware (in the `web` group, so it covers every route below) refuses any request that would change something when the visitor is signed in as one of the demo accounts in `config/demo.php`. `demo.login` and the three logout routes are exempt, so a demo visitor can still sign in and out.

The pay routes carry no guard because the link itself is the credential: it is signed with the application key and expires, and it names one payment. The webhook is Paymob's, not a person's, so it has no session and no token; its signature is checked before any of its body is read.

## Student

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/student/login` | `student.login` | None | `signedIn:student,student.enrollments` |
| `POST` | `/student/do-login` | `student.doLogin` | None | `signedIn:student,student.enrollments` |
| `GET` | `/student/register` | `student.register` | None | `signedIn:student,student.enrollments` |
| `POST` | `/student/register` | `student.doRegister` | None | `signedIn:student,student.enrollments` |
| `GET` | `/student/password/forgot` | `student.password.request` | None | None |
| `POST` | `/student/password/email` | `student.password.email` | None | `throttle:student-password-email` |
| `GET` | `/student/password/reset/{id}/{hash}` | `student.password.reset` | None | `signed`, `throttle:6,1` |
| `POST` | `/student/password/reset/{id}/{hash}` | `student.password.update` | None | `signed`, `throttle:6,1` |
| `GET` | `/student/email/verify` | `student.verification.notice` | None | None |
| `GET` | `/student/email/verify/{id}/{hash}` | `student.verification.verify` | None | `signed`, `throttle:6,1` |
| `POST` | `/student/email/verification-notification` | `student.verification.send` | None | `throttle:6,1` |
| `POST` | `/student/logout` | `student.logout` | `StudentAuth:student` | None |
| `GET` | `/student/enrollments` | `student.enrollments` | `StudentAuth:student` | None |
| `POST` | `/student/enrollments/{course_id}/cancel` | `student.enrollments.cancel` | `StudentAuth:student` | None |
| `POST` | `/student/enrollments/{course_id}/request` | `student.enrollments.request` | `StudentAuth:student` | `StudentVerified`, `throttle:student-enrollment-request` |
| `POST` | `/student/waiting-list/{course_id}` | `student.waiting-list.join` | `StudentAuth:student` | `StudentVerified`, `throttle:student-enrollment-request` |
| `POST` | `/student/waiting-list/{course_id}/leave` | `student.waiting-list.leave` | `StudentAuth:student` | None |
| `POST` | `/student/waiting-list/{course_id}/claim` | `student.waiting-list.claim` | `StudentAuth:student` | `StudentVerified`, `throttle:student-enrollment-request` |
| `GET` | `/student/enrollments/{course_id}/review` | `student.reviews.edit` | `StudentAuth:student` | None |
| `POST` | `/student/enrollments/{course_id}/review` | `student.reviews.store` | `StudentAuth:student` | None |

## Trainer

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/trainer/login` | `trainer.login` | None | `signedIn:trainer,trainer.dashboard` |
| `POST` | `/trainer/login` | `trainer.login.store` | None | `signedIn:trainer,trainer.dashboard`, `throttle:25,1,trainer-login-ip:` |
| `GET` | `/trainer/forgot-password` | `trainer.password.request` | None | None |
| `POST` | `/trainer/forgot-password` | `trainer.password.email` | None | `throttle:6,1,trainer-reset-request:` |
| `GET` | `/trainer/reset-password/{token}` | `trainer.password.reset` | None | `throttle:15,1,trainer-reset-link:` |
| `GET` | `/trainer/reset-password` | `trainer.password.form` | None | None |
| `POST` | `/trainer/reset-password` | `trainer.password.update` | None | `throttle:10,1,trainer-reset-submit:` |
| `GET` | `/trainer` | `trainer.dashboard` | `TrainerAuth` (`trainer` guard) | None |
| `GET` | `/trainer/courses/{course}` | `trainer.courses.show` | `TrainerAuth` (`trainer` guard) | None |
| `POST` | `/trainer/courses/{course}/requests/{student}/report` | `trainer.requests.report` | `TrainerAuth` (`trainer` guard) | None |
| `POST` | `/trainer/courses/{course}/students/{student}/remove` | `trainer.courses.remove` | `TrainerAuth` (`trainer` guard) | None |
| `POST` | `/trainer/courses/{course}/email` | `trainer.courses.email` | `TrainerAuth` (`trainer` guard) | None |
| `GET` | `/trainer/courses/{course}/roster.csv` | `trainer.courses.export` | `TrainerAuth` (`trainer` guard) | None |
| `GET` | `/trainer/profile` | `trainer.profile.edit` | `TrainerAuth` (`trainer` guard) | None |
| `PATCH` | `/trainer/profile` | `trainer.profile.update` | `TrainerAuth` (`trainer` guard) | None |
| `POST` | `/trainer/profile/password` | `trainer.profile.password` | `TrainerAuth` (`trainer` guard) | `throttle:8,1,trainer-profile-password:` |
| `POST` | `/trainer/logout` | `trainer.logout` | `TrainerAuth` (`trainer` guard) | None |

## Admin

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/dashboard/login` | `admin.login` | None | `signedIn:admin,admin.home` |
| `POST` | `/dashboard/do-login` | `admin.doLogin` | None | `signedIn:admin,admin.home` |
| `GET` | `/dashboard` | `admin.home` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/logout` | `admin.logout` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/profile` | `admin.profile.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/profile` | `admin.profile.update` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/profile/password` | `admin.profile.password` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/cats` | `admin.cats.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/cats/create` | `admin.cats.create` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/cats/edit/{id}` | `admin.cats.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/cats/store` | `admin.cats.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/cats/delete/{id}` | `admin.cats.delete` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/cats/update` | `admin.cats.update` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/trainers` | `admin.trainers.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/trainers/create` | `admin.trainers.create` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/trainers/edit/{id}` | `admin.trainers.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/trainers/store` | `admin.trainers.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/trainers/delete/{id}` | `admin.trainers.delete` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/trainers/update` | `admin.trainers.update` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/courses` | `admin.courses.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/courses/create` | `admin.courses.create` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/courses/edit/{id}` | `admin.courses.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/courses/store` | `admin.courses.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/courses/delete/{id}` | `admin.courses.delete` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/courses/update` | `admin.courses.update` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/courses/{id}/archive` | `admin.courses.archive` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/courses/{id}/unarchive` | `admin.courses.unarchive` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/settings/rejection-reasons` | `admin.reasons.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/settings/rejection-reasons/{id}/edit` | `admin.reasons.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/settings/rejection-reasons` | `admin.reasons.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/settings/rejection-reasons/{id}/update` | `admin.reasons.update` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/settings/rejection-reasons/{id}/delete` | `admin.reasons.delete` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/settings/rejection-reasons/{id}/move` | `admin.reasons.move` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/requests` | `admin.requests.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/revenue` | `admin.revenue.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/kpis` | `admin.kpis.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/coupons` | `admin.coupons.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/coupons/create` | `admin.coupons.create` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/coupons` | `admin.coupons.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/coupons/{id}/toggle` | `admin.coupons.toggle` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/coupons/{id}/delete` | `admin.coupons.delete` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/waiting-list` | `admin.waiting-list.index` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/waiting-list/{course_id}/offer` | `admin.waiting-list.offer` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/waiting-list/{entry_id}/remove` | `admin.waiting-list.remove` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/reviews` | `admin.reviews.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/activity` | `admin.activity.index` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/reviews/{id}/approve` | `admin.reviews.approve` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/reviews/{id}/reject` | `admin.reviews.reject` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/students` | `admin.students.index` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/students/create` | `admin.students.create` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/students/edit/{id}` | `admin.students.edit` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/store` | `admin.students.store` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/delete/{id}` | `admin.students.delete` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/update` | `admin.students.update` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/students/showCourses/{id}` | `admin.students.showCourses` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/archive` | `admin.students.archive` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/unarchive` | `admin.students.unarchive` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/courses/{c_id}/approve` | `admin.students.approveCourses` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/courses/{c_id}/reject` | `admin.students.rejectCourses` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/courses/{c_id}/remove` | `admin.students.removeCourse` | `AdminAuth:admin` | None |
| `GET` | `/dashboard/students/{id}/addCourse` | `admin.students.addCourse` | `AdminAuth:admin` | None |
| `POST` | `/dashboard/students/{id}/addCourse` | `admin.students.storeCourse` | `AdminAuth:admin` | None |

## Certificates

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/verify` | `certificates.verify` | None | `throttle:30,1` |
| `GET` | `/verify/{code}` | `certificates.verify.code` | None | `throttle:30,1` |
| `GET` | `/student/certificates` | `student.certificates.index` | `StudentAuth:student` | None |
| `GET` | `/student/certificates/{certificate}` | `student.certificates.show` | `StudentAuth:student` | None |
| `GET` | `/student/certificates/{certificate}/download` | `student.certificates.download` | `StudentAuth:student` | `throttle:20,1` |
| `GET` | `/trainer/courses/{course}/certificates` | `trainer.courses.certificates` | `TrainerAuth` | None |

The two verification routes are the only ones on the site that answer a stranger without a session. The student routes answer 404 for a certificate that names somebody else, and the trainer route answers 404 for a course that is not theirs. See [certificates](flows/certificates.md).

## API

| Method | Path | Name | Guard | Additional middleware |
| --- | --- | --- | --- | --- |
| `GET` | `/api/user` | None | `auth:sanctum` | `throttle:api` |

## Route notes

- `public-newsletter` and `public-contact` each allow 5 requests per minute per IP. `student-enrollment-request` is the rate limit on a student asking for a place, and `student-password-email` allows 6 per minute per IP and 3 per minute per lowercased input address. See [`RouteServiceProvider`](../app/Providers/RouteServiceProvider.php).
- Student and admin login count failed attempts inside their controllers. Trainer login has a route throttle as listed and also counts failed attempts inside its controller.
- Trainer course/student path parameters require positive decimal IDs up to 18 digits. The trainer reset token path accepts exactly 64 lowercase hexadecimal characters and redirects to the separate, token-free form path.
- `/api/user` returns the authenticated request user; the repository does not define catalog or enrolment API routes.

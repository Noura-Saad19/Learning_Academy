# Student registration, verification and password reset

Registration asks for a name, an email address, a mobile number and a password. The number is an Egyptian mobile (`App\Rules\EgyptianMobile`): 11 digits starting 010, 011, 012 or 015, with the international forms accepted and stored in the local form. It is what the payment hands Paymob as billing data and what the academy rings; an account made before the column existed can be filled in from the admin student page, and the payment falls back to the academy's own number until it is.

## Register and verify

0. `/student/login` and `/student/register` are closed to a student who is already signed in: both the pages and their posts send that student to the enrolments page. A form left open in one tab is otherwise posted after another tab signs in, and its token belongs to the session that sign-in replaced. That post is refused and answered with the state the student is in: the enrolments page, the address they are signed in as, a line saying a second account needs a sign-out first, and the sign-out button the header already shows. Nothing from the form is saved, and the generic expired-session sentence is not used here.

1. `student.doRegister` creates a `Student` or sets a password on an existing unverified student record. This preserves details already on the record, including enrolments submitted before registration. An already verified address cannot be registered again.
2. [`StudentVerifyEmail`](../../app/Mail/StudentVerifyEmail.php) sends a signed link valid for 24 hours. The link is tied to the current email address. Opening it marks `email_verified_at` if needed, establishes a student session, and redirects to the intended page or the enrolments page.
3. When an unverified student signs in with the right password, the app sends a fresh verification link at most once every five minutes per student, stores the address for the notice page, and signs them in normally. They can view their account and requests, with a banner linking to the notice page. Only a new course request requires a confirmed address and redirects to that page. Repeated attempts during the cooldown still sign them in without sending more email. The notice page keeps its password-protected resend form for expired links. Verified students sign in normally.

## Reset a password

1. `student.password.email` returns a generic response. It only attempts to send [`StudentResetPassword`](../../app/Mail/StudentResetPassword.php) when a student with a password exists. An enrolment-only record with no password uses registration first.
2. The email carries a signed 60-minute link bound to the student's email and current password hash. The reset form posts back to that same signed URL. Changing the email or password invalidates an outstanding reset link.
3. On success, the controller stores the new password, marks the email verified if needed, rotates the remember token, and signs the student in. Other student sessions tied to the old password are rejected on their next protected request. Old sessions without a stored password hash are not checked by this mechanism.

Both registration and reset require a confirmed password of at least twelve characters, mixed case, a number, a symbol, no more than 72 bytes, and the application breach-password check. The same policy covers the student and admin profile forms and the trainer reset and profile forms; it is declared once in `AppServiceProvider::boot()` through `Password::defaults()`, and the browser check on the student forms reads its length from `PasswordPolicy::MIN_LENGTH`. The reset flow sends the link only; there is no second password-change notification in this controller.

Source: [student controllers](../../app/Http/Controllers/Student), [`Student` model](../../app/Models/Student.php), and [`StudentAuth`](../../app/Http/Middleware/StudentAuth.php). Trainer recovery uses a separate broker and token table; see [local setup](../setup.md#activate-a-trainer).

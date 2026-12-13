# The activity log

The dashboard writes down what admins do, as they do it: one row in `audit_entries` per change, with who made it, what kind of change it was, the record it was made to, and the fields that moved with their value before and after. Any signed-in admin reads it at `/dashboard/activity`. Nothing in the dashboard can change or remove a row.

## Where a row is written

There are two places, and which one applies is decided by the kind of change, not by the screen.

- **A model is saved or deleted.** [`AuditObserver`](../app/Observers/AuditObserver.php) is attached to every model the dashboard edits, the list in [`AuditServiceProvider::audited()`](../app/Providers/AuditServiceProvider.php). Creating, editing or deleting one of those records writes a row without the screen calling anything, so an admin page added later is recorded by existing. The models that are deliberately not recorded are named in `notAudited()` with the reason, and [`AuditCoverageTest`](../tests/Feature/Admin/AuditCoverageTest.php) fails when a model in `app/Models` is in neither list. That test is the answer to "will the next screen be recorded?": adding a model asks the question once, when it is added.
- **The change is not a model being saved.** A decision on an enrolment and a trainer's capability are rows written straight into a table, so [`DecideEnrollment`](../app/Services/DecideEnrollment.php) and the trainer form record those lines where the change is made. Those two are the only paths to those rows, which is what keeps the record complete.

The record is written for the admin guard only. A student's own pages, the trainer's workspace and the payment gateway's callback save models too; with no admin signed in, [`AuditLog::record()`](../app/Services/AuditLog.php) writes nothing.

## What a row holds

| Column | What it is |
| --- | --- |
| `admin_id`, `admin_name` | Who did it. The name is a copy, so a deleted account still reads. There is no foreign key on the id on purpose: the entry that records a deletion has to outlive the row it names. |
| `action` | What kind of change: `created`, `updated`, `deleted`, `archived`, `unarchived`, `review_published`, `review_rejected`, `enrollment_approved`, `enrollment_rejected`, `enrollment_assigned`, `enrollment_removed`, `permission_granted`, `permission_revoked`, `password_changed`. |
| `subject_type`, `subject_id`, `subject_label` | What it was done to, and what that record was called at the time. The label is a copy, for the same reason the admin name is. |
| `changes` | JSON: field => `{"old": ..., "new": ...}`. A created row lists what it was created with, a deleted row lists what went, and an edited row lists only the fields that moved. |
| `ip` | Where the change came from. |
| `created_at` | When. There is no `updated_at`, because there is no update. |

A password is recorded as changed, never as either value: the hash of a password is a credential. A stored photo, logo or favicon file name is left out for a different reason: the generated name tells a reader nothing, while "the photo changed" is the fact worth having.

## What it cannot do

- No route writes, changes or removes an entry. `/dashboard/activity` is a GET and nothing else, and `AuditEntry` throws on an update or a delete (`AppendOnlyRecord`). `AuditLogTest` checks both, including that no route on that address takes another method.
- It cannot be switched off. There is no setting, no configuration flag and no column that says whether a change is recorded: if an admin did it, it is written.
- It does not replace the deletion history. `enrollment_removals` still records a removal on the student's page; the log adds the line that says an admin did it.
- A query built by hand (`AuditEntry::query()->delete()`) bypasses the model guard. Nothing in the application builds one: the guard is on the model, and the coverage test is what keeps the writing honest.

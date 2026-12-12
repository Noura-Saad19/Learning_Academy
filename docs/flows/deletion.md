# Deletion and withdrawal

The current admin actions for categories, trainers, courses and students are **hard deletes**, not archival actions. No archive/restore routes or enrolment removal log exist in this version.

| Action | What it does |
| --- | --- |
| Admin deletes category or trainer | Calls `delete()` on the record. A course still referencing it prevents deletion when foreign keys are enforced. |
| Admin deletes course or student | Calls `delete()` on the record. An existing `course_student` row referencing it prevents deletion when foreign keys are enforced. |
| Verified student cancels a pending request | Deletes that student's pivot row for that course. Other students' rows are outside this scope; decided rows cannot be withdrawn here. |
| Admin rejects a request | Changes the pivot to `reject` rather than removing it. There is no dedicated admin route that detaches an existing enrolment. |

The current admin course and trainer handlers attempt to remove the record's photo before deleting the row, so a failed database delete can leave a record without its photo. There is no deletion or withdrawal email from these handlers. Rejecting an enrolment is a separate decision and does send the [decision email](enrolment.md#email) when it changes the state.

Source: [admin controllers](../../app/Http/Controllers/Admin), [student enrolment controller](../../app/Http/Controllers/Student/EnrollmentController.php) and [migration-defined foreign keys](../data-model.md#relationships-and-integrity).

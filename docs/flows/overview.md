# The key numbers page

`/dashboard/kpis` answers "how is the academy doing" on one screen: the money,
the people, the places, and who has gone quiet. It reads and nothing else, and
every figure names the period and the record it was counted from.

`App\Support\KpiReport` does the reading. The money is not recomputed there:
`KpiReport::money()` returns `App\Support\RevenueReport::totals()` for the same
period, so this page and the revenue report can never disagree about the same
money.

## The headline numbers, and why those

| Figure | Where it comes from | Why it is on the page |
| --- | --- | --- |
| Came in | `payments`, through the revenue report | The one number an owner looks for first |
| Still owed | `payments`, unpaid with a working link and a held place, right now | Money that can still be chased today |
| New students | `students.created_at` inside the period | Whether anyone is finding the academy |
| Places asked for | `course_student.created_at` inside the period, by answer | The demand behind those new accounts |

Four cards, not twelve: a wall of numbers is read by nobody, and every extra
card is another figure that has to be defended.

## The period

The page defaults to this month, the same default the revenue report uses, so
the two pages open on the same period and their money reads the same. The
dates can be changed in the address bar, and the three shortcuts above them
(this month, last month, this year) are the revenue report's own.

"Still owed" is the exception: it is what is owed right now, not over the
period, because a debt does not stop existing when the month turns. The card
says so.

## Places

A place is taken by a student who is on the course (`course_student.status` is
`approve`), or by a request that is still holding one while it waits to be paid
for (a pending request whose payment is unpaid, has no expiry, and whose hold
has not run out). That is the same rule `Course::hasRoomForAnotherStudent()`
uses to refuse the next student, so "full" on this page means what it means on
the course page.

Requests that are waiting and holding nothing are counted apart, as waiting for
an answer, and each course's waiting count links to the enrolment queue already
filtered to that course.

## Activity

The site records no sign-ins, so activity is not guessed at. A student's last
action is the latest of the dated rows only they can write:

- a place asked for (`course_student.created_at`)
- a payment made (`payments.paid_at`)
- a review written (`reviews.created_at`)
- their notifications opened (`notifications.read_at`, which is set when they
  open that page)

Editing a student row does not count, because the academy edits those too.

| Bucket | Rule |
| --- | --- |
| Active | a recorded action within `KpiReport::QUIET_AFTER_DAYS` (60 days) |
| Quiet | nothing recorded for longer, or nothing since they joined |
| New, nothing yet | joined inside the window and has not acted yet |

Archived students are left out of all three: they are off the working lists,
and the dashboard home already reports how many there are.

## What is deliberately not here

- Attendance, lesson progress and certificates. The database this page reads
  holds no rows for them, and a card reading zero would look like a fact
  rather than a gap.
- Targets and growth percentages. There are no targets stored to compare
  against, and a percentage over a handful of payments says less than the two
  numbers it is made of.
- Revenue per course and per trainer, and coupon usage. The revenue report
  already answers those, and repeating them here would give the same number
  two homes to drift apart in.

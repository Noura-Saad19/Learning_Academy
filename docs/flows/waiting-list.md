# The waiting list in front of a full course

A course can say how many students it takes. When it is full, nobody is turned away: a student asks to be told when a place opens, and their name goes to the back of that course's queue. When a place opens it is held for the person who has waited longest, for a fixed number of hours, and only then does it go to the next person.

## What a student does

| Step | Where | What happens |
| --- | --- | --- |
| Join | The course page, or the waiting-list section of their own enrollments | One row per student per course, at the back of the queue. Joining twice leaves one place. |
| Leave | The same two places | The row ends as `left`. Leaving an offer gives the place back at once. |
| Take a place | The offer: the course page, their enrollments, or the link in the message | The offer is closed and an ordinary enrolment request is written by `App\Services\DecideEnrollment`, with its payment row and the student's copy of the request. |

A full course is the only way into its queue. With a place free the student asks for the place itself, which is the path that already exists. A student who already has a request for the course is told so instead of being written into a second queue for the same thing, and a student in the queue is not given a request as well: one line per student per course, whichever way they got into it.

## What frees a place, and how the front of the queue hears about it

A place is freed by one of five things, and each of them offers the place at the moment it happens, inside the same flow:

| What happened | Where it calls `WaitingList::offerNextPlaces()` |
| --- | --- |
| A student was removed from the course, by an admin, a trainer or themselves | `App\Services\RemoveEnrollment` |
| A request still waiting for an answer was withdrawn | `App\Services\RemoveEnrollment::cancelByStudent` |
| A request was rejected while it held a place | `App\Services\DecideEnrollment::handle` |
| A payment window ran out and the hold was released | `App\Services\Payments\ReleaseExpiredHolds` |
| The course's capacity was raised | `App\Http\Controllers\Admin\CourseController::update` |

Underneath all five is `academy:offer-waiting-places`, scheduled every five minutes. It closes the offers that have run out and offers every free place to the front of each queue, so a place freed by a path that does not ask (an import, a fix run by hand, a screen added later) still reaches the right person, and a queue never stalls on somebody who stopped answering. An admin can also offer the next place by hand from the dashboard.

## The offer

- It lasts `services.waiting_list.offer_hours` hours (48 by default, `WAITING_LIST_OFFER_HOURS`). The deadline is in the notice, in the reader's own language and time.
- While it lasts the place is taken: `Course::hasRoomForAnotherStudent()` counts live offers beside approved students and paid-for holds, so another student asking, and an admin approving a request that arrived when the course was full, both find the course full. The course page says "full" for the same reason.
- The student hears about it in the bell and by mail (`App\Notifications\PlaceOffered`), and sees it on the course page and in their own enrollments.
- If it runs out, the row ends as `lapsed`, the student is told (`App\Notifications\WaitingListEnded`), and the place goes to the next person. The offer cannot be taken afterwards. A lapsed student can join again from the course page, which puts them behind everybody who joined while they were out.

## The queue in the dashboard

`/dashboard/waiting-list` lists each course with a queue, and the people in it in the order they will be offered a place. It says how each of them joined (the course page or their own enrollments), what state they are in, and when an offer runs out. The tabs narrow the list to the queue, the offers that ran out, the people taken off it, and the places taken. Two actions are there: offer the next place, and take somebody off the queue (which tells them, and gives back any place they were holding).

## Code

| File | What it is |
| --- | --- |
| `app/Models/WaitingListEntry.php` | One row: the state, the order (`joined_at`), the source, the offer and its deadline |
| `app/Services/WaitingList/WaitingList.php` | Every rule: join, leave, claim, offer the next place, lapse an offer that ran out, take somebody off |
| `app/Http/Controllers/Student/WaitingListController.php` | The student's three POSTs |
| `app/Http/Controllers/Admin/WaitingListController.php` | The dashboard page and its two actions |
| `app/Console/Commands/OfferWaitingPlaces.php` | The sweep: lapse, then offer |
| `app/Notifications/PlaceOffered.php`, `WaitingListEnded.php` | The two notices, bell row and mail |

# Money: fees, coupons and the revenue report

A place is paid for through one path, and every part of the dashboard that
touches money reads that path rather than keeping a second opinion about it.

## The path a fee takes

1. A student asks for a place. `App\Services\DecideEnrollment` writes the
   enrolment row and, in the same transaction,
   `App\Services\Payments\RecordPayment` writes the payment: unpaid, with the
   fee copied from the course and the currency from the academy settings.
2. The amount comes from `App\Support\CourseFee`, which is the only place a
   price is worked out. It multiplies the course fee by a hundred (the column
   holds the currency's smallest unit) and takes off whatever a coupon takes
   off.
3. The student opens the signed link in the email. `payments.show` prints the
   fee, the coupon if there is one, and the amount due. The link is the
   credential: it is signed and it expires, so the pay pages carry no guard.
4. `payments.pay` asks Paymob for an intention for `amountInMinorUnits()` -
   whatever is on the payment row, which is the discounted amount when a code
   is on it.
5. Only the signed callback at `payments.webhook` marks money as taken. It
   refuses a callback whose `amount_cents` is not the amount stored on the
   payment, so a code cannot be applied after the fact and a callback for the
   old fee cannot settle a discounted one.
6. `App\Services\Payments\SettlePayment` is the single place a payment's state
   changes, whichever way it is reached.

## Coupons

A coupon is a rule, not a price. It says how much comes off and when it may be
used; the amount still comes from `CourseFee`.

- **Applying.** `App\Services\Payments\ApplyCoupon` puts a code on an existing
  payment from the pay page. It answers with a reason rather than throwing,
  because every refusal is a sentence the page prints.
- **One per payment.** The unique index on `coupon_redemptions.payment_id` says
  so as well as the service, so two codes cannot stack even under a race.
- **What a code refuses.** A stopped code, one whose window has not opened or
  has closed, one for another course, one that has run out, one this student
  already used, one on a payment that is already settled, and one that would
  cover the whole fee - a charge of nothing cannot go through the gateway, so
  that student is enrolled by hand instead.
- **Uses.** A use counts while its payment is paid, refunded, or unpaid with a
  working link. A payment that was abandoned gives its use back, so a student
  who never paid does not spend the academy's last one.
- **Taking it off.** Removing a code restores the exact amount it took, read
  from the redemption rather than recalculated, and frees the use.
- **Stopping, not deleting.** A code with uses on it is stopped, so the money it
  took off stays readable beside the payments it discounted. Only a code nobody
  used can be deleted.

## The revenue report

`App\Support\RevenueReport` reads the payments table over a period and keeps
three kinds of money apart:

| Number | What it means |
| --- | --- |
| Collected | Everything that came in during the period, refunded or not |
| Refunded | The part of it the academy gave back |
| Kept | Collected minus refunded |
| Still owed | Unpaid payments that can still be paid: the link works and the place is held |
| Ran out | Unpaid payments nobody can pay any more, which need a new link before they are chased |
| Given off with codes | What coupons took off the fees that were paid in the period |

The page (`/dashboard/revenue`) shows those totals, then the same numbers per
course and per trainer. Money is attributed to the period it was paid in, so a
month always reads the same whenever it is opened.

## Where the rules live

| Concern | Class |
| --- | --- |
| What a place costs | `App\Support\CourseFee` |
| How an amount is written | `App\Support\Money` |
| Whether a code may be used, and what it changes | `App\Services\Payments\ApplyCoupon` |
| When a payment becomes paid, failed or refunded | `App\Services\Payments\SettlePayment` |
| What the academy earned | `App\Support\RevenueReport` |
| The currency, the hold and the link window | `App\Support\PaymentRules` |

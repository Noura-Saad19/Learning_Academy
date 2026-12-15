<?php

/*
 * The mail the application sends. Each message is written for one reader, and
 * the reader's own language is what it arrives in.
 */

return [

    'titles' => [
        'decision' => 'Enrollment decision',
        'submitted' => 'Enrollment request received',
        'new_request' => 'New enrollment request',
        'verify' => 'Verify your email address',
        'course_message' => 'A message from your trainer',
        'removed' => 'Enrollment removed',
        'review' => 'Your review',
        'trainer_reset' => 'Set your trainer password',
        'review_awaiting' => 'A review is waiting for moderation',
        'payment_received' => 'Payment received',
        'payment_received_admin' => 'A payment came in',
        'payment_failed' => 'Payment not completed',
        'payment_link_expired' => 'Payment link expired',
        'enrolment_closed_by_expiry' => 'Your place was released',
        'place_offered' => 'A place opened',
        'waiting_list_ended' => 'Waiting list update',
    ],

    'subjects' => [
        'course_went_quiet' => 'Your course is waiting for you',
        'contact_reply' => 'A reply from the academy',
        'course_question' => 'A new question on :course',
        'course_answer' => 'A new answer on :course',
        'payment_refunded' => 'Refund for :course',
        'decision_approved' => 'Your enrollment in :course is approved',
        'decision_rejected' => 'Your enrollment in :course was not approved',
        'submitted' => 'We received your enrollment request for :course',
        'new_request' => 'New enrollment request: :course',
        'verify' => 'Verify your email address',
        'removed' => 'You were removed from :course',
        'removed_from_roster' => 'A student left your roster: :course',
        'review_published' => 'Your review of :course is published',
        'review_rejected' => 'Your review of :course was not published',
        'reset_password' => 'Set a new password',
        'set_password' => 'Set your password',
        'trainer_reset' => 'Set your :academy trainer password',
        'review_awaiting' => 'A review of :course is waiting for moderation',
        'payment_received' => 'Your payment for :course went through',
        'payment_received_admin' => 'A payment came in for :course',
        'payment_failed' => 'Your payment for :course did not go through',
        'payment_link_expired' => 'Your payment link for :course has expired',
        'enrolment_closed_by_expiry' => 'Your place on :course was released',
        'place_offered' => 'A place opened on :course',
        'waiting_list_ended' => 'Your place in the waiting list for :course ended',
    ],

    'greeting' => 'Hello :name,',

    // The frame around a trainer's own words, sent to a course roster.
    'course_message' => [
        'course' => 'About your course: :course',
    ],

    'thanks' => 'Thanks,',

    // Why this message reached its reader: the footer says it once, in one
    // line, so nobody has to wonder whether it was meant for them.
    'reason' => [
        'verify' => 'You are getting this because this address was used to open a student account.',
        'reset_password' => 'You are getting this because a new password was asked for on this student account.',
        'set_password' => 'You are getting this because the academy opened a student account for you on this address.',
        'submitted' => 'You are getting this because you asked for a place on a course.',
        'decision' => 'You are getting this because the academy answered your request for a place on a course.',
        'new_request' => 'You are getting this because a student asked for a place on a course.',
        'course_message' => 'You are getting this because you are enrolled on this course.',
        'trainer_reset' => 'You are getting this because a new password was asked for on your trainer account.',
        'review_awaiting' => 'You are getting this because you moderate the reviews students write.',
        'payment_received' => 'You are getting this because a payment was made for a place on a course.',
        'payment_received_admin' => 'You are getting this because you administer the academy.',
        'payment_failed' => 'You are getting this because a payment for a place on a course did not go through.',
        'payment_link_expired' => 'You are getting this because the payment link we emailed has expired.',
        'enrolment_closed_by_expiry' => 'You are getting this because the place we were holding for you went back to the course.',
        'place_offered' => 'You are getting this because you asked to be told when a place opens on this course.',
        'waiting_list_ended' => 'You are getting this because you joined the waiting list for this course.',
    ],

    'decision' => [
        'approved_before' => 'Good news: your enrollment in',
        // The leading space is the word space before the sentence goes on;
        // Arabic carries its own comma instead.
        'approved_after' => ' is approved. We will be in touch with the schedule.',
        'rejected_before' => 'We are sorry: your request to enroll in',
        'rejected_after' => 'was not approved this time. You are welcome to ask about another course.',
        'reason' => 'The reason given: :reason',
        'rejected_after' => ' was not approved this time. You are welcome to ask about another course.',
    ],

    'submitted' => [
        'received_before' => 'We received your request to enroll in',
        'received_after' => '.',
        'next' => 'Our team answers requests by hand, so you will get another email as soon as there is an answer. You can also follow the request from your account.',
        'fee' => 'Course fee: :price',
        'fee_label' => 'Course fee:',
        'pay_intro' => 'The fee is due now, and it is what holds your place:',
        'pay_button' => 'Pay :amount',
        'pay_amount' => 'Amount due: :amount',
        'pay_lifetime' => 'The link works for :hours hours. Paying it does not approve the request on its own; the academy still answers it.',
        'pay_note' => 'If the button does not work, copy this link into your browser:',
        'pay_ignore' => 'If you have already paid, you can ignore this message.',
    ],

    'new_request' => [
        'intro' => 'A new enrollment request came in.',
        'student' => 'Student: :name',
        'email' => 'Email: :email',
        'speciality' => 'Speciality: :speciality',
        'course' => 'Course: :name',
        'fee' => 'Course fee: :price',
        'fee_label' => 'Course fee:',
        'payment' => 'Payment: :state',
        'payment_amount' => 'Amount due: :amount',
        'action' => 'Approve or reject it from the student page in the dashboard.',
        'trainer_action' => 'Open the course in your workspace to approve or reject it.',
    ],

    'removal' => [
        'student_intro' => 'Your enrollment on this course has ended:',
        'trainer_intro' => ':student is no longer on the roster for :course.',
        'by' => 'Ended by: :name',
        'student_next' => 'The place is free for someone else now. If you did not expect this, reply to this email and the academy will look into it.',
        'trainer_next' => 'The place is free again, so another student can be approved for it.',
    ],

    'review' => [
        'published_before' => 'Your review of',
        'published_after' => 'is published.',
        'published_next' => 'It is on the course page now, under the other reviews.',
        'rejected_before' => 'Your review of',
        'rejected_after' => 'was not published this time.',
        'rejected_reason_label' => 'The academy\'s reason',
        'rejected_next' => 'It is closed to editing now. If you want to say something about the course, write to the academy.',
    ],

    'verify' => [
        'intro' => 'Confirm that this address belongs to you and your student account is ready.',
        'button' => 'Verify my email address',
        'lifetime' => 'The link works for :hours hours. If it has expired, ask for a new one from the verification page.',
        'ignore' => 'If you did not create this account, ignore this email and nothing will happen.',
    ],


    // A student the academy wrote by hand: the account has no password until
    // its owner sets one from this link.
    'set_password' => [
        'title' => 'Set your password',
        'intro' => 'The academy opened a student account for you on this address. Choose a password below, and it is yours to use from now on.',
        'button' => 'Set my password',
        'lifetime' => 'The link works once, and for :hours hours. If it has expired, ask the academy to send another one.',
        'ignore' => 'If you were not expecting this, ignore this email: the account stays closed until a password is set.',
        'thanks' => 'Thanks,',
    ],

    'reset_password' => [
        'title' => 'Set a new password',
        'intro' => 'Someone asked to set a new password for the student account on this address. If that was you, choose one below.',
        'button' => 'Set a new password',
        'lifetime' => 'The link works once, and for :hours hour. If it has expired, ask for another one from the login page.',
        'ignore' => 'If this was not you, ignore this email: your password stays as it is.',
        'thanks' => 'Thanks,',
    ],

    'review_awaiting' => [
        'intro' => 'A student wrote a review of this course, and it is waiting for an admin to read it.',
        'student' => 'Student: :name',
        'email' => 'Email: :email',
        'course' => 'Course: :name',
        'rating' => 'Rating: :rating out of 5',
        'body' => 'The review:',
        'action' => 'Publish or reject it from the reviews queue in the dashboard.',
    ],

    'payment_received' => [
        'student_intro' => 'Your payment went through.',
        'student_next' => 'Nothing more is needed from you. The academy still answers the request itself, and that answer is about the place, not about the money.',
        'admin_intro' => 'A payment came in for a place on this course.',
        'admin_next' => 'The fee is recorded on the request, so answer it from the request queue in the dashboard.',
        'student' => 'Student: :name',
        'course' => 'Course: :name',
        'amount' => 'Amount: :amount',
        'paid_at' => 'Paid at: :date',
    ],

    'payment_failed' => [
        'intro' => 'The payment for your place on this course did not go through, so nothing was taken.',
        'next' => 'Open your enrollments to see the request and try the link again, or contact the academy if it keeps failing.',
        'amount' => 'Amount that was attempted: :amount',
    ],

    'enrolment_closed_by_expiry' => [
        'intro' => 'The link we sent for your place on :course was not paid within its time, so the place went back to the course and your request is closed.',
        'next' => 'If you still want the place, ask for it again from the course page. If the site has given you every link it allows, write to the academy and they will open it for you.',
    ],

    'payment_link_expired' => [
        'intro' => 'The payment link we emailed you for this course has expired, so it cannot be used any more.',
        'next' => 'Open your enrollments to see the request, or contact the academy for a new link.',
        'amount' => 'Amount due: :amount',
    ],

    'trainer_reset' => [
        'intro' => 'A password link was requested for your trainer account.',
        'button' => 'Set trainer password',
        'lifetime' => 'This link expires in :minutes minutes and can be used once.',
        'ignore' => 'If you did not expect this email, you can ignore it.',
    ],

    // A place that opened on a course the student was waiting for.
    'place_offered' => [
        'intro_before' => 'A place has opened on',
        'intro_after' => '.',
        'deadline_label' => 'Held for you until',
        'next' => 'Open your enrollments and take the place. Paying the fee is what keeps it.',
        'button' => 'Open my enrollments',
        'lifetime' => 'The place is held for :hours hours, and then it goes to the next person in the queue.',
    ],

    // The end of a place in a queue: the offer ran out, or the academy took the
    // student off the list.
    'waiting_list_ended' => [
        'lapsed_before' => 'The place that opened on',
        'lapsed_after' => ' was held for you until the deadline and then went to the next person in the queue.',
        'lapsed_next' => 'You can join the waiting list again from the course page.',
        'removed_before' => 'The academy took you off the waiting list for',
        'removed_after' => '.',
        'removed_next' => 'You can join it again from the course page.',
        'button' => 'Open the course page',
    ],

    // The refund mail.
    'refunded' => [
        'hello' => 'Hello :name,',
        'body' => 'We have returned :amount for :course, by :method.',
        'document' => 'The document recording this refund is number :number. Keep it with your records.',
        'closing' => 'If anything about this refund does not match what you expected, reply to this message and the academy will look at it.',
    ],
    'contact_reply' => [
        'not_yours' => 'If you did not write to the academy, you can ignore this message; nothing else will follow.',
        'original' => 'Your message, :subject:',
    ],

];

<?php

/*
 * The bell and the notifications page.
 *
 * The page's own wording is here. The sentences a notification carries are not:
 * they are written into the row when the notice is created, already in the
 * reader's language, so a notice says the same thing however the site is set
 * when it is opened.
 */

return [

    'page' => [
        'title' => 'Notifications',
        'eyebrow' => 'Your notices',
        'meta_description' => 'What the academy has told you, newest first.',
        'intro' => 'Everything the academy has told you, newest first.',
        'empty' => 'Nothing here yet. When something happens that concerns you, it shows up here.',
        'read_note' => 'Opening this page marks the notices on it as read.',
        'mark_all_read' => 'Mark all as read',
        'all_read' => 'All your notifications are marked as read.',
        'new' => 'New',
        'bell' => 'Notifications',
        'bell_count' => 'Notifications, :count unread',
        'show_all' => 'Show all notifications',
        'unread_count' => ':count unread',
        'empty_short' => 'Nothing yet.',
    ],

    'enrollment_requested' => [
        'trainer_title' => 'A place was requested on :course',
        'admin_title' => 'New request for :course',
        'body' => ':student asked for a place on :course.',
    ],

    'enrollment_decided' => [
        'approved_title' => 'Your place on :course is confirmed',
        'rejected_title' => 'Your request for :course was not approved',
        'approved_body' => 'The academy approved your request. The course is in your enrollments.',
        'rejected_body' => 'The academy answered your request. You are welcome to ask about another course.',
    ],

    'enrollment_removed' => [
        'student_title' => 'You were removed from :course',
        'student_body' => ':by ended your enrollment on this course.',
        'trainer_title' => ':student was removed from :course',
        'trainer_body' => ':student is no longer on the roster for :course.',
        'by_the_academy' => 'The academy',
    ],

    'review_published' => [
        'title' => 'Your review of :course is published',
        'body' => 'It is on the course page now, for anyone reading about the course.',
    ],

    'review_rejected' => [
        'title' => 'Your review of :course was not published',
        'body' => 'It is closed to editing now. If you want to say something about the course, write to the academy.',
        'body_with_reason' => 'It is closed to editing now. The academy\'s reason: :reason',
    ],

    'review_awaiting_moderation' => [
        'title' => 'A review of :course is waiting for moderation',
        'body' => ':student wrote a review of :course. It is in the moderation queue.',
    ],

    'payment_received' => [
        'student_title' => 'Your payment for :course went through',
        'student_body' => 'We received :amount. The academy can see it on your request.',
        'admin_title' => 'A payment came in for :course',
        'admin_body' => ':student paid :amount for :course.',
    ],

    'payment_failed' => [
        'title' => 'Your payment for :course did not go through',
        'body' => 'Nothing was taken. You can open your enrollments and try again.',
    ],

    'enrolment_closed_by_expiry' => [
        'title' => 'Your place on :course was released',
        'body' => 'The link we sent was not paid within its time, so the place went back to the course and your request is closed. You can ask for the place again from the course page.',
    ],

    'payment_link_expired' => [
        'title' => 'The payment link for :course has expired',
        'body' => 'That link no longer works. Open your enrollments to ask the academy for a new one.',
    ],

    'trainer_reset' => [
        'title' => 'A new password was asked for on your account',
        'body' => 'If this was you, use the link in the email we sent. If not, you can ignore this notice.',
    ],

    // A place opened on a course this student was waiting for, and the two ways
    // that place can end without them taking it.
    'waiting_list' => [
        'offered_title' => 'A place opened on :course',
        'offered_body' => 'It is held for you until :deadline. Take it from your enrollments before then.',
        'lapsed_title' => 'Your offer for :course ended',
        'lapsed_body' => 'The place was held for you until the deadline and then went to the next person in the queue. You can join the waiting list again from the course page.',
        'removed_title' => 'You were taken off the waiting list for :course',
        'removed_body' => 'You can join it again from the course page.',
    ],


    // The money came back.
    'payment_refunded' => [
        'title' => 'Your payment for :course was refunded',
        'body' => 'We returned :amount by :method. The document recording it is :number.',
    ],
    'course_question_asked' => [
        'title' => ':course has a new question',
        'mail_line' => 'A student asked this on :course.',
    ],
    'course_question_answered' => [
        'title' => 'Your question on :course was answered',
        'mail_line' => 'The answer to your question on :course is on the course page.',
    ],
    'contact_reply' => [
        'title' => 'The academy answered your message',
        'mail_line' => 'Here is the answer to the message you sent the academy.',
    ],

    'course_went_quiet' => [
        'title' => 'Your course is waiting for you: :course',
        'mail_line' => 'Hello :name, your lessons on :course are still there.',
        'action' => 'Open the course',
        'mail_footer' => 'No need to reply to this: the course page is where you pick up.',
    ],

];

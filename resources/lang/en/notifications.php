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
        'body' => 'You can edit it and send it again from your enrollments.',
    ],

];

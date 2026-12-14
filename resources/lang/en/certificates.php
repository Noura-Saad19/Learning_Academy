<?php

/*
 * Certificates: the paper a student earns by finishing a course, the page that
 * shows it, the page anybody can check it on, and the trainer's record of what
 * a course has handed out.
 */

return [

    // The student area's menu entry, beside "my enrolments".
    'nav' => 'My certificates',

    'meta' => [
        'index' => 'The certificates you earned by finishing a course, with the code anyone can check them by.',
        'show' => 'Your certificate for :course, with its code and a download.',
        'verify' => 'Check whether a certificate is genuine by typing the code printed on it. No account is needed.',
    ],

    'ready' => 'You finished every lesson on this course, so your certificate is ready.',

    'state' => [
        'valid' => 'Valid',
        'withdrawn' => 'Withdrawn',
        'superseded' => 'Replaced by a newer certificate',
    ],

    'index' => [
        'heading' => 'My certificates',
        'intro' => 'A certificate is issued when you finish every lesson of a course. Open one to download it, or to send its code to whoever wants to check it.',
        'empty_title' => 'No certificates yet',
        'empty_body' => 'Finish all the lessons of a course and its certificate appears here.',
        'column_course' => 'Course',
        'column_issued' => 'Issued',
        'column_lessons' => 'Lessons',
        'column_code' => 'Certificate code',
        'column_state' => 'State',
        'open' => 'Open the certificate',
        'view_enrolments' => 'My enrolments',
    ],

    'show' => [
        'heading' => 'Certificate',
        'download' => 'Download as PDF',
        'code_label' => 'Certificate code',
        'verify_hint' => 'Anyone can check this certificate with its code, without an account.',
        'verify_link' => 'Open the verification page',
        'back' => 'All my certificates',
        'withdrawn_note' => 'This certificate was withdrawn on :date, because a lesson you had finished is marked unfinished again. Finish the lessons again and it comes back, with the same code.',
        'superseded_note' => 'This certificate covers :lessons lessons. The course has since grown to :now lessons and you finished those too, so a newer certificate replaced it. This one still describes what it certified.',
        'course_grown_note' => 'The course now has :now lessons. This certificate covers the :lessons it had when you earned it.',
    ],

    /*
     * The sheet itself. Both the page and the PDF draw these words, so a
     * certificate reads the same on screen as it does on paper.
     */
    'document' => [
        'title' => 'Certificate of completion',
        'subtitle' => 'Issued by :academy',
        'awarded_to' => 'Awarded to',
        'body' => 'for successfully completing the course :course',
        'lessons' => 'Lessons completed: :count',
        'issued' => 'Issued on :date',
        'code' => 'Certificate code',
        'verify' => 'Check it at :url',
    ],

    'verify' => [
        'heading' => 'Check a certificate',
        'intro' => 'Type the code printed at the bottom of the certificate. You do not need an account.',
        'label' => 'Certificate code',
        'placeholder' => '7K3M-9QXF-2BWT',
        'submit' => 'Check the code',
        'genuine_title' => 'This certificate is genuine',
        'genuine_body' => ':academy issued this certificate to :student for finishing :course on :date.',
        'withdrawn_title' => 'This certificate was withdrawn',
        'withdrawn_body' => 'It was issued to :student for :course on :date, and withdrawn on :withdrawn because the course is no longer finished. Do not rely on it.',
        'superseded_title' => 'This certificate was replaced',
        'superseded_body' => 'It was issued to :student for :course on :date. The course later grew to :now lessons, the student finished those too, and a newer certificate took over. This one still describes what it certified.',
        'grown_note' => 'The course has :now lessons now; this certificate covered :lessons.',
        'student' => 'Student',
        'course' => 'Course',
        'academy' => 'Academy',
        'code' => 'Code',
        'state' => 'State',
        'issued' => 'Issued',
        'lessons' => 'Lessons covered',
        'not_found_title' => 'No certificate with this code',
        'not_found_body' => 'Nothing was issued under :code. Check the code against the paper: it is twelve characters, printed in three groups of four.',
        'try_again' => 'Try another code',
    ],

    'trainer' => [
        'meta_title' => 'Issued certificates',
        'heading' => 'Certificates issued',
        'intro' => 'The students issue these themselves: one appears when somebody finishes every lesson on this course. You cannot issue a certificate, and nothing here withdraws one except the student marking a lesson unfinished again.',
        'count' => 'Issued: :count',
        'empty' => 'No certificate has been issued on this course yet.',
        'column_student' => 'Student',
        'column_issued' => 'Issued',
        'column_lessons' => 'Lessons',
        'column_code' => 'Code',
        'column_state' => 'State',
        'verify' => 'Check it',
        'back' => 'Back to the course',
    ],

];

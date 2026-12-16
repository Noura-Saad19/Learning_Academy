<?php

/*
 * The public site: header, homepage, contact page, category listing, course
 * page and footer.
 */

return [

    /*
     * The words a search result shows. :academy is the academy's own name, from
     * the settings the dashboard edits.
     */
    'meta' => [
        'home' => ':academy in Giza, Egypt: browse our courses by category, meet the trainer behind each one, and request a place on the course you want. The academy answers every request by email.',
        'contact' => 'Contact :academy in Giza: our address, phone number and working hours, with a form to send us a message.',
        'category' => 'Courses in :category at :academy: what each one covers, who teaches it and its fee, with a form to request a place.',
        'course' => ':course with :trainer at :academy. :summary',
    ],

    'nav' => [
        'home' => 'Home',
        'courses' => 'Courses',
        'contact' => 'Contact',
        'my_enrollments' => 'My Enrollments',
        'my_profile' => 'My Profile',
        'notifications' => 'Notifications',
        'login' => 'Login',
        'login_student' => 'Student',
        'login_trainer' => 'Trainer',
        'login_admin' => 'Admin',
        'toggle' => 'Toggle navigation',
        'main' => 'Main menu',
    ],

    'home' => [
        'feature_title' => 'Awesome<br>Feature',
        'steps_title' => 'How it <br> works',
        'steps_intro' => 'Three steps, and a person at the academy answers every request.',
        'step_browse' => 'Browse the courses',
        'step_browse_desc' => 'Each course page shows its category, its trainer and its fee, so you can compare before you ask for a place.',
        'step_request' => 'Send a request',
        'step_request_desc' => 'Make an account, then send your request from the course page. We ask for your name and speciality, and the answer goes to the email you signed up with.',
        'step_answer' => 'Get the answer by email',
        'step_answer_desc' => 'The academy approves or declines each request and emails you either way. Approved means you are enrolled on that course.',
        'feature_intro' => 'Set have great you male grass yielding an yielding first their you\'re have called the abundantly fruit were man',
        'feature_future' => 'Better Future',
        'feature_future_desc' => 'Set have great you male grasses yielding yielding first their to called deep abundantly Set have great you male',
        'feature_trainers' => 'Qualified Trainers',
        'feature_trainers_desc' => 'Set have great you male grasses yielding yielding first their to called deep abundantly Set have great you male',
        'feature_jobs' => 'Job Oppurtunity',
        'feature_jobs_desc' => 'Set have great you male grasses yielding yielding first their to called deep abundantly Set have great you male',
        'counter_courses' => 'All Courses',
        'counter_trainers' => 'All Trainers',
        'counter_students' => 'Verified Students',
        'courses_eyebrow' => 'just added',
        'courses_title' => 'Latest Courses',
        'conducted_by' => 'Conduct by:',
        'testimonials_eyebrow' => 'testimonials',
        'testimonials_title' => 'Happy Students',
    ],

    'footer' => [
        'hours_label' => 'Admin answers enquiries:',
        'about' => ':academy teaches short professional courses in Giza. Browse the courses, read what each one covers, and request a place on the one you want.',
        'about_second' => 'But when shot real her hamber her',
        'newsletter_title' => 'Newsletter',
        'newsletter_desc' => 'New courses and enrolment dates, straight to your inbox.',
        'newsletter_email' => 'Email address',
        'newsletter_subscribe' => 'Subscribe to the newsletter',
        'newsletter_failed' => 'The subscription didn\'t go through. Try again.',
        'contact_us' => 'Contact us',
        'address' => 'Address:',
        'phone' => 'Phone:',
        'email' => 'Email:',
        'rights' => 'All rights reserved',
        'copyright' => 'Copyright',
        'template_by' => 'This template is made with',
        'template_credit_prefix' => 'Template by ',
    ],

    'contact' => [
        'heading' => 'Contact us',
        'crumb_home' => 'Home',
        'title' => 'Get in Touch',
        'name' => 'Name',
        'email' => 'Email address',
        'subject' => 'Subject',
        'message' => 'Message',
        'send' => 'Send Message',
        'anytime' => 'Send us your query anytime!',
        // What the hours are for: a visitor should know they are the hours a
        // person answers, not the hours the building is open.
        'hours_note' => 'These are the hours the academy\'s admin answers students\' enquiries, on the phone and by email. A message sent outside them is answered on the next working day.',
        'failed' => 'The message didn\'t go through. Try again.',
        'invalid' => 'Please check the fields marked in red.',
    ],

    // The category listing, which is also the search page.
    'courses' => [
        'heading' => 'Our Courses',
        'crumb_home' => 'Homepage',
        'crumb_courses' => 'Courses',
        'eyebrow' => 'popular courses',
        'title' => 'Special Courses',
        'search_placeholder' => 'Search by course name',
        'all_trainers' => 'All trainers',
        'all_languages' => 'All languages',
        'search' => 'Search',
        'clear_filters' => 'Clear filters',
        'search_failed' => 'The search didn\'t go through. Try again.',
        'empty' => 'No course matches these filters yet.',
        'empty_category' => 'No courses are published in this category yet.',
        'conducted_by' => 'Conduct by:',
    ],

    // One course, with the enrolment form beside it.
    'course' => [
        // What the course covers, on the public page: how many lessons there
        // are, and the titles of the ones the trainer marked as a taster. The
        // content itself is behind the enrolment check and is never here.
        'lessons_heading' => 'What this course covers',
        'lessons_count' => ':count lesson|:count lessons',
        'lessons_preview_note' => 'Preview lessons (:count):|Preview lessons (:count):',
        'lessons_none' => 'The lesson list appears here once the trainer publishes it.',
        'lesson_preview_link' => 'Open the free preview',
        'lessons_locked_note' => 'The other lessons open once your place on the course is approved.',
        'heading' => 'Course Details',
        'crumb_home' => 'Homepage',
        'crumb_courses' => 'Courses',
        'trainer_name' => 'Trainer’s Name',
        'fee' => 'Course Fee',
        'places_unlimited' => 'Unlimited',
        'places_left' => 'Places left',
        'taught_in' => 'Taught in',
        'your_name' => 'Your name',
        'email' => 'Email address',
        'speciality' => 'Speciality',
        'enroll' => 'Enroll',
        'request_failed' => 'The request didn\'t go through. Try again.',
        'request_needs_account' => 'A place on a course is asked for from a student account, so the academy knows who is asking and where to send the answer.',
        'register_to_enroll' => 'Create an account to request a place',
        'login_to_enroll' => 'Sign in to request a place',
        'request_place' => 'Request a place',
        'my_requests' => 'My requests',
        'go_to_lessons' => 'Go to the lessons',
    ],

    'legal' => [
        'privacy_title' => 'Privacy policy',
        'terms_title' => 'Terms of use',
        'meta' => 'How :academy handles your information, and the terms of using this site.',
        'empty' => 'This page has not been written yet.',
        'draft_title' => 'Draft for the academy to review.',
        'draft_body' => 'This text describes what the application actually does, taken from its code, but it has not been checked by a lawyer. Read it, correct anything that does not match how the academy works, and have it reviewed before you rely on it.',
        'draft_link' => 'Edit the text in the settings',
    ],

];

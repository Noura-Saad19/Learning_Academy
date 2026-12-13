<?php

/*
 * The queue in front of a full course.
 *
 * A course that is full turns nobody away: the student asks to be told when a
 * place opens and their name goes to the back of that course's queue. These are
 * the words for every page and every action in that flow; the notice that goes
 * out when a place is offered is in notifications.php, and the mail it sends is
 * in emails.php.
 */

return [

    'course' => [
        'full_title' => 'This course is full',
        'full_body' => 'Every place is taken. Join the waiting list and we will email you as soon as one opens.',
        'guest_body' => 'Every place is taken. Create an account and join the waiting list to be told first when one opens.',
        'join' => 'Join the waiting list',
        'join_guest' => 'Register to join the waiting list',
        'in_queue_title' => 'You are on the waiting list',
        'position' => 'You are number :position in the queue.',
        'joined_on' => 'You joined on :date.',
        'leave' => 'Leave the waiting list',
        'offer_title' => 'A place has opened',
        'offer_body' => 'It is held for you until :deadline. Take it before then, or it goes to the next person in the queue.',
        'claim' => 'Take this place',
    ],

    'student' => [
        'heading' => 'Waiting lists',
        'th_place' => 'Place in the queue',
        'th_state' => 'State',
        'intro' => 'Courses that are full, and where you stand in line for each of them.',
        'position' => ':position of :total in the queue',
        'joined' => 'Joined :date',
        'held_until' => 'Held for you until :deadline',
        'claim' => 'Take the place',
        'leave' => 'Leave the queue',
        'open_course' => 'Open the course',
        'join_again' => 'Join again',
        'join_here' => 'Join the waiting list',
        'ended_on' => 'Ended :date',
    ],

    'states' => [
        'waiting' => 'Waiting',
        'offered' => 'Place offered',
        'claimed' => 'Place taken',
        'lapsed' => 'Offer ended',
        'left' => 'Left the queue',
    ],

    'sources' => [
        'course_page' => 'Course page',
        'enrollments' => 'Enrollments page',
    ],

    'flash' => [
        'joined' => 'You are on the waiting list for :course. We will email you when a place opens.',
        'left' => 'You are no longer on the waiting list for :course.',
        'claimed' => 'The place on :course is yours to pay for.',
    ],

    'errors' => [
        'not_full' => 'This course still has places, so ask for one instead of joining a waiting list.',
        'closed' => 'This course is not taking students at the moment.',
        'has_request' => 'You already have a request for this course.',
        'archived' => 'This account is closed, so it cannot join a waiting list.',
        'not_waiting' => 'You are not on this course\'s waiting list.',
        'offer_ended' => 'That offer has ended. Join the waiting list again to be told about the next place.',
        'no_offer' => 'There is no place being held for you on this course.',
        'in_queue' => 'You are on the waiting list for this course. We will email you when a place opens.',
    ],

];

<?php

/*
 * The price of a course: the range a category allows, and the sentence a refusal
 * prints. Kept out of the admin files because both forms that set a price read
 * it - the dashboard's course form today, and the trainer's form when it lands.
 */

return [

    'price_range_between' => 'between :min and :max',
    'price_range_at_least' => ':min or more',
    'price_range_at_most' => ':max or less',
    'price_out_of_range' => 'The academy allows a price :range for a course in this category.',
    'price_range_unknown' => 'That price is outside the range the academy allows for this category.',

    // The course photo, on both forms that carry one.
    'image_too_large' => 'That picture is larger than :max MB. Resize it and upload it again.',
    'image_too_wide' => 'That picture is larger than :max pixels on a side. Resize it and upload it again.',
    'image_not_a_photo' => 'The course picture has to be a JPEG or a PNG.',

];

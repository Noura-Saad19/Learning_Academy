<?php

namespace App\Rules;

use App\Support\ExternalVideo;
use Illuminate\Contracts\Validation\Rule;

/**
 * A lesson's external video address has to be a YouTube or Vimeo video.
 *
 * The form cannot decide that on its own: a text box that accepts anything would
 * put whatever a trainer typed into an iframe on a student's page. The address
 * is parsed by App\Support\ExternalVideo, the same reader the page uses to build
 * the embed, so what the form accepts and what the page can show are one rule.
 */
class VideoAddress implements Rule
{
    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return ExternalVideo::parse(is_string($value) ? $value : null) !== null;
    }

    /**
     * @return string
     */
    public function message()
    {
        return __('trainer.lessons.errors.video_address');
    }
}

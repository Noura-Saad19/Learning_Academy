<?php

use Illuminate\Support\ViewErrorBag;

if (! function_exists('form_old')) {
    /**
     * A value the form's own last submission carried back.
     *
     * old() reads one flash bag for the whole browser session, so a form in one
     * area prefills from any other area's failure: a trainer sign-in attempt
     * filled the student login's address, and a student profile save filled the
     * trainer profile's name. The input is only carried back when the page is
     * showing that area's own errors, which is the one case where it belongs to
     * the form being rendered. A field with nothing of its own to show keeps
     * the value the page gave it.
     */
    function form_old(string $area, string $key, $default = null)
    {
        $errors = session('errors');

        if (! $errors instanceof ViewErrorBag || $errors->getBag($area)->count() === 0) {
            return $default;
        }

        return old($key, $default);
    }
}

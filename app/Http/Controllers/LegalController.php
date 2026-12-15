<?php

namespace App\Http\Controllers;

use App\Support\Academy;

/**
 * The two pages the footer links to: the privacy policy and the terms.
 *
 * The words are the academy's and live in the settings row, so a sentence can be
 * corrected from the dashboard without a deploy. A page with nothing written in
 * it says so rather than showing a blank sheet, and while the text is still the
 * seeded draft the academy sees a line at the top that visitors do not.
 */
class LegalController extends Controller
{
    public function privacy()
    {
        return $this->page('privacy_policy', 'privacy');
    }

    public function terms()
    {
        return $this->page('terms', 'terms');
    }

    private function page(string $column, string $view)
    {
        $settings = Academy::settings();
        $arabic = app()->getLocale() === 'ar';

        $body = $arabic && filled($settings->{$column.'_ar'})
            ? $settings->{$column.'_ar'}
            : $settings->{$column};

        return view('front.legal.page', [
            'title' => __('front.legal.'.$view.'_title'),
            'body' => $body,
            'column' => $column,
            // Only the academy sees this: a visitor reads the page as it stands.
            'showDraftNotice' => auth('admin')->check(),
        ]);
    }
}

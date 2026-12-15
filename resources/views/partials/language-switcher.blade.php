{{--
    The language switcher.

    Two plain links, so it works with no JavaScript and the chosen language is
    a real address that can be bookmarked or shared. The current language is
    marked for assistive technology and the other one is the link.
--}}
@php
    $currentLocale = app()->getLocale();
    $otherLocale = $currentLocale === 'ar' ? 'en' : 'ar';
    $localeLabels = ['en' => 'English', 'ar' => 'العربية'];
    $localeNames = ['en' => __('common.languages.en'), 'ar' => __('common.languages.ar')];
    // Which area the click belongs to. It travels in the address so the switch
    // does not depend on the browser sending a referer.
    $area = \App\Http\Middleware\SetLocale::areaFor(request());
@endphp
<nav class="language-switcher" aria-label="{{ __('common.language') }}">
    <a class="language-switcher__link {{ $currentLocale === $otherLocale ? 'is-active' : '' }}"
       href="{{ route('language.switch', ['locale' => $otherLocale, 'area' => $area]) }}"
       hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}"
       title="{{ $localeNames[$otherLocale] }}">
        <span class="language-switcher__globe" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
                 stroke-linecap="round" stroke-linejoin="round" width="15" height="15">
                <circle cx="12" cy="12" r="9"/>
                <path d="M3.6 9h16.8M3.6 15h16.8"/>
                <path d="M12 3c2.2 2.4 3.4 5.5 3.4 9s-1.2 6.6-3.4 9c-2.2-2.4-3.4-5.5-3.4-9S9.8 5.4 12 3z"/>
            </svg>
        </span>
        <span>{{ $localeLabels[$otherLocale] }}</span>
    </a>
</nav>

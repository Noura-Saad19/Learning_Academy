# Language and localisation

Course language and interface language are separate.

## Course language

- The `courses.language` column is a five-character string with database default `en`. [`Course::LANGUAGES`](../app/Models/Course.php) maps `en` to English and `ar` to Arabic. Admin course create and edit require a value from that list.
- [`CoursesController::category()`](../app/Http/Controllers/front/CoursesController.php) accepts the optional `language` filter. It combines with name and trainer filters and carries the language through a category change. The course detail page shows the teaching language. `Course::languageLabel()` falls back to English for an unrecognised value.
- Course titles and descriptions are entered and stored as content. Selecting Arabic does not translate a title or description or change the interface direction.

## Interface language

[`config/app.php`](../config/app.php) sets the app and fallback locale to English. [`resources/lang/en`](../resources/lang/en) contains framework language files and review strings; other page copy is written in Blade or controller responses. The homepage banner and catalogue text are database content, not translation keys. This version has no Arabic interface switch or RTL layout. The original [Arabic and English localisation proposal](https://github.com/Noura-Saad19/Learning_Academy/pull/37) is separate from the teaching-language feature.

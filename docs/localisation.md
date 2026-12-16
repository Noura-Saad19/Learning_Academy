# Language and localisation

Course language and interface language are separate.

## Course language

- The `courses.language` column is a five-character string with database default `en`. [`Course::LANGUAGES`](../app/Models/Course.php) maps `en` to English and `ar` to Arabic. Admin course create and edit require a value from that list.
- [`CoursesController::category()`](../app/Http/Controllers/front/CoursesController.php) accepts the optional `language` filter. It combines with name and trainer filters and carries the language through a category change. The course detail page shows the teaching language. `Course::languageLabel()` falls back to English for an unrecognised value.
- Course titles and descriptions are entered and stored as content. Selecting Arabic does not translate a title or description or change the interface direction.

## Interface language

[`config/app.php`](../config/app.php) sets the app and fallback locale to English. [`resources/lang/en`](../resources/lang/en) contains framework language files and review strings; other page copy is written in Blade or controller responses. The homepage banner and catalogue text are database content, not translation keys. The switch itself is one address for the whole site, `GET /language/{locale}`, and it acts for one area at a time: the dashboard, the student area, the trainer workspace and the public pages each remember their own choice, and switching one leaves the others alone. It returns to the page it was clicked on, read from the browser's `Referer` and checked to be this site and a page rather than one of the JSON endpoints, and falls back to the area's own start page; the session's last address is not used, because in the student area that is the notification feed the page polls. The original [Arabic and English localisation proposal](https://github.com/Noura-Saad19/Learning_Academy/pull/37) is separate from the teaching-language feature.

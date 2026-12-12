# Learning Academy developer docs

Start with the [project README](../README.md) for the website overview. Use these pages to trace a request, work on the application locally, or check how a change affects another role.

| Reference | What it covers |
| --- | --- |
| [Architecture](architecture.md) | Laravel request handling, Blade, data access, mail and shared code |
| [Data model](data-model.md) | Tables, columns, indexes and relationships |
| [HTTP routes](routes.md) | Methods, paths, names and guards |
| [Roles and permissions](roles-and-permissions.md) | Scope of the admin, trainer and student areas |
| [Local setup](setup.md) | XAMPP, SQLite, demo accounts and trainer activation |
| [Testing](testing.md) | Feature suite and test file cleanup |

## Workflows

- [Enrolment requests and decisions](flows/enrolment.md)
- [Student registration, verification and password reset](flows/student-account.md)
- [Deleting records and withdrawing requests](flows/deletion.md)

## Features not in this version

These features were proposed separately and are not in the code documented here. The links are to the original proposals.

| Original proposal | What this version has instead |
| --- | --- |
| [Arabic and English localisation (#37)](https://github.com/Noura-Saad19/Learning_Academy/pull/37) | English application and fallback locales in `config/app.php`, framework strings in `resources/lang/en`, and English copy in the Blade templates. There is no locale switch or Arabic/RTL layout. Catalog names, descriptions and other text read from the database are content, not translation keys. |
| [Course language (#43)](https://github.com/Noura-Saad19/Learning_Academy/pull/43) | Catalog filters for course name, category and trainer. There is no `courses.language` field or language filter. |
| [Course reviews and moderation (#44)](https://github.com/Noura-Saad19/Learning_Academy/pull/44) | Seeded homepage testimonials from `testmonials`; no course review submission, publication or moderation workflow. |
| [Archiving and enrolment removal (#45)](https://github.com/Noura-Saad19/Learning_Academy/pull/45) | Admin delete actions and student withdrawal of pending requests. See [what is actually deleted](flows/deletion.md). |

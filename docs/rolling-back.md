# Rolling back a deploy

The live install is a git checkout plus a `composer install`, so a rollback is a
checkout of the previous commit and the same install again. No release tarball
is kept, because the git history already holds every release and a second copy
on the server only competes with the disk quota the three demos share.

```sh
cd ~/learning-academy
git log --oneline -5                 # find the commit to go back to
git checkout <sha>
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
composer install --no-dev --optimize-autoloader --no-interaction
php artisan config:clear && php artisan view:clear && php artisan route:clear
php artisan migrate:status           # a hop that added migrations needs its own decision
```

Two things to know before running it:

- **Migrations do not roll back with the code.** If the deploy you are undoing
  added a migration, the old code runs against the new schema. Check
  `migrate:status` and decide whether to roll the migration back separately;
  nothing in this repo's migrations is destructive to data that a rollback
  would need.
- **Uploaded files live outside git.** `public/uploads` and
  `storage/app/lessons` are not in the repository, so a checkout leaves them
  alone. That is what you want on a rollback, and it is also why a restore of
  the database alone is not a restore.

`git checkout main && composer install --no-dev --optimize-autoloader` puts the
server back on the current release.

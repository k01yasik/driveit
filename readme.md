Driveit.site app
## Laravel 13

Use PHP 8.4 with GD for image processing and Node.js 26 LTS for the frontend.
If you use nvm, run `nvm install` and `nvm use` from the project root.
Install the locked dependencies with
`composer install` and `npm ci`, then run `npm run build` to build the assets.
Run `php artisan route:list` and `vendor/bin/phpunit` to check the installation.

For Reverb, set `BROADCAST_CONNECTION=reverb` and configure `REVERB_APP_ID`,
`REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_HOST`, `REVERB_PORT`, and
`REVERB_SCHEME`. Set `MIX_REVERB_APP_KEY` to the same public app key and
`MIX_REVERB_HOST`, `MIX_REVERB_PORT`, and `MIX_REVERB_SCHEME` to the
browser-facing endpoint before rebuilding the assets. Start Reverb with
`php artisan reverb:start` and run the Laravel queue worker to deliver broadcasts.
Existing Redis/Socket.IO installations can continue using their previous
`BROADCAST_DRIVER` setting with `MIX_REVERB_APP_KEY` unset.

Analytics uses a GA4 property ID in `ANALYTICS_PROPERTY_ID` and a service account
that has access to that property. Enable the Google Analytics Data API for the
service account’s Google Cloud project. Place the service account JSON at
`storage/app/analytics/service-account-credentials.json` or set
`ANALYTICS_CREDENTIALS_PATH` to its readable path on the server.

Post visibility is controlled by the publication flag, the archive state, and
the publication date. Published legacy posts without a date remain visible.
Posts with a future publication date become visible when that date arrives.
Run `php artisan schedule:run` every minute to add newly visible posts to Scout.

Set `QUEUE_CONNECTION=redis` for asynchronous broadcasts when using Redis.
Existing installations can continue to use `QUEUE_DRIVER` as a fallback.

## Deployments

Production serves the code from `/srv/driveit/releases/<sha>` through the
`current` symlink. CI builds the release archive with `scripts/build-release.sh`
(the commit's code plus production `vendor/` and the committed assets) and ships
it over SSH, so no dependency installation happens on the server. Build a release
archive locally with `scripts/build-release.sh <commit> dist`.

Every release goes to `staging.driveit.site` first — its own release tree, storage,
database and Redis databases, behind HTTP basic auth and with a `noindex` header —
and reaches production only after staging passes unpacking, migrations and its smoke
suite. See `docs/deployments.md` for the full pipeline.

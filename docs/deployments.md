# Deployments

Production is a Docker Compose stack on one server. Application code lives in
`/srv/driveit/releases/<commit>` and is served through the `/srv/driveit/releases/current`
symlink, so switching a release is an atomic `rename` of that symlink.

## Pipeline

1. `Laravel CI` runs on every push and pull request to `master` (unit tests on sqlite,
   integration tests on MySQL + Redis, TypeScript, frontend tests, asset build).
   The asset job fails if a fresh `npm run build` differs from the committed
   `public/build` output, so a release never ships templates with stale hashes.
2. When that workflow succeeds on `master`, `Deploy DriveIt` starts automatically:
   it builds the release archive with `scripts/build-release.sh` (commit contents,
   production `vendor/`, committed assets), ships it over SSH and verifies the
   archive digest on the server.
3. The release is deployed to staging first (`--env=staging`): its own release
   directory, shared storage and `.env`, a separate database on the same MySQL
   server and separate Redis databases. Only after staging passes unpacking,
   migrations and the smoke suite is production switched.

4. The server unpacks the archive into a new release directory, checks platform
   requirements and pending migrations, dumps the database when migrations are
   pending, runs the migrations, switches the symlink, reloads PHP, restarts queue
   workers, scheduler and Reverb, purges the anonymous page cache and runs a smoke
   suite (home page plus its asset, login, sitemap, post page, AMP page). Any smoke
   failure switches the symlink back to the previous release.

There is no maintenance mode and no dependency installation on the server: rolling
back is a symlink flip, and migrations are the only non-reversible step, which is why
they run with a pre-migration dump.

## Staging environment

`staging.driveit.site` runs the same release archive as production from its own tree
(`/srv/driveit-staging/releases/<sha>` with the `current` symlink) and its own shared
storage and `.env`. It does not duplicate infrastructure: it uses the production MySQL
server (separate `driveit_staging` database and user) and the production Redis
(separate databases 2 and 3), and the production nginx serves it from its own server
block.

The site is behind HTTP basic auth (the deploy smoke checks run from the server itself
and pass by IP), sends `X-Robots-Tag: noindex`, and simulates no outbound mail:
`MAIL_MAILER=log`. Its database is a copy of production, taken with
`staging/seed-from-prod.sh` from the infrastructure repository.

## Manual runs

`Deploy DriveIt` can also be started by hand from the Actions tab; it defaults to
preflight only, which verifies the staged archive, PHP platform requirements,
pending migrations, container drift and the live smoke suite without changing
anything.

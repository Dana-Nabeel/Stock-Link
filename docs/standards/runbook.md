# Runbook — StockLink in production

StockLink is one Laravel deployable on one Linux host (`docs/foundation/04-architecture.md`): NGINX, PHP-FPM 8.5,
PostgreSQL 18, and three long-running processes kept alive by Supervisor: `reverb` (WebSockets), `queue` (emails and
broadcasts) and `scheduler` (order expiry, cleanup). The hosting provider is not chosen yet; this runbook assumes a
single Ubuntu server and is updated when it is.

Environment values live outside the repository in the folder named by `STOCKLINK_ENV_PATH` (ADR-0003). It must be
set for NGINX/PHP-FPM, the CLI user and every Supervisor program. Nobody pastes `.env` contents into chat, tickets
or logs.

## Run it locally

1. Create the environment folder outside the repository once, copy `.env.example` into it as `.env`, and fill in the
   values yourself. Set `STOCKLINK_ENV_PATH` to that folder in your user environment.
2. `composer install` and `npm ci`.
3. `php artisan key:generate`, then `php artisan migrate --seed` against the local PostgreSQL database.
4. In four terminals: `php artisan serve`, `npm run dev`, `php artisan reverb:start`, `php artisan queue:work --sleep=1`
   (and `php artisan schedule:work` when testing expiry). Live notifications need `BROADCAST_CONNECTION=reverb` and the
   `REVERB_*` values of `.env.example`; with `BROADCAST_CONNECTION=null` everything works and the SPA checks the unread
   count every 30 seconds instead.
5. Create the first administrator with `php artisan stocklink:create-admin`. It asks for the name and email, then the
   password twice at hidden prompts; type it yourself, never pass it as an argument or put it in a file.
6. `php artisan test` and `node "<governance tool>/bin/governance.mjs" check` before every commit.

## Deploy

Deploys are made from a tagged commit on `main` whose `governance check` passed.

1. Back up first: `pg_dump --format=custom stocklink > /var/backups/stocklink/pre-<tag>.dump`.
2. `php artisan down --render="errors::503"` (the SPA shows a maintenance message).
3. `git fetch --tags && git checkout <tag>`.
4. `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
5. `php artisan migrate --force`.
6. `php artisan config:cache && php artisan route:cache && php artisan event:cache`.
7. `sudo supervisorctl restart stocklink-reverb stocklink-queue stocklink-scheduler` and `sudo systemctl reload php8.5-fpm`.
8. `php artisan up`, then check `GET /up` returns 200, log in as each role once, and send one test order.

### Live notifications (Reverb)

- `REVERB_HOST`, `REVERB_PORT` (443) and `REVERB_SCHEME` (`https`) are the public address that browsers and the queue
  worker use. NGINX ends TLS there and proxies `/app` and `/apps` to Reverb, which listens on `127.0.0.1:8080` only
  (`REVERB_SERVER_HOST`, `REVERB_SERVER_PORT`), with `proxy_http_version 1.1` and the `Upgrade` and `Connection` headers.
- `APP_URL` must be the address users open: Reverb accepts connections only from pages of that host, and the
  Content-Security-Policy allows the browser to connect only to `REVERB_HOST`.
- The `stocklink-queue` program runs `php artisan queue:work --sleep=1`. Without the option an idle worker looks for work
  only every 3 seconds, which alone uses up the 3 seconds a live notification may take (AC 9.7).
- Every open tab is one connection and one open file. Reverb refuses more than `REVERB_APP_MAX_CONNECTIONS` (1,000);
  start Supervisor with an open-file limit well above that (`minfds=10000`). More connections also need the `ext-uv`
  extension (ADR-0005).

## Roll back (first, before you debug)

1. Check out the last good tag and repeat deploy steps 2–8 without step 5.
2. If a database migration ran: migrations are expand-then-contract (a column is added and filled before the old one is
   removed in a later release), so the previous version still works with the new schema. Never run a down-migration in
   a hurry. If data itself is damaged, restore the `pre-<tag>.dump` backup into a new database and switch to it.
3. There are no feature flags; a broken feature is rolled back by tag.

## Incident: stores cannot submit orders

1. Check: `event="order_submit_failed"` in the logs in the last 15 minutes, grouped by `error`.
2. `ReferenceSequenceExhausted` (503): the day's order reference counter passed 999,999. Orders resume at midnight;
   tell stores, and record it as a capacity incident.
3. Many `40P01` deadlock retries or connection errors: check PostgreSQL (`SELECT * FROM pg_stat_activity WHERE
   state <> 'idle'`), disk space and the connection limit; restart PHP-FPM only after the database is healthy.
4. Write down the timeline as you go. After: a blameless post-incident note in docs/incidents/, and one test or alert
   that would have caught it.

## Incident: live notifications stop arriving

1. `sudo supervisorctl status`: `stocklink-reverb` and `stocklink-queue` must be `RUNNING`. Restart the one that is not.
2. Check `event="broadcast_failed"` and the `failed_jobs` table; retry with `php artisan queue:retry all` once the cause
   is fixed.
3. `event="live_connections_not_closed"` with a `user_id` means Reverb did not answer when an account was deactivated:
   restart Reverb, which closes every connection; the suspended user is refused when the browser tries to connect again.
4. Users are not blocked meanwhile: the SPA falls back to polling every 30 seconds (ADR-0005).

## Incident: emails (verification, approval) are not delivered

1. Check `event="mail_failed"` and `failed_jobs`. Verification links expire after 24 hours; a user can request a new
   one by registering again with the same email (AC 13.5).
2. Check the mail provider's status page and credentials in the environment folder (without copying them anywhere).

## Backups

A daily `pg_dump` runs at 02:00 server time and keeps 14 days; one restore is tested every month into a scratch database
(daily backups are NFR-2; the monthly restore test is our own check).

## Who

On call: Dana Nabeel Salem (developer). Business owner (business decisions, account approvals policy): Dana Nabeel Salem,
with the supervisor at Al Azhar University – Gaza for project-scope decisions.

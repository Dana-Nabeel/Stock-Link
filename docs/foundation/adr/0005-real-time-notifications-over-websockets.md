# ADR-0005: Real-time notifications over WebSockets

Status: Accepted · 2026-12-18 · Owner: Dana Nabeel Salem

## Context

The project owner wants real push notifications shown as an alert (spec section 7): when a supplier changes an order or
a store submits one, the other side sees an alert without reloading (AC 9.7). Each user may receive only their own
events (AC 9.8), and a client that was offline must catch up (AC 9.9). Users in Gaza often have unstable connections.
Browser push that works with the tab closed (service worker) is not required in this iteration.

## Options considered

1. Polling only: the SPA asks for the unread count every few seconds.
2. Server-Sent Events: Laravel 12 can stream them (`response()->eventStream()`), but under PHP-FPM each open tab holds
   one PHP worker for as long as it is open.
3. WebSockets with Laravel Reverb (first-party, self-hosted) and Laravel Echo in the SPA.
4. A hosted WebSocket service (Pusher) with the same Echo client.

## Decision

Option 3, with polling as a fallback. Every notification is first stored in the `notifications` table (the source of
truth, Story 9), then broadcast on the private channel `users.{id}` after the database transaction commits. Channel
authorization admits only the user whose id matches the channel and uses the logged-in session cookie (ADR-0001). The SPA
listens with Laravel Echo, renders the text from the notification `type` and `data` in the user's language, shows it
as a SweetAlert2 toast (`role="alert"`) and updates the unread badge. When the browser comes back online or Echo
reconnects, the SPA reloads the notification list at once (AC 9.9); while the socket is down it polls the unread
count every 30 seconds. Deactivating an account (Story 11) also closes that user's open connections.

Production runs three processes besides the web server: Reverb, a queue worker for broadcasts and emails, and the
scheduler (expiry of pending orders, AC 7.13), all kept alive by Supervisor or cron.

## Consequences

- Events arrive within seconds with no third-party service; a missed event is still in the notification list.
- Channel authorization is one place to test that no user receives another user's events.

* New dependencies (`laravel/reverb`, `laravel-echo`, `pusher-js`, `sweetalert2`) must be pinned to exact versions and
  approved in `docs/standards/dependencies.md` before installation. SweetAlert2 has shipped protest code in some
  releases, so its version is pinned after reviewing the release and upgraded only by a new approval.
* NGINX must proxy secure WebSockets (upgrade headers, TLS, timeouts), and the external monitor (NFR-2) watches the
  Reverb port too.
* Beyond about 1,000 open connections Reverb needs the `ext-uv` extension and a higher open-file limit.
* Messages and notification texts exist in the SPA's translation files, so the NFR-4 key-set test covers them too.

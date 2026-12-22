# ADR-0001: Laravel modular monolith at repo root with React SPA via Vite

Status: Accepted · 2026-12-19 · Owner: Dana Nabeel Salem

## Context

StockLink needs a React + Tailwind interface and a Laravel REST API (FYP report, section 5.1). The governance tool
detects a stack only from manifests at the repository root: `composer.json` turns on the PHP gates (tests, format,
static analysis) and `package.json` turns on the Node gates and the pinned-dependency gate. The team is one student
deploying to one Linux server, and the SPA and the API are served from the same domain. Store names, product names and
rejection reasons are user text shown to other roles, so cross-site scripting (XSS) is a real threat, and deactivation
must log a user out everywhere at once (AC 11.1, 11.3).

## Options considered

1. Two repositories, one per tier.
2. Root manifests with the code split into `backend/` and `frontend/` (npm workspaces).
3. Laravel at the root with Inertia.js: React pages through Laravel routes and a cookie session, no JSON API.
4. Laravel at the root with the React SPA in `resources/js` built by Vite, calling `/api/*` with Sanctum in one of
   two modes: (a) SPA authentication with an HttpOnly session cookie, or (b) personal access tokens (bearer).

## Decision

Option 4(a). Laravel sits at the repository root and serves the built SPA through a catch-all web route, so deep links
survive a reload; the SPA talks to the server only through `/api/*` JSON endpoints. Login uses Sanctum's SPA
authentication: the SPA first calls `/sanctum/csrf-cookie`, then logs in; the server regenerates the session id and
sets a session cookie marked `HttpOnly`, `Secure` and `SameSite=Lax`. Every state-changing request carries the
`X-XSRF-TOKEN` header, and a missing or wrong one is refused with 419. Sessions use the database driver, so deactivating
an account deletes all of that user's sessions in one statement. Private broadcast channels are authorized with the
same session (ADR-0005).

Cookies are chosen over tokens because JavaScript can never read the session cookie, so an XSS bug cannot steal it,
and one session works across all tabs of a browser. Option 2 was rejected because one Laravel project with Vite is the
framework's default and needs no workspace tooling; option 3 was rejected because it gives no JSON API to test the
acceptance criteria against.

## Consequences

- Every governance gate (tests, format, lint, dependencies, secrets) sees both stacks with no extra configuration.
- The session cookie is out of reach of page scripts; a strict Content-Security-Policy and never rendering raw HTML
  still limit what an XSS bug could do while the user is logged in.

* The SPA and the API must stay on the same site (`SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`); a separate client on
  another domain or a mobile app would need tokens later, through a new ADR.
* Every state-changing request needs CSRF handling in the SPA's HTTP client, and tests must send the CSRF token.
* Each request reads the session from the `sessions` table: one extra read per request under NFR-1.
* The CSP needs a middleware (hand-written or a package approved in `docs/standards/dependencies.md`).

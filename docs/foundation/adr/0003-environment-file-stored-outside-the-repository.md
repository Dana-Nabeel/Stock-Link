# ADR-0003: Environment file stored outside the repository

Status: Accepted · 2026-12-18 · Owner: Dana Nabeel Salem

## Context

Laravel reads secrets (`APP_KEY`, the database password, mail credentials, later the OpenAI key) from a `.env` file.
Two rules apply: the file must never reach git, and the AI agent must never read it. The governance secret scanner
fails on any file named `.env*` (except `.env.example`) found in the working tree, even when it is git-ignored, and
its allowlist cannot exempt that file.

## Options considered

1. Keep `.env` in the repository folder and ignore it in git: the scanner then fails every local check.
2. Use no file: set every value as an operating-system or server environment variable.
3. Laravel's encrypted environment (`env:encrypt`): the encrypted `.env.*.encrypted` file also trips the scanner.
4. Keep `.env` in a fixed absolute path outside the repository.
5. Keep `.env` in a folder outside the repository whose path comes from an environment variable.

## Decision

Option 5. `bootstrap/app.php` calls `useEnvironmentPath()` on the created application with the folder named by
`STOCKLINK_ENV_PATH`. If the variable is missing, the application stops with a clear error instead of guessing a path.
All environment files live in that folder: `.env`, `.env.testing` for the test suite, and the `VITE_*` values, which
Vite reads through `envDir` in `vite.config.js` pointing at the same folder. The repository keeps only `.env.example`
with placeholder values, and `.gitignore` still lists `.env` and `.env.*` (except `.env.example`). Option 4 was
rejected because each machine has a different path; option 2 is used on the server and in CI, where values are
injected as protected variables and `php artisan config:cache` runs at deploy time.

## Consequences

- The secret scanner passes locally and in CI, and a real `.env` cannot be committed from the repository folder.
- Artisan commands that write the environment file (such as `key:generate`) write to the external file automatically.

* Every process must see `STOCKLINK_ENV_PATH`: the web server, CLI artisan, the queue worker, the scheduler and Reverb.
  The runbook lists where it is set for each one.
* Every developer machine creates the folder once; a fresh clone does not start until it exists.
* The location keeps secrets out of git, but it does not stop the agent from opening the file: that rule is enforced
  by a deny rule in the agent settings, not by this decision.

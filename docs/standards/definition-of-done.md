# Definition of Done — a story is done when ALL of these are true

1. Every acceptance criterion has a test named `ac_<story>_<n>` that would fail if the behaviour broke: rule-only
   criteria in `tests/Unit/Domain`, criteria that need HTTP, the database or two connections in `tests/Feature`.
2. Every control in the story's threat model (`docs/lifecycle/threat-model/story-<n>.md`) has its `sec_<story>_<topic>`
   test, and every browser flow it lists has its `e2e_<story>_<topic>` Playwright test on Chromium, Firefox and WebKit.
3. `php artisan test` is green, and `node "<governance tool>/bin/governance.mjs" check` passes locally and in CI.
4. `vendor/bin/pest --mutate` shows no surviving mutant in the changed files under `app/Domain`, or each survivor is
   explained in the pull request.
5. `vendor/bin/pint --test`, `vendor/bin/phpstan analyse` (Larastan), `npx eslint .` and `npx prettier --check .`
   report no errors.
6. Expected failures are Result values with an error code from spec 4.0; nothing expected is thrown
   (`docs/standards/coding-standards.md`).
7. `app/Domain` imports nothing from Laravel or `app/Infrastructure` (the Pest `arch()` test passes), and every
   external system is reached through a port whose adapter has a contract test in `tests/Contract`.
8. No new dependency without an approved row in `docs/standards/dependencies.md`, pinned to the exact version.
9. Every user-facing message exists in Arabic (default, RTL) and English, under keys named `module.screen.purpose`;
   the key-parity test passes.
10. The screens follow `docs/standards/design-system.md` (tokens only, logical properties, Lucide, shadcn/ui), and
    `governance audit:design` has been run. The tool's design audit has its own built-in palette, which is not ours;
    its color findings are checked by hand against our tokens, and its RTL and hardcoded-color findings must be fixed.
11. Database rules the story relies on (CHECK constraints, triggers, guarded updates) exist in a migration and are
    tested by trying to break them.
12. The diff has been reviewed by the reviewer prompt and by the owner, and each file was committed on its own with a
    Conventional Commit message (`docs/standards/git-workflow.md`).
13. `docs/lifecycle/progress.md` is updated (the story is ticked); `docs/lifecycle/lessons.md` gets a row if we
    learned something that will stay true.

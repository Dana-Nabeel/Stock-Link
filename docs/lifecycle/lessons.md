# Lessons — long-term memory for agents and people

Each entry: what we learned, when, and how to check it is still true.
Delete an entry when its check fails. A stale lesson is worse than none.

| Date     | Lesson                 | Still true if              |
| :------- | :--------------------- | :------------------------- |
| 2026-12-22 | In strict mode `governance agent:audit` fails on any changed file that has no `governance exec --action=<write\|modify\|delete> --target=<path>` record. Record the action before (or right after) editing each file. | `governance agent:audit` still reports `[GATEWAY VIOLATION]` for an unrecorded change (the default contract is strict when `.governance/agent-contract.json` is absent) |
| 2026-12-22 | `governance audit:git` applies Conventional Commits to merge commits too. Merge with `-m "docs(<folder>): merge docs/<folder> into main"`, never git's default "Merge branch" subject. | `governance audit:git` still checks merge commit subjects |
| 2026-12-22 | `governance check` stays REJECTED while no test runner exists, so a docs-only change cannot pass the full check. Report that gate honestly; do not add a fake test command to pass it. | The repository has no `composer.json` with Pest installed |
| 2026-12-22 | `governance audit:design` has its own built-in palette and fonts, different from `docs/standards/design-system.md`. When it flags a color, compare with our design system before changing code. | `audit:design` still hardcodes its default palette |
| 2026-12-22 | The project font (Readex Pro then, Tajawal since 2026-12-24) is self-hosted as WOFF2, not loaded from Google Fonts: the CSP in spec 4.1 is strict and a third-party font host would receive every visitor's IP. Add no external font or CDN link. | `design-system.md` section 3 still requires self-hosted fonts |
| 2026-12-22 | GitHub rejects pushes whose author email is private (GH007). Commit with the noreply address of the owner's account. | The owner's GitHub email privacy setting is on |
| 2026-12-22 | White on coral `#E8553A` is only 3.63:1 and `#14B8A6` focus rings on white only 2.49:1. Use `coral` `#C44328` for text and `accent` for focus on light backgrounds. | The tokens in `design-system.md` are unchanged |
| 2026-12-24 | To make one script read smaller without touching the other or the layout, put `size-adjust` on that script's `@font-face` rules (Arabic Tajawal is drawn at 90%). Changing `font-size` on `html[lang=ar]` would also shrink every rem-based spacing. | `resources/css/app.css` still sets `size-adjust` on the Arabic Tajawal faces |

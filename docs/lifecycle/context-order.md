# How we order what we send to an agent (stable first, changing last)

1. Tools and their descriptions — rarely change
2. Rules: `AGENTS.md` (loaded by `CLAUDE.md`) — change weekly at most
3. `docs/index.md` and the code layout in `docs/foundation/04-architecture.md` section 5 — change when structure changes
4. Stable references the task needs: `03-domain.md`, spec sections 4.0 and 4.1, the ADRs it touches, the standards
   files it touches — change when a document is approved
5. The story, its acceptance criteria and its threat model — change per task
6. `progress.md`, recent test output and errors, the ask — change every turn

Why: providers cache the longest identical prefix of a request.
Anything that changes near the top (a date, a random ID, a reordered list)
breaks the cache for everything after it, so it costs more and runs slower.

Never in the context, at any position: the `.env` file or any secret value (ADR-0003).

# StockLink — rules for AI agents

StockLink is a B2B ordering platform between stores and suppliers (Final Year Project, Al Azhar University – Gaza).
Laravel 13 (PHP 8.5) modular monolith at the repository root, React 19 SPA in `resources/js` built by Vite,
PostgreSQL 18, Reverb WebSockets. Read `docs/index.md` first; follow `docs/standards/agent-lifecycle.md` for every task.

## Never

- Never open, print, copy or search `.env`, `.env.*` (except `.env.example`) or the folder named by
  `STOCKLINK_ENV_PATH`. Never put a secret in code, tests, logs, commits or chat (ADR-0003).
- Never write protected paths: `docs/foundation/adr/**`, `docs/standards/dependencies.md`, `.governance/state.json`,
  `.governance/policy.json`, `.governance/approvers.json`, `.governance/agent-contract.json`,
  `docs/foundation/01-ambiguity.md`, `LICENSE`. Propose the text in a file outside the repository; the owner copies it.
- Never run `approve:spec` or `deprecate:story`; the owner runs them.
- Never edit an approved story's text. A change is a new story that supersedes it.
- Never install a package that is not in `docs/standards/dependencies.md` at that exact version.
- Never weaken, skip or delete a test to make a build pass.
- Never commit, push, merge or open a pull request without the owner's instruction, and ask which branch first.

## Always

- Code follows `docs/standards/coding-standards.md`: Result values with spec 4.0 error codes, plain PHP in
  `app/Domain` (no `Illuminate\`), adapters and read queries in `app/Infrastructure`.
- Tests are named `ac_<story>_<n>`, `sec_<story>_<topic>`, `e2e_<story>_<topic>`, and are written before the code.
- UI follows `docs/standards/design-system.md`: token classes only, logical properties only (RTL), Arabic and English
  strings for every message, shadcn/ui components, Lucide icons, GSAP inside `useGSAP`.
- One logical step per commit (related files together), Conventional Commit messages, noreply author email, branch per `docs/standards/git-workflow.md`.
- Before saying work is done, run the checks in `docs/standards/definition-of-done.md` and report their real output.
- Talk to the owner in Arabic; write code, docs and commit messages in English.

<!-- BEGIN GOVERNANCE INVARIANTS -->
# AI Agent Governance & Engineering Invariants (Managed by ai-governance-engine)
# Core Law: "No code without proof"

## 1. Core Principles
- Spec-First: Never write production code without an explicit specification and acceptance criteria.
- Test-Driven Development (TDD): Always write failing tests first (red), then implementation (green), then refactor.
- Test Protection: You are strictly forbidden from weakening, commenting out, or deleting existing tests to pass builds.
- Architecture Decision Records (ADRs): Never alter fundamental architecture patterns without consulting or creating an ADR.

## 2. Invariants & Standards
- Result Pattern: Prefer Result/Outcome envelopes over unhandled raw exceptions.
- Domain Boundaries: Respect Hexagonal / Clean Architecture boundaries (Ports & Adapters).
- Design System: Adhere strictly to the 70-20-10 color balance. Never use primary green as a large canvas background.
- Conventional Commits: Formulate atomic commits strictly following conventional commit standards.

## 3. Agent Permission Boundaries & Protected Paths
- The following paths are strictly protected from automated agent modification without explicit human signoff:
  - .governance/state.json, .governance/policy.json, .governance/agent-contract.json
  - docs/foundation/adr/** (Existing ADRs are immutable)
  - docs/foundation/01-ambiguity.md
  - LICENSE / LICENSE.md
- Modifying protected paths or deleting test files will cause an immediate failure during "governance agent:audit".
<!-- END GOVERNANCE INVARIANTS -->

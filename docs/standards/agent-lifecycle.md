# Agent Execution Lifecycle & Operational Protocol

> **Governance Standards Document:** The step-by-step protocol for AI agents implementing features, fixes, or refactorings.

---

## 1. The 6-Stage Operational Protocol

Whenever an AI agent is assigned a task, it must proceed through the following six stages sequentially without skipping:

```mermaid
flowchart TD
    S1["1. Context Hydration<br/>Read AGENTS.md + Docs"] --> S2["2. Threat Modeling<br/>STRIDE analysis"]
    S2 --> S3["3. Red-Green-Refactor<br/>Acceptance criteria tests"]
    S3 --> S4["4. Boundary & Mutation<br/>Extreme edge cases + mutate"]
    S4 --> S5["5. Quality Pipeline<br/>governance check + audits"]
    S5 --> S6["6. Memory Update<br/>progress.md + lessons.md"]
```

---

### Stage 1: Context Hydration (Stable First, Changing Last)

Before touching any code or making assumptions, the agent must hydrate its working memory in the canonical order:

1. `AGENTS.md` (Constitutional rules and constraints; `CLAUDE.md` loads it).
2. `docs/index.md` (Architecture map).
3. `docs/foundation/03-domain.md` (Glossary and invariants).
4. `docs/foundation/02-spec.md` (Section 4.0 error codes, section 4.1 limits, and the target story's acceptance criteria).
5. `docs/foundation/04-architecture.md` and the ADRs the story touches.
6. `docs/lifecycle/threat-model/story-<n>.md` for the target story.
7. `docs/lifecycle/progress.md` and `docs/lifecycle/lessons.md` (Current state, recent decisions, traps).

The agent never opens `.env` or any file in the folder named by `STOCKLINK_ENV_PATH` (ADR-0003).

---

### Stage 2: Threat Modeling (Pre-Implementation STRIDE)

Before writing production implementation code, the agent must:

1. Create or update the one-page threat model under `docs/lifecycle/threat-model/story-<n>.md`.
2. Analyze the six STRIDE vectors: Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege.
3. Identify all concrete controls and corresponding tests required.

---

### Stage 3: Red-Green-Refactor Cycle

1. **Red (Failing Test First):** Write an acceptance test named `ac_<story>_<n>` expressing the criterion from the spec, in `tests/Unit/Domain` if it needs no HTTP or database, otherwise in `tests/Feature`. Run `php artisan test --filter=ac_<story>_<n>` and confirm it fails for the expected reason.
2. **Green (Minimal Domain Logic):** Implement the cleanest minimal code required to turn the test green: the rule in `app/Domain/<Module>`, then the adapter in `app/Infrastructure/<Module>`, then the controller in `app/Http`, then the React screen.
3. **Refactor:** Clean up code, remove duplication, and clarify variable names while keeping tests passing.

---

### Stage 4: Boundary & Mutation Hardening

1. **Limit Checks:** Test exact boundary numbers (e.g., exact boundary limits, zero, empty collection, max length).
2. **Idempotency:** Test that repeating mutating actions produces consistent, safe results without duplicate records.
3. **Concurrency:** Where the spec names a race (AC 7.11, 7.12, 13.10, stock), a Feature test runs the two requests on two database connections and proves exactly one wins.
4. **Mutation Testing:** Run `vendor/bin/pest --mutate --path=app/Domain/<Module>` (needs the PCOV or Xdebug coverage driver). Verify zero surviving mutants in core domain invariants.

---

### Stage 5: Full Automated Pipeline Pass

The agent must execute the complete verification pipeline locally:

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npx eslint . && npx prettier --check .
npx playwright test            # when the story has e2e tests
node "<governance tool>/bin/governance.mjs" check
node "<governance tool>/bin/governance.mjs" audit:git
node "<governance tool>/bin/governance.mjs" audit:design
```

`<governance tool>` is the local copy of the governance tool (v1.2.16). All checks must exit with code `0`. Zero lint
errors, zero static-analysis errors, 100% test pass rate.

---

### Stage 6: Memory Update & Completion Proof

1. Update `docs/lifecycle/progress.md` with completed items and next steps.
2. If an architectural discovery or immutable lesson was learned, add a 3-part row to `docs/lifecycle/lessons.md`.
3. Present the completion report to the user including test counts, verification commands executed, and exact diff summary.
4. Ask the owner which branch to commit to before any commit; group the related files of one logical step in one commit (`docs/standards/git-workflow.md`). Never push or open a pull request without the owner's instruction.

---

## 2. Hard Agent Stop Conditions

The agent must immediately STOP and request human user clarification when:

1. **Contradictory Requirements:** The user request contradicts a written invariant in `03-domain.md` or `02-spec.md`.
2. **New Dependencies:** A new third-party package is needed that is not already approved in `docs/standards/dependencies.md`.
3. **Breaking Schema Changes:** A database migration or contract alteration would break existing deployed consumers.
4. **Failing Existing Tests:** Existing tests fail unexpectedly outside the immediate scope of the current task.
5. **Protected Paths:** The change would touch `docs/foundation/adr/**`, `docs/standards/dependencies.md`, `.governance/state.json` (or the policy, approvers and contract files), `docs/foundation/01-ambiguity.md` or `LICENSE`. The agent proposes the text outside the repository; the owner writes it.
6. **Secrets:** The task would need reading `.env` or any secret value. The agent asks the owner to do that step.
7. **Approved Story Text:** An approved story's text would change. The owner deprecates it (`governance deprecate:story`) and a new story replaces it.

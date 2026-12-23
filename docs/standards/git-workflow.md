# Git Workflow & Version Control Standards

> **Governance Standards Document:** Rules for commits, branches, pull requests, and version history.

---

## 1. Commit Message Standard (Conventional Commits)

Every commit message must follow the Conventional Commits specification:

```
<type>(<scope>): <short summary>

[optional body explaining why this change was made and what was done]

[optional footer referencing issue or story ID]
```

### Allowed Types

| Type       | When to Use                                                 | Example                                                   |
| :--------- | :---------------------------------------------------------- | :-------------------------------------------------------- |
| `feat`     | A new user-facing capability or domain feature              | `feat(ordering): submit cart as one order per supplier`  |
| `fix`      | A bug fix or boundary correction                            | `fix(identity): keep lockout counter on wrong password`  |
| `refactor` | Code restructuring without altering existing behavior       | `refactor(catalog): move price rules into Money`         |
| `test`     | Adding missing tests, property tests, or test harness fixes | `test(ordering): add ac_7_11 concurrent accept test`     |
| `docs`     | Documentation, templates, or ADR updates                    | `docs(lifecycle): add STRIDE threat model for story 13`  |
| `chore`    | Maintenance, build script updates, or lint adjustments      | `chore(governance): record story 13 approval`            |
| `perf`     | A performance improvement with benchmark evidence           | `perf(catalog): index products by supplier and category` |
| `build`    | Changes to build configuration or package tooling           | `build(deps): pin laravel/framework to 13.48.0`          |

### Scopes

| Scope | Used for |
| :---- | :------- |
| `identity`, `catalog`, `ordering`, `notifications`, `invoicing`, `insights` | Code in one module (`docs/foundation/04-architecture.md` section 4) |
| `ui` | Shared React components, layout, design tokens |
| `foundation`, `lifecycle`, `standards`, `adr` | Documents in the matching `docs/` folder |
| `governance` | `.governance/state.json` and tool configuration |
| `deps` | Dependency versions (`composer.json`, `package.json` and lockfiles) |
| `infra` | Laravel configuration, Reverb, queue, scheduler, CI |

### Trailer

Commits written with the AI agent end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
Commits use the GitHub noreply address `213043608+Dana-Nabeel@users.noreply.github.com` as author email;
GitHub rejects pushes that expose the private address.

### Formatting Rules

1. **Imperative mood:** Use "add", "fix", "refactor" (not "added", "fixing", "fixes").
2. **Lower case:** Summary line starts with a lowercase letter and has no trailing period.
3. **Length limit:** Summary line must not exceed 72 characters.
4. **Body requirement:** Commits touching domain logic must include an English body describing the rationale.
5. **No co-mingling:** Never mix automated formatting changes with architectural or business logic changes.

---

## 2. Branch Naming Strategy

Branches must be prefixed with the intent type followed by a concise descriptive slug:

| Branch Pattern             | Intent                                    | Example                                      |
| :------------------------- | :---------------------------------------- | :------------------------------------------- |
| `feat/story-<n>-<slug>`    | Implementing a specific user story        | `feat/story-6-submit-cart`                   |
| `fix/<issue-slug>`         | Targeted bug fix or regression repair     | `fix/lockout-counter-reset`                   |
| `refactor/<target-module>` | Structural improvement or strangler phase | `refactor/ordering`                           |
| `chore/<maintenance-task>` | Tooling, dependency, or config update     | `chore/laravel-setup`                         |

Documentation uses one long-lived branch per folder:

| Branch | Holds |
| :----- | :---- |
| `docs/foundation` | `docs/foundation/*.md` (brief, spec, domain, architecture) |
| `docs/adr` | `docs/foundation/adr/*.md` |
| `docs/lifecycle` | `docs/lifecycle/**` (progress, threat models, lessons) |
| `docs/standards` | `docs/standards/*.md` |

`main` receives merges, `docs/index.md` and `.governance/state.json` only; no code or document is committed directly
to it. Files that make one logical step go in one commit (for example the font files, or a page with its components),
as the owner decided on 2026-12-23; the agent asks the owner which branch to use before every commit.

---

## 3. Atomic Commits Law

1. **Single Responsibility:** Each commit must encapsulate one logical step. If a commit description needs the word "and", split it into multiple commits.
2. **Green at Every Commit:** Every commit in the history must pass `governance check` independently. Broken intermediate states are forbidden. During the documentation phase the test-suite gate fails because no code exists yet; this rule
   applies to every commit from the Laravel setup onward.
3. **Merge commits are Conventional too:** the governance audit checks every commit, merges included, so a merge
   is written as `docs(<folder>): merge docs/<folder> into main` or `feat(<module>): merge feat/story-<n>-<slug>
   into main`, never git's default "Merge branch" message.
4. **Pull requests:** while the documentation is being written, no pull request is opened; one pull request covers all
   documentation once every document is complete. After that, each story branch gets its own pull request, and
   `governance check` must pass before it merges.
5. **Tags:** each approved spec version is tagged `governance/spec-v<n>` and pushed with the commit.

---

## 4. Agent Operational Constraints

- **Zero Unilateral Commits:** AI agents must never run `git commit` or `git push` without an explicit instruction from the user.
- **Unstaged Review:** All modified files must be presented or staged for inspection prior to commit creation.
- **Clean Workspace Verification:** Agents must verify `git status` before and after operations to prevent unintended artifact commits.

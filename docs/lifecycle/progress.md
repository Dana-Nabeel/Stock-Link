# Progress — StockLink

Updated: 2026-12-23

## Stories (iteration 1, report Green priority + registration; Story 13 is built first)

- [ ] Story 13: Register a Supplier or Store Account With Email Verification (Pending; replaces Story 10)
- [ ] Story 1: Log In With Role-Based Access (Pending)
- [ ] Story 2: Approve or Reject a Registration (Pending)
- [ ] Story 3: Manage the Product Catalog (Pending)
- [ ] Story 4: Browse Suppliers and Their Catalogs (Pending)
- [ ] Story 5: Build a Multi-Supplier Cart (Pending)
- [ ] Story 6: Submit Orders From the Cart (Pending)
- [ ] Story 7: Process Incoming Orders (Pending)
- [ ] Story 8: Track Order History and Timeline (Pending)
- [ ] Story 9: Receive and Read Notifications (Pending)
- [ ] Story 11: Deactivate and Reactivate Accounts (Pending)
- [ ] Story 12: Manage Product Categories (Pending)

## Done in iteration 0 (setup)

- Repository initialised; governance docs scaffolded with `governance init "StockLink"`
- Foundation docs filled from the FYP report: brief, spec, domain, architecture
- Independent reviews run: sceptical requirements review, domain model and consistency matrix review, devil's advocate on each ADR draft
- Project owner answered all spec questions and review decisions (2026-12-18); fixes applied to spec and domain
- Project owner wrote ADR-0001..0005 from the agent drafts and approved the spec
- Story 10 deprecated and replaced by Story 13 (registration with email verification), approved by the project owner (2026-12-22)
- One STRIDE threat model per story in `docs/lifecycle/threat-model/` (stories 1–9 and 11–13)
- Standards written: coding standards, git workflow, runbook, definition of done, agent lifecycle; pinned dependency list approved by the project owner
- Design system rewritten (2026-12-22): navy, teal and coral tokens with a WCAG contrast table, Readex Pro, the sidebar pattern, the redrawn logo in `docs/standards/brand/`, and Modern Standard Arabic for interface text
- Screen preview built outside the repository for the store dashboard, supplier catalog and cart, supplier incoming orders, administrator registrations, log in and registration; it is a reference for the React screens, not code to copy
- `AGENTS.md` and `CLAUDE.md` added at the root

## Next

- Merge the `docs/*` branches into `main` and open one pull request for all documentation
- Scaffold Laravel 13 at the repository root with the installed Laravel Installer, with `.env` outside the repository (ADR-0003, `STOCKLINK_ENV_PATH`)
- Add only the pinned packages from `docs/standards/dependencies.md`; set up Pest, Pint, Larastan, ESLint, Prettier and Playwright so `governance check` finds a test runner
- Put the design tokens and Readex Pro (self-hosted WOFF2) in `resources/css/app.css`
- Start Story 13 test-first (`ac_13_<n>`, `sec_13_<topic>`)

## Open questions

- Currency shown as ₪ (shekel) in the screen preview; confirm before building prices
- No password-reset story in iteration 1 (U5 is Could Have); the log in screen has no "forgot password" link until one is approved

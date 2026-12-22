# Progress — StockLink

Updated: 2026-12-18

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
- Foundation docs filled from the FYP report: brief, spec (12 stories), domain, architecture; ADR-0001..0005 drafted by the agent outside the protected ADR folder, for the owner to rewrite
- Independent reviews run: sceptical requirements review, domain model and consistency matrix review, devil's advocate on each ADR draft
- Project owner answered all spec questions and review decisions (2026-12-18); fixes applied to spec and domain

## Next

- Project owner writes ADR-0001..0005 from the agent drafts (`governance new:adr`)
- Project owner runs `governance approve:spec`
- One STRIDE threat model per story in `docs/lifecycle/threat-model/`
- Scaffold Laravel at the root (with `.env` outside the repo, ADR-0003); propose pinned dependencies for approval

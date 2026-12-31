# Progress — StockLink

Updated: 2026-12-31

## Stories (iteration 1, report Green priority + registration; Story 13 is built first)

- [x] Story 13: Register a Supplier or Store Account With Email Verification (Done; replaces Story 10)
  - [x] Part 1, API: AC 13.1–13.19 and the `sec_13_*` tests pass (branch `feat/story-13-registration`)
  - [x] Part 2, screens: registration, verify-email and re-application pages in React with Tajawal self-hosted;
    the ten `e2e_13_*` tests (screens, loading skeletons, type scale) pass on Chromium, Firefox and WebKit at
    1366×768 and 820×1180 (60 runs); redesigned 2026-12-24 with the owner: full-screen layout, one type scale
  - [x] AC 13.20 is tested with Story 1, because it needs log in
- [x] Story 1: Log In With Role-Based Access (Done)
- [x] Story 14: Approve or Reject a Registration With the Applicant's Contact Details (Done; replaces Story 2)
- [x] Story 3: Manage the Product Catalog (Done; the store-catalog and cart parts of AC 3.5 run on test-only routes until Stories 4 and 5)
- [x] Story 4: Browse Suppliers and Their Catalogs (Done)
- [x] Story 5: Build a Multi-Supplier Cart (Done)
- [x] Story 6: Submit Orders From the Cart (Done; the supplier's view of the note is AC 15.9)
- [x] Story 7: Process Incoming Orders (Done)
- [x] Story 15: View an Incoming Order's Details (Done; built with Story 7)
- [x] Story 8: Track Order History and Timeline (Done)
- [x] Story 9: Receive and Read Notifications (Done)
- [x] Story 11: Deactivate and Reactivate Accounts (Done)
- [x] Story 12: Manage Product Categories (Done)
- [x] Story 16: Log Out (Done; moved up from Could Have)
- [x] Story 17: See the Current Month in the Sidebar (Done; owner's request)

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

## Done in iteration 1

- Laravel 13 set up at the repository root with the pinned packages, Pest, Pint, Larastan, ESLint and Prettier (merged to `main`)
- Story 13 API: migrations with CHECK constraints for the identity invariants, the three use cases in `app/Domain/Identity`, adapters in `app/Infrastructure`, and `POST /api/registrations`, `/api/email-verifications` and `/api/reapplications`
- Story 13 screens (register, verify email, re-apply) with loading skeletons, Tajawal and one type scale (merged to `main`)
- Story 1 (with AC 13.20): `Authenticate` use case and `LoginAttempts` lock rules in `app/Domain/Identity`, the
  `login_attempts` table locked per email, `POST /api/sessions`, `GET /api/me`, the `account.active` and `role:`
  middleware, the login log with an HMAC of the email, `php artisan stocklink:create-admin`, and the `/login` and
  `/home` screens; AC 1.10 runs on a test-only supplier route until Story 3 adds the real ones
- Story 2 deprecated and replaced by Story 14, approved by the project owner (2026-12-24): the administrator also sees
  the applicant's name, email and phone
- Story 14: `submitted_at` on supplier and store profiles (set at verification and re-application), the
  `ApproveRegistration` and `RejectRegistration` use cases with a conditional decision, the queue and details queries,
  `/api/admin/registrations` routes under `role:admin` with 60 requests a minute per user, the bilingual approval and
  rejection emails, and the `/admin/registrations` screen linked from the administrator's home
- Story 12: the `categories`, `products` and `audit_log` tables, the create, rename and deactivate use cases with
  normalised name keys, the 500 limit and one audit entry per change, `GET /api/categories` (cached, 120 requests a
  minute) and the `/api/admin/categories` routes, the `/admin/categories` screen, and the sidebar for signed-in pages
  (a row of links below 1024px). AC 12.3 and 12.4 read and edit products through test-only routes until Stories 3
  and 4 add the real ones. "Log out" came with Story 16 and the calendar with Story 17
- Story 3: the add, edit and deactivate product use cases with the field limits of spec 4.1 (price normalised to two
  decimals), a new category must be active while a product may keep a deactivated one (AC 12.4), one audit entry per
  price change, the `/api/supplier/products` routes under `role:supplier` (50 a page, newest first), the
  `AvailableProducts` query Story 4 builds on, and the `/supplier/products` screen with the side-panel form. AC 1.10,
  12.3 and 12.4 now also run on the real product routes. Product validation messages name their fields from
  `catalog.fields` ("اسم المنتج", not "الاسم")
- Story 4: `GET /api/suppliers` (directory: approved suppliers with an active account, by business name, 50 a page)
  and `GET /api/suppliers/{id}/products` (available products by name then id, 50 a page) under `role:store` with 120
  reads a minute; only `page` is read, and a page longer than 9 digits is an empty page. The `/store/suppliers` and
  `/store/suppliers/:id` screens show cards or a list, a choice kept on the device (owner's request). AC 12.3 and the
  catalog part of AC 3.5 now also run on the real store catalog
- Story 5: the `cart_items` table (one line per product, quantity 1–1,000,000 and a positive price seen, checked by
  the database), the `AddToCart`, `ChangeCartLine` and `RemoveCartLine` use cases and `CartSummary` (totals in whole
  cents) in `app/Domain/Ordering`, and `GET /api/cart`, `POST /api/cart/lines`, `PATCH` and `DELETE
  /api/cart/lines/{line}` under `role:store`. Every cart write locks the store's row first, so concurrent adds sum
  their quantities and the stock check sees the other add (`INSERT ... ON CONFLICT DO UPDATE`). The cart part of
  AC 3.5 now also runs on the real cart; `ac_3_5` in `ProductTest` still uses the test-only route, because the
  gateway does not allow editing that test. Screens (owner's choices, 2026-12-26): a quantity and "add to cart" on
  every catalog card and row, a quick cart panel from the catalog, and the `/store/cart` page grouped by supplier as
  cards or a table, with the line count in the menu. Prices are shown in shekels (₪). For a preview with several
  suppliers, run `tests/Support/preview-cart-seed.php` after `preview-seed.php`
- Story 6: the `order_submissions`, `orders`, `order_items`, `order_status_changes` and `order_reference_counters`
  tables, where triggers refuse any change to order lines and to the timeline and any deletion of an order; the
  `SubmitCart` use case with `IdempotencyKey`, `OrderNote`, `OrderReference` and the shared `Money` in `app/Domain`;
  and `POST /api/orders` under `role:store`. The store's row is locked first and the products, suppliers and accounts
  of the cart stay locked until the commit, so a key used twice at once creates one set of orders and a price cannot
  change in between. The 10 new submissions a minute are counted in `SubmitCart`, not in the route middleware, because
  a replay is not counted. A changed cart answers `CartChanged` and keeps the refreshed prices. Notifications are
  stored in the same transaction as the orders. Screens (owner's choices, 2026-12-27): a summary with the note beside
  the cart (under it below 1024px), a short confirmation before sending, then the new orders with their references, or
  a notice that lists what changed
- Stories 7 and 15 (Story 15 approved by the project owner, 2026-12-27, because no story showed the supplier what is in
  an order): the `ChangeOrderStatus` and `ExpirePendingOrders` use cases with the state machine in `OrderStatus`, and
  the `/api/supplier/orders` routes under `role:supplier` (list, details, `confirmation`, `rejection`, `readiness`,
  `completion`). Confirming takes the stock of every line in product id order in one transaction and names every
  product that is short; a product deactivated after the order was sent can still be confirmed when its stock covers
  it. `php artisan stocklink:expire-orders` runs every minute from the scheduler and cancels orders after 72 hours, 100
  per transaction; a supplier's action on an expired order cancels it as well. `DatabaseUnitOfWork` runs a transaction
  once more after a deadlock. Screen (owner's choices, 2026-12-27): `/supplier/orders` as cards or a list, one order in
  a side panel with the store's note, and a question over the screen before each step. For a preview, run
  `tests/Support/preview-order-seed.php` after `preview-seed.php`. The menu row below 1024px now keeps its
  height while the account loads, so the page no longer jumps
- Story 8: `GET /api/orders` (the store's orders, newest first, 50 a page) and `GET /api/orders/{id}` under `role:store`
  with the 60 requests a minute of every other route: the lines, the store's own note and the timeline. A timeline entry
  has the status, the time, the actor's role (`store`, `supplier`, `admin`, or `system` when nobody acted) and business
  name, and the reason; only the text a supplier wrote when rejecting is returned (`OrderTimeline`). `OrderLines` is
  shared with Story 15. Screen (owner's choices, 2026-12-28): `/store/orders` with the list and the chosen order side
  by side (one at a time below 1024px), so it has no cards/list switch; the timeline shows what happened, who did it and
  why, then the next step in a quiet tone. The reason and the note are shown by the owner's decision, because AC 8.1 to
  8.4 do not name them. For a preview, run `tests/Support/preview-history-seed.php` after `preview-seed.php`
- Story 9: `GET /api/notifications` (own, newest first, 50 a page, with the unread count and the user's channel),
  `/unread-count`, `/{id}` and `POST /{id}/read`; `POST /api/broadcasting/auth` signs the user's own private channel
  only. `UserNotifier` stores a notification with the action that caused it and broadcasts it after the commit; a Reverb
  that is down is logged as `broadcast_failed` and never undoes the action. Texts exist twice, in `lang/*/notifications.php`
  for the API and in `resources/js/lang` for live alerts, and a test keeps them equal. `LiveConnections::close()` is
  ready for the deactivation in Story 11. Screen (owner's choices, 2026-12-28): a bell in the header with the five newest
  notifications, a page with all of them, and a toast for each live one; there is no "mark all as read". The browser
  tests start their own Reverb and queue worker. For a preview, run `tests/Support/preview-notification-seed.php` after
  `preview-history-seed.php`
- Story 9, after the owner tried it (2026-12-29): the order screens read their data again when a notification about them
  arrives (`useNews`), and the alert is smaller and clear of the header; tests in `tests/e2e/story-9-refresh.spec.js`.
- Story 11: `GET /api/admin/accounts` (approved accounts by business name, 50 a page, with `search` and `status`),
  `/{id}` (contact details and open orders), `POST /{id}/deactivation` and `/{id}/reactivation` under `role:admin`.
  `DeactivateAccount` changes the status first, then cancels the open orders, returns the stock that confirming took
  (never above 1,000,000 units a product), deletes the sessions and writes the audit entry in one transaction; live
  connections close after the commit. A submission that waited for a deactivated store's lock finds an empty cart. The
  text of `order.cancelled_account_deactivated` follows its `reason_code`, in `lang/*/notifications.php` and
  `resources/js/lang` (`cancellations`), and a test keeps them equal. A notice about an order now opens on the page of
  the reader's own role; before, a supplier's "expired" notice opened the store's page. Screen (owner's choices,
  2026-12-29): `/admin/accounts` with cards or a list, search by business name, a status filter, and a side panel with
  the details and the button; email and phone are in the panel only. Nine `e2e_11_*` tests pass on Chromium, Firefox
  and WebKit at both sizes (54 runs)
- Sidebar and boxes (owner's request, 2026-12-30): the active item is an opening that slides, and every box on signed-in
  pages has the shadow `shadow-box` (`design-system.md`, "Sidebar" and "Boxes")
- Story 16: `DELETE /api/sessions/current` ends the session of the browser that asks, then closes the user's live
  connections; the account's other browsers connect again by themselves. The button is at the foot of the sidebar, and
  beside the bell below 1024px (owner's choice, 2026-12-30). `useLogout` loads the log in page anew, and tells the
  browser's other tabs to leave through a `BroadcastChannel`. Log in now forgets the account kept in the page's memory:
  before, the next account on the same page saw the menu of the one whose session had ended
- Story 17: a plain calendar of the current month at the foot of the sidebar, with today's number large and faint behind
  the days (owner's choice, 2026-12-31). It is in the browser only: `useToday` reads the day in Gaza every 30 seconds
  and when the page is shown again. Its rows become lower on short windows; below about 640px of height it scrolls
- CI (`.github/workflows/ci.yml`, 2026-12-27): every pull request and every push to `main` runs Pint, PHPStan, ESLint,
  Prettier, the test suite on PostgreSQL 18, mutation tests on `app/Domain` (minimum score 90), `governance check` and
  the Vite build. The first run with every step green was pull request 13. The Playwright tests are not in CI; run them
  locally. The governance tool is the pinned release plus `.github/governance/license-exception.patch`, because no
  release reads the GSAP licence exception
- Mutation testing: PCOV is installed on the owner's machine, but results on Windows are wrong (`lessons.md`,
  2026-12-27), so only the CI score counts. It is 90.56%: 566 mutants caught, 18 that survive (reviewed one by one: no
  effect on any value the code can receive) and 41 on constant declarations, which PCOV never counts as covered

## Next

- Every approved story is built; the next one is the owner's choice

## Open questions

- Decided (project owner, 2026-12-23): `governance audit:design` allows only IBM Plex fonts (hard-coded in the tool),
  so the approved project font (Tajawal since 2026-12-24) makes that optional gate fail and the verdict `REQUIRES_REVIEW`; this result is accepted

- Decided (project owner, 2026-12-26): prices are shown in shekels, as "46.50 ₪"
- No password-reset story in iteration 1 (U5 is Could Have); the log in screen has no "forgot password" link until one is approved

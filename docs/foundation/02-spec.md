# Specification: StockLink · Version 1.0

> **Governance Foundation Document 02:** Formal User Stories & Gherkin Acceptance Criteria.
> Iteration 1 covers the Green-priority use cases of the FYP report (section 3.2.6) plus registration (U2, U3),
> account deactivation (U34) and category management (U36), moved up by the project owner on 2026-12-18.
> Iteration 2 starts with Stories 18 to 22.
> Approved stories are never edited: deprecate and replace instead.

---

## 1. Goal

Replace WhatsApp and phone ordering between Gaza retail stores and their suppliers with one web platform where only
approved businesses trade, store owners order from several suppliers in one cart, and every order moves through a
documented, timestamped status pipeline. Fulfilment is pickup: the store owner collects the goods from the supplier.

---

## 2. Roles & Permissions

| Role                     | Permissions                                                                                                                         |
| :----------------------- | :---------------------------------------------------------------------------------------------------------------------------------- |
| **Store Owner**          | Browse approved, active suppliers and their available products; manage own cart; submit orders; see own orders and notifications.   |
| **Supplier**             | Manage own products; see orders addressed to them; change the status of those orders; see own notifications.                       |
| **System Administrator** | Approve or reject registrations; deactivate and reactivate supplier and store accounts; manage categories; see own notifications.   |
| **Visitor**              | View the landing page, submit a registration request, use a re-application link, log in. No access to catalogs, orders or prices. |

Public API routes (no session): registration, email verification, re-application, password reset, login. Every other API route requires a logged-in
session (Sanctum SPA authentication: an HttpOnly session cookie plus a CSRF token on every state-changing request);
a request without a valid session gets HTTP 401 `Unauthenticated`, and a state-changing request without a valid CSRF
token gets HTTP 419.

---

## 3. Scope (MoSCoW)

- **Must Have (iteration 1):** registration with email verification (U2, U3), login and role-based access (U4, U31), registration approval
  (U32, U33), account deactivation (U34), category management (U36), product catalog (U6, U7), supplier directory and
  catalog browsing (U17, U18), cart (U20, U21), order submission (U22), supplier order dashboard and status updates
  (U12, U13), automatic expiry of pending orders after 72 hours, order history and timeline (U23), real-time
  notifications (U38), logout (U16, U30, U37), a calendar of the current month in the sidebar (Story 17).
- **Should Have (iteration 2):** product search (U19, Story 18), favorite suppliers (U28, Story 19), order cancellation by
  the store (U24, Story 20), password reset (U5, Story 21), profile updates (U15, U29, Story 22), then bulk price update
  (U10), price lock (U11), PDF invoice (U25), analytics (U14, U27, U35) and AI recommendations (U26).
- **Could Have:** nothing left; password reset and profile updates moved up on 2026-12-31.
- **Won't Have (v1):** native mobile apps, ERP or accounting integration, GPS delivery tracking, online payments.

---

## 4. User Stories & Acceptance Criteria

### 4.0 Conventions used by every criterion

- **Errors.** Every error body is `{ "code": <code>, "message": <text in the request language>, "details": {...} }`.

  | HTTP | Codes                                                                                                                                       |
  | :--- | :------------------------------------------------------------------------------------------------------------------------------------------ |
  | 400  | `IdempotencyKeyRequired`                                                                                                                    |
  | 401  | `Unauthenticated`, `InvalidCredentials`                                                                                                     |
  | 403  | `Forbidden` (wrong role), `NotApproved`, `AccountSuspended`, `CannotDeactivateAdmin`                                                        |
  | 404  | `NotFound` (also for records that exist but belong to someone else)                                                                         |
  | 409  | `NotPending`, `InvalidTransition`, `InsufficientStock`, `ProductUnavailable`, `CartEmpty`, `CartChanged`, `IdempotencyKeyReused`, `OrderExpired`, `AlreadySuspended`, `AlreadyActive`, `CategoryNameTaken`, `CategoryLimitReached` |
  | 410  | `LinkExpired`                                                                                                                               |
  | 419  | `CsrfTokenMismatch` (state-changing request without a valid CSRF token)                                                                     |
  | 422  | `ValidationFailed`, with `details.errors` keyed by field name (missing, blank, wrong format or out-of-range values, including `reason` and `quantity`) |
  | 423  | `AccountLocked`                                                                                                                             |
  | 429  | `RateLimited` (section 4.1)                                                                                                                 |
  | 503  | `ReferenceSequenceExhausted` (section 4.1)                                                                                                  |

- **Blank.** A text is blank when it is empty after removing Unicode whitespace, zero-width characters and the Arabic
  tatweel (ـ). Stored texts are trimmed the same way.
- **Ordering.** "Newest first" is `created_at` descending, then `id` descending; "oldest first" is the reverse.
- **Language.** The request language comes from `Accept-Language` (`ar` by default, or `en`). Names that exist in both
  languages are returned in the request language.
- **Notification.** One row in `notifications` for the named user with the named `type` and a `data` object, plus one
  broadcast of it on that user's private channel. Its text is rendered from `type` and `data` in the reader's language.
- **Email.** One mail of the named class queued to the named address, and no other mail.
- **Time.** All times come from an injected clock, so tests set "now" exactly. Dates in reference numbers use the
  `Asia/Gaza` time zone.
- **Concurrency.** "Concurrently" means a forced interleaving on two database connections: transaction A does its
  update and is held open by a test barrier, transaction B starts and blocks, A commits, then B finishes.

### 4.1 Security and limits used by every story

Added on 2026-12-22 from the threat models (`docs/lifecycle/threat-model/`), approved by the project owner.

- **Rate limits.** Over a limit the answer is HTTP 429 `RateLimited` with a `Retry-After` header, and nothing changes.

  | Route group                                   | Limit                                   | Counted per                |
  | :-------------------------------------------- | :-------------------------------------- | :------------------------- |
  | Login                                         | 10 requests per minute                  | client IP                  |
  | Registration, re-application, email verification, password reset | 5 requests per minute                | client IP                  |
  | Directory, catalogs, categories (reads)       | 120 requests per minute                 | logged-in user             |
  | Order submission                              | 10 new submissions per minute           | store; a replay of an already used key (AC 6.5) is not counted |
  | Every other authenticated route               | 60 requests per minute                  | logged-in user             |

- **Size limits** (over a limit: `ValidationFailed` with the field's error key, unless another code is named):
  person name 1–120 characters; business name 1–150; phone 1–20; product name 1–150; category name 1–80 per language;
  order note 0–500; reason text 1–500; idempotency key 8–100 characters of `A–Z a–z 0–9 - _`; price at most
  99,999,999.99 with at most 2 decimals; stock and quantity at most 1,000,000; at most 200 lines per cart (error key
  `cart`); at most 500 categories (`CategoryLimitReached`, HTTP 409). If the daily reference sequence would pass
  999,999, submission answers HTTP 503 `ReferenceSequenceExhausted` and creates nothing.
- **Lists.** Every list is paginated with 50 items per page and returns `total`: the pending registration queue,
  supplier product list, store catalog, incoming orders, order history and notifications. A page parameter outside the
  range returns an empty page; any other query parameter is ignored.
- **Response fields.** Each response returns only the fields its criterion names. Store-facing responses never contain
  another user's email, phone, license number or user id; a timeline entry names the actor's role and business name only.
- **Sessions.** A session ends after 120 minutes without a request; there is no "remember me". Every authenticated
  request re-reads the account, and a suspended or no longer approved account gets `Unauthenticated` and its session
  is deleted.
- **Headers.** Every response sends a Content-Security-Policy without inline scripts (`connect-src` allows the
  application and its secure WebSocket host), `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff` and
  `Referrer-Policy: no-referrer`. Links sent by email carry their token in the URL path, and the page sends it to the
  API in a POST body.
- **Audit records.** Registration decisions store `decided_by` and `decided_at`. An `audit_log` row (actor, action,
  target, old and new values, time) is written for: price changes, category create, rename and deactivate, account
  deactivate and reactivate. Login attempts are logged with time, result code, client IP and an HMAC of the email
  (keyed by the application key); registrations and re-applications store the client IP. Logs and audit rows never
  contain passwords, tokens or plain email addresses, and log-only entries are kept 90 days.
- **Email ownership.** A registration enters the administrator's pending queue (Story 14) only after its email address
  is verified (Story 13).

### Story 1: Log In With Role-Based Access

**As a** registered supplier, store owner or administrator,  
**I want to** log in with my email and password,  
**So that** I reach my own dashboard and only the features of my role.

| ID   | Given                                                                              | When                                                                  | Then                                                                                                       |
| :--- | :--------------------------------------------------------------------------------- | :-------------------------------------------------------------------- | :--------------------------------------------------------------------------------------------------------- |
| 1.1  | An approved supplier account with status `active`                                  | The correct email and password are submitted                          | HTTP 200 with `role = supplier`; a new session cookie marked `HttpOnly`, `Secure` and `SameSite=Lax`; the session id differs from the one before login; no token in the body |
| 1.2  | An existing account, and an email that has no account                              | A wrong password is submitted for each                                | Both get `InvalidCredentials` with identical status and body; the password hash check runs in both cases   |
| 1.3  | An email (with an account, and another without) with 4 consecutive failed logins   | A 5th failed login happens at time T                                  | That request and every login for the email until T + 15 min return `AccountLocked`, for both emails         |
| 1.4  | An account with 3 consecutive failed logins                                         | The correct password is submitted                                     | Login succeeds and the failed-login count becomes 0                                                        |
| 1.5  | A supplier or store account whose registration is `pending` or `rejected`          | The correct email and password are submitted                          | `NotApproved` and no session                                                                               |
| 1.6  | An approved account whose status is `suspended`                                    | The correct email and password are submitted                          | `AccountSuspended` and no session                                                                          |
| 1.7  | An email locked at time T                                                          | The correct password is submitted at exactly T + 15 min               | Login succeeds and the failed-login count becomes 0                                                        |
| 1.8  | An email locked at time T                                                          | Wrong passwords are submitted at T + 5 min and T + 10 min             | Both return `AccountLocked`; the lock still ends at T + 15 min                                             |
| 1.9  | An email locked at time T                                                          | One wrong password is submitted at T + 15 min                         | `InvalidCredentials` (not locked); the failed-login count is 1 (a new count starts after a lock)           |
| 1.10 | A logged-in store owner                                                             | The store owner calls a supplier-only endpoint                        | `Forbidden` and no data changes                                                                            |
| 1.11 | An account registered as `supplier@x.com`                                          | The login email is `" Supplier@X.com "`                               | It is treated as `supplier@x.com` (trimmed, lower-cased) and login succeeds                                 |

---

### Story 2 [DEPRECATED: SUPERSEDED BY STORY 14]: Approve or Reject a Registration

**As a** system administrator,  
**I want to** review pending supplier and store registrations and approve or reject them,  
**So that** only reviewed businesses trade on StockLink.

| ID  | Given                                                                     | When                                                       | Then                                                                                                                     |
| :-- | :------------------------------------------------------------------------ | :--------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------- |
| 2.1 | Pending registrations: two stores and two suppliers, plus one approved    | The administrator opens the pending queue                  | Exactly the four pending ones, oldest first, each with role, business name and license number (empty for a store that gave none) |
| 2.2 | A pending supplier registration                                           | The administrator approves it                              | Approval status `approved`; the supplier can log in (1.1); an `ApprovalEmail` is sent whose rendered parts do not contain the registration password |
| 2.3 | A pending store registration                                              | The administrator rejects it with a blank reason           | `ValidationFailed` with error key `reason`; the status stays `pending`; no email                                        |
| 2.4 | A pending store registration                                              | The administrator rejects it with a reason                 | Approval status `rejected`; the reason is stored; a `RejectionEmail` containing the reason is sent                      |
| 2.5 | A registration that is `approved` or `rejected`                           | The administrator tries to approve or reject it            | `NotPending` and nothing changes                                                                                         |
| 2.6 | A logged-in supplier                                                      | The supplier calls the approve endpoint                    | `Forbidden`                                                                                                              |

---

### Story 3: Manage the Product Catalog

**As an** approved supplier,  
**I want to** add, edit and deactivate products in my catalog,  
**So that** store owners always see what I can actually sell and at what price.

| ID  | Given                                                     | When                                                                                         | Then                                                                                                        |
| :-- | :-------------------------------------------------------- | :------------------------------------------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------- |
| 3.1 | An approved supplier and an active category               | The supplier adds a product with name, that category, unit "carton", price 12.50 and stock 40 | HTTP 201; the product has `is_active = true`, belongs to the supplier and is in the supplier's product list |
| 3.2 | An approved supplier                                      | The supplier adds a product with price 0, stock −1, a blank name and a 31-character unit     | `ValidationFailed` with error keys exactly `name`, `price`, `stock_quantity`, `unit`; nothing is created     |
| 3.3 | A category that does not exist or is inactive             | The supplier creates a product with it, or changes a product's category to it                | `ValidationFailed` with error key `category_id`; nothing is saved                                           |
| 3.4 | A product of the supplier                                 | The supplier changes its price to 15.00                                                      | The supplier's product list returns price 15.00 for it                                                      |
| 3.5 | A product of the supplier with `is_active = true`         | The supplier deactivates it                                                                  | It stays in the supplier's list with `is_active = false`, is absent from the store-facing catalog (4.2), and adding it to a cart returns `ProductUnavailable` |
| 3.6 | A product that belongs to another supplier                | The supplier tries to edit or deactivate it                                                  | `NotFound` and the product is unchanged                                                                     |

---

### Story 4: Browse Suppliers and Their Catalogs

**As a** store owner,  
**I want to** browse the approved suppliers and open a supplier's catalog,  
**So that** I can choose what to order without calling anyone.

| ID  | Given                                                                                       | When                                          | Then                                                                                                    |
| :-- | :------------------------------------------------------------------------------------------ | :-------------------------------------------- | :------------------------------------------------------------------------------------------------------ |
| 4.1 | Four suppliers: two approved and active, one pending, one approved but suspended            | The store owner opens the supplier directory  | Exactly the two approved, active suppliers, with business name                                          |
| 4.2 | An approved, active supplier with 5 products with `is_active = true` and 2 with `false`     | The store owner opens that supplier's catalog | Exactly the 5, ordered by name then `id`, each with name, category name, unit and price                 |
| 4.3 | A supplier that is pending, rejected or suspended                                           | The store owner requests its catalog by id    | `NotFound`                                                                                              |
| 4.4 | An approved, active supplier with 120 products with `is_active = true`                      | The store owner opens page 1, then page 3     | Page 1 has 50 products and `total = 120`; page 3 has the last 20                                         |

---

### Story 5: Build a Multi-Supplier Cart

**As a** store owner,  
**I want to** put products from different suppliers in one cart and adjust it,  
**So that** I prepare all my restocking in one place.

| ID  | Given                                                                                      | When                                                                | Then                                                                                                    |
| :-- | :----------------------------------------------------------------------------------------- | :------------------------------------------------------------------ | :------------------------------------------------------------------------------------------------------ |
| 5.1 | An empty cart; supplier A sells A1 at 10.00 and A2 at 5.50; supplier B sells B1 at 7.00     | The store owner adds A1 × 2, A2 × 1 and B1 × 3                      | Group A subtotal 25.50, group B subtotal 21.00, grand total 46.50                                       |
| 5.2 | A product already in the cart with quantity 3                                              | The store owner adds the same product with quantity 2               | One line for it with quantity 5                                                                         |
| 5.3 | Any available product                                                                      | The store owner adds it with quantity 0, −1 or 1.5                  | `ValidationFailed` with error key `quantity`; the cart is unchanged                                    |
| 5.4 | A product with `is_active = false`, or whose supplier is not approved and active           | The store owner tries to add it                                     | `ProductUnavailable`; the cart is unchanged                                                             |
| 5.5 | A product with stock 10, of which quantity 8 is already in the cart                        | The store owner adds 3 more                                         | `InsufficientStock` with `details.stock = 10` and `details.in_cart = 8`; the cart keeps quantity 8       |
| 5.6 | A cart line with quantity 5 for a product with stock 10                                    | The store owner sets its quantity to 2, then to 11                  | The line becomes 2; the second call returns `InsufficientStock` and the line stays 2                    |
| 5.7 | A cart with two lines                                                                      | The store owner removes one line                                    | The cart has one line and the totals are recalculated                                                   |

---

### Story 6: Submit Orders From the Cart

**As a** store owner,  
**I want to** submit my cart once,  
**So that** each supplier receives its own documented order.

Checks run in this order: idempotency key present → key already used → cart empty → cart changed → create.

| ID   | Given                                                                                    | When                                                                          | Then                                                                                                                                                          |
| :--- | :--------------------------------------------------------------------------------------- | :---------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 6.1  | A cart with lines of supplier A and supplier B                                           | The store owner submits it with key K and the note "after 10 am"              | HTTP 201; exactly two `pending` orders, one per supplier, each with a distinct reference `SL-YYYYMMDD-NNNNNN`, the note, and only lines of its own supplier |
| 6.2  | An order submitted with a line at unit price 10.00                                       | The supplier later changes the product price to 12.00                         | The order line keeps unit price 10.00 and the order total does not change                                                                                     |
| 6.3  | A successful submission                                                                  | It completes                                                                  | The cart is empty; each supplier gets one `order.submitted` notification whose `data.reference` is its order's reference                                      |
| 6.4  | An empty cart                                                                            | The store owner submits it with a new key                                     | `CartEmpty`; no order is created                                                                                                                              |
| 6.5  | A submission that succeeded with key K and note N                                        | The same request (key K, note N) is sent again                                | HTTP 200 with the original reference numbers; no new orders                                                                                                   |
| 6.6  | A submission that succeeded with key K and note N                                        | A request with key K and a different note is sent                             | `IdempotencyKeyReused`; nothing is created                                                                                                                    |
| 6.7  | Two requests with the same new key K for the same cart                                   | They run concurrently                                                         | Exactly one set of orders is created; both requests return the same reference numbers                                                                         |
| 6.8  | A non-empty cart                                                                         | The request has no idempotency key                                            | `IdempotencyKeyRequired`; nothing is created                                                                                                                  |
| 6.9  | A cart line added at price 10.00 whose product now costs 12.00                           | The store owner submits                                                       | `CartChanged` listing that line with `old_price = 10.00` and `new_price = 12.00`; no order; the cart line now shows 12.00; submitting again (same or new key) succeeds at 12.00 |
| 6.10 | A cart line whose product was deactivated, or whose supplier was suspended, after it was added | The store owner submits                                                 | `CartChanged` listing that line as `unavailable`; the line is removed from the cart; no order                                                                 |
| 6.11 | A cart line of quantity 5 whose product stock dropped to 3 after it was added            | The store owner submits                                                       | `CartChanged` listing that line as `insufficient_stock` with `stock = 3`; the line keeps quantity 5; no order (the owner fixes it with 5.6 or 5.7)              |

---

### Story 7: Process Incoming Orders

**As a** supplier,  
**I want to** see the orders addressed to me and move each one through its status pipeline,  
**So that** the store owner always knows where the order stands.

| ID   | Given                                                                    | When                                                                     | Then                                                                                                                                                          |
| :--- | :----------------------------------------------------------------------- | :----------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 7.1  | Orders addressed to supplier A and to supplier B                         | Supplier A opens the incoming orders list                                | Only supplier A's orders, newest first, each with reference, store business name, status and total                                                           |
| 7.2  | A `pending` order of 4 units of a product with stock 10                  | The supplier confirms it                                                 | Status `confirmed`; stock 6; one status change (`pending` → `confirmed`, actor = the supplier's user, time = now); the store owner gets an `order.status_changed` notification with `data.reference` |
| 7.3  | A `confirmed` order                                                      | The supplier marks it ready                                              | Status `ready`, with a status change and a store-owner notification                                                                                           |
| 7.4  | A `ready` order                                                          | The supplier marks it completed                                          | Status `completed`, with a status change and a store-owner notification                                                                                       |
| 7.5  | A `pending` order                                                        | The supplier tries to mark it `ready` or `completed`                     | `InvalidTransition`; the status stays `pending`                                                                                                               |
| 7.6  | A `pending` order                                                        | The supplier rejects it with a blank reason                              | `ValidationFailed` with error key `reason`; the status stays `pending`                                                                                        |
| 7.7  | A `pending` order                                                        | The supplier rejects it with a reason                                    | Status `rejected`; the status change stores `reason_code = supplier_reason` and the text; the store owner's notification has `data.reason` equal to the text    |
| 7.8  | An order addressed to another supplier                                   | The supplier tries to change its status                                  | `NotFound`; the order is unchanged                                                                                                                            |
| 7.9  | An order that is `completed`, `rejected` or `cancelled`                  | The supplier tries any status change                                     | `InvalidTransition`                                                                                                                                           |
| 7.10 | A `pending` order of 4 units of a product whose stock is now 3           | The supplier confirms it                                                 | `InsufficientStock`; the status stays `pending`; the stock stays 3                                                                                            |
| 7.11 | Two `pending` orders of 4 units each of a product with stock 6           | Both are confirmed concurrently                                          | The first commits `confirmed`; the second returns `InsufficientStock`; the stock ends at 2                                                                    |
| 7.12 | One `pending` order                                                      | A confirm and a reject run concurrently                                  | The first to commit succeeds; the other returns `InvalidTransition`                                                                                           |
| 7.13 | A `pending` order created at time T                                      | The expiry job runs at T + 71 h 59 min, then at T + 72 h                 | It stays `pending` after the first run; after the second it is `cancelled` with `reason_code = expired` and no actor; the store owner and the supplier are notified |
| 7.14 | A `pending` order created at time T that the expiry job has not processed yet | The supplier confirms or rejects it at T + 73 h                      | `OrderExpired`; the order becomes `cancelled` with `reason_code = expired`, exactly as in 7.13; the stock does not change                                      |

---

### Story 8: Track Order History and Timeline

**As a** store owner,  
**I want to** see all my orders and the timeline of each one,  
**So that** I know what was confirmed, what is ready for pickup, and when.

| ID  | Given                                                                  | When                                     | Then                                                                                                      |
| :-- | :--------------------------------------------------------------------- | :--------------------------------------- | :-------------------------------------------------------------------------------------------------------- |
| 8.1 | Store X has 3 orders and store Y has 2                                 | Store X's owner opens order history      | Exactly store X's 3 orders, newest first, each with its current status                                    |
| 8.2 | An order that went `pending` → `confirmed` → `ready`                   | The store owner opens the order          | The timeline statuses equal [`pending`, `confirmed`, `ready`], times ascending, none missing              |
| 8.3 | An order that belongs to another store                                 | The store owner requests it by id        | `NotFound`                                                                                                 |
| 8.4 | An order with two lines                                                | The store owner opens the order          | Both lines with product name, quantity, unit price and subtotal, and the order total                      |

---

### Story 9: Receive and Read Notifications

**As any** logged-in user (store owner, supplier or administrator),  
**I want to** see my notifications live and mark them as read,  
**So that** I react to new orders, registrations and status changes without checking each page.

| ID  | Given                                                      | When                                                                   | Then                                                                                                                       |
| :-- | :--------------------------------------------------------- | :--------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------- |
| 9.1 | A user with 3 unread and 2 read notifications              | The user opens the notification list                                   | All 5, newest first, and `unread_count = 3`                                                                                |
| 9.2 | An unread notification of the user                         | The user marks it as read twice                                        | After the first call it is read and `unread_count` drops by 1; the second call changes nothing                             |
| 9.3 | A notification of another user                             | The user tries to read or mark it                                      | `NotFound`; it is unchanged                                                                                                |
| 9.4 | A notification about an order                              | The user opens it                                                      | The response contains that order's `order_id`                                                                              |
| 9.5 | The same notification                                      | It is read with `Accept-Language: ar`, then `en`                       | The text is returned in Arabic, then in English                                                                            |
| 9.6 | A store owner                                              | A supplier confirms one of the store's orders                          | The notification is broadcast on the private channel of that store owner's user with its `type`, `data.reference` and `order_id` |
| 9.7 | A store owner with StockLink open (end-to-end, local broadcaster) | A supplier's confirm call returns                               | Within 3 s, an element with `role="alert"` shows the `order.status_changed` text with the reference, and the unread badge equals its previous value + 1, without a reload |
| 9.8 | A logged-in user                                           | The user requests authorization for another user's private channel     | HTTP 403                                                                                                                   |
| 9.9 | A browser set offline while 2 notifications are created (end-to-end) | It is set online again                                       | Within 5 s the client requests the notification list once, and the badge equals the returned `unread_count`               |

---

### Story 10 [DEPRECATED: SUPERSEDED BY STORY 13]: Register a Supplier or Store Account

**As a** visitor,  
**I want to** register my business as a supplier or as a store,  
**So that** an administrator can review it and give me access to StockLink.

| ID    | Given                                                      | When                                                                                                    | Then                                                                                                                                                      |
| :---- | :--------------------------------------------------------- | :------------------------------------------------------------------------------------------------------ | :-------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 10.1  | No account for the email                                   | A visitor registers as supplier with name, email, password and confirmation, business name, license number and phone | HTTP 202 `RegistrationReceived`; a `supplier` account with approval status `pending`; every administrator gets a `registration.submitted` notification; no session |
| 10.2  | No account for the email                                   | A visitor registers as store with the same fields, once with a license number and once (other email) without | Same as 10.1 with a `store` account in both cases; the license number is stored when given and empty otherwise |
| 10.3  | An account with that email that is `pending` or `approved` | A visitor registers with that email                                                                     | Same status and body as 10.1; no account is created or changed; one `RegistrationAttemptEmail` is sent to that address                                    |
| 10.4  | A `rejected` account with that email                       | A visitor registers with that email                                                                     | Same status and body as 10.1; nothing changes yet; one `ReapplicationEmail` with a one-time link valid 24 h is sent; earlier unused links stop working    |
| 10.5  | A re-application link sent at time T                       | It is used before T + 24 h with new name, password, business name, license number (required for a supplier) and phone            | Those fields are replaced (email and role stay); approval status `pending`; the old reason is cleared; administrators are notified; the link cannot be used again |
| 10.6  | A re-application link sent at time T                       | It is used at T + 24 h or later                                                                         | `LinkExpired`; nothing changes                                                                                                                            |
| 10.7  | Three registration emails already sent to one address in the last hour | A 4th registration with that address arrives                                            | Same status and body as 10.1; no email is sent                                                                                                            |
| 10.8  | Any visitor                                                | The password is shorter than 8 characters or differs from its confirmation                              | `ValidationFailed` with error key `password`; nothing is created                                                                                          |
| 10.9  | Any visitor                                                | The requested role is `admin` or any value other than `supplier` or `store`                             | `ValidationFailed` with error key `role`; nothing is created                                                                                              |
| 10.10 | A completed registration                                   | The stored password is read from the database                                                           | It is a bcrypt hash with cost ≥ 10 and does not equal the plain password                                                                                 |
| 10.11 | An account for `shop@x.com`                                | A visitor registers with `" Shop@X.com "`                                                               | It is treated as `shop@x.com` and handled as in 10.3                                                                                                      |
| 10.12 | Any visitor                                                | A visitor registers as supplier with a blank license number, or one longer than 50 characters          | `ValidationFailed` with error key `license_number`; nothing is created                                                                                    |
| 10.13 | Any visitor                                                | A visitor registers as store with a license number longer than 50 characters                            | `ValidationFailed` with error key `license_number`; nothing is created                                                                                    |

---

### Story 11: Deactivate and Reactivate Accounts

**As a** system administrator,  
**I want to** deactivate an approved supplier or store account and reactivate it later,  
**So that** a business that breaks the rules stops trading.

| ID   | Given                                                                     | When                                                           | Then                                                                                                                                                                  |
| :--- | :------------------------------------------------------------------------ | :------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 11.1 | An approved, active supplier logged in on two browsers                    | The administrator deactivates it                               | Status `suspended`; the next request from either browser gets `Unauthenticated` (its sessions are deleted); its open live-notification connections are closed; the supplier is absent from the directory (4.1); login returns `AccountSuspended`            |
| 11.2 | A supplier with 1 `pending` order, 1 `confirmed` order of 4 units and 1 `ready` order of 2 units of a product with stock 10 | The administrator deactivates it | All three become `cancelled` with `reason_code = supplier_deactivated` and actor = the administrator; the stock becomes 16 (the confirmed and ready units return); each store owner gets an `order.cancelled_account_deactivated` notification saying the supplier's account was deactivated; `completed` orders are unchanged |
| 11.3 | An approved, active store with a logged-in session, 1 `pending` order and 1 `confirmed` order of 3 units of a product with stock 5 | The administrator deactivates it | Status `suspended`; the next request from its session gets `Unauthenticated`; both orders become `cancelled` with `reason_code = store_deactivated`; the stock becomes 8; each supplier gets an `order.cancelled_account_deactivated` notification saying the store's account was deactivated |
| 11.4 | A `suspended` account                                                     | The administrator reactivates it                               | Status `active`; login works again; orders cancelled by the deactivation stay `cancelled`                                                                            |
| 11.5 | An administrator account (including the administrator's own)              | An administrator tries to deactivate it                        | `CannotDeactivateAdmin`; nothing changes                                                                                                                             |
| 11.6 | A `suspended` account, and an `active` one                                | The administrator deactivates the first and reactivates the second | `AlreadySuspended` and `AlreadyActive`; nothing changes                                                                                                         |
| 11.7 | A supplier or store whose registration is `pending` or `rejected`         | The administrator tries to deactivate it                       | `NotApproved`; nothing changes                                                                                                                                       |
| 11.8 | A logged-in supplier                                                      | The supplier calls the deactivate endpoint                     | `Forbidden`                                                                                                                                                          |

---

### Story 12: Manage Product Categories

**As a** system administrator,  
**I want to** keep the list of product categories,  
**So that** suppliers classify products the same way and store owners can find them.

Names are compared after normalisation: blank-trimming (4.0), lower-casing for English, and for Arabic removing
diacritics and tatweel and mapping أ إ آ → ا, ى → ي, ة → ه. The display form is stored unchanged.

| ID   | Given                                          | When                                                                   | Then                                                                                                     |
| :--- | :--------------------------------------------- | :--------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------- |
| 12.1 | No category named "مواد غذائية" / "Groceries"  | The administrator creates it with both names                           | HTTP 201; it is active and `GET /api/categories` as a supplier includes it                               |
| 12.2 | A category with English name "Groceries" and Arabic name "مواد غذائية" | The administrator creates one with " groceries ", or with Arabic "مواد غذائيه" | `CategoryNameTaken`; nothing is created                                                    |
| 12.3 | A category used by 3 products                  | The administrator renames it                                           | The 3 products keep the same `category_id`, and both the supplier list and the store catalog show the new name |
| 12.4 | An active category used by 3 products          | The administrator deactivates it                                       | `GET /api/categories` as a supplier excludes it; the 3 products keep it and can still be edited (for example 3.4) |
| 12.5 | Any create or rename                           | The Arabic or the English name is blank                                | `ValidationFailed` with the error key of the blank name                                                  |
| 12.6 | A logged-in supplier                           | The supplier calls the create-category endpoint                        | `Forbidden`                                                                                              |

---

### Story 13: Register a Supplier or Store Account With Email Verification

Replaces Story 10 (decided by the project owner on 2026-12-22): a registration reaches the administrator only after
the applicant proves they own the email address.

**As a** visitor,  
**I want to** register my business as a supplier or as a store and confirm my email address,  
**So that** an administrator can review a registration that really belongs to me and give me access to StockLink.

| ID    | Given                                                                  | When                                                                                                    | Then                                                                                                                                                      |
| :---- | :--------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------ | :-------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 13.1  | No account for the email                                               | A visitor registers as supplier with name, email, password and confirmation, business name, license number and phone | HTTP 202 `RegistrationReceived`; a `supplier` account with approval status `pending` and no verified email; one `VerificationEmail` with a one-time link valid 24 h; no administrator notification; not in the pending queue; no session |
| 13.2  | No account for the email                                               | A visitor registers as store with the same fields, once with a license number and once (other email) without | Same as 13.1 with a `store` account in both cases; the license number is stored when given and empty otherwise                                          |
| 13.3  | A verification link sent at time T                                     | It is used before T + 24 h                                                                              | The email is verified at that time; every administrator gets a `registration.submitted` notification; the registration is in the pending queue (2.1); the link cannot be used again |
| 13.4  | A verification link sent at time T                                     | It is used at T + 24 h or later, or a second time                                                       | `LinkExpired`; nothing changes                                                                                                                            |
| 13.5  | An account with that email whose email is not verified yet             | A visitor registers with that email                                                                     | Same status and body as 13.1; the account is not changed; a new `VerificationEmail` is sent and earlier unused links stop working                       |
| 13.6  | An account with that email that is verified and `pending`, or `approved` | A visitor registers with that email                                                                   | Same status and body as 13.1; nothing is created or changed; one `RegistrationAttemptEmail` is sent to that address                                       |
| 13.7  | A verified, `rejected` account with that email                         | A visitor registers with that email                                                                     | Same status and body as 13.1; nothing changes yet; one `ReapplicationEmail` with a one-time link valid 24 h is sent; earlier unused links stop working    |
| 13.8  | A re-application link sent at time T                                   | It is used before T + 24 h with new name, password, business name, license number (required for a supplier) and phone | Those fields are replaced (email and role stay); approval status `pending`; the old reason is cleared; administrators are notified; the link cannot be used again |
| 13.9  | A re-application link sent at time T                                   | It is used at T + 24 h or later                                                                         | `LinkExpired`; nothing changes                                                                                                                            |
| 13.10 | One unused verification or re-application link                         | It is used by two requests concurrently                                                                 | Exactly one succeeds; the other returns `LinkExpired`                                                                                                     |
| 13.11 | Three registration emails already sent to one address in the last hour | A 4th registration with that address arrives                                                            | Same status and body as 13.1; no email is sent                                                                                                            |
| 13.12 | Any visitor                                                            | The password is shorter than 8 characters or differs from its confirmation                              | `ValidationFailed` with error key `password`; nothing is created                                                                                          |
| 13.13 | An existing account for the email, and a new email                     | Each registration has a 7-character password and is otherwise valid                                     | Both get `ValidationFailed` with exactly the error key `password` (the email never causes a different error)                                              |
| 13.14 | Any visitor                                                            | The requested role is `admin` or any value other than `supplier` or `store`                             | `ValidationFailed` with error key `role`; nothing is created                                                                                              |
| 13.15 | A visitor                                                              | The request also carries `approval_status`, `status`, `email_verified_at` or `role = admin` fields       | Those fields are ignored or rejected as in 13.14; the account is `pending` and unverified                                                                |
| 13.16 | A completed registration                                               | The stored password is read from the database                                                           | It is a bcrypt hash with cost ≥ 10 and does not equal the plain password                                                                                 |
| 13.17 | An account for `shop@x.com`                                            | A visitor registers with `" Shop@X.com "`                                                               | It is treated as `shop@x.com` and handled as in 13.5–13.7                                                                                                 |
| 13.18 | Any visitor                                                            | A visitor registers as supplier with a blank license number, or one longer than 50 characters          | `ValidationFailed` with error key `license_number`; nothing is created                                                                                    |
| 13.19 | Any visitor                                                            | A visitor registers as store with a license number longer than 50 characters                            | `ValidationFailed` with error key `license_number`; nothing is created                                                                                    |
| 13.20 | An unverified account                                                  | Its correct email and password are submitted to login                                                   | `NotApproved` and no session                                                                                                                             |


---

### Story 14: Approve or Reject a Registration With the Applicant's Contact Details

Replaces Story 2 (decided by the project owner on 2026-12-24): the administrator also sees who applied and how to reach
them, so a registration can be checked and the applicant contacted before the decision. The reference "(2.1)" in AC 13.3
now means 14.1.

**As a** system administrator,  
**I want to** review pending supplier and store registrations with the applicant's name and contact details, and
approve or reject them,  
**So that** only reviewed businesses trade on StockLink and I can contact an applicant when needed.

Conventions of this story:

- **Registration id.** A registration is addressed by its applicant's user id. It is *in scope* when the user exists,
  is a supplier or store, and has a verified email (invariant #29). Details also need the registration to be `pending`,
  so a decided id answers `NotFound` there (14.3); approve and reject answer a decided id with `NotPending` (14.7).
- **Submission time.** `submitted_at` on the supplier or store profile: set when the email is verified (13.3) and again
  when a re-application is made (13.8). The queue is ordered by `submitted_at` ascending, then id ascending
  (overriding 4.0 "Ordering" for this queue). A
  re-applied registration is `pending` with `decided_by` and `decided_at` null, and its details do not show the earlier
  decision.
- **Order of checks.** CSRF on approve and reject (419), session (401 `Unauthenticated`), role (403 `Forbidden`),
  registration in scope (404 `NotFound`), pending status (409 `NotPending`), then the `reason` field (422
  `ValidationFailed`). A `reason` sent with approve is ignored.
- **Contact details.** Applicant email and phone appear only in the administrator's registration details response.
- **Emails.** `ApprovalEmail` and `RejectionEmail` go to the applicant's address only, and no other mail is sent
  (4.0 "Email"). Each mail's subject and body contain both the Arabic and the English text.
- **Reason length.** Counted in Unicode characters (code points) after trimming (4.0 "Blank").
- **Limits.** The queue is paginated (50 per page, 4.1 "Lists"); the routes allow 60 requests per minute per
  administrator (4.1, every other authenticated route).

| ID    | Given                                                                    | When                                                                 | Then                                                                                                                                                                                        |
| :---- | :----------------------------------------------------------------------- | :------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 14.1  | Verified pending registrations: two stores and two suppliers, plus one approved and one unverified | The administrator opens the first page of the pending queue | `total` 4 and exactly the four verified pending ones, oldest `submitted_at` first, each with only `id`, `role`, `name`, `business_name` and `license_number` (`null` for a store that gave none) |
| 14.2  | A registration in the pending queue                                      | The administrator opens its details                                  | Only `id`, `role` (the enum value), `name`, `business_name`, `license_number`, `email`, `phone` and `submitted_at` (ISO-8601, UTC)                                                     |
| 14.3  | An id that is decided, unverified, an administrator's, or of no user     | The administrator opens its details                                  | `NotFound`, with the same status and body in all four cases                                                                                                                                 |
| 14.4  | A pending supplier, and a pending store registration                     | The administrator approves each                                      | Approval status `approved` with `decided_by` the administrator and `decided_at` the current time; each can log in (1.1); one `ApprovalEmail` to each applicant's address, whose rendered parts do not contain the registration password, and no other mail |
| 14.5  | A pending store registration                                             | The administrator rejects it with no `reason`, a blank reason (4.0), or one of 501 characters after trimming | `ValidationFailed` with error key `reason`; the status stays `pending`; no email                                                                              |
| 14.6  | A pending supplier, and a pending store registration                     | The administrator rejects each with a reason (one of them exactly 500 characters) | Approval status `rejected` with `decided_by` and `decided_at`; the trimmed reason is stored; one `RejectionEmail` containing the reason to each applicant's address, and no other mail |
| 14.7  | A registration that is `approved` or `rejected`                          | The administrator tries to approve or reject it (with or without a valid reason) | `NotPending` and nothing changes; no email                                                                                                                                  |
| 14.8  | An id that is unverified, an administrator's, or of no user              | The administrator tries to approve or reject it                      | `NotFound` and nothing changes; no email                                                                                                                                                    |
| 14.9  | A logged-in supplier or store                                            | It opens the queue or any id's details, or approves or rejects any id (existing or not; approve and reject carry a valid CSRF token) | `Forbidden` and nothing changes                                                                                                                                  |
| 14.10 | A visitor without a session                                              | It calls any of these routes (approve and reject carry a valid CSRF token) | `Unauthenticated` and nothing changes                                                                                                                                                       |
| 14.11 | A pending registration                                                   | An approve and a reject, or two approvals by two administrators, run concurrently (4.0) | Exactly one succeeds and the other gets `NotPending`; `decided_by` is the winner's; exactly one decision email is sent                                       |
| 14.12 | Registration A submitted at T1 and rejected, and B submitted at T2 > T1  | A re-applies at T3 > T2                                              | The queue lists B before A; A's `submitted_at` is T3; A's details show no earlier decision, and its `decided_by` and `decided_at` are null                                                                                                                                        |

---

### Story 15: View an Incoming Order's Details

Added beside Story 7 (decided by the project owner on 2026-12-27): AC 7.1 fixes the fields of the incoming orders list,
so what the store ordered and its note are shown here, before the supplier confirms or rejects. Story 7 is unchanged.

**As a** supplier,  
**I want to** open an order addressed to me and see its lines and the store's note,  
**So that** I know what to prepare, and when it will be collected, before I decide.

Conventions of this story:

- **Order id.** An order is addressed by its `id` here and in the status routes of Story 7, so each item of the
  incoming orders list (7.1) also carries its `id`.
- **Order of checks.** Session (401 `Unauthenticated`), role (403 `Forbidden`), then an order addressed to this supplier
  (404 `NotFound`).
- **Reading changes nothing.** The status shown is the stored one. A `pending` order past its 72 hours reads `pending`
  until the expiry job or a decision cancels it (7.13, 7.14).
- **Lines.** In the order they were stored (line id ascending). Quantity, unit price and subtotal are those of
  submission time; the product name and unit are the product's current ones, because order lines do not store them.
- **Note.** The stored text (4.0 "Blank": trimmed), with its line breaks, or `null` when the store wrote none. It is
  text typed by another user and is only ever shown as plain text.

| ID   | Given                                                                    | When                                                  | Then                                                                                                                                                                                                 |
| :--- | :----------------------------------------------------------------------- | :---------------------------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 15.1 | An order of supplier A with two lines and the note "after 10 am"         | Supplier A opens its details                          | Only `id`, `reference`, `business_name` (the store's), `status`, `created_at` (ISO-8601, UTC), `total`, `note` = "after 10 am" and `lines`, each line with only `product_name`, `unit`, `quantity`, `unit_price` and `subtotal` |
| 15.2 | An order submitted without a note                                        | The supplier opens its details                        | `note` is `null`                                                                                                                                                                                     |
| 15.3 | An order whose product was then renamed, given a new price and deactivated | The supplier opens its details                      | The line has the new name, and the quantity, unit price and subtotal of submission time; the total is unchanged                                                                                      |
| 15.4 | One order in each status: `pending`, `confirmed`, `ready`, `completed`, `rejected`, `cancelled` | The supplier opens each one    | Each answers with its own status and all the fields of 15.1                                                                                                                                          |
| 15.5 | An order addressed to supplier B, an id of no order, an id that is not a number, and one too large for the database | Supplier A opens each one | `NotFound`, with the same status and body in all four cases                                                                                                                                         |
| 15.6 | An order, the store owner who placed it, and an administrator            | Each of the two opens its details through this route  | `Forbidden`                                                                                                                                                                                          |
| 15.7 | A visitor without a session                                              | The visitor opens an order's details                  | `Unauthenticated`                                                                                                                                                                                    |
| 15.8 | A `pending` order created at time T that the expiry job has not processed yet | The supplier opens its details at T + 73 h       | Status `pending`; the order, its timeline and the notifications do not change                                                                                                                        |
| 15.9 | An order whose note is `<script>document.title = "x"</script>`, a line break and a second line (end-to-end) | The supplier opens the order on the screen | Both lines of the note are shown exactly as typed, one under the other, and the page title does not change                                                                         |

---

### Story 16: Log Out

Moved up from "Could Have" (U16, U30, U37) by the project owner on 2026-12-30. One story covers the three roles.

**As a** logged-in store owner, supplier or administrator,  
**I want to** log out of the browser I am using,  
**So that** the next person at this computer cannot open my account.

Conventions of this story:

- **This browser only.** Logging out ends the session of the browser it is used in, with all its tabs. Sessions of the
  same account in other browsers stay.
- **No question first.** One press logs out. Everything saved stays, the cart too; text typed into a form and not sent
  is discarded.
- **No record.** Logging out writes no `audit_log` row and sends no notification or email.
- **Rate limit.** That of every other authenticated route (4.1).

| ID    | Given                                                                                                                | When                                                                   | Then |
| :---- | :------------------------------------------------------------------------------------------------------------------- | :--------------------------------------------------------------------- | :--- |
| 16.1  | A store owner, a supplier and an administrator, each logged in                                                       | Each logs out                                                          | HTTP 204 with an empty body; that session no longer exists on the server |
| 16.2  | A user who logged out, and a copy of the session cookie from before                                                  | A request is sent with the old cookie                                  | `Unauthenticated` |
| 16.3  | One account logged in on browsers A and B                                                                            | The user logs out on A                                                 | The next request from A gets `Unauthenticated`; the next request from B succeeds |
| 16.4  | A store owner with 2 lines in the cart and 1 `pending` order                                                         | The store owner logs out and logs in again                             | The cart has the same 2 lines and quantities; the order is still `pending` |
| 16.5  | A visitor without a session, and a user whose session has ended                                                      | Each sends the log out request                                         | `Unauthenticated`; nothing changes |
| 16.6  | A logged-in user                                                                                                     | The log out request is sent without a valid CSRF token                 | `CsrfTokenMismatch`; the user is still logged in |
| 16.7  | One account with live connections open on browsers A and B, and the live server running                              | The user logs out on A, then a notification is created for the account | No tab of A receives it; B shows it without a page reload, within 60 seconds |
| 16.8  | A logged-in user, and the live server is down                                                                        | The user logs out                                                      | HTTP 204 and the session has ended, as in 16.1 |
| 16.9  | A logged-in user on the home page, and one on the notifications page, at 1366×768, 820×1180 and 390×844 (end-to-end) | The user presses "Log out"                                             | The log in page opens; the button is reachable by keyboard and has its text in Arabic and English |
| 16.10 | A user who has just logged out (end-to-end)                                                                          | The user presses the browser's Back button                             | The account's business name, person name and the data of the page before are not shown |
| 16.11 | A store owner who logged out (end-to-end)                                                                            | A supplier logs in on the same browser, without a page reload          | The sidebar, menu, notifications and unread count are the supplier's; nothing of the store owner's is shown |
| 16.12 | A user whose session has already ended (end-to-end)                                                                  | The user presses "Log out"                                             | The log in page opens, with no error message |
| 16.13 | A logged-in user whose log out request gets no answer, or any error other than `Unauthenticated` (end-to-end)        | The user presses "Log out"                                             | The page stays, a message asks to try again, and the button works again |
| 16.14 | A logged-in user with a slow request still running                                                                   | The user logs out, then the slow request finishes                      | The next request from that browser gets `Unauthenticated`: the finished request does not bring the session back |

---

### Story 17: See the Current Month in the Sidebar

Asked for by the project owner on 2026-12-31: a plain calendar of the current month. It shows no orders, dates of orders
or registration requests, so it needs no API and no data of the account.

**As a** logged-in store owner, supplier or administrator,  
**I want to** see the current month in the sidebar,  
**So that** I know today's date and its place in the month while I work.

Conventions of this story:

- **Current month only.** There is no way to another month, and a day cannot be pressed.
- **Which day.** Today and the month follow the `Asia/Gaza` time zone, whatever the zone of the user's device.
  The time itself is the device's clock.
- **Look** (project owner's choice, 2026-12-31): "the big number". Today's number stands very large and faint behind the
  month, at the bottom corner on the end side; it is decoration, hidden from screen readers. The title is today's
  weekday, the month and the year. The week starts on Saturday and today is a filled `accent` circle
  (design-system.md, "Sidebar"). Digits are Latin in both languages. Motion runs once after a full page load, not
  when moving between pages, and not at all with reduced motion.
- **Small screens.** It is part of the sidebar, so it is not shown below 1024px.

| ID   | Given (all end-to-end) | When | Then |
| :--- | :--- | :--- | :--- |
| 17.1 | A logged-in store owner, supplier and administrator, on 31 December 2026, at 1366×768 | A signed-in page opens | The calendar is below the menu: the title "Thursday, December 2026", days 1 to 31, a large faint 31 behind them, 1 December under Tuesday, and only day 31 marked as today; the calendar, the header and "Log out" are wholly in view without scrolling |
| 17.2 | A device set to another time zone, at 2026-12-31 22:00:00 UTC | A signed-in page opens | The calendar shows January 2027 with day 1 as today |
| 17.3 | A signed-in page left open past midnight in Gaza | The new day begins, or a page hidden at that time is shown again | Within 60 seconds today, the title and the large number move to the new day, and to the new month when it changed, without a page reload |
| 17.4 | The calendar in Arabic, then in English | The user switches the language | Month and weekday names are in that language, and the days run in its direction |
| 17.5 | A screen reader user | They reach the calendar | It is one element whose name is today's full date ("Thursday, 31 December 2026"); the day numbers are hidden from screen readers, and nothing in it is in the Tab order |
| 17.6 | A user who asks for reduced motion | A signed-in page opens | The calendar is there at once, without motion |
| 17.7 | A viewport of 820×1180, and one of 390×844 | A signed-in page opens | The calendar is not shown |
| 17.8 | A signed-in page whose calendar has appeared | The user opens another page from the menu | The calendar stays as it is, and its motion does not run again |
| 17.9 | 1 May 2026, a month that covers six weeks, at 1366×768 | An administrator opens a signed-in page | Days 1 to 31 are all wholly in view without scrolling, and so is "Log out" |

---

### Story 18: Search Products Across Suppliers

Iteration 2 (U19), asked for by the project owner on 2026-12-31.

**As a** store owner,  
**I want to** search the products of all suppliers by word or by category,  
**So that** I find what I need and compare prices without opening every catalog.

Conventions of this story:

- **What is searched.** Available products only (`is_active`, supplier approved and active), of every supplier.
- **Search text** (`q`). Trimmed (4.0 "Blank"), then split into words at whitespace. A product matches when its name
  contains every word, in any order and also inside a longer word. Names and words are compared after the normalisation
  of Story 12. `%`, `_` and `\` are ordinary characters.
- **Category** (`category_id`). Narrows the result to products of that category. A category that was deactivated still
  finds the products that keep it; an id of no category finds nothing.
- **At least one of the two is needed.** With both, a product must match both.
- **Result.** Pages of 50 with `total` (4.1 "Lists"), by product name then id. Routes for store owners only, with the
  read limit of 4.1 (120 requests per minute).
- **Screen.** The search is sent by pressing Enter or the search button, not at each letter. The page address holds the
  text, the category and the page number.

| ID    | Given | When | Then |
| :---- | :--- | :--- | :--- |
| 18.1  | Available products "حليب طازج" and "جبنة بالحليب" of supplier A and "حليب مجفف" of supplier B, and "عصير" of A | The store owner searches for "حليب" | `total` 3 and exactly the three products with "حليب" in the name, by name then id, each with only `id`, `name`, `category_name_ar`, `category_name_en`, `unit`, `price`, `supplier_id` and `business_name` |
| 18.2  | Products matching "rice": one available, one with `is_active = false`, one of a suspended supplier and one of a supplier that is not approved | The store owner searches for "rice" | Exactly the available one |
| 18.3  | An available product "أرز بسمتي" and another "Basmati Rice" | The store owner searches for "ارز", for "بسمتي أرز" and for "RICE" | The first two find "أرز بسمتي"; the third finds "Basmati Rice" |
| 18.4  | 3 available products in category X and 2 in category Y, one of each named with "tea" | The store owner sends category X alone, then category X with "tea" | Exactly the 3 of X; then exactly the one of X named with "tea" |
| 18.5  | Any store owner | The search has no `category_id`, and `q` is missing or blank | `ValidationFailed` with error key `q` |
| 18.6  | Any store owner | `q` has 101 characters after trimming; in another request `category_id` is not a whole number | `ValidationFailed` with error key `q`; then with error key `category_id` |
| 18.7  | An available product "Juice 100%" and another "Juice 1000" | The store owner searches for "100%" | Exactly "Juice 100%" |
| 18.8  | 120 available products named with "tea" | The store owner opens page 1, page 3, then page 4 | 50 products and `total` 120; the last 20; an empty page with `total` 120 |
| 18.9  | A visitor, a supplier and an administrator | Each sends a search | `Unauthenticated`; `Forbidden`; `Forbidden` |
| 18.10 | An available product found by a search (end-to-end) | The store owner adds it to the cart from the result, opens its supplier from the result, then presses Back | The cart has the product; the supplier's catalog opened; the same result is shown again with its text and category |
| 18.11 | A search that finds nothing (end-to-end) | The store owner sends it | A message says that no product was found and names the searched text; the text stays in the field |

---

### Story 19: Keep a List of Favorite Suppliers

Iteration 2 (U28), asked for by the project owner on 2026-12-31.

**As a** store owner,  
**I want to** mark suppliers as favorites and reach them from my home page,  
**So that** I open the suppliers I order from every week without looking for them.

Conventions of this story:

- **Private.** Favorites belong to one store. No supplier or administrator can see them, and marking sends no
  notification.
- **Repeating is safe.** Marking a favorite again, or removing a supplier that is not a favorite, succeeds and changes
  nothing.
- **Hidden suppliers.** A favorite whose supplier is suspended is not listed; it comes back by itself when the supplier
  is reactivated. It can still be removed meanwhile.
- **List.** Pages of 50 with `total` (4.1 "Lists"), by business name then id. Every page also carries `supplier_ids`, the
  ids of all listed favorites, so the screens can mark them. The directory and catalog answers of Story 4 do not change.

| ID   | Given | When | Then |
| :--- | :--- | :--- | :--- |
| 19.1 | An approved, active supplier that is not a favorite of the store | The store owner marks it as a favorite, twice | HTTP 204 both times; the store has it as a favorite once |
| 19.2 | A favorite of the store | The store owner removes it, twice | HTTP 204 both times; it is no longer a favorite |
| 19.3 | Store X with favorites "Badr" and "Amal", and store Y with favorite "Cedar" | Store X's owner opens the favorites list | `total` 2 and exactly "Amal" then "Badr", each with only `id` and `business_name`; `supplier_ids` holds exactly their two ids |
| 19.4 | A store with 52 favorites, one of them suspended | The store owner opens page 1, then page 2 | 50 suppliers, then 1; both pages have `total` 51 and the same 51 `supplier_ids`, without the suspended one |
| 19.5 | A supplier that is pending, rejected or suspended, an id of no supplier and an id that is not a number | The store owner marks each as a favorite | `NotFound`, with the same status and body in every case; nothing is stored |
| 19.6 | A favorite whose supplier is then suspended, and later reactivated | The store owner opens the favorites list after each change | It is absent, then listed again |
| 19.7 | One supplier that is not a favorite | Two requests of the same store mark it concurrently (4.0) | Both get HTTP 204; the store has it as a favorite once |
| 19.8 | A visitor, a supplier and an administrator | Each opens the favorites list, marks and removes a supplier (with a valid CSRF token) | `Unauthenticated`; `Forbidden`; `Forbidden`; nothing changes |
| 19.9 | A store owner on the directory (end-to-end) | They mark a supplier with its favorite button, open the home page and press the supplier there | The button shows the marked state and tells it to screen readers (`aria-pressed`); the home page lists the supplier; its catalog opens |
| 19.10 | A store owner without favorites (end-to-end) | They open the home page | The favorites area says how to add one and links to the directory |
| 19.11 | A favorite button whose request gets no answer or an error (end-to-end) | The store owner presses it | The button returns to its earlier state and a message asks to try again |

---

### Story 20: Cancel a Pending Order

Iteration 2 (U24), asked for by the project owner on 2026-12-31. The owner decided on 2026-12-18 that a store cancels
only `pending` orders. An order is not edited: the store owner cancels it and submits a new one.

**As a** store owner,  
**I want to** cancel an order the supplier has not confirmed yet,  
**So that** a mistake does not reach the supplier's preparation.

Conventions of this story:

- **Reason.** Required, 1–500 characters (4.1 "Size limits"), stored trimmed. It is text typed by a user and is only
  ever shown as plain text.
- **Order of checks.** CSRF token, session, role, an order of this store (`NotFound`), the 72 hours (`OrderExpired`),
  the status (`InvalidTransition`), then the `reason` field (`ValidationFailed`), as for the supplier's actions.
- **Stock.** It does not change, because only confirming reduces it.

| ID    | Given | When | Then |
| :---- | :--- | :--- | :--- |
| 20.1  | A `pending` order of the store, of 4 units of a product with stock 10 | The store owner cancels it with the reason "Wrong quantity" | HTTP 200; status `cancelled`; stock 10; one status change (`pending` → `cancelled`, actor = the store owner, `reason_code = store_reason`, the trimmed reason, time = now) |
| 20.2  | The order of 20.1 | The cancellation completes | The supplier gets one `order.cancelled_by_store` notification with `data.reference`, `data.reason` equal to the text and the `order_id`; the store owner gets none |
| 20.3  | A `pending` order | The store owner cancels it with no reason, a blank one, or one of 501 characters after trimming | `ValidationFailed` with error key `reason`; the order stays `pending`; no notification |
| 20.4  | One order in each of `confirmed`, `ready`, `completed`, `rejected` and `cancelled` | The store owner tries to cancel each | `InvalidTransition`; nothing changes |
| 20.5  | A `pending` order created at time T that the expiry job has not processed yet | The store owner cancels it at T + 72 h or later | `OrderExpired`; the order becomes `cancelled` with `reason_code = expired`, with the notifications of 7.13 |
| 20.6  | One `pending` order | The store owner's cancellation and the supplier's confirmation run concurrently (4.0) | The first to commit succeeds; the other returns `InvalidTransition`; the stock is reduced only when the confirmation won |
| 20.7  | An order of another store, an id of no order and an id that is not a number | The store owner tries to cancel each | `NotFound`, with the same status and body in all three cases; nothing changes |
| 20.8  | A visitor, a supplier and an administrator | Each tries to cancel an existing `pending` order (with a valid CSRF token) | `Unauthenticated`; `Forbidden`; `Forbidden`; nothing changes |
| 20.9  | An order cancelled by its store with a reason | The store owner opens it (8.2) | The timeline is [`pending`, `cancelled`], and the last entry shows the store's business name and the reason |
| 20.10 | A `pending` order and a `confirmed` one (end-to-end) | The store owner opens each | Only the `pending` one has the "Cancel order" button; pressing it asks for the reason first, and closing that question changes nothing |
| 20.11 | A supplier with StockLink open and the live server running (end-to-end) | A store cancels a `pending` order addressed to it with the reason `<b>x</b>` | Within 5 seconds the alert shows the order's reference, and the list of notifications shows the reason exactly as typed |

---

### Story 21: Reset a Forgotten Password

Iteration 2 (U5), moved up from "Could Have" by the project owner on 2026-12-31.

**As a** supplier, store owner or administrator who forgot the password,  
**I want to** set a new one through a link sent to my email address,  
**So that** I get back into my account without asking anyone.

Conventions of this story:

- **Who gets a link.** Every account whose email address is verified, whatever its role, approval or status. A new
  password changes none of these: a suspended or not approved account still cannot log in (1.5, 1.6).
- **Link.** One use, valid 60 minutes, stored only as a hash. A newer link stops the older ones of the same account.
  Opening the page does not use it; only a password that was accepted does.
- **Emails.** `PasswordResetEmail` carries the link; `PasswordChangedEmail` tells that the password was changed and
  carries neither a link that changes it nor the password. Subject and body are in Arabic and English. At most three
  `PasswordResetEmail`s are sent to one address per hour, counted apart from the registration emails.
- **Rate limit.** Both routes are public and count with registration: 5 requests per minute per client IP (4.1).
- **Record.** Each reset writes one `audit_log` row `account.password_reset` with the account as actor and target and
  no values.

| ID    | Given | When | Then |
| :---- | :--- | :--- | :--- |
| 21.1  | An approved, active supplier, a store owner and an administrator, each with a verified email | A visitor asks for a reset for each address | HTTP 202 `PasswordResetRequested`; one `PasswordResetEmail` to each address with a link valid 60 minutes; the password and the sessions do not change |
| 21.2  | An email without an account, one whose account is not verified, and one whose account is verified | A visitor asks for a reset for each | The same status and body in all three cases; only the verified one gets an email |
| 21.3  | Any visitor | The email is blank or not an email address | `ValidationFailed` with error key `email`; no email is sent |
| 21.4  | A link sent at time T, and the account logged in on two browsers | It is used before T + 60 min with a new password and the same confirmation | HTTP 204; the new password logs in and the old one gets `InvalidCredentials`; the next request from either browser gets `Unauthenticated`, and their live connections are closed; one `PasswordChangedEmail` is sent; no session is opened |
| 21.5  | A link sent at time T | It is used at T + 60 min or later, a second time, or after a newer link was sent | `LinkExpired`; the password does not change |
| 21.6  | An unused link | The password is shorter than 8 characters or differs from its confirmation, then a valid one is sent with the same link | `ValidationFailed` with error key `password`; then HTTP 204 |
| 21.7  | One unused link | Two requests use it concurrently (4.0) | Exactly one succeeds; the other returns `LinkExpired` |
| 21.8  | An email locked after 5 failed logins (1.3) | Its account resets the password, then logs in with it | Login succeeds: the reset ended the lock and set the failed-login count to 0 |
| 21.9  | Three `PasswordResetEmail`s sent to one address in the last hour | A 4th reset is asked for | The same status and body as 21.1; no email; the newest link still works until its own end |
| 21.10 | A suspended account with a verified email | It resets the password and logs in with it | The reset succeeds; the login returns `AccountSuspended` |
| 21.11 | A verification or re-application link (Story 13) | Its token is sent as a reset link | `LinkExpired`; the password does not change |
| 21.12 | A completed reset | The stored password, the audit row and the log are read | The password is a bcrypt hash with cost ≥ 10; neither the row nor the log holds the password, the token or the email address |
| 21.13 | A visitor on the log in page (end-to-end) | They press "Forgot your password?", send their address, open the link and set a new password | The log in page opens and says that the password was changed; the new password logs in |
| 21.14 | A visitor with an expired link (end-to-end) | They send a new password | A message says that the link no longer works, with a way to ask for a new one |

---

### Story 22: Update My Profile

Iteration 2 (U15, U29), moved up from "Could Have" by the project owner on 2026-12-31. One story covers both roles.

**As a** supplier or store owner,  
**I want to** see my account's details and correct my name, business name and phone,  
**So that** the businesses I trade with and the administrator see the right details.

Conventions of this story:

- **What can change.** `name`, `business_name` and `phone`, with the rules of registration (4.1 "Size limits"). The
  change is immediate and needs no new approval.
- **What cannot.** `email`, `role` and `license_number` are shown and cannot be changed here, because the approval was
  given on them. When they are sent they are ignored, as any other field.
- **Partial change.** A field that is not sent keeps its value. When one sent field is invalid, nothing is saved.
- **Administrators** have no business profile, so they have no profile page.
- **Names on orders.** Orders do not store business names, so orders made earlier show the new one too.
- **Record.** A change writes one `audit_log` row `account.profile_changed`: the old and new `business_name` when it
  changed, and only the field names for `name` and `phone`. A request that changes nothing writes no row.

| ID    | Given | When | Then |
| :---- | :--- | :--- | :--- |
| 22.1  | A supplier, a store with a license number and a store without one | Each opens the profile | Only `role`, `name`, `business_name`, `phone`, `email` and `license_number` (`null` for the store that gave none) of its own account |
| 22.2  | A supplier | It changes `name`, `business_name` and `phone` | HTTP 200 with the fields of 22.1 and the new, trimmed values; the directory (4.1) and the orders of its stores show the new business name; approval and status do not change |
| 22.3  | A store owner | They send only `phone` | The phone changes; `name` and `business_name` stay |
| 22.4  | A store owner | `name` is blank, `business_name` has 151 characters and `phone` has 21 | `ValidationFailed` with error keys exactly `name`, `business_name` and `phone`; nothing changes |
| 22.5  | A store owner | A valid `phone` and a blank `name` are sent together | `ValidationFailed` with error key `name`; the phone does not change |
| 22.6  | A supplier | The request also carries `email`, `role`, `license_number`, `approval_status`, `status` and another user's `id` | Those values do not change, and no other account changes |
| 22.7  | A supplier | It changes `business_name` and `phone`, then sends the same values again | One `audit_log` row with the old and new business name and the field name `phone` without its value; the second request writes none |
| 22.8  | A visitor and an administrator | Each opens the profile and sends a change (with a valid CSRF token) | `Unauthenticated`; `Forbidden`; nothing changes |
| 22.9  | A signed-in store owner at 1366×768, 820×1180 and 390×844 (end-to-end) | They open the profile from any signed-in page, change the business name and save | A message says it was saved, and on the wide screen the sidebar shows the new business name without a page reload |
| 22.10 | A store owner whose save gets no answer or an error (end-to-end) | They press "Save" | A message says it was not saved; what they typed stays in the fields |

---

## 5. Non-Functional Requirements (NFRs)

| ID        | Quality Attribute  | Target Metric & Measurement Condition                                                                                                                                                         |
| :-------- | :----------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **NFR-1** | Performance        | The load script in `tests/load/` (500 virtual users; browse, add-to-cart, submit, confirm; 10 minutes; seeded data set) on a 2 vCPU / 4 GB server: p95 under 2 s, error rate under 1 %.    |
| **NFR-2** | Availability       | Operational target 99.5 % monthly uptime, watched by an external monitor. Testable part: the daily backup job and a restore job that exits 0 with equal row counts per table.               |
| **NFR-3** | Privacy & Security | bcrypt cost ≥ 10. A test runs every route × {visitor, store, supplier, admin} against an allowed-matrix fixture: every disallowed pair gets 401 or 403, and a route missing from the matrix fails the test. A state-changing request without the CSRF token gets 419. TLS 1.2+ is checked by a scanner on the deployed host. |
| **NFR-4** | Localization       | Arabic (RTL) is the default and English (LTR) the second language. A test fails if the Arabic and English message key sets differ, or if any error code or notification type lacks a key.  |
| **NFR-5** | Capacity           | With 5,000 products for one supplier in the load data set, the store-facing catalog page (4.4) has p95 under 2 s.                                                                           |
| **NFR-6** | Retention          | Orders, order lines and status changes are kept at least 7 years. Tests: no DELETE route exists for them, and a SQL `DELETE` of a store, supplier or product that has orders fails.        |
| **NFR-7** | Compatibility      | End-to-end tests of Stories 1, 5 and 6 pass on Chromium, Firefox and WebKit at 1366×768 and 820×1180.                                                                                       |

---

## 6. Invariants & Business Constraints

- Only accounts whose registration is `approved` and whose status is `active` (and administrators) can log in.
- Registration never creates an administrator; administrators are created by a seed command.
- A registration reaches the administrator only after its email address is verified through a one-time, 24-hour link.
- An email is unique after trimming and lower-casing.
- Login, registration and password reset answers never reveal whether an email has an account.
- Five consecutive failed logins for an email lock it for 15 minutes; failures during the lock do not extend it, and
  a new count starts when the lock ends.
- At most three registration emails, and at most three password reset emails, are sent to one address per hour.
- A password reset link works once, for 60 minutes, and ends every session of the account.
- Rejecting a registration or an order requires a non-blank reason.
- A registration changes only from `pending` (approve or reject), or from `rejected` back to `pending` through a valid
  re-application link. Only approved accounts can be deactivated.
- One order is created per supplier per submission; every line of an order belongs to that order's supplier.
- Every order has a unique reference `SL-YYYYMMDD-NNNNNN` (daily sequence, `Asia/Gaza` date).
- Order lines are never changed after the order is created; they keep the unit price of submission time.
- Stock is checked when a line is added or changed in the cart, when the cart is submitted, and when an order is
  confirmed. Only confirmation reduces stock, atomically, and stock is never negative. Stock is given back only when a
  `confirmed` or `ready` order is cancelled because an account was deactivated.
- Deactivating a supplier or store cancels all its `pending`, `confirmed` and `ready` orders and tells the other side
  that the order was cancelled because the account was deactivated.
- If a cart line's price, availability or stock changed since it was added, submission creates nothing, refreshes
  prices, removes unavailable lines and answers `CartChanged`; the store owner must submit again.
- Order status changes only along the arrows of the order state machine in `03-domain.md`.
- A `pending` order expires 72 hours after creation; any action on it after that cancels it as expired.
- A supplier sees and changes only its own products and the orders addressed to it; a store owner sees only its own
  cart and orders; every user sees only their own notifications. Records of others always answer `NotFound`.
- A store owner cancels only a `pending` order, with a reason; an order is never edited.
- A store's favorites are seen by that store only.
- A supplier or store owner changes only the name, business name and phone of their own account; email, role and license
  number stay as approved.
- A user receives live events only on their own private channel.
- An invoice is issued once an order is `ready`: lines never change, so the invoice matches exactly what the store
  collects (story U25, iteration 2).

---

## 7. Assumptions

| Assumption                                                                                                          | Confirmed By                                          |
| :------------------------------------------------------------------------------------------------------------------ | :---------------------------------------------------- |
| The interface is bilingual with Arabic as the default language.                                                     | Project owner, 2026-12-18                             |
| Registration (U2, U3), account deactivation (U34) and category management (U36) are part of iteration 1.          | Project owner, 2026-12-18                             |
| Confirming an order reduces stock; a store cannot order more than the stock shown.                                 | Project owner, 2026-12-18                             |
| Login lockout lasts 15 minutes and ends by itself.                                                                  | Project owner, 2026-12-18                             |
| Messages never reveal whether an email is registered.                                                               | Project owner, 2026-12-18                             |
| Approval and rejection are sent by email; the approval email carries no password.                                  | Project owner, 2026-12-18                             |
| A rejected applicant may re-apply through a one-time link (24 h) sent to their email address.                       | Project owner delegated the choice, 2026-12-18        |
| A changed cart (price, availability, stock) stops submission and asks the store owner to submit again.             | Project owner, 2026-12-18                             |
| Pending orders expire after 72 hours (covers a weekend without supplier activity).                                  | Project owner delegated the choice, 2026-12-18        |
| Categories are a list managed by the administrator, with Arabic and English names.                                  | Project owner, 2026-12-18                             |
| A license number is required for suppliers and optional for stores ("priority to the supplier").                   | Project owner, 2026-12-18 (Q1)                        |
| Deactivation cancels `pending`, `confirmed` and `ready` orders, returns their stock and notifies the other side.   | Project owner, 2026-12-18 (Q2)                        |
| A store can cancel only `pending` orders (story U24, iteration 2); invoices are issued from `ready` onward.        | Project owner, 2026-12-18                             |
| Notifications are pushed live to the browser and shown as an alert; the database row is the source of truth.       | Project owner, 2026-12-18                             |
| Administrators are created by a seed command; the schema additions in `03-domain.md` are accepted.                 | Project owner delegated the choice, 2026-12-18        |
| Product units are free text of 1–30 characters; reference numbers have a 6-digit daily sequence.                   | Agent proposal after review, 2026-12-18               |
| Registrations are verified by email before review (Story 13 replaces Story 10).                                    | Project owner, 2026-12-22                             |
| The rate limits, size limits, pagination and audit records of section 4.1 apply to every story.                    | Project owner, 2026-12-22                             |
| The administrator sees each applicant's name, email and phone before deciding (Story 14 replaces Story 2).            | Project owner, 2026-12-24                             |
| A supplier sees an order's lines and the store's note before deciding (Story 15, beside Story 7).                    | Project owner, 2026-12-27                             |
| Logging out ends the session of the current browser only, without a question first (Story 16).                       | Project owner, 2026-12-30                            |
| The sidebar calendar shows the current month only, without orders, requests or other dates (Story 17).               | Project owner, 2026-12-31                            |
| The remaining features of the report are built before the delivery on 2027-01-25, starting with Stories 18 to 22. | Project owner, 2026-12-31 |
| An order is not edited: the store cancels it while `pending`, with a reason, and submits a new one (Story 20). | Agent proposal, approved by the project owner with Stories 18 to 22, 2026-12-31 |
| A password reset link lasts 60 minutes and is open to all three roles; the reset logs the account out everywhere (Story 21). | Agent proposal, approved by the project owner with Stories 18 to 22, 2026-12-31 |
| A changed business name needs no new approval and leaves an audit entry; email and license number cannot be changed (Story 22). | Agent proposal, approved by the project owner with Stories 18 to 22, 2026-12-31 |

---

## 8. Open Questions

None. Q1 (license number) and Q2 (orders of a deactivated account) were answered by the project owner on 2026-12-18.
